<?php
require_once 'config.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF Protection
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $error = 'Invalid request. Please try again.';
    } else {
        $email = trim($_POST['email']);
        $password = $_POST['password'];

        if (empty($email) || empty($password)) {
            $error = 'Please enter both email and password.';
        } elseif (!validate_email($email)) {
            $error = 'Invalid email format.';
        } else {
            // Rate limiting
            if (!check_rate_limit('login_' . $email, 5, 900)) {
                $error = 'Too many login attempts. Please try again in 15 minutes.';
            } else {
                $stmt = $conn->prepare("SELECT id, fullname, email, password, org_name, account_locked_until FROM users WHERE email = ?");
                $stmt->bind_param("s", $email);
                $stmt->execute();
                $result = $stmt->get_result();

                if ($result->num_rows === 1) {
                    $user = $result->fetch_assoc();

                    // Check if account is locked
                    if ($user['account_locked_until'] && strtotime($user['account_locked_until']) > time()) {
                        $error = 'Account temporarily locked. Please try again later or reset your password.';
                    } elseif (password_verify($password, $user['password'])) {
                        // Successful login

                        // Reset failed login attempts
                        $stmt_reset = $conn->prepare("UPDATE users SET failed_login_attempts = 0, last_failed_login = NULL, account_locked_until = NULL WHERE id = ?");
                        $stmt_reset->bind_param("i", $user['id']);
                        $stmt_reset->execute();
                        $stmt_reset->close();

                        // Regenerate session ID to prevent session fixation
                        session_regenerate_id(true);

                        // Set session variables
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['fullname'] = $user['fullname'];
                        $_SESSION['email'] = $user['email'];
                        $_SESSION['org_name'] = $user['org_name'];
                        $_SESSION['login_time'] = time();

                        // Log activity
                        log_activity($user['id'], 'login', 'User logged in');

                        header('Location: dashboard.php');
                        exit;
                    } else {
                        // Failed login - increment attempts
                        $stmt_fail = $conn->prepare("UPDATE users SET failed_login_attempts = failed_login_attempts + 1, last_failed_login = NOW() WHERE id = ?");
                        $stmt_fail->bind_param("i", $user['id']);
                        $stmt_fail->execute();
                        $stmt_fail->close();

                        // Check if should lock account
                        $stmt_check = $conn->prepare("SELECT failed_login_attempts FROM users WHERE id = ?");
                        $stmt_check->bind_param("i", $user['id']);
                        $stmt_check->execute();
                        $attempts_result = $stmt_check->get_result();
                        $attempts_data = $attempts_result->fetch_assoc();
                        $stmt_check->close();

                        if ($attempts_data['failed_login_attempts'] >= 5) {
                            // Lock account for 30 minutes
                            $stmt_lock = $conn->prepare("UPDATE users SET account_locked_until = DATE_ADD(NOW(), INTERVAL 30 MINUTE) WHERE id = ?");
                            $stmt_lock->bind_param("i", $user['id']);
                            $stmt_lock->execute();
                            $stmt_lock->close();

                            $error = 'Too many failed attempts. Account locked for 30 minutes.';
                        } else {
                            $remaining = 5 - $attempts_data['failed_login_attempts'];
                            $error = "Invalid email or password. $remaining attempts remaining.";
                        }
                    }
                } else {
                    $error = 'Invalid email or password.';
                }
                $stmt->close();
            }
        }
    }
}

// Generate CSRF token
$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - AdminCore</title>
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

        .logo-section p {
            font-size: 0.9rem;
            margin-bottom: 0;
        }

        .btn-primary {
            background: var(--primary-color);
            border: none;
        }

        .btn-primary:hover {
            background: var(--secondary-color);
        }

        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(37, 99, 235, 0.25);
        }

        .forgot-password-link {
            color: var(--primary-color);
            text-decoration: none;
            font-size: 0.9rem;
            transition: color 0.3s;
        }

        .forgot-password-link:hover {
            color: var(--secondary-color);
            text-decoration: underline;
        }

        @media (max-width: 576px) {
            body {
                padding: 0.5rem;
            }

            .logo-section {
                padding: 1.5rem 1rem;
            }

            .logo-section h1 {
                font-size: 1.5rem;
            }

            .logo-section .fs-1 {
                font-size: 2rem !important;
            }

            .auth-card .p-4 {
                padding: 1.5rem !important;
            }

            h4 {
                font-size: 1.25rem;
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
                        <i class="bi bi-shield-check fs-1 mb-3"></i>
                        <h1>AdminCore</h1>
                        <p>Secure Admin Management System</p>
                    </div>
                    <div class="p-4">
                        <h4 class="text-center mb-4">Welcome Back</h4>

                        <?php if ($error): ?>
                            <div class="alert alert-danger alert-dismissible fade show">
                                <i class="bi bi-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="">
                            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">

                            <div class="mb-3">
                                <label class="form-label">Email Address</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                    <input type="email" class="form-control" name="email" required autofocus value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Password</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                    <input type="password" class="form-control" name="password" required>
                                </div>
                            </div>
                            <div class="text-end mb-3">
                                <a href="forgot_password.php" class="forgot-password-link">
                                    <i class="bi bi-question-circle"></i> Forgot Password?
                                </a>
                            </div>
                            <button type="submit" class="btn btn-primary w-100 py-2 mb-3">
                                <i class="bi bi-box-arrow-in-right"></i> Login
                            </button>
                        </form>
                        <div class="text-center">
                            <p class="mb-0">Don't have an account? <a href="signup.php" class="text-decoration-none fw-bold">Sign Up</a></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>