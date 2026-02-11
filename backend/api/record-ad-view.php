<?php
// backend/api/record-ad-view.php
// Record when a user views a promoted ad
error_reporting(0);
ini_set('display_errors', 0);
header('Content-Type: application/json');
require_once '../config/db.php';

$data = json_decode(file_get_contents('php://input'), true);
$viewer_wallet = $data['viewer_wallet'] ?? '';
$ad_id = intval($data['ad_id'] ?? 0);

if(empty($viewer_wallet) || $ad_id <= 0) {
    echo json_encode(["status" => "error", "message" => "Invalid data"]);
    exit;
}

// Check if already viewed today
$today = date('Y-m-d');
$check = mysqli_query($conn, "
    SELECT id FROM ad_views 
    WHERE viewer_wallet = '$viewer_wallet' AND ad_id = $ad_id AND DATE(viewed_at) = '$today'
");

if(mysqli_num_rows($check) > 0) {
    echo json_encode(["status" => "already_viewed"]);
    exit;
}

// Record the view
$insert = mysqli_query($conn, "
    INSERT INTO ad_views (ad_id, viewer_wallet, viewed_at)
    VALUES ($ad_id, '$viewer_wallet', NOW())
");

if($insert) {
    // Update view count in ad_promotions
    mysqli_query($conn, "UPDATE ad_promotions SET views = views + 1 WHERE id = $ad_id");
    
    echo json_encode(["status" => "success", "message" => "View recorded"]);
} else {
    echo json_encode(["status" => "error", "message" => "Failed to record view"]);
}
?>