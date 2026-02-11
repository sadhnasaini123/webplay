<?php
// File: backend/api/process-ad.php
error_reporting(0);
header('Content-Type: application/json');

// Database Connection Include
require_once '../config/db.php'; 

$data = json_decode(file_get_contents("php://input"));
$wallet = $data->wallet ?? '';
$today = date('Y-m-d');

if(empty($wallet)) { echo json_encode(["status" => "error", "message" => "Auth failed"]); exit; }

// 1. User Info & Custom ROI Fetch Karein
$user_q = mysqli_query($conn, "SELECT account_id, referral_id, custom_roi FROM users WHERE wallet = '$wallet'");
$user = mysqli_fetch_assoc($user_q);

if(!$user) { echo json_encode(["status" => "error", "message" => "User not found"]); exit; }

$user_ref_id = $user['referral_id'];

// Total Investment Calculate Karein
$inv_q = mysqli_query($conn, "SELECT COALESCE(SUM(amount), 0) as total FROM deposits WHERE wallet = '$wallet' AND (status = 'success' OR status = 'manual')");
$inv = floatval(mysqli_fetch_assoc($inv_q)['total']);

if($inv < 50) { echo json_encode(["status" => "error", "message" => "Minimum $50 investment required"]); exit; }

// =========================================================
// 🚀 ROI CALCULATION LOGIC (FIXED AMOUNT)
// =========================================================
if (isset($user['custom_roi']) && $user['custom_roi'] > 0) {
    // Agar Admin ne amount set kiya hai (Jaise 5), toh seedha $5 milega
    $roi_to_credit = floatval($user['custom_roi']);
} else {
    // Agar Admin ne kuch set nahi kiya, toh default $0.25 milega
    $roi_to_credit = 0.25; 
}
// =========================================================

// 2. Daily Limit Check
$max_ads = ($inv >= 500) ? 5 : (($inv >= 100) ? 2 : 1);
$track_q = mysqli_query($conn, "SELECT ads_watched FROM daily_ad_tracks WHERE wallet = '$wallet' AND last_watch_date = '$today'");
$watched = ($row = mysqli_fetch_assoc($track_q)) ? intval($row['ads_watched']) : 0;

if($watched >= $max_ads) { echo json_encode(["status" => "error", "message" => "Daily Quota Reached"]); exit; }

mysqli_begin_transaction($conn);
try {
    // 3. Credit ROI to User
    mysqli_query($conn, "INSERT INTO roi_logs (wallet, investment_amount, roi_amount) VALUES ('$wallet', $inv, $roi_to_credit)");
    
    // Update Daily Track
    mysqli_query($conn, "INSERT INTO daily_ad_tracks (wallet, ads_watched, last_watch_date) VALUES ('$wallet', 1, '$today') ON DUPLICATE KEY UPDATE ads_watched = ads_watched + 1");

    // 4. Distribute Level Income (Based on NEW Fixed Amount)
    // Upline ko ab User ki 'Fix ROI' ka % milega
    $percentages = [
        1 => 0.20, 2 => 0.05, 3 => 0.03, 4 => 0.01, 5 => 0.01,
        6 => 0.01, 7 => 0.01, 8 => 0.01, 9 => 0.01, 10 => 0.01,
        11 => 0.02, 12 => 0.02, 13 => 0.02, 14 => 0.02, 15 => 0.02,
        16 => 0.01, 17 => 0.01, 18 => 0.01, 19 => 0.01, 20 => 0.01, 21 => 0.01
    ];

    $current_upline_id = $user_ref_id;

    for($level = 1; $level <= 21; $level++) {
        if(empty($current_upline_id) || $current_upline_id == "0") break;

        // Fetch Upline Stats
        $up_q = mysqli_query($conn, "
            SELECT u.wallet, u.referral_id, COALESCE(SUM(d.amount), 0) as up_inv 
            FROM users u 
            LEFT JOIN deposits d ON u.wallet = d.wallet AND (d.status = 'success' OR d.status = 'manual')
            WHERE u.account_id = '$current_upline_id'
            GROUP BY u.wallet
        ");
        $upline = mysqli_fetch_assoc($up_q);

        if($upline) {
            $upline_wallet = $upline['wallet'];
            $upline_inv = floatval($upline['up_inv']);
            
            // Check Level Eligibility
            $is_open = false;
            if($level <= 5 && $upline_inv >= 50) $is_open = true;
            elseif($level <= 10 && $upline_inv >= 100) $is_open = true;
            elseif($level <= 21 && $upline_inv >= 500) $is_open = true;

            if($is_open) {
                // Calculate Commission
                $level_income = $roi_to_credit * $percentages[$level];
                
                mysqli_query($conn, "INSERT INTO level_logs (wallet, downline_wallet, level, amount) VALUES ('$upline_wallet', '$wallet', $level, $level_income)");
            }
            $current_upline_id = $upline['referral_id'];
        } else {
            break;
        }
    }

    mysqli_commit($conn);
    echo json_encode(["status" => "success", "message" => "Reward Synced Successfully"]);
    
} catch (Exception $e) {
    mysqli_rollback($conn);
    echo json_encode(["status" => "error", "message" => "Transaction Failed"]);
}
?>