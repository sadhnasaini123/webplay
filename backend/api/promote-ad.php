<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit();
}

// Database configuration
$db_host = 'localhost';
$db_user = 'redhash_webplay';
$db_pass = 'h6B,knTD*m9mC=jt';
$db_name = 'redhash_webplay';

try {
    $conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
    
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    
    $conn->set_charset("utf8mb4");
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        
        $wallet = $conn->real_escape_string($input['wallet'] ?? '');
        $channel_name = $conn->real_escape_string($input['channel_name'] ?? '');
        $video_link = $conn->real_escape_string($input['video_link'] ?? '');
        $ad_type = $conn->real_escape_string($input['ad_type'] ?? 'video');
        $days = (int)($input['days'] ?? 1);
        $cost = (float)($input['cost'] ?? 0.125);
        $payment_method = $conn->real_escape_string($input['payment_method'] ?? 'balance');
        $txn_hash = $conn->real_escape_string($input['txn_hash'] ?? '');
        
        if (!$wallet || !$channel_name || !$video_link) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Missing required fields']);
            exit();
        }
        
        // Check user balance if payment method is balance
        if ($payment_method === 'balance') {
            $userQuery = $conn->query("SELECT balance FROM users WHERE wallet = '$wallet' LIMIT 1");
            
            if (!$userQuery || $userQuery->num_rows === 0) {
                http_response_code(404);
                echo json_encode(['status' => 'error', 'message' => 'User not found']);
                exit();
            }
            
            $user = $userQuery->fetch_assoc();
            $balance = (float)$user['balance'];
            
            if ($balance < $cost) {
                http_response_code(402);
                echo json_encode(['status' => 'insufficient_balance', 'message' => 'Insufficient balance']);
                exit();
            }
            
            // Deduct balance
            $newBalance = $balance - $cost;
            $conn->query("UPDATE users SET balance = $newBalance WHERE wallet = '$wallet'");
            
            $status = 'active';
        } else {
            // Crypto payment - pending until verified
            $status = 'pending';
        }
        
        // Calculate expiry date
        $created_at = date('Y-m-d H:i:s');
        $expires_at = date('Y-m-d H:i:s', strtotime("+$days days"));
        
        // Insert ad promotion
        $insertQuery = $conn->query("
            INSERT INTO ad_promotions 
            (wallet, channel_name, video_link, ad_type, days, amount, payment_method, txn_id, status, created_at, expires_at, views) 
            VALUES 
            ('$wallet', '$channel_name', '$video_link', '$ad_type', $days, $cost, '$payment_method', '$txn_hash', '$status', '$created_at', '$expires_at', 0)
        ");
        
        if (!$insertQuery) {
            http_response_code(500);
            echo json_encode(['status' => 'error', 'message' => 'Failed to create promotion']);
            exit();
        }
        
        $adId = $conn->insert_id;
        
        if ($payment_method === 'crypto') {
            echo json_encode([
                'status' => 'pending_payment',
                'message' => 'Payment submitted! Your ad will be activated after verification.',
                'ad_id' => $adId
            ]);
        } else {
            echo json_encode([
                'status' => 'success',
                'message' => "Ad promoted successfully for $days day(s)!",
                'ad_id' => $adId,
                'expires_at' => $expires_at
            ]);
        }
        
    } else {
        http_response_code(405);
        echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    }
    
    $conn->close();
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>