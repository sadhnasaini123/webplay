<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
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

    // =================================================================
    // SECTION 1: DASHBOARD KE LIYE RANDOM AD (New Code Added Here)
    // =================================================================
    // Agar URL me '?mode=random' hai, toh ye chalega
    if (isset($_GET['mode']) && $_GET['mode'] === 'random') {
        
        $viewer_wallet = $conn->real_escape_string($_GET['wallet'] ?? 'guest');
        
        // Random Active Ad uthao (User filter ke bina)
        $query = "SELECT id, channel_name, video_link, ad_type, views, status, expires_at 
                  FROM ad_promotions 
                  WHERE status = 'active' 
                  AND expires_at > NOW() 
                  ORDER BY RAND() 
                  LIMIT 1";

        $result = $conn->query($query);

        if ($result && $result->num_rows > 0) {
            $ad = $result->fetch_assoc();
            
            // View badhao
            $conn->query("UPDATE ad_promotions SET views = views + 1 WHERE id = " . $ad['id']);
            
            // Track karo kisne dekha
            if($viewer_wallet !== 'guest') {
                $conn->query("INSERT INTO ad_views (ad_id, viewer_wallet, viewed_at) VALUES (" . $ad['id'] . ", '$viewer_wallet', NOW())");
            }

            echo json_encode([
                'status' => 'success',
                'promoted_ad' => $ad
            ]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'No active ads found']);
        }
        $conn->close();
        exit(); 
    }

    // =================================================================
    // SECTION 2: TUMHARA PURANA CODE (My Promotions List)
    // =================================================================
    // Ye code tab chalega jab normal request aayegi (bina mode=random ke)
    
    $wallet = $conn->real_escape_string($_GET['wallet'] ?? '');
    
    if (!$wallet) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Wallet address required']);
        exit();
    }
    
    // Get user's promotions
    $query = "
        SELECT 
            id,
            channel_name,
            ad_type,
            views,
            status,
            created_at,
            expires_at,
            DATEDIFF(expires_at, NOW()) as days_remaining
        FROM ad_promotions
        WHERE wallet = '$wallet'
        ORDER BY created_at DESC
    ";
    
    $result = $conn->query($query);
    
    if (!$result) {
        throw new Exception("Query error: " . $conn->error);
    }
    
    $promotions = [];
    $totalViews = 0;
    
    while ($row = $result->fetch_assoc()) {
        $daysRemaining = max(0, (int)$row['days_remaining']);
        
        // Update status based on expiration
        if ($daysRemaining <= 0 && $row['status'] === 'active') {
            $conn->query("UPDATE ad_promotions SET status = 'expired' WHERE id = {$row['id']}");
            $row['status'] = 'expired';
        }
        
        $row['days_remaining'] = $daysRemaining;
        $promotions[] = [
            'id' => (int)$row['id'],
            'channel_name' => $row['channel_name'],
            'ad_type' => $row['ad_type'],
            'views' => (int)$row['views'],
            'status' => $row['status'],
            'created_at' => date('M d, Y', strtotime($row['created_at'])),
            'days_remaining' => $daysRemaining
        ];
        
        $totalViews += (int)$row['views'];
    }
    
    echo json_encode([
        'status' => 'success',
        'total_views' => $totalViews,
        'my_promotions' => $promotions
    ]);
    
    $conn->close();
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>