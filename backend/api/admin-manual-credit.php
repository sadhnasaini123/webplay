<?php
header('Content-Type: application/json');
require_once '../config/db.php';

$data = json_decode(file_get_contents("php://input"));

if(!empty($data->wallet) && !empty($data->amount)) {
    $wallet = mysqli_real_escape_string($conn, $data->wallet);
    $amount = floatval($data->amount);

    // Check if user exists
    $check = mysqli_query($conn, "SELECT id FROM users WHERE wallet = '$wallet'");
    if(mysqli_num_rows($check) > 0) {
        $q = "INSERT INTO manual_credits (wallet, amount, type) VALUES ('$wallet', $amount, 'direct_income')";
        if(mysqli_query($conn, $q)) {
            echo json_encode(["status" => "success", "message" => "Amount Credited"]);
        } else {
            echo json_encode(["status" => "error", "message" => "Database Error"]);
        }
    } else {
        echo json_encode(["status" => "error", "message" => "User Wallet not found"]);
    }
} else {
    echo json_encode(["status" => "error", "message" => "Invalid Input"]);
}
?>