<?php
// backend/api/debug-level-income.php
// Use this to debug level income issues
// URL: /backend/api/debug-level-income.php?wallet=YOUR_WALLET_ADDRESS

error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: application/json');
require_once '../config/db.php';

$wallet = $_GET['wallet'] ?? '';
if(empty($wallet)) { 
    echo json_encode(["error" => "Wallet required"]); 
    exit; 
}

// Get user info
$user_q = mysqli_query($conn, "SELECT * FROM users WHERE wallet = '$wallet'");
$user = mysqli_fetch_assoc($user_q);

if(!$user) {
    echo json_encode(["error" => "User not found"]);
    exit;
}

$account_id = $user['account_id'];

// Get user's investment
$inv_q = mysqli_query($conn, "SELECT COALESCE(SUM(amount), 0) as total FROM deposits WHERE wallet = '$wallet' AND (status = 'success' OR status = 'manual')");
$investment = floatval(mysqli_fetch_assoc($inv_q)['total']);

// Get direct referrals (Level 1)
$directs_q = mysqli_query($conn, "
    SELECT u.*, 
           (SELECT COALESCE(SUM(amount), 0) FROM deposits WHERE wallet = u.wallet AND (status = 'success' OR status = 'manual')) as their_investment,
           (SELECT COALESCE(SUM(roi_amount), 0) FROM roi_logs WHERE wallet = u.wallet) as their_roi_earned
    FROM users u 
    WHERE u.referral_id = '$account_id'
");

$directs = [];
while($d = mysqli_fetch_assoc($directs_q)) {
    $directs[] = [
        "name" => $d['name'],
        "account_id" => $d['account_id'],
        "wallet" => substr($d['wallet'], 0, 10) . "...",
        "their_investment" => $d['their_investment'],
        "their_roi_earned" => $d['their_roi_earned']
    ];
}

// Get level_logs entries for this user (income received)
$level_logs_q = mysqli_query($conn, "
    SELECT ll.*, 
           (SELECT name FROM users WHERE wallet = ll.downline_wallet) as downline_name
    FROM level_logs ll 
    WHERE ll.wallet = '$wallet'
    ORDER BY ll.created_at DESC
    LIMIT 50
");

$level_logs = [];
while($log = mysqli_fetch_assoc($level_logs_q)) {
    $level_logs[] = $log;
}

// Get total level income
$total_level_q = mysqli_query($conn, "SELECT COALESCE(SUM(amount), 0) as total FROM level_logs WHERE wallet = '$wallet'");
$total_level_income = floatval(mysqli_fetch_assoc($total_level_q)['total']);

// Get level-wise breakdown
$level_breakdown = [];
for($i = 1; $i <= 21; $i++) {
    $lvl_q = mysqli_query($conn, "SELECT COALESCE(SUM(amount), 0) as total, COUNT(*) as count FROM level_logs WHERE wallet = '$wallet' AND level = $i");
    $lvl_data = mysqli_fetch_assoc($lvl_q);
    if($lvl_data['count'] > 0) {
        $level_breakdown["level_$i"] = [
            "income" => floatval($lvl_data['total']),
            "transactions" => intval($lvl_data['count'])
        ];
    }
}

// Check which levels are unlocked based on investment
$unlocked_levels = [];
if($investment >= 50) $unlocked_levels[] = "1-5 (requires $50+)";
if($investment >= 100) $unlocked_levels[] = "6-10 (requires $100+)";
if($investment >= 500) $unlocked_levels[] = "11-21 (requires $500+)";

echo json_encode([
    "user_info" => [
        "name" => $user['name'],
        "account_id" => $account_id,
        "wallet" => substr($wallet, 0, 10) . "...",
        "referral_id" => $user['referral_id'],
        "investment" => $investment
    ],
    "level_unlock_status" => [
        "your_investment" => $investment,
        "unlocked_levels" => $unlocked_levels,
        "note" => "You receive level income only from levels that are unlocked based on your investment"
    ],
    "direct_referrals_count" => count($directs),
    "direct_referrals" => $directs,
    "total_level_income" => $total_level_income,
    "level_wise_breakdown" => $level_breakdown,
    "recent_level_logs" => $level_logs,
    "debug_info" => [
        "level_logs_table_check" => "If recent_level_logs is empty, it means no downline has watched ads yet OR the level distribution didn't run",
        "expected_income_from_direct" => "If direct has earned ROI, you should get 20% of their ROI as Level 1 income"
    ]
], JSON_PRETTY_PRINT);
?>