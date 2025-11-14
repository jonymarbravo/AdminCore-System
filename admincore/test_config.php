<?php
// test_config.php - Test if all functions are working
// Access this file in browser: http://localhost/your_folder/test_config.php

require_once 'config.php';

echo "<h1>AdminCore Configuration Test</h1>";
echo "<hr>";

// Test 1: Environment Detection
echo "<h2>1. Environment Detection</h2>";
echo "IS_DEVELOPMENT: " . (IS_DEVELOPMENT ? "✅ YES (Development Mode)" : "❌ NO (Production Mode)") . "<br>";
echo "Error Display: " . ini_get('display_errors') . "<br>";
echo "<hr>";

// Test 2: Database Connection
echo "<h2>2. Database Connection</h2>";
if ($conn) {
    echo "✅ Database Connected Successfully<br>";
    echo "Host: " . DB_HOST . "<br>";
    echo "Database: " . DB_NAME . "<br>";
} else {
    echo "❌ Database Connection Failed<br>";
}
echo "<hr>";

// Test 3: Session
echo "<h2>3. Session Management</h2>";
echo "Session Status: " . (session_status() === PHP_SESSION_ACTIVE ? "✅ Active" : "❌ Inactive") . "<br>";
echo "Session ID: " . session_id() . "<br>";
echo "<hr>";

// Test 4: CSRF Token Functions
echo "<h2>4. CSRF Token Functions</h2>";
if (function_exists('generate_csrf_token')) {
    $token = generate_csrf_token();
    echo "✅ generate_csrf_token() exists<br>";
    echo "Token Generated: " . substr($token, 0, 20) . "...<br>";

    if (function_exists('verify_csrf_token')) {
        echo "✅ verify_csrf_token() exists<br>";
        $valid = verify_csrf_token($token);
        echo "Token Verification: " . ($valid ? "✅ Valid" : "❌ Invalid") . "<br>";
    } else {
        echo "❌ verify_csrf_token() NOT FOUND<br>";
    }
} else {
    echo "❌ generate_csrf_token() NOT FOUND<br>";
}
echo "<hr>";

// Test 5: Validation Functions
echo "<h2>5. Validation Functions</h2>";

if (function_exists('validate_email')) {
    echo "✅ validate_email() exists<br>";
    echo "Testing 'test@example.com': " . (validate_email('test@example.com') ? "✅ Valid" : "❌ Invalid") . "<br>";
    echo "Testing 'invalid-email': " . (validate_email('invalid-email') ? "✅ Valid" : "❌ Invalid") . "<br>";
} else {
    echo "❌ validate_email() NOT FOUND<br>";
}

if (function_exists('validate_phone')) {
    echo "✅ validate_phone() exists<br>";
    echo "Testing '09123456789': " . (validate_phone('09123456789') ? "✅ Valid" : "❌ Invalid") . "<br>";
    echo "Testing '12345': " . (validate_phone('12345') ? "✅ Valid" : "❌ Invalid") . "<br>";
} else {
    echo "❌ validate_phone() NOT FOUND<br>";
}

if (function_exists('sanitize_input')) {
    echo "✅ sanitize_input() exists<br>";
    $test = sanitize_input("<script>alert('XSS')</script>");
    echo "Sanitized output: " . $test . "<br>";
} else {
    echo "❌ sanitize_input() NOT FOUND<br>";
}
echo "<hr>";

// Test 6: Rate Limiting
echo "<h2>6. Rate Limiting Function</h2>";
if (function_exists('check_rate_limit')) {
    echo "✅ check_rate_limit() exists<br>";
    $allowed = check_rate_limit('test_action', 5, 900);
    echo "Rate limit check: " . ($allowed ? "✅ Allowed" : "❌ Blocked") . "<br>";
} else {
    echo "❌ check_rate_limit() NOT FOUND<br>";
}
echo "<hr>";

// Test 7: Activity Logging
echo "<h2>7. Activity Logging Function</h2>";
if (function_exists('log_activity')) {
    echo "✅ log_activity() exists<br>";

    // Check if activity_logs table exists
    $result = $conn->query("SHOW TABLES LIKE 'activity_logs'");
    if ($result && $result->num_rows > 0) {
        echo "✅ activity_logs table exists<br>";
        // Test logging
        log_activity(1, 'test_action', 'Testing activity logging');
        echo "✅ Test log entry created<br>";
    } else {
        echo "⚠️ activity_logs table doesn't exist (will be created on first use)<br>";
    }
} else {
    echo "❌ log_activity() NOT FOUND<br>";
}
echo "<hr>";

// Test 8: Helper Functions
echo "<h2>8. Helper Functions</h2>";
if (function_exists('is_logged_in')) {
    echo "✅ is_logged_in() exists<br>";
    echo "Currently logged in: " . (is_logged_in() ? "✅ Yes" : "❌ No") . "<br>";
} else {
    echo "❌ is_logged_in() NOT FOUND<br>";
}

if (function_exists('require_login')) {
    echo "✅ require_login() exists<br>";
} else {
    echo "❌ require_login() NOT FOUND<br>";
}
echo "<hr>";

// Test 9: Database Tables
echo "<h2>9. Database Tables Check</h2>";
$tables = ['users', 'people', 'password_resets', 'activity_logs'];
foreach ($tables as $table) {
    $result = $conn->query("SHOW TABLES LIKE '$table'");
    if ($result && $result->num_rows > 0) {
        echo "✅ Table '$table' exists<br>";
    } else {
        echo "❌ Table '$table' NOT FOUND<br>";
    }
}
echo "<hr>";

// Test 10: Security Headers
echo "<h2>10. Security Headers</h2>";
$headers = headers_list();
if (!empty($headers)) {
    echo "Headers sent:<br>";
    foreach ($headers as $header) {
        if (stripos($header, 'X-') !== false) {
            echo "✅ " . htmlspecialchars($header) . "<br>";
        }
    }
} else {
    echo "⚠️ No custom headers detected (normal for first load)<br>";
}
echo "<hr>";

echo "<h2>Summary</h2>";
echo "<p style='color: green; font-weight: bold;'>If you see ✅ for most items above, your configuration is working correctly!</p>";
echo "<p style='color: red;'>If you see ❌ errors, check your config.php file.</p>";
echo "<p><strong>Note:</strong> Delete this test file (test_config.php) before deploying to production!</p>";
?>

<!DOCTYPE html>
<html>

<head>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 1000px;
            margin: 20px auto;
            padding: 20px;
            background: #f5f5f5;
        }

        h1 {
            color: #2563eb;
        }

        h2 {
            color: #1e40af;
            margin-top: 20px;
        }

        hr {
            margin: 20px 0;
            border: 1px solid #ddd;
        }
    </style>
</head>

<body>
</body>

</html>