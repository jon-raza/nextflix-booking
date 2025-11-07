<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $errors[] = "Email and password are required.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['user_logged_in'] = true;
            $_SESSION['user_last_activity'] = time();
            
            // Redirect to user dashboard
            header("Location: index.php");
            exit;
        } else {
            $errors[] = "Invalid email or password.";
        }
    }
}

// Show logout success message
if (isset($_GET['message']) && $_GET['message'] === 'logout_success') {
    $success_message = "You have been successfully logged out" . (isset($_GET['user']) ? ", " . htmlspecialchars($_GET['user']) : "") . "!";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In - NEXTFLIX</title>
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        :root {
            --netflix-red: #e50914;
            --netflix-dark: #141414;
            --netflix-black: #000000;
            --netflix-white: #ffffff;
            --netflix-gray: #2d2d2d;
            --netflix-light-gray: #8c8c8c;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: var(--netflix-black);
            color: var(--netflix-white);
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            line-height: 1.4;
            overflow-x: hidden;
        }

        .netflix-bg {
            background: linear-gradient(
                to bottom,
                rgba(0, 0, 0, 0.6) 0%,
                rgba(0, 0, 0, 0.8) 100%
            ), url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 800"><rect fill="%23141414" width="1200" height="800"/></svg>');
            background-size: cover;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }

        .netflix-header {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            padding: 20px 50px;
            z-index: 10;
        }

        .netflix-logo {
            font-size: 2.5rem;
            font-weight: 900;
            color: var(--netflix-red);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .netflix-logo i {
            font-size: 2.2rem;
        }

        .login-container {
            background: rgba(0, 0, 0, 0.75);
            border-radius: 4px;
            padding: 60px 68px 40px;
            max-width: 450px;
            width: 100%;
            margin: 0 auto;
        }

        .login-title {
            color: var(--netflix-white);
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 28px;
        }

        .form-group {
            margin-bottom: 16px;
            position: relative;
        }

        .form-control {
            background: var(--netflix-gray);
            border: 0;
            border-radius: 4px;
            color: var(--netflix-white);
            height: 50px;
            line-height: 50px;
            padding: 16px 20px;
            width: 100%;
            font-size: 16px;
        }

        .form-control:focus {
            background: var(--netflix-gray);
            color: var(--netflix-white);
            outline: none;
            box-shadow: none;
        }

        .form-control::placeholder {
            color: var(--netflix-light-gray);
        }

        .login-btn {
            background: var(--netflix-red);
            border: 0;
            border-radius: 4px;
            color: var(--netflix-white);
            cursor: pointer;
            font-size: 16px;
            font-weight: 700;
            margin: 24px 0 12px;
            padding: 16px;
            width: 100%;
            transition: background 0.2s ease;
        }

        .login-btn:hover {
            background: #f40612;
        }

        .login-help {
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: var(--netflix-light-gray);
            font-size: 13px;
            margin-bottom: 16px;
        }

        .remember-me {
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .login-help a {
            color: var(--netflix-light-gray);
            text-decoration: none;
        }

        .login-help a:hover {
            text-decoration: underline;
        }

        .signup-now {
            color: var(--netflix-light-gray);
            font-size: 16px;
            margin-top: 16px;
            text-align: center;
        }

        .signup-now a {
            color: var(--netflix-white);
            text-decoration: none;
            font-weight: 500;
        }

        .signup-now a:hover {
            text-decoration: underline;
        }

        .alert {
            border-radius: 4px;
            border: none;
            padding: 16px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .alert-danger {
            background: #e87c03;
            color: var(--netflix-white);
        }

        .alert-success {
            background: #2ecc71;
            color: var(--netflix-white);
        }

        @media (max-width: 576px) {
            .login-container {
                padding: 40px 20px;
                margin: 0 20px;
            }
            
            .netflix-header {
                padding: 20px;
            }
            
            .netflix-logo {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
    <div class="netflix-bg">
        <!-- Netflix Header -->
        <header class="netflix-header">
            <a href="index.php" class="netflix-logo">
                <i class="fas fa-film"></i>
                <span>NEXTFLIX</span>
            </a>
        </header>

        <!-- Login Form -->
        <div class="login-container">
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <?php foreach($errors as $error): ?>
                        <div><?= htmlspecialchars($error); ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if (isset($success_message)): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle me-2"></i>
                    <?= htmlspecialchars($success_message); ?>
                </div>
            <?php endif; ?>

            <h1 class="login-title">Sign In</h1>
            
            <form method="POST" action="login.php">
                <div class="form-group">
                    <input type="email" name="email" class="form-control" 
                           placeholder="Email or phone number" value="<?= htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                </div>

                <div class="form-group">
                    <input type="password" name="password" class="form-control" 
                           placeholder="Password" required>
                </div>

                <button type="submit" class="login-btn">
                    Sign In
                </button>

                <div class="login-help">
                    <div class="remember-me">
                        <input type="checkbox" id="rememberMe" name="remember_me">
                        <label for="rememberMe">Remember me</label>
                    </div>
                    <a href="forgot_password.php">Need help?</a>
                </div>
            </form>

            <div class="signup-now">
                New to NEXTFLIX? <a href="register.php">Sign up now</a>.
            </div>
        </div>
    </div>

    <script>
        // Add focus effects to form inputs
        document.addEventListener('DOMContentLoaded', function() {
            const inputs = document.querySelectorAll('.form-control');
            
            inputs.forEach(input => {
                input.addEventListener('focus', function() {
                    this.style.background = '#454545';
                });
                
                input.addEventListener('blur', function() {
                    this.style.background = '';
                });
            });
        });
    </script>
</body>
</html>