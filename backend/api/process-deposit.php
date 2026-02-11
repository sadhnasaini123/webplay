<?php
/**
 * Process Deposit API
 * Handles USDT deposit verification and database updates
 */

include '../config/db.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["status" => "error", "message" => "Invalid request method"]);
    exit;
}

// Get input data
$wallet = isset($_POST['wallet']) ? trim($_POST['wallet']) : '';
$amount = isset($_POST['amount']) ? floatval($_POST['amount']) : 0;
$txHash = isset($_POST['tx_hash']) ? trim($_POST['tx_hash']) : '';

// Validation
if (empty($wallet) || !preg_match('/^0x[a-fA-F0-9]{40}$/', $wallet)) {
    echo json_encode(["status" => "error", "message" => "Invalid wallet address"]);
    exit;
}

if ($amount < 1) {
    echo json_encode(["status" => "error", "message" => "Minimum deposit is $1 USDT"]);
    exit;
}

if (empty($txHash) || !preg_match('/^0x[a-fA-F0-9]{64}$/', $txHash)) {
    echo json_encode(["status" => "error", "message" => "Invalid transaction hash"]);
    exit;
}

// Normalize wallet to lowercase
$wallet = strtolower($wallet);

try {
    // 1. Check for Duplicate Transaction
    $checkStmt = $conn->prepare("SELECT id FROM deposits WHERE tx_hash = ?");
    $checkStmt->bind_param("s", $txHash);
    $checkStmt->execute();
    $result = $checkStmt->get_result();
    
    if ($result->num_rows > 0) {
        echo json_encode(["status" => "error", "message" => "Transaction already processed"]);
        exit;
    }
    $checkStmt->close();

    // 2. Insert into Deposits Table
    $stmt = $conn->prepare("INSERT INTO deposits (wallet, amount, tx_hash, status, created_at) VALUES (?, ?, ?, 'success', NOW())");
    $stmt->bind_param("sds", $wallet, $amount, $txHash);
    
    if ($stmt->execute()) {
        $depositId = $conn->insert_id;
        $stmt->close();
        
        // 3. Update or Create User
        $uCheck = $conn->prepare("SELECT id, balance FROM users WHERE LOWER(wallet) = ?");
        $uCheck->bind_param("s", $wallet);
        $uCheck->execute();
        $uRes = $uCheck->get_result();
        
        if ($uRes->num_rows > 0) {
            // User exists - Update balance
            $user = $uRes->fetch_assoc();
            $updateUser = $conn->prepare("UPDATE users SET balance = balance + ?, total_investment = COALESCE(total_investment, 0) + ?, last_deposit = NOW() WHERE id = ?");
            $updateUser->bind_param("ddi", $amount, $amount, $user['id']);
            $updateUser->execute();
            $updateUser->close();
        } else {
            // New user - Create account
            $insertUser = $conn->prepare("INSERT INTO users (wallet, balance, total_investment, status, created_at) VALUES (?, ?, ?, 'active', NOW())");
            $insertUser->bind_param("sdd", $wallet, $amount, $amount);
            $insertUser->execute();
            $insertUser->close();
        }
        $uCheck->close();
        
        echo json_encode([
            "status" => "success", 
            "message" => "Deposit Verified",
            "deposit_id" => $depositId,
            "amount" => $amount
        ]);
        
    } else {
        echo json_encode(["status" => "error", "message" => "Database Error: " . $conn->error]);
    }
    
} catch (Exception $e) {
    error_log("Deposit Error: " . $e->getMessage());
    echo json_encode(["status" => "error", "message" => "Server error occurred"]);
}

$conn->close();
?>