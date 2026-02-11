<?php
// backend/api/get-withdrawal-history.php
error_reporting(0);
ini_set('display_errors', 0);
header('Content-Type: application/json');

require_once '../config/db.php';

$user_wallet = isset($_GET['wallet']) ? mysqli_real_escape_string($conn, trim($_GET['wallet'])) : '';

if (empty($user_wallet)) {
    echo json_encode(['status' => 'error', 'message' => 'Wallet parameter required']);
    exit;
}

$query = "
    SELECT 
        id,
        dest_address,
        amount,
        admin_fee,
        net_amount,
        status,
        tx_hash,
        admin_notes,
        created_at,
        updated_at
    FROM withdrawals 
    WHERE wallet = '$user_wallet' 
    ORDER BY created_at DESC 
    LIMIT 10
";

$result = mysqli_query($conn, $query);

if ($result) {
    $history = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $history[] = $row;
    }
    
    echo json_encode([
        'status' => 'success',
        'data' => $history
    ]);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Database error']);
}
?>