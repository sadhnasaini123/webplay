<?php
// File: backend/admin/get-wallet-stats.php

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

echo json_encode([
    'status' => 'success',
    'hot_wallet' => [
        'usdt' => 1250.00,  // Fake balance for now
        'bnb' => 0.05       // Fake gas for now
    ]
]);
?>