<?php
// backend/api/get-direct-team.php
error_reporting(0);
ini_set('display_errors', 0);
header('Content-Type: application/json');
require_once '../config/db.php';

$wallet = $_GET['wallet'] ?? '';
if(empty($wallet)) { echo json_encode([]); exit; }

// 1. Current user ka ID lo
$uQ = mysqli_query($conn, "SELECT account_id FROM users WHERE wallet = '$wallet'");
$user = mysqli_fetch_assoc($uQ);
if(!$user) { echo json_encode([]); exit; }

$my_id = $user['account_id'];
$full_team = [];

// 2. Recursive function poori downline nikalne ke liye
function getDownline($conn, $parent_ids, $level, &$full_team) {
    if (empty($parent_ids) || $level > 21) return; // Max 21 Levels

    $ids_str = "'" . implode("','", $parent_ids) . "'";
    
    // Fetch children with their investment data
    $sql = "
        SELECT 
            u.name, u.wallet, u.created_at, u.account_id,
            COALESCE(SUM(CASE WHEN d.status = 'success' THEN d.amount ELSE 0 END), 0) as success_invested,
            COALESCE(SUM(CASE WHEN d.status = 'manual' THEN d.amount ELSE 0 END), 0) as manual_invested
        FROM users u
        LEFT JOIN deposits d ON u.wallet = d.wallet
        WHERE u.referral_id IN ($ids_str)
        GROUP BY u.wallet
        ORDER BY u.created_at DESC
    ";

    $result = mysqli_query($conn, $sql);
    $next_gen_ids = [];

    while($row = mysqli_fetch_assoc($result)) {
        $success_amt = floatval($row['success_invested']);
        $manual_amt = floatval($row['manual_invested']);
        $total_invested = $success_amt + $manual_amt;

        $full_team[] = [
            "name" => $row['name'],
            "wallet" => $row['wallet'],
            "level" => $level, // Track current level
            "status" => ($total_invested > 0) ? "Active" : "Inactive",
            "created_at" => date("d M Y", strtotime($row['created_at'])),
            "total_invested" => $total_invested,
            // LOGIC: Sirf Direct (Level 1) par 5% Direct Income dikhegi
            "income_earned" => ($level === 1 && $success_amt > 0) ? "$" . number_format($success_amt * 0.05, 3) : "—" 
        ];
        
        $next_gen_ids[] = $row['account_id'];
    }

    // Call for next level
    getDownline($conn, $next_gen_ids, $level + 1, $full_team);
}

// Start fetching from Level 1
getDownline($conn, [$my_id], 1, $full_team);

echo json_encode($full_team);
?>