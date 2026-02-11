<?php
// backend/api/get-royalty.php
// Royalty Club System - Monthly Income based on Direct Business
error_reporting(0);
ini_set('display_errors', 0);
header('Content-Type: application/json');
require_once '../config/db.php';

$wallet = $_GET['wallet'] ?? '';
if(empty($wallet)) { echo json_encode(["status" => "error"]); exit; }

// Get user info
$user_query = mysqli_query($conn, "SELECT * FROM users WHERE wallet = '$wallet'");
$user_data = mysqli_fetch_assoc($user_query);
if(!$user_data) { echo json_encode(["status" => "error", "message" => "User not found"]); exit; }

$my_id = $user_data['account_id'];

// =====================================================
// 🔥 ROYALTY CLUB SYSTEM - Based on Direct Business 🔥
// =====================================================

// Calculate Direct Business (Level 1 referrals total deposits)
$direct_business_query = mysqli_query($conn, "
    SELECT COALESCE(SUM(d.amount), 0) as total_business
    FROM users u
    INNER JOIN deposits d ON u.wallet = d.wallet AND (d.status = 'success' OR d.status = 'manual')
    WHERE u.referral_id = '$my_id'
");
$direct_business = floatval(mysqli_fetch_assoc($direct_business_query)['total_business']);

$royalty_slabs = [
    ['rank' => 'Kohinoor',   'business' => 500000, 'monthly' => 10000, 'reward' => 'Defender Car', 'lifetime' => false],
    ['rank' => 'Crown',      'business' => 250000, 'monthly' => 5000,  'reward' => 'Audi Car',     'lifetime' => false],
    ['rank' => 'Diamond',    'business' => 125000, 'monthly' => 2500,  'reward' => '',             'lifetime' => false],
    ['rank' => 'Emerald',    'business' => 50000,  'monthly' => 1100,  'reward' => '',             'lifetime' => false],
    ['rank' => 'Gold',       'business' => 25000,  'monthly' => 500,   'reward' => '',             'lifetime' => false],
    ['rank' => 'Silver',     'business' => 10000,  'monthly' => 200,   'reward' => 'Life Time',    'lifetime' => true],
    ['rank' => 'Super Star', 'business' => 5000,   'monthly' => 100,   'reward' => 'Life Time',    'lifetime' => true],
    ['rank' => 'Star',       'business' => 3000,   'monthly' => 50,    'reward' => 'Life Time',    'lifetime' => true],
];

// Determine current rank
$current_rank = null;
$monthly_royalty = 0;
$special_reward = '';
$is_lifetime = false;

foreach ($royalty_slabs as $slab) {
    if ($direct_business >= $slab['business']) {
        $current_rank = $slab['rank'];
        $monthly_royalty = $slab['monthly'];
        $special_reward = $slab['reward'];
        $is_lifetime = $slab['lifetime'];
        break;
    }
}

// Find next target
$next_rank = null;
$next_target_business = 0;
$next_monthly_royalty = 0;
$progress_percentage = 0;

// Reverse iterate to find next achievable rank
$reversed_slabs = array_reverse($royalty_slabs);
foreach ($reversed_slabs as $slab) {
    if ($direct_business < $slab['business']) {
        $next_rank = $slab['rank'];
        $next_target_business = $slab['business'];
        $next_monthly_royalty = $slab['monthly'];
    }
}

// Calculate progress to next rank
if ($next_target_business > 0) {
    $progress_percentage = min(100, ($direct_business / $next_target_business) * 100);
}

// =====================================================
// TOTAL ROYALTY EARNED (From royalty_logs table)
// =====================================================
$total_royalty_query = mysqli_query($conn, "
    SELECT COALESCE(SUM(amount), 0) as total 
    FROM royalty_logs 
    WHERE wallet = '$wallet'
");
$total_royalty_earned = floatval(mysqli_fetch_assoc($total_royalty_query)['total']);

// Get royalty history
$royalty_history = [];
$history_query = mysqli_query($conn, "
    SELECT * FROM royalty_logs 
    WHERE wallet = '$wallet' 
    ORDER BY created_at DESC 
    LIMIT 12
");
while($row = mysqli_fetch_assoc($history_query)) {
    $royalty_history[] = $row;
}

// Check if current month royalty is credited
$current_month = date('Y-m');
$current_month_credited = false;
$check_current = mysqli_query($conn, "
    SELECT id FROM royalty_logs 
    WHERE wallet = '$wallet' 
    AND DATE_FORMAT(created_at, '%Y-%m') = '$current_month'
");
if (mysqli_num_rows($check_current) > 0) {
    $current_month_credited = true;
}

// FINAL RESPONSE
echo json_encode([
    "status" => "success",
    
    // Direct Business Info
    "direct_business" => $direct_business,
    
    // Current Rank Info
    "current_rank" => $current_rank,
    "monthly_royalty" => $monthly_royalty,
    "special_reward" => $special_reward,
    "is_lifetime" => $is_lifetime,
    
    // Next Target Info
    "next_rank" => $next_rank,
    "next_target_business" => $next_target_business,
    "next_monthly_royalty" => $next_monthly_royalty,
    "progress_percentage" => round($progress_percentage, 2),
    "remaining_business" => max(0, $next_target_business - $direct_business),
    
    // Royalty Earnings
    "total_royalty_earned" => $total_royalty_earned,
    "current_month_credited" => $current_month_credited,
    "royalty_history" => $royalty_history,
    
    // All Slabs for display
    "royalty_slabs" => $royalty_slabs
]);
?>