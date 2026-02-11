<?php
/**
 * Check User API - Verifies if wallet is already registered
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once '../config/db.php';

$wallet = $_GET['wallet'] ?? $_POST['wallet'] ?? '';

if (empty($wallet)) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Wallet address required'
    ]);
    exit;
}

try {
    // Check if user exists
    $stmt = $pdo->prepare("SELECT id, name, email, status FROM users WHERE LOWER(wallet) = LOWER(?)");
    $stmt->execute([$wallet]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        echo json_encode([
            'status' => 'success',
            'exists' => true,
            'user' => [
                'name' => $user['name'],
                'status' => $user['status']
            ],
            'message' => 'User found'
        ]);
    } else {
        echo json_encode([
            'status' => 'success',
            'exists' => false,
            'message' => 'User not registered'
        ]);
    }

} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}
?>