<?php
// backend/cron/distribute-roi-and-level-income.php
// Fixed version matching your actual database structure

error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once '../config/db.php';

// 21-Level Percentages for Level Income (from downline ROI)
$level_percentages = [
    1 => 20, 2 => 5, 3 => 3, 4 => 1, 5 => 1,
    6 => 1, 7 => 1, 8 => 1, 9 => 1, 10 => 1,
    11 => 2, 12 => 2, 13 => 2, 14 => 2, 15 => 2,
    16 => 1, 17 => 1, 18 => 1, 19 => 1, 20 => 1, 21 => 1
];

echo "=== Starting ROI and Level Income Distribution ===\n";
echo "Time: " . date('Y-m-d H:i:s') . "\n\n";

$today = date('Y-m-d');
$total_roi_distributed = 0;
$total_level_income_distributed = 0;
$users_processed = 0;

// Get all users with active deposits
$users_q = mysqli_query($conn, "
    SELECT 
        u.wallet, 
        u.account_id, 
        u.referral_id, 
        u.name,
        u.current_roi_rate,
        COALESCE(SUM(d.amount), 0) as total_investment
    FROM users u
    LEFT JOIN deposits d ON u.wallet = d.wallet 
        AND (d.status = 'success' OR d.status = 'manual')
    WHERE u.wallet IS NOT NULL
    GROUP BY u.wallet
    HAVING total_investment >= 20
");

if(!$users_q) {
    die("Error fetching users: " . mysqli_error($conn));
}

while($user = mysqli_fetch_assoc($users_q)) {
    $wallet = mysqli_real_escape_string($conn, $user['wallet']);
    $account_id = mysqli_real_escape_string($conn, $user['account_id']);
    $referral_id = mysqli_real_escape_string($conn, $user['referral_id']);
    $user_name = $user['name'];
    $total_investment = floatval($user['total_investment']);
    $roi_rate = floatval($user['current_roi_rate']);
    
    // Skip if no investment
    if($total_investment < 20) continue;
    
    // Check if ROI already given today
    $check_q = mysqli_query($conn, "
        SELECT id FROM roi_logs 
        WHERE wallet = '$wallet' 
        AND DATE(created_at) = '$today'
    ");
    
    if(mysqli_num_rows($check_q) > 0) {
        echo "⏭️  Skipping $user_name - ROI already distributed today\n";
        continue;
    }
    
    // Calculate Ad Limit Days based on investment
    $limit_days = 0;
    if($total_investment >= 50 && $total_investment < 100) {
        $limit_days = 500;
    } elseif($total_investment >= 100 && $total_investment < 500) {
        $limit_days = 500;
    } elseif($total_investment >= 500) {
        $limit_days = 1100;
    }
    
    // Check if limit days reached
    $roi_days_q = mysqli_query($conn, "
        SELECT COUNT(DISTINCT DATE(created_at)) as days_count 
        FROM roi_logs 
        WHERE wallet = '$wallet'
    ");
    $roi_days_data = mysqli_fetch_assoc($roi_days_q);
    $days_received = intval($roi_days_data['days_count']);
    
    if($limit_days > 0 && $days_received >= $limit_days) {
        echo "⏭️  Skipping $user_name - ROI limit reached ($days_received/$limit_days days)\n";
        continue;
    }
    
    // Calculate daily ROI
    $daily_roi = ($total_investment * $roi_rate) / 100;
    
    echo "\n📊 Processing: $user_name ($wallet)\n";
    echo "   Investment: $$total_investment | ROI Rate: {$roi_rate}% | Daily ROI: $$daily_roi\n";
    
    // 1. Credit ROI to the user in roi_logs table
    // Using your actual table structure: wallet, investment_amount, roi_amount, created_at
    $insert_roi = mysqli_query($conn, "
        INSERT INTO roi_logs (wallet, investment_amount, roi_amount, created_at)
        VALUES ('$wallet', $total_investment, $daily_roi, NOW())
    ");
    
    if($insert_roi) {
        $total_roi_distributed += $daily_roi;
        echo "   ✅ ROI credited: $$daily_roi\n";
    } else {
        echo "   ❌ ROI credit failed: " . mysqli_error($conn) . "\n";
        continue;
    }
    
    // 2. Distribute Level Income to Uplines (up to 21 levels)
    echo "   🎯 Distributing level income to uplines...\n";
    
    $current_referral_id = $referral_id;
    $level = 1;
    
    while($level <= 21 && !empty($current_referral_id)) {
        // Get upline user
        $current_referral_id_escaped = mysqli_real_escape_string($conn, $current_referral_id);
        $upline_q = mysqli_query($conn, "
            SELECT wallet, account_id, referral_id, name
            FROM users 
            WHERE account_id = '$current_referral_id_escaped'
        ");
        
        if(mysqli_num_rows($upline_q) == 0) {
            echo "      Level $level: ❌ No upline found\n";
            break;
        }
        
        $upline = mysqli_fetch_assoc($upline_q);
        $upline_wallet = mysqli_real_escape_string($conn, $upline['wallet']);
        $upline_name = $upline['name'];
        
        // Calculate level income (percentage of downline's ROI)
        $level_percentage = $level_percentages[$level];
        $level_income = ($daily_roi * $level_percentage) / 100;
        
        // Insert into level_logs table
        // Using your actual table structure: wallet, downline_wallet, level, amount, created_at
        $insert_level = mysqli_query($conn, "
            INSERT INTO level_logs (wallet, downline_wallet, level, amount, created_at)
            VALUES ('$upline_wallet', '$wallet', $level, $level_income, NOW())
        ");
        
        if($insert_level) {
            $total_level_income_distributed += $level_income;
            echo "      Level $level → $upline_name: $$level_income ({$level_percentage}%)\n";
        } else {
            echo "      Level $level: ❌ Failed - " . mysqli_error($conn) . "\n";
        }
        
        // Move to next level upline
        $current_referral_id = $upline['referral_id'];
        $level++;
    }
    
    if($level == 1) {
        echo "      ℹ️  No upline referrals found\n";
    } elseif($level <= 21) {
        echo "      ✅ Distributed to " . ($level - 1) . " levels\n";
    } else {
        echo "      ✅ Distributed to all 21 levels\n";
    }
    
    $users_processed++;
}

echo "\n" . str_repeat("=", 60) . "\n";
echo "=== Distribution Complete ===\n";
echo "Users Processed: $users_processed\n";
echo "Total ROI Distributed: $" . number_format($total_roi_distributed, 2) . "\n";
echo "Total Level Income Distributed: $" . number_format($total_level_income_distributed, 2) . "\n";
echo "Time: " . date('Y-m-d H:i:s') . "\n";
echo str_repeat("=", 60) . "\n";

mysqli_close($conn);
?>