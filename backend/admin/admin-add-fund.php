<?php
// backend/admin/admin-add-fund.php

// Errors chupao taaki JSON kharab na ho
error_reporting(0);
ini_set('display_errors', 0);

header('Content-Type: application/json');

// 1. DATABASE CONNECTION
$servername = "localhost";
$username   = "redhash_webplay";
$password   = "h6B,knTD*m9mC=jt";
$dbname     = "redhash_webplay"; 

try {
    mysqli_report(MYSQLI_REPORT_OFF);
    $conn = new mysqli($servername, $username, $password, $dbname);
    
    if ($conn->connect_error) {
        throw new Exception("Database Connection Failed: " . $conn->connect_error);
    }
} catch (Exception $e) {
    echo json_encode(["status" => "error", "message" => "DB Error: " . $e->getMessage()]);
    exit;
}

// 2. MAIN LOGIC
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    $wallet = $_POST['wallet'] ?? '';
    $amount = $_POST['amount'] ?? '';

    if (empty($wallet) || empty($amount)) {
        echo json_encode(["status" => "error", "message" => "Wallet and Amount required"]);
        exit;
    }

    $amount = floatval($amount);

    try {
        // Step A: Check User
        $checkQuery = "SELECT id, balance FROM users WHERE wallet = '$wallet'";
        $checkResult = $conn->query($checkQuery);
        
        if ($checkResult && $checkResult->num_rows > 0) {
            
            // 🔥 LOGIC CHANGE: Status ko 'manual' rakha hai taaki upline ko income na mile
            // Aapka get-user.php sirf 'success' status par 5/3/2% calculate karta hai
            $txHash = "Admin_Manual_" . time() . "_" . rand(1000,9999);
            $sqlDeposit = "INSERT INTO deposits (wallet, amount, status, tx_hash) VALUES ('$wallet', '$amount', 'manual', '$txHash')";

            if ($conn->query($sqlDeposit) === TRUE) {
                
                // Step C: Update USERS Balance (User ko paisa mil jayega)
                $sqlUpdate = "UPDATE users SET balance = balance + $amount WHERE wallet = '$wallet'";
                $conn->query($sqlUpdate);

                // --- NEW LOGIC: CALCULATE & GIVE LEOCXX COINS ---
                $coin_reward = 0;
                if ($amount >= 20 && $amount <= 1000) {
                    $coin_reward = $amount * 0.50; 
                } elseif ($amount > 1000) {
                    $coin_reward = $amount * 1.00;
                }

                if ($coin_reward > 0) {
                    $checkInc = $conn->query("SELECT id FROM incomes WHERE wallet = '$wallet'");
                    if ($checkInc->num_rows > 0) {
                        $conn->query("UPDATE incomes SET leocxx_coin = leocxx_coin + $coin_reward WHERE wallet = '$wallet'");
                    } else {
                        $total_coin = 10 + $coin_reward;
                        $conn->query("INSERT INTO incomes (wallet, leocxx_coin) VALUES ('$wallet', '$total_coin')");
                    }
                }

                echo json_encode([
                    "status" => "success", 
                    "message" => "Manual Fund Added ($$amount)! Uplines bypassed. +$coin_reward Coins Credited."
                ]);

            } else {
                throw new Exception("Deposit Insert Failed: " . $conn->error);
            }

        } else {
            echo json_encode(["status" => "error", "message" => "User Not Found!"]);
        }
    } catch (Exception $e) {
        echo json_encode(["status" => "error", "message" => "SQL ERROR: " . $e->getMessage()]);
    }

} else {
    echo json_encode(["status" => "error", "message" => "Invalid Request Method"]);
}
?>