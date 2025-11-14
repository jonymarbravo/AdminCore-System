<!--index.php-->

<?php
session_start();

// Redirect to dashboard if already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome to AdminCore</title>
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
        }

        .hero-section {
            color: white;
            text-align: center;
        }

        .hero-section h1 {
            font-size: 4rem;
            font-weight: bold;
            margin-bottom: 1rem;
        }

        .hero-section p {
            font-size: 1.5rem;
            margin-bottom: 2rem;
        }

        .btn-custom {
            padding: 0.75rem 2rem;
            font-size: 1.1rem;
            border-radius: 50px;
            margin: 0.5rem;
        }

        .btn-light-custom {
            background: white;
            color: var(--primary-color);
            border: none;
        }

        .btn-light-custom:hover {
            background: #f0f0f0;
            color: var(--secondary-color);
        }

        .btn-outline-custom {
            border: 2px solid white;
            color: white;
            background: transparent;
        }

        .btn-outline-custom:hover {
            background: white;
            color: var(--primary-color);
        }

        .col-md-4 {
            margin-bottom: 2rem;
        }

        .feature-box {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            padding: 2rem;
            margin-top: 3rem;
            color: white;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
        }

        .feature-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
        }

        @media screen and (max-width: 480px) {
            .container h1 {
                font-size: 2.4rem;
            }
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="hero-section">
            <div class="mb-4">
                <i class="bi bi-shield-check" style="font-size: 5rem;"></i>
            </div>
            <h1>AdminCore</h1>
            <p>Secure Admin Management System</p>
            <div>
                <a href="login.php" class="btn btn-light-custom btn-custom">
                    <i class="bi bi-box-arrow-in-right"></i> Login
                </a>
                <a href="signup.php" class="btn btn-outline-custom btn-custom">
                    <i class="bi bi-person-plus"></i> Sign Up
                </a>
            </div>

            <div class="row my-5">
                <div class="col-md-4">
                    <div class="feature-box">
                        <div class="feature-icon">
                            <i class="bi bi-lock-fill"></i>
                        </div>
                        <h4>Secure Authentication</h4>
                        <p>Password hashing and session management</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-box">
                        <div class="feature-icon">
                            <i class="bi bi-people-fill"></i>
                        </div>
                        <h4>People Management</h4>
                        <p>Complete CRUD operations for your data</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-box">
                        <div class="feature-icon">
                            <i class="bi bi-speedometer2"></i>
                        </div>
                        <h4>Dashboard Analytics</h4>
                        <p>Real-time stats and quick actions</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>