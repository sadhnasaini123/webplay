<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');

$db_host = 'localhost';
$db_user = 'redhash_webplay';
$db_pass = 'h6B,knTD*m9mC=jt';
$db_name = 'redhash_webplay';

try {
    $conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
    
    // Read Input JSON
    $input = json_decode(file_get_contents('php://input'), true);
    $id = intval($input['id'] ?? 0);
    $action = $input['action'] ?? '';

    if (!$id || !$action) {
        throw new Exception("Invalid parameters");
    }

    if ($action === 'delete') {
        $stmt = $conn->prepare("DELETE FROM ad_promotions WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            echo json_encode(['status' => 'success', 'message' => 'Deleted successfully']);
        } else {
            throw new Exception("Delete failed");
        }
    } 
    else {
        // Status Update Logic
        $statusMap = [
            'approve' => 'active',
            'reject'  => 'rejected',
            'expire'  => 'expired'
        ];

        if (!isset($statusMap[$action])) {
            throw new Exception("Unknown action");
        }

        $newStatus = $statusMap[$action];
        $stmt = $conn->prepare("UPDATE ad_promotions SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $newStatus, $id);
        
        if ($stmt->execute()) {
            echo json_encode(['status' => 'success', 'message' => "Marked as $newStatus"]);
        } else {
            throw new Exception("Update failed");
        }
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>