<?php
/**
 * Debug Script for Ad Promotion System
 * Access via: https://yoursite.com/backend/debug-ad-system.php
 */

header('Content-Type: text/html; charset=utf-8');
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Ad Promotion System Debug</h1>";
echo "<style>
    body { font-family: monospace; padding: 20px; background: #1a1a1a; color: #0f0; }
    .success { color: #0f0; }
    .error { color: #f00; }
    .warning { color: #ff0; }
    .info { color: #0ff; }
    h2 { border-bottom: 2px solid #0f0; padding-bottom: 5px; }
    pre { background: #000; padding: 10px; border-left: 3px solid #0f0; }
</style>";

// Test 1: Database Connection
echo "<h2>1. Database Connection Test</h2>";
try {
    require_once '../config/db.php';
    if ($conn) {
        echo "<p class='success'>✓ Database connected successfully</p>";
        echo "<p class='info'>Server: " . mysqli_get_host_info($conn) . "</p>";
    } else {
        echo "<p class='error'>✗ Database connection failed</p>";
        exit();
    }
} catch (Exception $e) {
    echo "<p class='error'>✗ Error: " . $e->getMessage() . "</p>";
    exit();
}

// Test 2: Check ad_promotions table
echo "<h2>2. Check ad_promotions Table</h2>";
$check_table = mysqli_query($conn, "SHOW TABLES LIKE 'ad_promotions'");
if (mysqli_num_rows($check_table) > 0) {
    echo "<p class='success'>✓ ad_promotions table exists</p>";
    
    // Get table structure
    $structure = mysqli_query($conn, "DESCRIBE ad_promotions");
    echo "<pre>";
    echo "Column Structure:\n";
    echo str_pad("Field", 25) . str_pad("Type", 20) . str_pad("Null", 10) . "\n";
    echo str_repeat("-", 55) . "\n";
    while ($col = mysqli_fetch_assoc($structure)) {
        echo str_pad($col['Field'], 25) . str_pad($col['Type'], 20) . str_pad($col['Null'], 10) . "\n";
    }
    echo "</pre>";
    
    // Check required columns
    $required_columns = ['days', 'expiry_date', 'views'];
    foreach ($required_columns as $col) {
        $check_col = mysqli_query($conn, "SHOW COLUMNS FROM ad_promotions LIKE '$col'");
        if (mysqli_num_rows($check_col) > 0) {
            echo "<p class='success'>✓ Column '$col' exists</p>";
        } else {
            echo "<p class='warning'>⚠ Column '$col' is missing - will be auto-created</p>";
        }
    }
} else {
    echo "<p class='error'>✗ ad_promotions table does not exist</p>";
    echo "<p class='warning'>Please create the table first</p>";
}

// Test 3: Check ad_views table
echo "<h2>3. Check ad_views Table</h2>";
$check_views = mysqli_query($conn, "SHOW TABLES LIKE 'ad_views'");
if (mysqli_num_rows($check_views) > 0) {
    echo "<p class='success'>✓ ad_views table exists</p>";
    
    $structure = mysqli_query($conn, "DESCRIBE ad_views");
    echo "<pre>";
    echo "Column Structure:\n";
    echo str_pad("Field", 25) . str_pad("Type", 20) . str_pad("Null", 10) . "\n";
    echo str_repeat("-", 55) . "\n";
    while ($col = mysqli_fetch_assoc($structure)) {
        echo str_pad($col['Field'], 25) . str_pad($col['Type'], 20) . str_pad($col['Null'], 10) . "\n";
    }
    echo "</pre>";
} else {
    echo "<p class='warning'>⚠ ad_views table does not exist - will be auto-created</p>";
}

// Test 4: Check existing data
echo "<h2>4. Existing Ad Promotions</h2>";
$count_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM ad_promotions");
$count = mysqli_fetch_assoc($count_query)['total'];
echo "<p class='info'>Total ads in database: $count</p>";

if ($count > 0) {
    $sample = mysqli_query($conn, "SELECT id, wallet, channel_name, status, COALESCE(days, 1) as days, created_at FROM ad_promotions ORDER BY created_at DESC LIMIT 5");
    echo "<pre>";
    echo "Recent Ads:\n";
    echo str_pad("ID", 8) . str_pad("Wallet", 15) . str_pad("Channel", 25) . str_pad("Status", 12) . str_pad("Days", 8) . "\n";
    echo str_repeat("-", 68) . "\n";
    while ($ad = mysqli_fetch_assoc($sample)) {
        echo str_pad($ad['id'], 8) . 
             str_pad(substr($ad['wallet'], 0, 12) . "...", 15) . 
             str_pad(substr($ad['channel_name'], 0, 23), 25) . 
             str_pad($ad['status'], 12) . 
             str_pad($ad['days'], 8) . "\n";
    }
    echo "</pre>";
}

// Test 5: Test user query
echo "<h2>5. Test User Query</h2>";
$test_wallet = "0x1234567890123456789012345678901234567890"; // Dummy wallet
$user_check = mysqli_query($conn, "SELECT account_id FROM users WHERE wallet = '$test_wallet'");
if ($user_check) {
    echo "<p class='success'>✓ User query works (tested with dummy wallet)</p>";
} else {
    echo "<p class='error'>✗ User query failed: " . mysqli_error($conn) . "</p>";
}

// Test 6: Test insert permissions
echo "<h2>6. Test Insert Permissions</h2>";
$test_insert = mysqli_query($conn, "
    INSERT INTO ad_promotions 
    (wallet, channel_name, video_link, ad_type, amount, days, status, expiry_date, created_at) 
    VALUES 
    ('test_wallet_debug', 'Debug Test', 'https://example.com', 'video', 0.125, 1, 'pending', NOW(), NOW())
");

if ($test_insert) {
    $insert_id = mysqli_insert_id($conn);
    echo "<p class='success'>✓ Insert works (ID: $insert_id)</p>";
    
    // Clean up test data
    mysqli_query($conn, "DELETE FROM ad_promotions WHERE id = $insert_id");
    echo "<p class='info'>Test record cleaned up</p>";
} else {
    echo "<p class='error'>✗ Insert failed: " . mysqli_error($conn) . "</p>";
}

// Test 7: PHP Configuration
echo "<h2>7. PHP Configuration</h2>";
echo "<pre>";
echo "PHP Version: " . phpversion() . "\n";
echo "JSON Support: " . (function_exists('json_encode') ? 'Yes' : 'No') . "\n";
echo "MySQLi Support: " . (extension_loaded('mysqli') ? 'Yes' : 'No') . "\n";
echo "Max Execution Time: " . ini_get('max_execution_time') . "s\n";
echo "Memory Limit: " . ini_get('memory_limit') . "\n";
echo "Post Max Size: " . ini_get('post_max_size') . "\n";
echo "</pre>";

// Test 8: File Paths
echo "<h2>8. File Path Check</h2>";
$backend_path = dirname(__FILE__);
echo "<pre>";
echo "Current directory: $backend_path\n";
echo "API directory exists: " . (is_dir("$backend_path/api") ? 'Yes' : 'No') . "\n";
echo "promote-ad.php exists: " . (file_exists("$backend_path/api/promote-ad.php") ? 'Yes' : 'No') . "\n";
echo "get-promoted-ads.php exists: " . (file_exists("$backend_path/api/get-promoted-ads.php") ? 'Yes' : 'No') . "\n";
echo "</pre>";

// Test 9: Auto-fix Missing Columns
echo "<h2>9. Auto-Fix Missing Columns</h2>";
$fixes_applied = [];

$check_days = mysqli_query($conn, "SHOW COLUMNS FROM ad_promotions LIKE 'days'");
if (mysqli_num_rows($check_days) === 0) {
    if (mysqli_query($conn, "ALTER TABLE ad_promotions ADD COLUMN days INT(11) NOT NULL DEFAULT 1 AFTER amount")) {
        $fixes_applied[] = "Added 'days' column";
        echo "<p class='success'>✓ Added 'days' column</p>";
    } else {
        echo "<p class='error'>✗ Failed to add 'days' column: " . mysqli_error($conn) . "</p>";
    }
}

$check_expiry = mysqli_query($conn, "SHOW COLUMNS FROM ad_promotions LIKE 'expiry_date'");
if (mysqli_num_rows($check_expiry) === 0) {
    if (mysqli_query($conn, "ALTER TABLE ad_promotions ADD COLUMN expiry_date DATETIME NULL AFTER days")) {
        $fixes_applied[] = "Added 'expiry_date' column";
        echo "<p class='success'>✓ Added 'expiry_date' column</p>";
    } else {
        echo "<p class='error'>✗ Failed to add 'expiry_date' column: " . mysqli_error($conn) . "</p>";
    }
}

$check_views = mysqli_query($conn, "SHOW COLUMNS FROM ad_promotions LIKE 'views'");
if (mysqli_num_rows($check_views) === 0) {
    if (mysqli_query($conn, "ALTER TABLE ad_promotions ADD COLUMN views INT(11) NOT NULL DEFAULT 0 AFTER status")) {
        $fixes_applied[] = "Added 'views' column";
        echo "<p class='success'>✓ Added 'views' column</p>";
    } else {
        echo "<p class='error'>✗ Failed to add 'views' column: " . mysqli_error($conn) . "</p>";
    }
}

// Create ad_views table if missing
$check_views_table = mysqli_query($conn, "SHOW TABLES LIKE 'ad_views'");
if (mysqli_num_rows($check_views_table) === 0) {
    $create_views = mysqli_query($conn, "
        CREATE TABLE ad_views (
            id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
            ad_id INT(11) NOT NULL,
            viewer_wallet VARCHAR(255) NOT NULL,
            viewed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY ad_id (ad_id),
            KEY viewer_wallet (viewer_wallet),
            KEY viewed_at (viewed_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    
    if ($create_views) {
        $fixes_applied[] = "Created 'ad_views' table";
        echo "<p class='success'>✓ Created 'ad_views' table</p>";
    } else {
        echo "<p class='error'>✗ Failed to create 'ad_views' table: " . mysqli_error($conn) . "</p>";
    }
}

if (empty($fixes_applied)) {
    echo "<p class='success'>✓ No fixes needed - all columns exist</p>";
}

// Summary
echo "<h2>10. Summary</h2>";
if (empty($fixes_applied)) {
    echo "<p class='success'>✓ System is ready to use!</p>";
} else {
    echo "<p class='warning'>⚠ Applied " . count($fixes_applied) . " fixes:</p>";
    echo "<ul>";
    foreach ($fixes_applied as $fix) {
        echo "<li>$fix</li>";
    }
    echo "</ul>";
    echo "<p class='info'>Please test the promotion system now</p>";
}

echo "<hr>";
echo "<p class='info'>Debug completed at " . date('Y-m-d H:i:s') . "</p>";

mysqli_close($conn);
?>