<?php
// backend/api/get-level-report.php
// Fixed version matching your actual database structure

error_reporting(0);
ini_set('display_errors', 0);
header('Content-Type: application/json');
require_once '../config/db.php';

$wallet = $_GET['wallet'] ?? '';
if(empty($wallet)) { 
    echo json_encode(["status" => "error", "message" => "Wallet address required"]); 
    exit; 
}

// Get User Info
$user_q = mysqli_query($conn, "SELECT * FROM users WHERE wallet = '$wallet'");
$user = mysqli_fetch_assoc($user_q);

if(!$user) { 
    echo json_encode(["status" => "error", "message" => "User not found"]); 
    exit; 
}

$account_id = $user['account_id'];
$name = $user['name'];

// 21-Level Percentages
$percentages = [
    1 => 20, 2 => 5, 3 => 3, 4 => 1, 5 => 1,
    6 => 1, 7 => 1, 8 => 1, 9 => 1, 10 => 1,
    11 => 2, 12 => 2, 13 => 2, 14 => 2, 15 => 2,
    16 => 1, 17 => 1, 18 => 1, 19 => 1, 20 => 1, 21 => 1
];

// Get Level Income Summary (Level-wise)
// Using your actual table structure with downline_wallet column
$level_summary = [];
$total_level_income = 0;

for($lvl = 1; $lvl <= 21; $lvl++) {
    $lvl_q = mysqli_query($conn, "
        SELECT COALESCE(SUM(amount), 0) as total, COUNT(*) as transactions 
        FROM level_logs 
        WHERE wallet = '$wallet' AND level = $lvl
    ");
    $lvl_data = mysqli_fetch_assoc($lvl_q);
    
    $income = floatval($lvl_data['total']);
    $txn_count = intval($lvl_data['transactions']);
    $total_level_income += $income;
    
    $level_summary[] = [
        "level" => $lvl,
        "percentage" => $percentages[$lvl] . "%",
        "income" => $income,
        "transactions" => $txn_count
    ];
}

// Get Detailed Transaction History
// Using your actual table structure with downline_wallet column
$transactions = [];
$txn_q = mysqli_query($conn, "
    SELECT ll.*, 
           u.name as from_user,
           DATE_FORMAT(ll.created_at, '%Y-%m-%d %H:%i') as formatted_date
    FROM level_logs ll 
    LEFT JOIN users u ON ll.downline_wallet = u.wallet
    WHERE ll.wallet = '$wallet'
    ORDER BY ll.created_at DESC
    LIMIT 100
");

while($txn = mysqli_fetch_assoc($txn_q)) {
    $transactions[] = [
        "id" => $txn['id'],
        "level" => $txn['level'],
        "percentage" => $percentages[$txn['level']] . "%",
        "amount" => floatval($txn['amount']),
        "from_user" => $txn['from_user'] ?? 'Unknown',
        "from_wallet" => substr($txn['downline_wallet'] ?? '', 0, 10) . '...',
        "date" => $txn['formatted_date'] ?? date('Y-m-d H:i')
    ];
}

// Get Downline Count at Each Level
function countDownlinesAtLevel($conn, $account_id, $level) {
    $current_level_ids = [$account_id];
    
    for($i = 1; $i <= $level; $i++) {
        if(empty($current_level_ids)) return 0;
        
        $ids_str = "'" . implode("','", array_map(function($id) use ($conn) {
            return mysqli_real_escape_string($conn, $id);
        }, $current_level_ids)) . "'";
        
        $q = mysqli_query($conn, "SELECT account_id FROM users WHERE referral_id IN ($ids_str)");
        
        $next_level_ids = [];
        while($row = mysqli_fetch_assoc($q)) {
            $next_level_ids[] = $row['account_id'];
        }
        $current_level_ids = $next_level_ids;
    }
    
    return count($current_level_ids);
}

// Count downlines at each level (first 5 levels for performance)
$downline_stats = [];
for($lvl = 1; $lvl <= 5; $lvl++) {
    $total_at_level = countDownlinesAtLevel($conn, $account_id, $lvl);
    $downline_stats[] = [
        "level" => $lvl,
        "total_members" => $total_at_level
    ];
}

echo json_encode([
    "status" => "success",
    "user" => [
        "name" => $name,
        "account_id" => $account_id,
        "wallet" => $wallet
    ],
    "total_level_income" => $total_level_income,
    "level_summary" => $level_summary,
    "transactions" => $transactions,
    "downline_stats" => $downline_stats
]);
?>