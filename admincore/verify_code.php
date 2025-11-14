<!--verify_code.php-->

<?php
require_once 'config.php';

// Set timezone to match your location
date_default_timezone_set('Asia/Manila'); // Philippines timezone

if (!isset($_SESSION['reset_email'])) {
    header('Location: forgot_password.php');
    exit;
}

$error = '';
$email = $_SESSION['reset_email'];

// Check if there's an active reset request
$stmt = $conn->prepare("SELECT * FROM password_resets WHERE email = ? AND verified = 0 ORDER BY created_at DESC LIMIT 1");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();
$reset_request = $result->fetch_assoc();
$stmt->close();

// Calculate cooldown time
$can_request_new = true;
$cooldown_remaining = 0;
if ($reset_request) {
    $last_request_time = strtotime($reset_request['created_at']);
    $current_time = time();
    $time_diff = $current_time - $last_request_time;

    // 5 minutes cooldown = 300 seconds
    if ($time_diff < 300) {
        $can_request_new = false;
        $cooldown_remaining = 300 - $time_diff;
    }
}

if (!$reset_request) {
    $error = 'No active reset request found. Please request a new code.';
}

// Check if code is already expired
$is_expired = false;
if ($reset_request) {
    $current_time = new DateTime('now');
    $expiry_time = new DateTime($reset_request['expiry']);

    if ($current_time > $expiry_time) {
        $is_expired = true;
        $error = 'Your verification code has expired. Please request a new one.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = trim($_POST['code']);

    if (empty($code)) {
        $error = 'Please enter the verification code.';
    } else {
        // Verify code with current server time
        $current_time = date('Y-m-d H:i:s');
        $stmt = $conn->prepare("SELECT * FROM password_resets WHERE email = ? AND code = ? AND verified = 0 AND expiry > ?");
        $stmt->bind_param("sss", $email, $code, $current_time);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $reset = $result->fetch_assoc();

            // Mark as verified
            $stmt = $conn->prepare("UPDATE password_resets SET verified = 1 WHERE id = ?");
            $stmt->bind_param("i", $reset['id']);
            $stmt->execute();

            // Store reset ID in session
            $_SESSION['reset_id'] = $reset['id'];
            header('Location: reset_password.php');
            exit;
        } else {
            // Check if code expired
            $stmt = $conn->prepare("SELECT * FROM password_resets WHERE email = ? AND code = ? AND verified = 0");
            $stmt->bind_param("ss", $email, $code);
            $stmt->execute();
            $expired_result = $stmt->get_result();

            if ($expired_result->num_rows === 1) {
                $error = 'Verification code has expired. Please request a new one.';
            } else {
                $error = 'Invalid verification code. Please try again.';
            }
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Code - AdminCore</title>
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

        .code-input {
            font-size: 1.5rem;
            text-align: center;
            letter-spacing: 0.5rem;
            font-weight: bold;
        }

        .countdown-timer {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 1rem;
            border-radius: 10px;
            text-align: center;
            margin: 1rem 0;
        }

        .countdown-timer .time {
            font-size: 2rem;
            font-weight: bold;
            font-family: 'Courier New', monospace;
        }

        .expired {
            background: linear-gradient(135deg, #dc2626, #991b1b);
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

            .code-input {
                font-size: 1.2rem;
                letter-spacing: 0.3rem;
            }

            .countdown-timer .time {
                font-size: 1.5rem;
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
                        <i class="bi bi-shield-lock fs-1"></i>
                        <h1>Verify Code</h1>
                        <p>Enter the 6-digit code sent to your email</p>
                    </div>
                    <div class="p-4">
                        <?php if ($error): ?>
                            <div class="alert alert-danger alert-dismissible fade show">
                                <i class="bi bi-exclamation-triangle"></i> <?php echo $error; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <?php if ($reset_request && !$is_expired): ?>
                            <div class="countdown-timer" id="countdownBox">
                                <div class="mb-2">
                                    <i class="bi bi-clock-history"></i> Time Remaining
                                </div>
                                <div class="time" id="countdown">15:00</div>
                                <small>Code expires after this time</small>
                            </div>

                            <div class="alert alert-info">
                                <i class="bi bi-envelope"></i> Code sent to: <strong style="font-size: 10px;"><?php echo htmlspecialchars($email); ?></strong>
                            </div>

                            <form method="POST" action="" id="verifyForm">
                                <div class="mb-3">
                                    <label class="form-label">Verification Code</label>
                                    <input type="text" class="form-control code-input" name="code" required maxlength="6" pattern="[0-9]{6}" placeholder="000000" autofocus>
                                    <small class="form-text text-muted">Enter the 6-digit code from your email</small>
                                </div>
                                <button type="submit" class="btn btn-primary w-100 py-2 mb-3" id="verifyBtn">
                                    <i class="bi bi-check-circle"></i> Verify Code
                                </button>
                            </form>

                            <div class="text-center">
                                <p class="mb-2">Didn't receive the code?</p>
                                <a href="forgot_password.php" class="btn btn-outline-primary btn-sm">
                                    <i class="bi bi-arrow-repeat"></i> Request New Code
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-warning">
                                <i class="bi bi-exclamation-triangle"></i> <?php echo $is_expired ? 'Your verification code has expired.' : 'No active reset request found.'; ?>
                            </div>
                            <a href="forgot_password.php" class="btn btn-primary w-100">
                                <i class="bi bi-arrow-repeat"></i> Request New Verification Code
                            </a>
                        <?php endif; ?>

                        <div class="text-center mt-3">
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
    <script>
        <?php if ($reset_request && !$is_expired): ?>
            // Get expiry time from PHP (server time)
            const expiryTime = new Date("<?php echo $reset_request['expiry']; ?>").getTime();

            // Get current server time from PHP
            const serverTime = new Date("<?php echo date('Y-m-d H:i:s'); ?>").getTime();

            // Calculate client time offset
            const clientTime = new Date().getTime();
            const timeOffset = serverTime - clientTime;

            const countdownElement = document.getElementById('countdown');
            const countdownBox = document.getElementById('countdownBox');
            const verifyForm = document.getElementById('verifyForm');
            const verifyBtn = document.getElementById('verifyBtn');

            function updateCountdown() {
                // Adjust current time with server offset
                const now = new Date().getTime() + timeOffset;
                const distance = expiryTime - now;

                if (distance < 0) {
                    countdownElement.textContent = "EXPIRED";
                    countdownBox.classList.add('expired');
                    verifyBtn.disabled = true;
                    verifyBtn.innerHTML = '<i class="bi bi-x-circle"></i> Code Expired';

                    // Show expired message
                    const expiredAlert = document.createElement('div');
                    expiredAlert.className = 'alert alert-danger mt-3';
                    expiredAlert.innerHTML = '<i class="bi bi-exclamation-triangle"></i> Your verification code has expired. Please request a new one.';
                    verifyForm.insertAdjacentElement('afterend', expiredAlert);

                    clearInterval(countdownInterval);
                    return;
                }

                const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                const seconds = Math.floor((distance % (1000 * 60)) / 1000);

                countdownElement.textContent =
                    (minutes < 10 ? '0' : '') + minutes + ':' +
                    (seconds < 10 ? '0' : '') + seconds;

                // Warning at 3 minutes
                if (distance < 3 * 60 * 1000) {
                    countdownBox.style.background = 'linear-gradient(135deg, #dc2626, #991b1b)';
                }
            }

            // Update countdown every second
            updateCountdown();
            const countdownInterval = setInterval(updateCountdown, 1000);

            // Auto-format code input
            const codeInput = document.querySelector('input[name="code"]');
            codeInput.addEventListener('input', function(e) {
                this.value = this.value.replace(/[^0-9]/g, '');
            });
        <?php endif; ?>
    </script>
</body>

</html>