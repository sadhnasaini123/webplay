<?php
// backend/api/delete-ad.php
header('Content-Type: application/json');
require_once '../config/db.php';

$data = json_decode(file_get_contents('php://input'), true);
$wallet = $data['wallet'] ?? '';
$ad_id = $data['ad_id'] ?? '';

if(empty($wallet) || empty($ad_id)) {
    echo json_encode(["status" => "error", "message" => "Missing parameters"]);
    exit;
}

// Security: Check if this ad belongs to the requesting wallet
$check = mysqli_query($conn, "SELECT id FROM ad_promotions WHERE id = '$ad_id' AND wallet = '$wallet'");
if(mysqli_num_rows($check) > 0) {
    $delete = mysqli_query($conn, "DELETE FROM ad_promotions WHERE id = '$ad_id'");
    if($delete) {
        echo json_encode(["status" => "success", "message" => "Ad deleted successfully"]);
    } else {
        echo json_encode(["status" => "error", "message" => "Database error"]);
    }
} else {
    echo json_encode(["status" => "error", "message" => "Unauthorized action"]);
}
?>