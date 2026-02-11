<?php
// backend/api/get-roi-report.php
error_reporting(0);
ini_set('display_errors', 0);
header('Content-Type: application/json');
require_once '../config/db.php';

$wallet = $_GET['wallet'] ?? '';
if(empty($wallet)) { echo json_encode(["status" => "error"]); exit; }

// User Info
$user_q = mysqli_query($conn, "SELECT * FROM users WHERE wallet = '$wallet'");
$user = mysqli_fetch_assoc($user_q);
if(!$user) { echo json_encode(["status" => "error", "message" => "User not found"]); exit; }

$account_id = $user['account_id'];
$name = $user['name'];

// Get Total Investment
$inv_q = mysqli_query($conn, "SELECT COALESCE(SUM(amount), 0) as total FROM deposits WHERE wallet = '$wallet' AND (status = 'success' OR status = 'manual')");
$total_investment = floatval(mysqli_fetch_assoc($inv_q)['total']);

// Get Total ROI Income
$roi_total_q = mysqli_query($conn, "SELECT COALESCE(SUM(roi_amount), 0) as total, COUNT(*) as count FROM roi_logs WHERE wallet = '$wallet'");
$roi_data = mysqli_fetch_assoc($roi_total_q);
$total_roi = floatval($roi_data['total']);
$total_ads_watched = intval($roi_data['count']);

// Calculate ROI per ad
$roi_per_ad = $total_investment > 0 ? ($total_investment * 0.25) / 100 : 0;

// Get today's stats
$today = date('Y-m-d');
$today_q = mysqli_query($conn, "SELECT COALESCE(SUM(roi_amount), 0) as total, COUNT(*) as count FROM roi_logs WHERE wallet = '$wallet' AND DATE(created_at) = '$today'");
$today_data = mysqli_fetch_assoc($today_q);
$today_roi = floatval($today_data['total']);
$today_ads = intval($today_data['count']);

// Get max ads per day based on investment
$max_ads = 0;
if ($total_investment >= 500) {
    $max_ads = 5;
} elseif ($total_investment >= 100) {
    $max_ads = 2;
} elseif ($total_investment >= 50) {
    $max_ads = 1;
}

// Get daily ROI summary (last 30 days)
$daily_summary = [];
$daily_q = mysqli_query($conn, "
    SELECT DATE(created_at) as date, 
           SUM(roi_amount) as daily_roi, 
           COUNT(*) as ads_count
    FROM roi_logs 
    WHERE wallet = '$wallet' 
    GROUP BY DATE(created_at) 
    ORDER BY DATE(created_at) DESC 
    LIMIT 30
");
while($day = mysqli_fetch_assoc($daily_q)) {
    $daily_summary[] = [
        "date" => $day['date'],
        "roi" => floatval($day['daily_roi']),
        "ads" => intval($day['ads_count'])
    ];
}

// Get detailed transaction history
$transactions = [];
$txn_q = mysqli_query($conn, "
    SELECT id, investment_amount, roi_amount, 
           DATE_FORMAT(created_at, '%Y-%m-%d %H:%i') as formatted_date
    FROM roi_logs 
    WHERE wallet = '$wallet'
    ORDER BY created_at DESC
    LIMIT 100
");
while($txn = mysqli_fetch_assoc($txn_q)) {
    $transactions[] = [
        "id" => $txn['id'],
        "investment" => floatval($txn['investment_amount']),
        "roi" => floatval($txn['roi_amount']),
        "date" => $txn['formatted_date']
    ];
}

// Calculate projected monthly ROI
$projected_daily = $roi_per_ad * $max_ads;
$projected_monthly = $projected_daily * 30;

echo json_encode([
    "status" => "success",
    "user" => [
        "name" => $name,
        "account_id" => $account_id
    ],
    "investment" => $total_investment,
    "roi_rate" => "0.25%",
    "roi_per_ad" => $roi_per_ad,
    "max_ads_per_day" => $max_ads,
    "total_roi" => $total_roi,
    "total_ads_watched" => $total_ads_watched,
    "today" => [
        "roi" => $today_roi,
        "ads" => $today_ads,
        "remaining" => max(0, $max_ads - $today_ads)
    ],
    "projected" => [
        "daily" => $projected_daily,
        "monthly" => $projected_monthly
    ],
    "daily_summary" => $daily_summary,
    "transactions" => $transactions
]);
?>