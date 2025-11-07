<?php   
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $agree_terms = isset($_POST['agree_terms']);
    
    // Validation
    if (empty($name)) {
        $errors[] = "Full name is required";
    } elseif (strlen($name) < 2) {
        $errors[] = "Name must be at least 2 characters long";
    }
    
    if (empty($email)) {
        $errors[] = "Email is required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address";
    } else {
        // Check if email already exists
        try {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $errors[] = "Email already registered";
            }
        } catch (PDOException $e) {
            $errors[] = "Database error occurred while checking email";
        }
    }
    
    if (!empty($phone)) {
        $cleaned_phone = preg_replace('/[^0-9]/', '', $phone);
        if (strlen($cleaned_phone) < 10) {
            $errors[] = "Please enter a valid phone number (at least 10 digits)";
        }
    }
    
    if (empty($password)) {
        $errors[] = "Password is required";
    } elseif (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters long";
    }
    
    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match";
    }
    
    if (!$agree_terms) {
        $errors[] = "You must agree to the Terms of Service";
    }
    
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert user
            $stmt = $pdo->prepare("
                INSERT INTO users (name, email, phone, password, subscription_type, created_at) 
                VALUES (?, ?, ?, ?, 'free', NOW())
            ");
            $stmt->execute([$name, $email, $phone, $hashed_password]);
            
            $user_id = $pdo->lastInsertId();
            
            // Auto-login after registration
            $_SESSION['user_id'] = $user_id;
            $_SESSION['user_name'] = $name;
            $_SESSION['user_email'] = $email;
            $_SESSION['user_role'] = 'user';
            $_SESSION['user_logged_in'] = true;
            $_SESSION['user_last_activity'] = time();
            
            $pdo->commit();
            
            $_SESSION['success'] = "Registration successful! Welcome to NEXTFLIX.";
            header("Location: index.php");
            exit;
            
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = "Registration failed: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up - NEXTFLIX</title>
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

        .register-container {
            background: rgba(0, 0, 0, 0.75);
            border-radius: 4px;
            padding: 60px 68px 40px;
            max-width: 450px;
            width: 100%;
            margin: 0 auto;
        }

        .register-title {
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

        .register-btn {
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

        .register-btn:hover {
            background: #f40612;
        }

        .password-strength {
            margin-top: 0.5rem;
            font-size: 0.875rem;
            color: var(--netflix-light-gray);
        }

        .strength-bar {
            height: 4px;
            background: #444;
            border-radius: 2px;
            margin-top: 0.25rem;
            overflow: hidden;
        }

        .strength-fill {
            height: 100%;
            width: 0%;
            transition: all 0.3s ease;
            border-radius: 2px;
        }

        .strength-weak { background: #dc3545; width: 25%; }
        .strength-fair { background: #ffc107; width: 50%; }
        .strength-good { background: #28a745; width: 75%; }
        .strength-strong { background: #20c997; width: 100%; }

        .terms-check {
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
            margin-bottom: 1.5rem;
            color: var(--netflix-light-gray);
            font-size: 14px;
        }

        .terms-check input[type="checkbox"] {
            margin-top: 0.25rem;
        }

        .terms-text {
            line-height: 1.4;
        }

        .terms-text a {
            color: var(--netflix-white);
            text-decoration: none;
        }

        .terms-text a:hover {
            text-decoration: underline;
        }

        .register-links {
            text-align: center;
            margin-top: 2rem;
            color: var(--netflix-light-gray);
            font-size: 16px;
        }

        .register-links a {
            color: var(--netflix-white);
            text-decoration: none;
            font-weight: 500;
        }

        .register-links a:hover {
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

        @media (max-width: 576px) {
            .register-container {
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

        <!-- Register Form -->
        <div class="register-container">
            <div class="register-header">
                <h1 class="register-title">Sign Up</h1>
                <p style="color: var(--netflix-light-gray); margin-bottom: 20px;">Create your account to start booking movies</p>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <?php foreach($errors as $error): ?>
                        <div><?= htmlspecialchars($error); ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="register.php">
                <div class="form-group">
                    <input type="text" name="name" class="form-control" 
                           placeholder="Full Name" value="<?= htmlspecialchars($_POST['name'] ?? ''); ?>" required>
                </div>

                <div class="form-group">
                    <input type="email" name="email" class="form-control" 
                           placeholder="Email Address" value="<?= htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                </div>

                <div class="form-group">
                    <input type="tel" name="phone" class="form-control" 
                           placeholder="Phone Number (Optional)" value="<?= htmlspecialchars($_POST['phone'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <input type="password" name="password" id="password" class="form-control" 
                           placeholder="Password" required>
                    <div class="password-strength">
                        <div id="password-strength-text"></div>
                        <div class="strength-bar">
                            <div id="password-strength-bar" class="strength-fill"></div>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <input type="password" name="confirm_password" class="form-control" 
                           placeholder="Confirm Password" required>
                </div>

                <div class="terms-check">
                    <input type="checkbox" name="agree_terms" id="agree_terms" required>
                    <label for="agree_terms" class="terms-text">
                        I agree to the <a href="terms.php" target="_blank">Terms of Service</a> 
                        and <a href="privacy.php" target="_blank">Privacy Policy</a>
                    </label>
                </div>

                <button type="submit" class="register-btn">
                    Create Account
                </button>
            </form>

            <div class="register-links">
                Already have an account? <a href="login.php">Sign in</a>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const passwordInput = document.getElementById('password');
            const strengthText = document.getElementById('password-strength-text');
            const strengthBar = document.getElementById('password-strength-bar');
            
            passwordInput.addEventListener('input', function() {
                const password = this.value;
                let strength = 0;
                let text = '';
                
                if (password.length >= 6) strength += 25;
                if (password.match(/[a-z]/) && password.match(/[A-Z]/)) strength += 25;
                if (password.match(/\d/)) strength += 25;
                if (password.match(/[^a-zA-Z\d]/)) strength += 25;
                
                // Update strength text and bar
                strengthBar.className = 'strength-fill';
                
                if (password.length === 0) {
                    text = '';
                    strengthBar.style.width = '0%';
                } else if (strength < 50) {
                    text = 'Weak';
                    strengthBar.classList.add('strength-weak');
                } else if (strength < 75) {
                    text = 'Fair';
                    strengthBar.classList.add('strength-fair');
                } else if (strength < 100) {
                    text = 'Good';
                    strengthBar.classList.add('strength-good');
                } else {
                    text = 'Strong';
                    strengthBar.classList.add('strength-strong');
                }
                
                strengthText.textContent = text;
            });

            // Add focus effects to form inputs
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