<?php
header('Content-Type: application/json');
require_once '../config/db.php';
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

$type = $_GET['type'] ?? 'users';
$data = [];

try {
   if ($type == 'users') {
    $res = mysqli_query(
        $conn,
        "SELECT 
            name,
            email,
            mobile,
            wallet,
            CASE 
                WHEN balance > 0 THEN 'active'
                ELSE 'inactive'
            END AS status,
            balance
        FROM users
        ORDER BY id DESC"
    );

    if (!$res) throw new Exception(mysqli_error($conn));
    $data = mysqli_fetch_all($res, MYSQLI_ASSOC);
}
 
    elseif ($type == 'deposits') {
        // JOIN with users table to get the name
        $query = "
            SELECT 
                d.wallet,
                d.amount,
                d.status,
                d.tx_hash,
                d.created_at,
                u.name,
                u.email
            FROM deposits d 
            LEFT JOIN users u ON d.wallet = u.wallet 
            ORDER BY d.id DESC
        ";
        
        $res = mysqli_query($conn, $query);
        
        if (!$res) {
            throw new Exception("Deposits Query Error: " . mysqli_error($conn));
        }
        
        $data = mysqli_fetch_all($res, MYSQLI_ASSOC);
    } 
   elseif($type === 'withdrawals') {
    $query = "
        SELECT 
            w.id,
            w.wallet,
            w.dest_address,
            w.amount,
            w.admin_fee,
            w.net_amount,
            w.status,
            w.tx_hash,
            w.admin_notes,
            w.created_at,
            w.updated_at,
            u.name
        FROM withdrawals w
        LEFT JOIN users u ON w.wallet = u.wallet
        ORDER BY 
            CASE 
                WHEN w.status = 'PENDING' THEN 1
                WHEN w.status = 'APPROVED' THEN 2
                ELSE 3
            END,
            w.created_at DESC
    ";
    
    $result = mysqli_query($conn, $query);
    $data = [];
    
    while($row = mysqli_fetch_assoc($result)) {
        $data[] = $row;
    }
    
    echo json_encode($data);
    exit;
}
    elseif ($type == 'incomes') {
        // JOIN with users table to get the name
        $query = "
            SELECT 
                i.wallet,
                i.leocxx_coin,
                i.level_income,
                
                i.updated_at,
                u.name,
                u.email
            FROM incomes i 
            LEFT JOIN users u ON i.wallet = u.wallet 
            ORDER BY i.id DESC
        ";
        
        $res = mysqli_query($conn, $query);
        
        if (!$res) {
            throw new Exception("Incomes Query Error: " . mysqli_error($conn));
        }
        
        $data = mysqli_fetch_all($res, MYSQLI_ASSOC);
    }
    
    echo json_encode($data);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["error" => $e->getMessage()]);
}
?>