<?php
// config.php - FIXED VERSION WITH ALL SECURITY IMPROVEMENTS

// Define environment FIRST before anything else
if (!defined('IS_DEVELOPMENT')) {
    if ($_SERVER['SERVER_NAME'] === 'localhost' || $_SERVER['SERVER_ADDR'] === '127.0.0.1') {
        define('IS_DEVELOPMENT', true);
    } else {
        define('IS_DEVELOPMENT', false);
    }
}

// Error reporting (DISABLE IN PRODUCTION)
if (IS_DEVELOPMENT) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Database configuration
if (IS_DEVELOPMENT) {
    // XAMPP Local Configuration
    define('DB_HOST', 'localhost');
    define('DB_USER', 'root');
    define('DB_PASS', '');
    define('DB_NAME', 'admincore_db');
} else {
    // InfinityFree Configuration (UPDATE THESE WHEN DEPLOYING)
    define('DB_HOST', 'your_infinityfree_host');
    define('DB_USER', 'your_infinityfree_username');
    define('DB_PASS', 'your_infinityfree_password');
    define('DB_NAME', 'your_infinityfree_database');
}

// Create connection with error handling
try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

    // Check connection
    if ($conn->connect_error) {
        if (IS_DEVELOPMENT) {
            die("Connection failed: " . $conn->connect_error);
        } else {
            die("Database connection error. Please contact administrator.");
        }
    }

    // Set charset to UTF-8
    $conn->set_charset("utf8mb4");
} catch (Exception $e) {
    if (IS_DEVELOPMENT) {
        die("Database error: " . $e->getMessage());
    } else {
        die("System error. Please try again later.");
    }
}

// Start session with secure settings
if (session_status() === PHP_SESSION_NONE) {
    // Secure session configuration
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_secure', !IS_DEVELOPMENT); // Only use HTTPS in production
    ini_set('session.cookie_samesite', 'Strict');

    session_start();

    // Regenerate session ID periodically to prevent session fixation
    if (!isset($_SESSION['created'])) {
        $_SESSION['created'] = time();
    } else if (time() - $_SESSION['created'] > 1800) {
        // Regenerate after 30 minutes
        session_regenerate_id(true);
        $_SESSION['created'] = time();
    }
}

// CSRF Token Generation and Validation Functions
function generate_csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token($token)
{
    if (!isset($_SESSION['csrf_token']) || !isset($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

// Input Sanitization Helper Functions
function sanitize_input($data)
{
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

function validate_email($email)
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function validate_phone($phone)
{
    // Philippine phone number format: 09XXXXXXXXX or +639XXXXXXXXX
    $pattern = '/^(\+639|09)\d{9}$/';
    return preg_match($pattern, $phone);
}

// Security Headers
header("X-Frame-Options: DENY");
header("X-XSS-Protection: 1; mode=block");
header("X-Content-Type-Options: nosniff");
header("Referrer-Policy: strict-origin-when-cross-origin");

// Activity Logging Function (Optional but recommended)
function log_activity($user_id, $action, $description = null)
{
    global $conn;

    $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';

    $stmt = $conn->prepare("INSERT INTO activity_logs (user_id, action, description, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)");

    if ($stmt) {
        $stmt->bind_param("issss", $user_id, $action, $description, $ip_address, $user_agent);
        $stmt->execute();
        $stmt->close();
    }
}

// Rate Limiting Function
function check_rate_limit($identifier, $max_attempts = 5, $time_window = 900)
{
    // $time_window = 900 seconds (15 minutes)

    if (!isset($_SESSION['rate_limit'])) {
        $_SESSION['rate_limit'] = [];
    }

    $current_time = time();
    $key = md5($identifier);

    // Clean old entries
    if (isset($_SESSION['rate_limit'][$key])) {
        $_SESSION['rate_limit'][$key] = array_filter(
            $_SESSION['rate_limit'][$key],
            function ($timestamp) use ($current_time, $time_window) {
                return ($current_time - $timestamp) < $time_window;
            }
        );
    } else {
        $_SESSION['rate_limit'][$key] = [];
    }

    // Check if limit exceeded
    if (count($_SESSION['rate_limit'][$key]) >= $max_attempts) {
        return false;
    }

    // Add current attempt
    $_SESSION['rate_limit'][$key][] = $current_time;
    return true;
}

// Password strength validation
function validate_password_strength($password)
{
    $errors = [];

    if (strlen($password) < 8) {
        $errors[] = "Password must be at least 8 characters long";
    }
    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = "Password must contain at least one uppercase letter";
    }
    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = "Password must contain at least one lowercase letter";
    }
    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = "Password must contain at least one number";
    }

    return $errors;
}

// Check if user is logged in
function is_logged_in()
{
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Require login for protected pages
function require_login()
{
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

// NEW FUNCTION: Unlock account after successful password reset
function unlock_account($user_id)
{
    global $conn;

    $stmt = $conn->prepare("UPDATE users SET failed_login_attempts = 0, last_failed_login = NULL, account_locked_until = NULL WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $result = $stmt->execute();
    $stmt->close();

    return $result;
}

// NEW FUNCTION: Check if account is locked
function is_account_locked($user_id)
{
    global $conn;

    $stmt = $conn->prepare("SELECT account_locked_until FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();

    if ($user && $user['account_locked_until']) {
        return strtotime($user['account_locked_until']) > time();
    }

    return false;
}
