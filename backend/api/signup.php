<?php
// backend/api/signup.php

ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['wallet_address'])) {

    $wallet   = mysqli_real_escape_string($conn, $_POST['wallet_address']);
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $phone    = mysqli_real_escape_string($conn, $_POST['phone']);
    $email    = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password']; // Note: Live project me password Hash karna chahiye
    $referral = mysqli_real_escape_string($conn, $_POST['referral_id']);

    // Account ID generate
   $account_id = generateUniqueAccountId($conn);

    // Wallet duplicate check
    $check = mysqli_query($conn, "SELECT id FROM users WHERE wallet = '$wallet' LIMIT 1");
    if (mysqli_num_rows($check) > 0) {
        echo "Error: Wallet already registered!";
        exit;
    }

    // Insert user into USERS table
    $sql = "INSERT INTO users 
        (account_id, name, email, mobile, wallet, password, referral_id, balance, created_at) 
        VALUES 
        ('$account_id', '$username', '$email', '$phone', '$wallet', '$password', '$referral', 0.00, NOW())";

    if (mysqli_query($conn, $sql)) {
        
        // --- NEW LOGIC: GIVE 10 FREE COINS ---
        // Check karein incomes table me entry hai ya nahi
        $checkIncome = mysqli_query($conn, "SELECT id FROM incomes WHERE wallet = '$wallet'");
        
        if(mysqli_num_rows($checkIncome) == 0) {
            // Nayi entry with 10 Coins
            $sqlIncome = "INSERT INTO incomes (wallet, leocxx_coin) VALUES ('$wallet', 10.00)";
            mysqli_query($conn, $sqlIncome);
        }

        echo "Success";
    } else {
        echo "DB Error: " . mysqli_error($conn);
    }
}

function generateAccountId() {
    $chars = '0123456789';
    return substr(str_shuffle($chars), 0, 6);
}

// Account ID function
function generateUniqueAccountId($conn) {
    do {
        $id = generateAccountId();
        $check = mysqli_query($conn, "SELECT id FROM users WHERE account_id='$id'");
    } while (mysqli_num_rows($check) > 0);

    return $id;
}
?>