<?php
// backend/api/fix-level-income.php
// ONE TIME RUN - Existing ROI se level income recalculate karega
// URL: http://localhost/web-play/backend/api/fix-level-income.php

error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: text/html; charset=utf-8');
require_once '../config/db.php';

echo "<h1>🔧 Level Income Fix (New Logic)</h1>";
echo "<pre>";

// =====================================================
// 🔥 NEW LOGIC EXPLANATION 🔥
// =====================================================
echo "═══════════════════════════════════════════\n";
echo "📋 NEW LEVEL INCOME LOGIC:\n";
echo "═══════════════════════════════════════════\n";
echo "• User apni ROI kamaata hai (ad watch se)\n";
echo "• Check hota hai ki user ke downline mein\n";
echo "  qualified members hain ya nahi\n";
echo "• Agar Level 1 pe qualified downline hai\n";
echo "  → User ko apni ROI ka 20% milega\n";
echo "• Agar Level 2 pe qualified downline hai\n";
echo "  → User ko apni ROI ka 5% milega\n";
echo "• And so on for 21 levels...\n";
echo "═══════════════════════════════════════════\n\n";

$percentages = [
    1 => 0.20, 2 => 0.05, 3 => 0.03, 4 => 0.01, 5 => 0.01,
    6 => 0.01, 7 => 0.01, 8 => 0.01, 9 => 0.01, 10 => 0.01,
    11 => 0.02, 12 => 0.02, 13 => 0.02, 14 => 0.02, 15 => 0.02,
    16 => 0.01, 17 => 0.01, 18 => 0.01, 19 => 0.01, 20 => 0.01, 21 => 0.01
];

// Function to get downlines at each level
function getDownlinesAtLevel($conn, $account_id, $level) {
    $current_level_ids = [$account_id];
    
    for($i = 1; $i <= $level; $i++) {
        if(empty($current_level_ids)) return [];
        
        $ids_str = "'" . implode("','", $current_level_ids) . "'";
        $q = mysqli_query($conn, "SELECT account_id FROM users WHERE referral_id IN ($ids_str)");
        
        $next_level_ids = [];
        while($row = mysqli_fetch_assoc($q)) {
            $next_level_ids[] = $row['account_id'];
        }
        $current_level_ids = $next_level_ids;
    }
    
    return $current_level_ids;
}

// Clear old level_logs
mysqli_query($conn, "TRUNCATE TABLE level_logs");
echo "✅ Cleared old level_logs table\n\n";

// Get all ROI logs
$roi_logs = mysqli_query($conn, "SELECT rl.*, u.account_id, u.name FROM roi_logs rl JOIN users u ON rl.wallet = u.wallet ORDER BY rl.id ASC");
$total_roi = mysqli_num_rows($roi_logs);
echo "📊 Processing $total_roi ROI entries...\n\n";

$total_credited = 0;

while($roi = mysqli_fetch_assoc($roi_logs)) {
    $user_wallet = $roi['wallet'];
    $user_account_id = $roi['account_id'];
    $user_name = $roi['name'];
    $roi_amount = floatval($roi['roi_amount']);
    $roi_id = $roi['id'];
    
    echo "═══════════════════════════════════════════\n";
    echo "📍 ROI #$roi_id: $user_name\n";
    echo "   ROI Amount: \$$roi_amount\n";
    echo "   Account ID: $user_account_id\n";
    echo "-------------------------------------------\n";
    
    $levels_qualified = 0;
    
    // Check each level for qualified downlines
    for($level = 1; $level <= 21; $level++) {
        $downlines = getDownlinesAtLevel($conn, $user_account_id, $level);
        
        if(empty($downlines)) {
            echo "   Level $level: No downlines\n";
            continue;
        }
        
        // Check for qualified downlines ($50+ investment)
        $ids_str = "'" . implode("','", $downlines) . "'";
        $qualified_q = mysqli_query($conn, "
            SELECT u.account_id, u.name,
                   (SELECT COALESCE(SUM(amount),0) FROM deposits WHERE wallet = u.wallet AND (status = 'success' OR status = 'manual')) as investment
            FROM users u 
            WHERE u.account_id IN ($ids_str)
            HAVING investment >= 50
        ");
        
        $qualified_count = mysqli_num_rows($qualified_q);
        
        if($qualified_count > 0) {
            $level_income = $roi_amount * $percentages[$level];
            $pct = ($percentages[$level] * 100) . "%";
            
            // Get one qualified name for display
            $qual_row = mysqli_fetch_assoc($qualified_q);
            $qual_name = $qual_row['name'];
            
            mysqli_query($conn, "
                INSERT INTO level_logs (wallet, downline_wallet, level, amount) 
                VALUES ('$user_wallet', '$user_wallet', $level, $level_income)
            ");
            
            echo "   ✅ Level $level: $qualified_count qualified (e.g. $qual_name)\n";
            echo "      → $user_name gets \$$roi_amount × $pct = \$" . number_format($level_income, 4) . "\n";
            $total_credited++;
            $levels_qualified++;
        } else {
            echo "   ❌ Level $level: " . count($downlines) . " downlines, 0 qualified\n";
        }
    }
    
    if($levels_qualified == 0) {
        echo "   ⚠️ No qualified downlines at any level\n";
    }
}

echo "\n\n";
echo "═══════════════════════════════════════════\n";
echo "🎉 COMPLETED!\n";
echo "═══════════════════════════════════════════\n";
echo "Total ROI entries processed: $total_roi\n";
echo "Total Level Income entries created: $total_credited\n\n";

// Summary
echo "📊 FINAL SUMMARY:\n";
echo "-------------------------------------------\n";
$summary = mysqli_query($conn, "
    SELECT u.name, u.wallet, 
           COALESCE(SUM(ll.amount), 0) as level_income,
           COUNT(ll.id) as entries
    FROM users u
    LEFT JOIN level_logs ll ON u.wallet = ll.wallet
    GROUP BY u.wallet
    HAVING level_income > 0
    ORDER BY level_income DESC
");

while($s = mysqli_fetch_assoc($summary)) {
    echo "{$s['name']}: \$" . number_format($s['level_income'], 4) . " ({$s['entries']} entries)\n";
}

echo "</pre>";
echo "<br><br>";
echo "<a href='dashboard.html'><button style='padding:20px 40px; background:#00d4ff; border:none; color:#000; font-size:16px; font-weight:bold; cursor:pointer; border-radius:15px;'>🚀 Go to Dashboard</button></a>";
?>