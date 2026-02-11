<?php
// Simple test to check what's wrong with promote-ad.php
header('Content-Type: text/plain');
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "=== PROMOTE-AD.PHP ERROR TEST ===\n\n";

// Test 1: Check if file exists
$api_file = __DIR__ . '/promote-ad.php';
echo "1. File Location Test:\n";
echo "   Looking for: $api_file\n";
echo "   Exists: " . (file_exists($api_file) ? "YES" : "NO") . "\n\n";

// Test 2: Check file permissions
if (file_exists($api_file)) {
    echo "2. File Permissions:\n";
    echo "   Readable: " . (is_readable($api_file) ? "YES" : "NO") . "\n";
    echo "   Permissions: " . substr(sprintf('%o', fileperms($api_file)), -4) . "\n\n";
}

// Test 3: Try to find config
echo "3. Config File Search:\n";
$config_paths = [
    __DIR__ . '/../config/db.php',
    dirname(__DIR__) . '/config/db.php',
    '/home/redhash/webplay.buzz/backend/config/db.php',
];

foreach ($config_paths as $path) {
    echo "   Checking: $path ... " . (file_exists($path) ? "FOUND" : "Not found") . "\n";
}
echo "\n";

// Test 4: Try to load config
echo "4. Database Connection Test:\n";
$config_loaded = false;
foreach ($config_paths as $path) {
    if (file_exists($path)) {
        try {
            require_once $path;
            $config_loaded = true;
            echo "   ✓ Config loaded from: $path\n";
            if (isset($conn)) {
                echo "   ✓ Database connection object exists\n";
                if (mysqli_ping($conn)) {
                    echo "   ✓ Database connection is alive\n";
                } else {
                    echo "   ✗ Database connection failed\n";
                }
            } else {
                echo "   ✗ \$conn variable not defined in config\n";
            }
            break;
        } catch (Exception $e) {
            echo "   ✗ Error loading config: " . $e->getMessage() . "\n";
        }
    }
}

if (!$config_loaded) {
    echo "   ✗ No config file found\n";
}
echo "\n";

// Test 5: Test JSON input parsing
echo "5. JSON Input Test:\n";
$test_json = '{"wallet":"test123","channel_name":"Test","video_link":"https://test.com","days":1}';
$parsed = json_decode($test_json, true);
if ($parsed) {
    echo "   ✓ JSON parsing works\n";
    echo "   Sample data: " . print_r($parsed, true) . "\n";
} else {
    echo "   ✗ JSON parsing failed\n";
}
echo "\n";

// Test 6: Check if we can read the actual promote-ad.php file
echo "6. File Content Check:\n";
if (file_exists($api_file)) {
    $content = file_get_contents($api_file);
    $lines = explode("\n", $content);
    echo "   File size: " . strlen($content) . " bytes\n";
    echo "   Total lines: " . count($lines) . "\n";
    echo "   First line: " . trim($lines[0]) . "\n";
    
    // Check for syntax errors
    $check = shell_exec("php -l " . escapeshellarg($api_file) . " 2>&1");
    echo "   Syntax check: " . trim($check) . "\n";
} else {
    echo "   ✗ File not found\n";
}
echo "\n";

// Test 7: Check PHP configuration
echo "7. PHP Configuration:\n";
echo "   PHP Version: " . phpversion() . "\n";
echo "   Error Reporting: " . error_reporting() . "\n";
echo "   Display Errors: " . ini_get('display_errors') . "\n";
echo "   Log Errors: " . ini_get('log_errors') . "\n";
echo "   Error Log: " . ini_get('error_log') . "\n";
echo "\n";

// Test 8: Try to actually run the promote-ad.php with test data
echo "8. Simulated Request Test:\n";
if ($config_loaded && isset($conn)) {
    echo "   Testing with sample data...\n";
    
    // Simulate POST data
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_POST = [
        'wallet' => 'test_wallet',
        'channel_name' => 'Test Channel',
        'video_link' => 'https://youtube.com/watch?v=test',
        'days' => 1,
        'ad_type' => 'video',
        'payment_method' => 'balance'
    ];
    
    // Try to check table structure
    $check_table = mysqli_query($conn, "SHOW TABLES LIKE 'ad_promotions'");
    if ($check_table && mysqli_num_rows($check_table) > 0) {
        echo "   ✓ ad_promotions table exists\n";
        
        // Check for required columns
        $columns = mysqli_query($conn, "SHOW COLUMNS FROM ad_promotions");
        $found_columns = [];
        while ($col = mysqli_fetch_assoc($columns)) {
            $found_columns[] = $col['Field'];
        }
        echo "   Columns: " . implode(", ", $found_columns) . "\n";
        
        // Check if required columns exist
        $required = ['days', 'expiry_date', 'views'];
        $missing = array_diff($required, $found_columns);
        if (empty($missing)) {
            echo "   ✓ All required columns exist\n";
        } else {
            echo "   ✗ Missing columns: " . implode(", ", $missing) . "\n";
        }
    } else {
        echo "   ✗ ad_promotions table not found\n";
    }
}

echo "\n=== TEST COMPLETE ===\n";
?>