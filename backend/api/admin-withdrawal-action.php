<?php
// backend/api/admin-withdrawal-action.php
error_reporting(0);
ini_set('display_errors', 0);
header('Content-Type: application/json');

require_once '../config/db.php';

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

$withdrawal_id = isset($input['id']) ? intval($input['id']) : 0;
$action = isset($input['action']) ? $input['action'] : ''; // 'approve' or 'reject'
$tx_hash = isset($input['tx_hash']) ? mysqli_real_escape_string($conn, trim($input['tx_hash'])) : '';
$admin_notes = isset($input['admin_notes']) ? mysqli_real_escape_string($conn, trim($input['admin_notes'])) : '';

if (!$withdrawal_id || !in_array($action, ['approve', 'reject'])) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request']);
    exit;
}

// Get withdrawal details
$query = "SELECT * FROM withdrawals WHERE id = $withdrawal_id AND status = 'PENDING'";
$result = mysqli_query($conn, $query);
$withdrawal = mysqli_fetch_assoc($result);

if (!$withdrawal) {
    echo json_encode(['status' => 'error', 'message' => 'Withdrawal not found or already processed']);
    exit;
}

$user_wallet = $withdrawal['wallet'];
$amount = floatval($withdrawal['amount']);

if ($action === 'approve') {
    // Update status to APPROVED
    $update_query = "
        UPDATE withdrawals 
        SET status = 'APPROVED', 
            tx_hash = '$tx_hash', 
            admin_notes = '$admin_notes', 
            updated_at = NOW() 
        WHERE id = $withdrawal_id
    ";
    
    if (mysqli_query($conn, $update_query)) {
        echo json_encode(['status' => 'success', 'message' => 'Withdrawal approved successfully']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to approve: ' . mysqli_error($conn)]);
    }
    
} else if ($action === 'reject') {
    // Update status to REJECTED
    $update_query = "
        UPDATE withdrawals 
        SET status = 'REJECTED', 
            admin_notes = '$admin_notes', 
            updated_at = NOW() 
        WHERE id = $withdrawal_id
    ";
    
    if (mysqli_query($conn, $update_query)) {
        echo json_encode(['status' => 'success', 'message' => 'Withdrawal rejected']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to reject: ' . mysqli_error($conn)]);
    }
}
?>