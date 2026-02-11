<?php
// backend/api/get-user.php
error_reporting(0);
ini_set('display_errors', 0);
header('Content-Type: application/json');
require_once '../config/db.php';

$wallet = $_GET['wallet'] ?? '';
if(empty($wallet)) { echo json_encode(["status" => "error"]); exit; }

// User Info
$user_query = mysqli_query($conn, "SELECT * FROM users WHERE wallet = '$wallet'");
$user_data = mysqli_fetch_assoc($user_query);
if(!$user_data) { echo json_encode(["status" => "error", "message" => "User not found"]); exit; }

$name = $user_data['name'] ?? 'Member';
$my_id = $user_data['account_id'];

// =====================================================
// 🔥 3-LEVEL DIRECT INCOME CALCULATION SYSTEM 🔥
// =====================================================
$level1_income = 0;
$level2_income = 0;
$level3_income = 0;
$level1_count = 0;
$level2_count = 0;
$level3_count = 0;

// ----- LEVEL 1: My Direct Referrals (5%) -----
$level1_query = mysqli_query($conn, "
    SELECT u.account_id, u.wallet, u.name,
           COALESCE(SUM(d.amount), 0) as total_deposit
    FROM users u
    LEFT JOIN deposits d ON u.wallet = d.wallet AND d.status = 'success'
    WHERE u.referral_id = '$my_id'
    GROUP BY u.account_id
");

$level1_users = [];
$direct_business = 0; // 🔥 NEW: Total Direct Business
while($l1 = mysqli_fetch_assoc($level1_query)) {
    $level1_users[] = $l1['account_id'];
    $deposit_amount = floatval($l1['total_deposit']);
    $direct_business += $deposit_amount; // 🔥 Add to direct business
    $level1_income += $deposit_amount * 0.05;
    if($deposit_amount >= 20) $level1_count++;
}

// ----- LEVEL 2: Referrals of Level 1 (3%) -----
$level2_users = [];
if(!empty($level1_users)) {
    $level1_ids = "'" . implode("','", $level1_users) . "'";
    $level2_query = mysqli_query($conn, "
        SELECT u.account_id, u.wallet, u.name,
               COALESCE(SUM(d.amount), 0) as total_deposit
        FROM users u
        LEFT JOIN deposits d ON u.wallet = d.wallet AND d.status = 'success'
        WHERE u.referral_id IN ($level1_ids)
        GROUP BY u.account_id
    ");
    
    while($l2 = mysqli_fetch_assoc($level2_query)) {
        $level2_users[] = $l2['account_id'];
        $deposit_amount = floatval($l2['total_deposit']);
        $level2_income += $deposit_amount * 0.03;
        if($deposit_amount >= 20) $level2_count++;
    }
}

// ----- LEVEL 3: Referrals of Level 2 (2%) -----
if(!empty($level2_users)) {
    $level2_ids = "'" . implode("','", $level2_users) . "'";
    $level3_query = mysqli_query($conn, "
        SELECT u.account_id, u.wallet, u.name,
               COALESCE(SUM(d.amount), 0) as total_deposit
        FROM users u
        LEFT JOIN deposits d ON u.wallet = d.wallet AND d.status = 'success'
        WHERE u.referral_id IN ($level2_ids)
        GROUP BY u.account_id
    ");
    
    while($l3 = mysqli_fetch_assoc($level3_query)) {
        $deposit_amount = floatval($l3['total_deposit']);
        $level3_income += $deposit_amount * 0.02;
        if($deposit_amount >= 20) $level3_count++;
    }
}

// --- 🔥 MANUAL DIRECT INCOME (ADMIN SET) ---
$manual_direct_q = mysqli_query($conn, "SELECT COALESCE(SUM(amount), 0) as total FROM manual_credits WHERE wallet = '$wallet' AND type = 'direct_income'");
$manual_direct_income = floatval(mysqli_fetch_assoc($manual_direct_q)['total']);

// Total Direct Income Calculation
$direct_income = $level1_income + $level2_income + $level3_income + $manual_direct_income;

// =====================================================
// 🔥 ROYALTY CLUB SYSTEM - Monthly Income 🔥
// =====================================================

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
$current_royalty_rank = null;
$monthly_royalty = 0;
$special_reward = '';
$is_lifetime = false;

foreach ($royalty_slabs as $slab) {
    if ($direct_business >= $slab['business']) {
        $current_royalty_rank = $slab['rank'];
        $monthly_royalty = $slab['monthly'];
        $special_reward = $slab['reward'];
        $is_lifetime = $slab['lifetime'];
        break;
    }
}

// Find next target
$next_royalty_rank = null;
$next_target_business = 0;
$next_monthly_royalty = 0;
$royalty_progress = 0;

$reversed_slabs = array_reverse($royalty_slabs);
foreach ($reversed_slabs as $slab) {
    if ($direct_business < $slab['business']) {
        $next_royalty_rank = $slab['rank'];
        $next_target_business = $slab['business'];
        $next_monthly_royalty = $slab['monthly'];
    }
}

if ($next_target_business > 0) {
    $royalty_progress = min(100, ($direct_business / $next_target_business) * 100);
}

// Total Royalty Earned
$royalty_earned_q = mysqli_query($conn, "SELECT COALESCE(SUM(amount), 0) as total FROM royalty_logs WHERE wallet = '$wallet'");
$total_royalty_earned = floatval(mysqli_fetch_assoc($royalty_earned_q)['total']);

// =====================================================
// 🔥 ROI INCOME (Self income from ads) 🔥
// =====================================================
$roiQ = mysqli_query($conn, "SELECT COALESCE(SUM(roi_amount), 0) as total FROM roi_logs WHERE wallet = '$wallet'");
$roi_income = floatval(mysqli_fetch_assoc($roiQ)['total']);

// =====================================================
// 🔥 LEVEL INCOME (ROI from downline - 21 Levels) 🔥
// =====================================================
$lvlQ = mysqli_query($conn, "SELECT COALESCE(SUM(amount), 0) as total FROM level_logs WHERE wallet = '$wallet'");
$level_income = floatval(mysqli_fetch_assoc($lvlQ)['total']);

// LeoCXX Coin Balance
$incQ = mysqli_query($conn, "SELECT * FROM incomes WHERE wallet = '$wallet'");
$inc = mysqli_fetch_assoc($incQ);
$leocxx_coin = $inc ? floatval($inc['leocxx_coin']) : 0;

// Grand Total Income (Now includes royalty)
$total_income = $roi_income + $level_income + $direct_income + $total_royalty_earned;

// Total Withdrawn
$withQ = mysqli_query($conn, "SELECT COALESCE(SUM(amount), 0) as total FROM withdrawals WHERE wallet = '$wallet' AND status = 'approved'");
$total_withdrawn = floatval(mysqli_fetch_assoc($withQ)['total']);
$withQp = mysqli_query($conn, "SELECT COALESCE(SUM(amount), 0) as total FROM ad_promotions WHERE wallet = '$wallet' AND status = 'active'");
$total_withdrawnp = floatval(mysqli_fetch_assoc($withQp)['total']);
// Available Balance
$balance = $total_income - $total_withdrawn-$total_withdrawnp;
if($balance < 0) $balance = 0;

// Total Investment
$invQ = mysqli_query($conn, "SELECT COALESCE(SUM(amount), 0) as total FROM deposits WHERE wallet = '$wallet' AND (status = 'success' OR status = 'manual')");
$total_investment = floatval(mysqli_fetch_assoc($invQ)['total']);

// =====================================================
// 🔥 AD ROI LOGIC 🔥
// =====================================================
$today = date('Y-m-d');
$max_ads = 0;
$limit_days = 0;

if ($total_investment >= 50 && $total_investment < 100) {
    $max_ads = 1;
    $limit_days = 500;
} elseif ($total_investment >= 100 && $total_investment < 500) {
    $max_ads = 2;
    $limit_days = 500;
} elseif ($total_investment >= 500) {
    $max_ads = 5;
    $limit_days = 1100;
}

$ad_track_q = mysqli_query($conn, "SELECT ads_watched FROM daily_ad_tracks WHERE wallet = '$wallet' AND last_watch_date = '$today'");
$watched_today = 0;
if ($ad_row = mysqli_fetch_assoc($ad_track_q)) {
    $watched_today = intval($ad_row['ads_watched']);
}

$remaining_ads = $max_ads - $watched_today;
if ($remaining_ads < 0) $remaining_ads = 0;

// Total Successful Withdrawals
$withSuccQ = mysqli_query($conn, "SELECT COALESCE(SUM(amount), 0) as total FROM withdrawals WHERE wallet = '$wallet' AND status = 'approved'");
$total_withdrawal = floatval(mysqli_fetch_assoc($withSuccQ)['total']);

// Active Directs Count
$active_directs = $level1_count;

// ROI Rate Slabs
$roi_slabs = [0=>0.50, 1=>0.75, 2=>1.00, 26=>10.00];
$next_target = isset($roi_slabs[$active_directs+1]) ? $roi_slabs[$active_directs+1] : "Max";

// Get Direct Referrals List
$referrals = [];
$refQ = mysqli_query($conn, "
    SELECT u.name, u.wallet, u.created_at,
           COALESCE((SELECT SUM(amount) FROM deposits WHERE wallet = u.wallet AND (status = 'success' OR status = 'manual')), 0) as deposit_amount,
           CASE WHEN EXISTS(SELECT 1 FROM deposits d WHERE d.wallet = u.wallet AND (d.status = 'success' OR d.status = 'manual') AND d.amount >= 20) 
           THEN 'active' ELSE 'inactive' END as status
    FROM users u 
    WHERE u.referral_id = '$my_id'
    ORDER BY u.created_at DESC
");
while($ref = mysqli_fetch_assoc($refQ)) {
    $referrals[] = $ref;
}

// Level Income Breakdown
$level_income_breakdown = [];
for($lvl = 1; $lvl <= 21; $lvl++) {
    $lvl_q = mysqli_query($conn, "SELECT COALESCE(SUM(amount), 0) as total, COUNT(*) as txn_count FROM level_logs WHERE wallet = '$wallet' AND level = $lvl");
    $lvl_data = mysqli_fetch_assoc($lvl_q);
    $level_income_breakdown["level_$lvl"] = [
        "income" => floatval($lvl_data['total']),
        "transactions" => intval($lvl_data['txn_count'])
    ];
}

// FINAL JSON RESPONSE
echo json_encode([
    "status" => "success",
    "name" => $name,
    "account_id" => $user_data['account_id'],
    "balance" => $balance,
    "total_income" => $total_income,
    "roi_income" => $roi_income,
    
    // Level Income
    "level_income" => $level_income,
    "level_income_breakdown" => $level_income_breakdown,
    
    // Direct Income
    "direct_income" => $direct_income,
    "direct_income_breakdown" => [
        "level1" => ["percentage" => "5%", "members" => $level1_count, "income" => $level1_income],
        "level2" => ["percentage" => "3%", "members" => $level2_count, "income" => $level2_income],
        "level3" => ["percentage" => "2%", "members" => $level3_count, "income" => $level3_income],
        "manual_admin" => ["description" => "Admin Added", "income" => $manual_direct_income]
    ],
    
    // 🔥 ROYALTY CLUB DATA 🔥
    "direct_business" => $direct_business,
    "royalty_data" => [
        "current_rank" => $current_royalty_rank,
        "monthly_royalty" => $monthly_royalty,
        "special_reward" => $special_reward,
        "is_lifetime" => $is_lifetime,
        "next_rank" => $next_royalty_rank,
        "next_target_business" => $next_target_business,
        "next_monthly_royalty" => $next_monthly_royalty,
        "progress_percentage" => round($royalty_progress, 2),
        "remaining_business" => max(0, $next_target_business - $direct_business),
        "total_royalty_earned" => $total_royalty_earned
    ],
    
    "leocxx_coin" => $leocxx_coin,
    "total_investment" => $total_investment,
    "total_withdrawal" => $total_withdrawal,
    "current_roi_rate" => $user_data['current_roi_rate'] ?? 0.50,
    "active_directs" => $active_directs,
    "next_roi_rate" => $next_target,
    
    // Ad-Logic Fields
    "max_ads" => $max_ads,
    "remaining_ads" => $remaining_ads,
    "ad_limit_days" => $limit_days,
    
    "booster_level" => intval($user_data['booster_level'] ?? 0),
    "referrals" => $referrals
]);
?>