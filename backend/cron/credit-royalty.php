<?php
// backend/cron/credit-royalty.php
// Run this via CRON on 1st of every month
// Crontab: 0 0 1 * * php /path/to/credit-royalty.php

error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once '../config/db.php';

$current_month = date('Y-m');
$credited_count = 0;
$total_credited = 0;

// Royalty Slabs
$royalty_slabs = [
    ['rank' => 'Kohinoor',   'business' => 500000, 'monthly' => 10000],
    ['rank' => 'Crown',      'business' => 250000, 'monthly' => 5000],
    ['rank' => 'Diamond',    'business' => 125000, 'monthly' => 2500],
    ['rank' => 'Emerald',    'business' => 50000,  'monthly' => 1100],
    ['rank' => 'Gold',       'business' => 25000,  'monthly' => 500],
    ['rank' => 'Silver',     'business' => 10000,  'monthly' => 200],
    ['rank' => 'Super Star', 'business' => 5000,   'monthly' => 100],
    ['rank' => 'Star',       'business' => 3000,   'monthly' => 50],
];

echo "=======================================\n";
echo "🔥 ROYALTY CLUB - Monthly Credit Script\n";
echo "Month: $current_month\n";
echo "=======================================\n\n";

// Get all users
$users_query = mysqli_query($conn, "SELECT account_id, wallet, name FROM users");

while ($user = mysqli_fetch_assoc($users_query)) {
    $my_id = $user['account_id'];
    $wallet = $user['wallet'];
    $name = $user['name'];
    
    // Calculate Direct Business for this user
    $business_query = mysqli_query($conn, "
        SELECT COALESCE(SUM(d.amount), 0) as total_business
        FROM users u
        INNER JOIN deposits d ON u.wallet = d.wallet AND (d.status = 'success' OR d.status = 'manual')
        WHERE u.referral_id = '$my_id'
    ");
    $direct_business = floatval(mysqli_fetch_assoc($business_query)['total_business']);
    
    // Determine rank and monthly royalty
    $current_rank = null;
    $monthly_royalty = 0;
    
    foreach ($royalty_slabs as $slab) {
        if ($direct_business >= $slab['business']) {
            $current_rank = $slab['rank'];
            $monthly_royalty = $slab['monthly'];
            break;
        }
    }
    
    // If user qualifies for royalty
    if ($current_rank && $monthly_royalty > 0) {
        // Check if already credited this month
        $check_q = mysqli_query($conn, "
            SELECT id FROM royalty_logs 
            WHERE wallet = '$wallet' AND month_year = '$current_month'
        ");
        
        if (mysqli_num_rows($check_q) == 0) {
            // Credit the royalty
            $insert_q = mysqli_query($conn, "
                INSERT INTO royalty_logs (wallet, `rank`, amount, month_year, status) 
                VALUES ('$wallet', '$current_rank', $monthly_royalty, '$current_month', 'credited')
            ");
            
            if ($insert_q) {
                $credited_count++;
                $total_credited += $monthly_royalty;
                echo "✅ $name ($wallet) - Rank: $current_rank - Credited: \$$monthly_royalty\n";
            } else {
                echo "❌ Error crediting $name: " . mysqli_error($conn) . "\n";
            }
        } else {
            echo "⏭️ $name already credited for $current_month\n";
        }
    }
}

echo "\n=======================================\n";
echo "📊 Summary:\n";
echo "Users Credited: $credited_count\n";
echo "Total Amount: \$" . number_format($total_credited, 2) . "\n";
echo "=======================================\n";
?>