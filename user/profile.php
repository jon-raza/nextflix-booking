<?php
session_start();
require_once __DIR__ . '/../includes/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$errors = [];
$success = '';

// Get user data
$stmt = $pdo->prepare("
    SELECT u.*, 
           COUNT(b.id) as total_bookings,
           SUM(b.total_amount) as total_spent,
           MAX(b.created_at) as last_booking
    FROM users u 
    LEFT JOIN bookings b ON u.id = b.user_id 
    WHERE u.id = ? 
    GROUP BY u.id
");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// If user not found, redirect to login
if (!$user) {
    session_destroy();
    header("Location: login.php");
    exit;
}

// Get user's recent bookings
$bookings_stmt = $pdo->prepare("
    SELECT b.*, m.title as movie_title, c.name as cinema_name, 
           st.show_date, st.show_time, b.status as booking_status
    FROM bookings b
    JOIN showtimes st ON b.showtime_id = st.id
    JOIN movies m ON st.movie_id = m.id
    JOIN cinemas c ON st.cinema_id = c.id
    WHERE b.user_id = ?
    ORDER BY b.created_at DESC
    LIMIT 5
");
$bookings_stmt->execute([$user_id]);
$recent_bookings = $bookings_stmt->fetchAll();

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validation
    if (empty($name)) {
        $errors[] = "Name is required";
    }
    
    if (!empty($phone) && !preg_match('/^\+?[\d\s\-\(\)]{10,}$/', $phone)) {
        $errors[] = "Please enter a valid phone number";
    }
    
    // Password change logic
    $password_changed = false;
    if (!empty($current_password) || !empty($new_password) || !empty($confirm_password)) {
        if (empty($current_password)) {
            $errors[] = "Current password is required to change password";
        } elseif (!password_verify($current_password, $user['password'])) {
            $errors[] = "Current password is incorrect";
        } elseif (empty($new_password)) {
            $errors[] = "New password is required";
        } elseif (strlen($new_password) < 6) {
            $errors[] = "New password must be at least 6 characters long";
        } elseif ($new_password !== $confirm_password) {
            $errors[] = "New passwords do not match";
        } else {
            $password_changed = true;
        }
    }
    
    if (empty($errors)) {
        try {
            if ($password_changed) {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET name = ?, phone = ?, password = ? WHERE id = ?");
                $stmt->execute([$name, $phone, $hashed_password, $user_id]);
                $success = "Profile and password updated successfully!";
            } else {
                $stmt = $pdo->prepare("UPDATE users SET name = ?, phone = ? WHERE id = ?");
                $stmt->execute([$name, $phone, $user_id]);
                $success = "Profile updated successfully!";
                
                // Update session
                $_SESSION['user_name'] = $name;
            }
            
            // Refresh user data
            $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch();
            
        } catch (PDOException $e) {
            $errors[] = "Update failed: " . $e->getMessage();
        }
    }
}

// Handle avatar upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['avatar'])) {
    $avatar = $_FILES['avatar'];
    
    if ($avatar['error'] === UPLOAD_ERR_OK) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $max_size = 2 * 1024 * 1024; // 2MB
        
        if (!in_array($avatar['type'], $allowed_types)) {
            $errors[] = "Only JPG, PNG, GIF, and WEBP images are allowed";
        } elseif ($avatar['size'] > $max_size) {
            $errors[] = "Image size must be less than 2MB";
        } else {
            // Generate unique filename
            $extension = pathinfo($avatar['name'], PATHINFO_EXTENSION);
            $filename = 'avatar_' . $user_id . '_' . time() . '.' . $extension;
            $upload_path = '../assets/images/avatars/' . $filename;
            
            // Create directory if not exists
            if (!is_dir('../assets/images/avatars/')) {
                mkdir('../assets/images/avatars/', 0755, true);
            }
            
            if (move_uploaded_file($avatar['tmp_name'], $upload_path)) {
                // Update database
                $stmt = $pdo->prepare("UPDATE users SET avatar = ? WHERE id = ?");
                $stmt->execute([$filename, $user_id]);
                $success = "Profile picture updated successfully!";
                
                // Refresh user data
                $user['avatar'] = $filename;
            } else {
                $errors[] = "Failed to upload image";
            }
        }
    } elseif ($avatar['error'] !== UPLOAD_ERR_NO_FILE) {
        $errors[] = "File upload error";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - NEXTFLIX</title>
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        :root {
            --primary: #e50914;
            --primary-dark: #b2070f;
            --dark: #0a0a0a;
            --dark-light: #1a1a1a;
            --text: #ffffff;
            --gray-light: #6c757d;
        }
        
        body {
            background: var(--dark);
            color: var(--text);
            font-family: 'Inter', sans-serif;
        }
        
        .profile-container {
            margin-top: 100px;
            padding: 2rem 0;
        }
        
        .profile-card {
            background: var(--dark-light);
            border-radius: 12px;
            padding: 2rem;
            margin-bottom: 2rem;
            border: 1px solid #333;
        }
        
        .profile-header {
            display: flex;
            align-items: center;
            gap: 2rem;
            margin-bottom: 2rem;
            padding-bottom: 2rem;
            border-bottom: 1px solid #333;
        }
        
        .avatar-section {
            text-align: center;
        }
        
        .avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--primary);
            margin-bottom: 1rem;
        }
        
        .avatar-upload {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        
        .user-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: rgba(255, 255, 255, 0.05);
            padding: 1.5rem;
            border-radius: 8px;
            text-align: center;
            border-left: 4px solid var(--primary);
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: var(--primary);
            display: block;
        }
        
        .stat-label {
            color: var(--gray-light);
            font-size: 0.9rem;
        }
        
        .subscription-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: bold;
            margin-bottom: 1rem;
        }
        
        .badge-premium {
            background: #ffc107;
            color: black;
        }
        
        .badge-free {
            background: #6c757d;
            color: white;
        }
        
        .form-section {
            margin-bottom: 2rem;
        }
        
        .section-title {
            font-size: 1.25rem;
            font-weight: bold;
            margin-bottom: 1rem;
            color: var(--primary);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .booking-card {
            background: rgba(255, 255, 255, 0.05);
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            border-left: 4px solid var(--primary);
        }
        
        .booking-status {
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: bold;
            text-transform: uppercase;
        }
        
        .status-pending { background: #ffc107; color: black; }
        .status-confirmed { background: #28a745; color: white; }
        .status-cancelled { background: #dc3545; color: white; }
        
        .form-control {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid #444;
            color: var(--text);
        }
        
        .form-control:focus {
            background: rgba(255, 255, 255, 0.15);
            border-color: var(--primary);
            color: var(--text);
            box-shadow: 0 0 0 0.2rem rgba(229, 9, 20, 0.25);
        }
        
        .btn-primary {
            background: var(--primary);
            border: none;
        }
        
        .btn-primary:hover {
            background: var(--primary-dark);
        }
        
        .alert {
            border-radius: 8px;
            border: none;
        }
        
        @media (max-width: 768px) {
            .profile-header {
                flex-direction: column;
                text-align: center;
            }
            
            .user-stats {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark fixed-top" style="background: rgba(10, 10, 10, 0.95);">
        <div class="container">
            <a class="navbar-brand" href="../index.php" style="color: #e50914; font-weight: bold; font-size: 1.8rem;">
                <i class="fas fa-film me-2"></i>NEXTFLIX
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="../index.php">Home</a>
                <a class="nav-link" href="movies.php">Movies</a>
                <a class="nav-link" href="bookings.php">My Bookings</a>
                <a class="nav-link active" href="profile.php">Profile</a>
                <a class="nav-link" href="logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container profile-container">
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php foreach($errors as $error): ?>
                    <div><?= htmlspecialchars($error); ?></div>
                <?php endforeach; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($success); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <div class="col-md-4">
                <!-- Profile Summary -->
                <div class="profile-card">
                    <div class="profile-header">
                        <div class="avatar-section">
                            <img src="../assets/images/avatars/<?= htmlspecialchars($user['avatar'] ?: 'default.jpg'); ?>" 
                                 alt="Profile Picture" class="avatar" onerror="this.src='../assets/images/default-avatar.jpg'">
                            <form method="POST" enctype="multipart/form-data" class="avatar-upload">
                                <input type="file" name="avatar" accept="image/*" class="form-control form-control-sm">
                                <button type="submit" class="btn btn-primary btn-sm mt-2">Update Picture</button>
                            </form>
                        </div>
                    </div>

                    <div class="user-info">
                        <h3><?= htmlspecialchars($user['name']); ?></h3>
                        <p class="text-muted"><?= htmlspecialchars($user['email']); ?></p>
                        
                        <div class="subscription-badge <?= ($user['subscription_type'] ?? 'free') === 'premium' ? 'badge-premium' : 'badge-free'; ?>">
                            <i class="fas fa-<?= ($user['subscription_type'] ?? 'free') === 'premium' ? 'crown' : 'user'; ?>"></i>
                            <?= ucfirst($user['subscription_type'] ?? 'free'); ?> Member
                        </div>
                        
                        <?php if (($user['subscription_type'] ?? 'free') === 'premium' && isset($user['subscription_expiry'])): ?>
                            <p class="small text-muted">
                                Premium expires: <?= date('M j, Y', strtotime($user['subscription_expiry'])); ?>
                            </p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- User Statistics -->
                <div class="profile-card">
                    <h4 class="section-title">
                        <i class="fas fa-chart-bar"></i>Your Statistics
                    </h4>
                    
                    <div class="user-stats">
                        <div class="stat-card">
                            <span class="stat-number"><?= $user['total_bookings'] ?? 0; ?></span>
                            <span class="stat-label">Total Bookings</span>
                        </div>
                        <div class="stat-card">
                            <span class="stat-number">PKR <?= number_format($user['total_spent'] ?? 0); ?></span>
                            <span class="stat-label">Total Spent</span>
                        </div>
                    </div>
                    
                    <div class="text-center">
                        <a href="bookings.php" class="btn btn-outline-primary btn-sm">
                            <i class="fas fa-ticket-alt me-2"></i>View All Bookings
                        </a>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <!-- Profile Edit Form -->
                <div class="profile-card">
                    <h4 class="section-title">
                        <i class="fas fa-user-edit"></i>Edit Profile
                    </h4>
                    
                    <form method="POST">
                        <input type="hidden" name="update_profile" value="1">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label class="form-label">Full Name</label>
                                    <input type="text" name="name" class="form-control" 
                                           value="<?= htmlspecialchars($user['name']); ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label class="form-label">Email Address</label>
                                    <input type="email" class="form-control" 
                                           value="<?= htmlspecialchars($user['email']); ?>" disabled>
                                    <small class="text-muted">Email cannot be changed</small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group mb-3">
                            <label class="form-label">Phone Number</label>
                            <input type="tel" name="phone" class="form-control" 
                                   value="<?= htmlspecialchars($user['phone'] ?? ''); ?>" 
                                   placeholder="Enter your phone number">
                        </div>
                        
                        <div class="form-section">
                            <h5 class="section-title">
                                <i class="fas fa-lock"></i>Change Password
                            </h5>
                            <p class="text-muted small mb-3">Leave blank to keep current password</p>
                            
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group mb-3">
                                        <label class="form-label">Current Password</label>
                                        <input type="password" name="current_password" class="form-control">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group mb-3">
                                        <label class="form-label">New Password</label>
                                        <input type="password" name="new_password" class="form-control">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group mb-3">
                                        <label class="form-label">Confirm Password</label>
                                        <input type="password" name="confirm_password" class="form-control">
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Update Profile
                        </button>
                    </form>
                </div>

                <!-- Recent Bookings -->
                <div class="profile-card">
                    <h4 class="section-title">
                        <i class="fas fa-history"></i>Recent Bookings
                    </h4>
                    
                    <?php if ($recent_bookings && count($recent_bookings) > 0): ?>
                        <?php foreach($recent_bookings as $booking): ?>
                            <div class="booking-card">
                                <div class="row align-items-center">
                                    <div class="col-md-6">
                                        <h6 class="mb-1"><?= htmlspecialchars($booking['movie_title']); ?></h6>
                                        <p class="mb-1 small text-muted">
                                            <i class="fas fa-theater-masks me-1"></i>
                                            <?= htmlspecialchars($booking['cinema_name']); ?>
                                        </p>
                                        <p class="mb-0 small text-muted">
                                            <i class="fas fa-calendar me-1"></i>
                                            <?= date('M j, Y g:i A', strtotime($booking['show_date'] . ' ' . $booking['show_time'])); ?>
                                        </p>
                                    </div>
                                    <div class="col-md-3">
                                        <span class="badge bg-primary">
                                            PKR <?= number_format($booking['total_amount'] ?? $booking['final_amount']); ?>
                                        </span>
                                    </div>
                                    <div class="col-md-3 text-end">
                                        <span class="booking-status status-<?= $booking['booking_status']; ?>">
                                            <?= ucfirst($booking['booking_status']); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        
                        <div class="text-center mt-3">
                            <a href="bookings.php" class="btn btn-outline-primary btn-sm">
                                View All Bookings
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-ticket-alt fa-2x text-muted mb-3"></i>
                            <p class="text-muted">No bookings yet</p>
                            <a href="movies.php" class="btn btn-primary">Book Your First Movie</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-dark text-light py-4 mt-5">
        <div class="container text-center">
            <p>&copy; 2024 NEXTFLIX. All rights reserved.</p>
        </div>
    </footer>

    <script src="../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>