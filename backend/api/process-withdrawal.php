<?php
// backend/api/process-withdrawal.php
error_reporting(0);
ini_set('display_errors', 0);
header('Content-Type: application/json');

require_once '../config/db.php';

// Get POST data
$user_wallet = isset($_POST['user_wallet']) ? mysqli_real_escape_string($conn, trim($_POST['user_wallet'])) : '';
$dest_wallet = isset($_POST['wallet']) ? mysqli_real_escape_string($conn, trim($_POST['wallet'])) : '';
$amount = isset($_POST['amount']) ? floatval($_POST['amount']) : 0;
$admin_fee = isset($_POST['admin_fee']) ? floatval($_POST['admin_fee']) : 0;

// Validation
if (empty($user_wallet) || empty($dest_wallet)) {
    echo json_encode(['status' => 'error', 'message' => 'Wallet address is required']);
    exit;
}

if ($amount < 5) {
    echo json_encode(['status' => 'error', 'message' => 'Minimum withdrawal is $5']);
    exit;
}

if ($amount % 5 !== 0) {
    echo json_encode(['status' => 'error', 'message' => 'Amount must be multiple of $5']);
    exit;
}

// Monday check (Uncomment for production)
// $dayOfWeek = date('N');
// if ($dayOfWeek != 1) {
//     echo json_encode(['status' => 'error', 'message' => 'Withdrawals only allowed on Monday']);
//     exit;
// }

// Calculate balance using get-user.php logic
$roiQ = mysqli_query($conn, "SELECT COALESCE(SUM(roi_amount), 0) as total FROM roi_logs WHERE wallet = '$user_wallet'");
$roi_income = floatval(mysqli_fetch_assoc($roiQ)['total']);

$lvlQ = mysqli_query($conn, "SELECT COALESCE(SUM(amount), 0) as total FROM level_logs WHERE wallet = '$user_wallet'");
$level_income = floatval(mysqli_fetch_assoc($lvlQ)['total']);

// Direct income from manual credits table
$manual_direct_q = mysqli_query($conn, "SELECT COALESCE(SUM(amount), 0) as total FROM manual_credits WHERE wallet = '$user_wallet' AND type = 'direct_income'");
$direct_income = floatval(mysqli_fetch_assoc($manual_direct_q)['total']);

$royaltyQ = mysqli_query($conn, "SELECT COALESCE(SUM(amount), 0) as total FROM royalty_logs WHERE wallet = '$user_wallet'");
$royalty_income = floatval(mysqli_fetch_assoc($royaltyQ)['total']);

$total_income = $roi_income + $level_income + $direct_income + $royalty_income;

$withQ = mysqli_query($conn, "SELECT COALESCE(SUM(amount), 0) as total FROM withdrawals WHERE wallet = '$user_wallet' AND status != 'REJECTED'");
$total_withdrawn = floatval(mysqli_fetch_assoc($withQ)['total']);

$withQa = mysqli_query($conn, "SELECT COALESCE(SUM(amount), 0) as total FROM ad_promotions WHERE wallet = '$user_wallet' AND status = 'active'");
$total_withdrawna = floatval(mysqli_fetch_assoc($withQa)['total']);

$current_balance = $total_income - $total_withdrawn - $total_withdrawna;
if($current_balance < 0) $current_balance = 0;

// Check sufficient balance
if ($amount > $current_balance) {
    echo json_encode(['status' => 'error', 'message' => 'Insufficient balance']);
    exit;
}

// Check minimum deposit requirement ($10)
$deposit_check = mysqli_query($conn, "SELECT COALESCE(SUM(amount), 0) as total_deposit FROM deposits WHERE wallet = '$user_wallet' AND (status = 'success' OR status = 'manual')");
$total_deposit = floatval(mysqli_fetch_assoc($deposit_check)['total_deposit']);

if ($total_deposit < 10) {
    echo json_encode(['status' => 'error', 'message' => 'Minimum deposit of $10 required before withdrawal']);
    exit;
}

// Insert withdrawal request
$net_amount = $amount - $admin_fee;

$insert_query = "
    INSERT INTO withdrawals 
    (wallet, dest_address, amount, admin_fee, net_amount, status, created_at) 
    VALUES ('$user_wallet', '$dest_wallet', $amount, $admin_fee, $net_amount, 'PENDING', NOW())
";

if (mysqli_query($conn, $insert_query)) {
    echo json_encode([
        'status' => 'success', 
        'message' => 'Withdrawal request submitted. Pending admin approval.'
    ]);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Failed to submit request: ' . mysqli_error($conn)]);
}
?>