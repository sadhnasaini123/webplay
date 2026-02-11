<?php
// 1. Error Reporting ON
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// Database Settings
$db_host = 'localhost';
$db_user = 'redhash_webplay';
$db_pass = 'h6B,knTD*m9mC=jt';
$db_name = 'redhash_webplay';

try {
    $conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

    if ($conn->connect_error) {
        throw new Exception("Database Connection Failed: " . $conn->connect_error);
    }
    $conn->set_charset("utf8mb4");

    // 2. FIXED QUERY - Added COLLATE clause to resolve mixing error
    // We force both wallet columns to compare using 'utf8mb4_general_ci'
    $sql = "SELECT 
                p.id, 
                p.wallet, 
                p.channel_name, 
                p.video_link, 
                p.ad_type, 
                p.amount, 
                p.views, 
                p.status, 
                p.created_at,
                u.name as user_name
            FROM ad_promotions p 
            LEFT JOIN users u ON p.wallet COLLATE utf8mb4_general_ci = u.wallet COLLATE utf8mb4_general_ci
            ORDER BY p.created_at DESC";
            
    $result = $conn->query($sql);

    // 3. Error Checking
    if (!$result) {
        throw new Exception("SQL Query Failed: " . $conn->error);
    }

    $promotions = [];
    $stats = [
        'total_promotions' => 0,
        'active_promotions' => 0,
        'pending_promotions' => 0,
        'total_revenue' => 0.00
    ];

    while ($row = $result->fetch_assoc()) {
        // Safe Formatting
        $row['amount'] = floatval($row['amount']);
        $row['views'] = intval($row['views']);
        
        // Handle User Name
        if (empty($row['user_name'])) {
            $row['user_name'] = "Unknown User";
        }

        $promotions[] = $row;

        // Stats Calculation
        $stats['total_promotions']++;
        $stats['total_revenue'] += $row['amount'];

        if (strtolower($row['status']) === 'active') {
            $stats['active_promotions']++;
        } elseif (strtolower($row['status']) === 'pending') {
            $stats['pending_promotions']++;
        }
    }

    echo json_encode([
        'status' => 'success',
        'data' => $promotions,
        'stats' => $stats
    ]);

} catch (Exception $e) {
    http_response_code(200); // Return 200 so frontend can read the error msg
    echo json_encode([
        'status' => 'error', 
        'message' => $e->getMessage(),
        'data' => [],
        'stats' => [
            'total_promotions' => 0,
            'active_promotions' => 0,
            'pending_promotions' => 0,
            'total_revenue' => 0
        ]
    ]);
}

if (isset($conn)) $conn->close();
?>