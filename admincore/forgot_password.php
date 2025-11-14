<!-- forgot_password.php -->

<?php
require_once 'config.php';
require_once 'PHPMailer/src/PHPMailer.php';
require_once 'PHPMailer/src/SMTP.php';
require_once 'PHPMailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);

    if (empty($email)) {
        $error = 'Please enter your email address.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format.';
    } else {
        // Check if email exists
        $stmt = $conn->prepare("SELECT id, fullname FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();

            // Set timezone (adjust to your timezone)
            date_default_timezone_set('Asia/Manila'); // Philippines timezone

            // Check if user requested code within last 5 minutes (cooldown period)
            $stmt = $conn->prepare("SELECT created_at FROM password_resets WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
            $stmt->bind_param("i", $user['id']);
            $stmt->execute();
            $last_request = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($last_request) {
                $last_request_time = strtotime($last_request['created_at']);
                $current_time = time();
                $time_diff = $current_time - $last_request_time;

                // 5 minutes cooldown = 300 seconds
                if ($time_diff < 300) {
                    $wait_time = 300 - $time_diff;
                    $minutes = floor($wait_time / 60);
                    $seconds = $wait_time % 60;
                    $error = "Please wait {$minutes} minute(s) and {$seconds} second(s) before requesting a new code.";
                    // Don't process further, show error
                    goto skip_email_send;
                }
            }

            // Generate 6-digit verification code
            $verification_code = sprintf("%06d", mt_rand(1, 999999));
            $expiry_time = date('Y-m-d H:i:s', strtotime('+10 minutes')); // Changed to 10 minutes

            // Create table if doesn't exist
            $conn->query("CREATE TABLE IF NOT EXISTS password_resets (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                email VARCHAR(100) NOT NULL,
                code VARCHAR(6) NOT NULL,
                expiry DATETIME NOT NULL,
                verified TINYINT(1) DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            )");

            // Delete old reset requests for this user
            $stmt = $conn->prepare("DELETE FROM password_resets WHERE user_id = ?");
            $stmt->bind_param("i", $user['id']);
            $stmt->execute();

            // Insert new reset request
            $stmt = $conn->prepare("INSERT INTO password_resets (user_id, email, code, expiry) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("isss", $user['id'], $email, $verification_code, $expiry_time);

            if ($stmt->execute()) {
                // Send email with PHPMailer
                $mail = new PHPMailer(true);

                try {
                    // Load email configuration
                    require_once 'email_config.php';

                    // Server settings
                    $mail->isSMTP();
                    $mail->Host = MAIL_HOST;
                    $mail->SMTPAuth = true;
                    $mail->Username = MAIL_USERNAME;
                    $mail->Password = MAIL_PASSWORD;
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                    $mail->Port = MAIL_PORT;

                    // Disable SSL verification (for local testing - remove in production)
                    $mail->SMTPOptions = array(
                        'ssl' => array(
                            'verify_peer' => false,
                            'verify_peer_name' => false,
                            'allow_self_signed' => true
                        )
                    );

                    // Enable verbose debug output (comment out in production)
                    // $mail->SMTPDebug = 2;
                    // $mail->Debugoutput = 'html';

                    // Recipients
                    $mail->setFrom(MAIL_FROM_EMAIL, MAIL_FROM_NAME);
                    $mail->addAddress($email, $user['fullname']);
                    $mail->addReplyTo(MAIL_FROM_EMAIL, 'No Reply');

                    // Content
                    $mail->isHTML(true);
                    $mail->Subject = 'Password Reset Verification Code - AdminCore';
                    $mail->Body = "
                        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
                            <div style='background: linear-gradient(135deg, #2563eb, #1e40af); color: white; padding: 20px; text-align: center;'>
                                <h1 style='margin: 0;'>AdminCore</h1>
                                <p style='margin: 5px 0 0 0;'>Password Reset Request</p>
                            </div>
                            <div style='padding: 30px; background: #f8f9fa;'>
                                <h2>Hello, " . htmlspecialchars($user['fullname']) . "!</h2>
                                <p>You requested to reset your password. Use the verification code below:</p>
                                <div style='background: white; padding: 20px; text-align: center; margin: 20px 0; border-radius: 10px; border: 2px solid #2563eb;'>
                                    <h1 style='color: #2563eb; font-size: 36px; letter-spacing: 5px; margin: 0;'>{$verification_code}</h1>
                                </div>
                                <p><strong>This code will expire in 10 minutes.</strong></p>
                                <p><em>Note: You can request a new code after 5 minutes if needed.</em></p>
                                <p>If you didn't request this, please ignore this email and your password will remain unchanged.</p>
                            </div>
                            <div style='background: #333; color: white; padding: 15px; text-align: center; font-size: 12px;'>
                                <p style='margin: 0;'>© " . date('Y') . " AdminCore. All rights reserved.</p>
                                <p style='margin: 5px 0 0 0;'>This is an automated message, please do not reply.</p>
                            </div>
                        </div>
                    ";

                    $mail->AltBody = "Your AdminCore password reset code is: {$verification_code}. This code expires in 10 minutes.";

                    $mail->send();

                    // Store email in session for verification page
                    $_SESSION['reset_email'] = $email;
                    header('Location: verify_code.php');
                    exit;
                } catch (Exception $e) {
                    // Log error for debugging
                    error_log("Email Error: " . $mail->ErrorInfo);
                    $error = "Unable to send verification code. Error: " . $mail->ErrorInfo . ". Please try again later.";
                }
            } else {
                $error = 'Failed to process request. Please try again.';
            }
        } else {
            // Security: Don't reveal if email exists or not
            // But still show success to prevent email enumeration
            $_SESSION['reset_email'] = $email;
            header('Location: verify_code.php');
            exit;
        }

        skip_email_send: // Label for cooldown skip
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - AdminCore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-color: #2563eb;
            --secondary-color: #1e40af;
        }

        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding: 1rem;
        }

        .auth-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            overflow: hidden;
            width: 100%;
        }

        .logo-section {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 2rem 1.5rem;
            text-align: center;
        }

        .logo-section h1 {
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }

        .btn-primary {
            background: var(--primary-color);
            border: none;
        }

        .btn-primary:hover {
            background: var(--secondary-color);
        }

        @media (max-width: 576px) {
            .logo-section {
                padding: 1.5rem 1rem;
            }

            .logo-section h1 {
                font-size: 1.5rem;
            }

            .auth-card .p-4 {
                padding: 1.5rem !important;
            }
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-12 col-sm-10 col-md-8 col-lg-6 col-xl-5">
                <div class="auth-card">
                    <div class="logo-section">
                        <i class="bi bi-key fs-1"></i>
                        <h1>Forgot Password</h1>
                        <p>We'll send you a verification code</p>
                    </div>
                    <div class="p-4">
                        <?php if ($error): ?>
                            <div class="alert alert-danger alert-dismissible fade show">
                                <i class="bi bi-exclamation-triangle"></i> <?php echo $error; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <div class="alert alert-info">
                            <i class="bi bi-info-circle"></i> Enter your email address and we'll send you a verification code to reset your password.
                            <hr>
                            <small><strong>Note:</strong> Code expires in 10 minutes. You can request a new code after 5 minutes.</small>
                        </div>

                        <form method="POST" action="">
                            <div class="mb-3">
                                <label class="form-label">Email Address</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                    <input type="email" class="form-control" name="email" required autofocus placeholder="Enter your email">
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary w-100 py-2 mb-3">
                                <i class="bi bi-send"></i> Send Verification Code
                            </button>
                        </form>

                        <div class="text-center">
                            <a href="login.php" class="text-decoration-none">
                                <i class="bi bi-arrow-left"></i> Back to Login
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>