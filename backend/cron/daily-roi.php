<?php
// backend/cron/daily-roi.php

// Note: Yeh file CRON JOB se chalegi (Automatic Daily)
include '../config/db.php';

// ======================================================
// 1. ROI SLAB CONFIGURATION (Excel Sheet Logic)
// Index = Active Direct Count, Value = Total ROI %
// ======================================================
$roi_slabs = [
    0 => 0.50,  // Base
    1 => 0.75,  // +0.25
    2 => 1.00,  // +0.25
    3 => 1.50,  // +0.50
    4 => 1.75,  // +0.25
    5 => 2.25,  // +0.50
    6 => 2.50,  // +0.25
    7 => 3.00,  // +0.50
    8 => 3.25,
    9 => 3.75,
    10 => 4.00,
    // ... Aage ka aap Excel se dekh kar array badha sakte hain
    // Agar direct count list se zyada ho, to max value lenge
];
$max_roi_limit = 10.00; // Maximum 10% tak ja sakta hai

echo "ROI Process Started...<br>";

// ======================================================
// 2. Fetch All Users with Investment
// ======================================================

// Sirf un users ko lo jinhone invest kiya hai
$sql = "SELECT DISTINCT wallet, account_id FROM users";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    while ($user = $result->fetch_assoc()) {
        
        $wallet = $user['wallet'];
        $my_referral_code = $user['account_id'];

        // A. User ki Khud ki Total Investment nikalo
        $invQ = $conn->query("SELECT SUM(amount) as total FROM deposits WHERE wallet = '$wallet' AND status = 'success'");
        $invData = $invQ->fetch_assoc();
        $my_investment = $invData['total'] ?? 0;

        // Agar Investment $20 se kam hai, to ROI nahi milegi
        if ($my_investment < 20) {
            continue; 
        }

        // B. Count Active Direct Referrals
        // Active Direct wo hai jisne kam se kam $20 invest kiya ho
        $directQ = $conn->query("
            SELECT COUNT(u.id) as active_count 
            FROM users u 
            JOIN deposits d ON u.wallet = d.wallet 
            WHERE u.referral_id = '$my_referral_code' 
            AND d.status = 'success'
            GROUP BY u.wallet 
            HAVING SUM(d.amount) >= 20
        ");
        
        // Count nikalo (Query active users return karegi, rows count karo)
        $active_directs = $directQ->num_rows;

        // C. Determine ROI Percentage based on Slab
        $roi_rate = 0.50; // Default
        
        if (array_key_exists($active_directs, $roi_slabs)) {
            $roi_rate = $roi_slabs[$active_directs];
        } else {
            // Agar list se zyada direct hain (e.g., 20 direct), to last highest slab ya formula lagayein
            // Filhal hum array ki last value ya max limit use karenge
            if($active_directs > 26) $roi_rate = 10.00;
            else $roi_rate = end($roi_slabs); // Array ka last element
        }

        // Update User Table with Current Rate (Dashboard ke liye)
        $conn->query("UPDATE users SET current_roi_rate = '$roi_rate' WHERE wallet = '$wallet'");

        // D. Calculate ROI Amount
        $roi_amount = ($my_investment * $roi_rate) / 100;

        // E. Credit Income & Log History
        if ($roi_amount > 0) {
            
            // 1. Update Incomes Table (ROI Balance)
            $checkInc = $conn->query("SELECT id FROM incomes WHERE wallet = '$wallet'");
            if ($checkInc->num_rows > 0) {
                $conn->query("UPDATE incomes SET roi_income = roi_income + $roi_amount WHERE wallet = '$wallet'");
            } else {
                $conn->query("INSERT INTO incomes (wallet, roi_income) VALUES ('$wallet', '$roi_amount')");
            }

            // 2. Insert into ROI Logs (Record)
            $today = date('Y-m-d');
            $logSql = "INSERT INTO roi_logs (wallet, invested_amount, active_directs, roi_rate, roi_amount, date) 
                       VALUES ('$wallet', '$my_investment', '$active_directs', '$roi_rate', '$roi_amount', '$today')";
            $conn->query($logSql);
            
            echo "Paid $$roi_amount to $wallet (Rate: $roi_rate%, Directs: $active_directs)<br>";
        }
    }
}

echo "ROI Process Completed Successfully!";
?>