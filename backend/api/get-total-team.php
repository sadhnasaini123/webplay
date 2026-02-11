<?php
/**
 * LEOXCC - Get Total Team API
 * Returns all downline members across all levels (up to 21 levels)
 */

error_reporting(0);
ini_set('display_errors', 0);
header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");

require_once '../config/db.php';

$wallet = $_GET['wallet'] ?? '';
if (empty($wallet)) {
    echo json_encode(["status" => "error", "message" => "Wallet required"]);
    exit;
}

// Get user's account_id
$userQuery = mysqli_query($conn, "SELECT account_id FROM users WHERE wallet = '$wallet'");
$userData = mysqli_fetch_assoc($userQuery);
if (!$userData) {
    echo json_encode(["status" => "error", "message" => "User not found"]);
    exit;
}

$myAccountId = $userData['account_id'];

// Recursive function to get all downline members
function getAllDownline($conn, $parentIds, $level, $maxLevel = 21) {
    if ($level > $maxLevel || empty($parentIds)) {
        return [];
    }
    
    $allMembers = [];
    $parentIdStr = "'" . implode("','", $parentIds) . "'";
    
    $query = mysqli_query($conn, "
        SELECT 
            u.account_id,
            u.name,
            u.wallet,
            u.referral_id as sponsor_id,
            u.created_at,
            COALESCE((SELECT SUM(amount) FROM deposits WHERE wallet = u.wallet AND status = 'success'), 0) as investment,
            CASE WHEN EXISTS(SELECT 1 FROM deposits d WHERE d.wallet = u.wallet AND d.status = 'success' AND d.amount >= 20) 
                THEN 'active' ELSE 'inactive' END as status,
            (SELECT name FROM users WHERE account_id = u.referral_id LIMIT 1) as sponsor_name
        FROM users u
        WHERE u.referral_id IN ($parentIdStr)
        ORDER BY u.created_at DESC
    ");
    
    $currentLevelIds = [];
    
    while ($row = mysqli_fetch_assoc($query)) {
        $row['level'] = $level;
        $row['joined_date'] = date('d M Y', strtotime($row['created_at']));
        $allMembers[] = $row;
        $currentLevelIds[] = $row['account_id'];
    }
    
    // Recursively get next level
    if (!empty($currentLevelIds)) {
        $nextLevelMembers = getAllDownline($conn, $currentLevelIds, $level + 1, $maxLevel);
        $allMembers = array_merge($allMembers, $nextLevelMembers);
    }
    
    return $allMembers;
}

// Get all team members
$allTeam = getAllDownline($conn, [$myAccountId], 1, 21);

// Calculate statistics
$totalMembers = count($allTeam);
$activeMembers = 0;
$teamBusiness = 0;
$levelSummary = [];

foreach ($allTeam as $member) {
    if ($member['status'] === 'active') {
        $activeMembers++;
    }
    $teamBusiness += floatval($member['investment']);
    
    // Count members per level
    $lvl = $member['level'];
    if (!isset($levelSummary[$lvl])) {
        $levelSummary[$lvl] = 0;
    }
    $levelSummary[$lvl]++;
}

// Get total level income
$levelIncomeQuery = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT COALESCE(SUM(amount), 0) as total FROM level_logs WHERE wallet = '$wallet'
"));
$totalLevelIncome = floatval($levelIncomeQuery['total']);

// Response
echo json_encode([
    "status" => "success",
    "summary" => [
        "total_members" => $totalMembers,
        "active_members" => $activeMembers,
        "inactive_members" => $totalMembers - $activeMembers,
        "team_business" => $teamBusiness,
        "total_level_income" => $totalLevelIncome
    ],
    "level_summary" => $levelSummary,
    "team" => $allTeam
]);
?>