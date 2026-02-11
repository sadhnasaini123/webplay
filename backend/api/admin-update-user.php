<?php
// File: backend/api/admin-update-user.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');

// Database Connection
$db_host = 'localhost';
$db_user = 'redhash_webplay';
$db_pass = 'h6B,knTD*m9mC=jt';
$db_name = 'redhash_webplay';

try {
    $conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
    
    // Get JSON Input from Admin Panel
    $input = json_decode(file_get_contents('php://input'), true);

    if (!isset($input['old_wallet'])) {
        throw new Exception("Wallet address missing");
    }

    $old_wallet = $conn->real_escape_string($input['old_wallet']);
    $new_wallet = $conn->real_escape_string($input['new_wallet']);
    $name = $conn->real_escape_string($input['name']);
    $email = $conn->real_escape_string($input['email']);
    $mobile = $conn->real_escape_string($input['mobile']);
    
    // 🚀 HANDLE CUSTOM ROI (Fixed Amount)
    // Agar field khali hai, toh hum '0' save karenge taaki system default use kare.
    $custom_roi = isset($input['custom_roi']) && $input['custom_roi'] !== '' ? floatval($input['custom_roi']) : 0;

    // Update Query
    $sql = "UPDATE users SET 
            wallet='$new_wallet', 
            name='$name', 
            email='$email', 
            mobile='$mobile',
            custom_roi='$custom_roi' 
            WHERE wallet='$old_wallet'";

    if ($conn->query($sql)) {
        echo json_encode(['status' => 'success', 'message' => 'User details & ROI updated successfully']);
    } else {
        throw new Exception($conn->error);
    }
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>