<?php
// admin/manage_users.php - FIXED VERSION

// Start session first
session_start();

require_once '../includes/auth.php';
require_admin();
require_once '../includes/db.php';
require_once '../includes/functions.php';

// =====================================================
// 🎯 ACTION HANDLING
// =====================================================

$action = $_GET['action'] ?? '';
$user_id = $_GET['id'] ?? 0;
$errors = [];
$success = '';

// Handle user deletion
if ($action === 'delete' && $user_id) {
    try {
        // Check if user exists
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
        
        if ($user) {
            // Prevent admin from deleting themselves or other admins
            if ($user['role'] === 'admin') {
                $_SESSION['error'] = "Cannot delete admin accounts.";
            } else {
                // Check if user has any bookings
                $check_bookings = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE user_id = ?");
                $check_bookings->execute([$user_id]);
                $booking_count = $check_bookings->fetchColumn();
                
                // Check if user has any reviews
                $check_reviews = $pdo->prepare("SELECT COUNT(*) FROM reviews WHERE user_id = ?");
                $check_reviews->execute([$user_id]);
                $review_count = $check_reviews->fetchColumn();
                
                if ($booking_count > 0 || $review_count > 0) {
                    $_SESSION['error'] = "Cannot delete user. User has $booking_count booking(s) and $review_count review(s). Please delete these first or deactivate the user instead.";
                } else {
                    // Delete the user
                    $delete_stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                    $delete_stmt->execute([$user_id]);
                    
                    if ($delete_stmt->rowCount() > 0) {
                        $_SESSION['success'] = "User '{$user['name']}' deleted successfully!";
                    } else {
                        $_SESSION['error'] = "Failed to delete the user. Please try again.";
                    }
                }
            }
        } else {
            $_SESSION['error'] = "User not found!";
        }
        
        header("Location: manage_users.php");
        exit;
        
    } catch (PDOException $e) {
        $_SESSION['error'] = "Database error: " . $e->getMessage();
        header("Location: manage_users.php");
        exit;
    }
}

// Handle form submissions (edit user)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'edit') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $role = $_POST['role'] ?? 'user';
    $subscription_type = $_POST['subscription_type'] ?? 'free';
    $subscription_expiry = $_POST['subscription_expiry'] ?? null;
    $trailer_views = (int)($_POST['trailer_views'] ?? 0);
    $user_id = (int)($_POST['user_id'] ?? 0);

    // Validation
    if (empty($name)) $errors[] = "Name is required";
    if (empty($email)) $errors[] = "Email is required";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email format";
    if (!empty($phone) && !preg_match('/^\+?[\d\s\-\(\)]{10,}$/', $phone)) $errors[] = "Invalid phone number format";
    if ($trailer_views < 0) $errors[] = "Trailer views cannot be negative";

    // Check if email already exists (excluding current user)
    if (empty($errors)) {
        try {
            $check_stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $check_stmt->execute([$email, $user_id]);
            if ($check_stmt->fetch()) {
                $errors[] = "Email already exists";
            }
        } catch (PDOException $e) {
            $errors[] = "Database error: " . $e->getMessage();
        }
    }

    // Handle password change if provided
    $password_update = '';
    if (!empty($_POST['password'])) {
        if (strlen($_POST['password']) < 6) {
            $errors[] = "Password must be at least 6 characters long";
        } else {
            $password_update = ", password = ?";
        }
    }

    // Update user if no errors
    if (empty($errors)) {
        try {
            if (!empty($password_update)) {
                $hashed_password = password_hash($_POST['password'], PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("
                    UPDATE users 
                    SET name = ?, email = ?, phone = ?, role = ?, 
                        subscription_type = ?, subscription_expiry = ?, trailer_views = ?
                        {$password_update}
                    WHERE id = ?
                ");
                
                $params = [
                    $name, $email, $phone, $role, 
                    $subscription_type, $subscription_expiry, $trailer_views,
                    $hashed_password, $user_id
                ];
            } else {
                $stmt = $pdo->prepare("
                    UPDATE users 
                    SET name = ?, email = ?, phone = ?, role = ?, 
                        subscription_type = ?, subscription_expiry = ?, trailer_views = ?
                    WHERE id = ?
                ");
                
                $params = [
                    $name, $email, $phone, $role, 
                    $subscription_type, $subscription_expiry, $trailer_views,
                    $user_id
                ];
            }
            
            $stmt->execute($params);
            
            $success = "User '{$name}' updated successfully!";
            
            // Log activity
            $admin_id = $_SESSION['admin_id'] ?? 1;
            if (function_exists('logActivity')) {
                logActivity($admin_id, 'user_edit', "Admin updated user: {$name}");
            }
            
        } catch (PDOException $e) {
            $errors[] = "Database error: " . $e->getMessage();
        }
    }
}

// =====================================================
// 🎯 SEARCH & FILTER LOGIC
// =====================================================

$search = $_GET['search'] ?? '';
$subscription_filter = $_GET['subscription'] ?? 'all';
$status_filter = $_GET['status'] ?? 'all';

// Build query with filters - FIXED: Added COALESCE for trailer_views
$query = "
    SELECT u.*, 
           COUNT(DISTINCT b.id) as total_bookings,
           COUNT(DISTINCT r.id) as total_reviews,
           SUM(CASE WHEN b.status = 'accepted' THEN b.final_amount ELSE 0 END) as total_spent,
           COALESCE(u.trailer_views, 0) as trailer_views_fixed
    FROM users u
    LEFT JOIN bookings b ON u.id = b.user_id
    LEFT JOIN reviews r ON u.id = r.user_id
    WHERE u.role = 'user'
";

$params = [];

if (!empty($search)) {
    $query .= " AND (u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

if ($subscription_filter !== 'all') {
    $query .= " AND u.subscription_type = ?";
    $params[] = $subscription_filter;
}

if ($status_filter === 'active') {
    $query .= " AND COALESCE(u.trailer_views, 0) > 0";
} elseif ($status_filter === 'inactive') {
    $query .= " AND COALESCE(u.trailer_views, 0) = 0";
}

$query .= " GROUP BY u.id ORDER BY u.created_at DESC";

try {
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $users = $stmt->fetchAll();
} catch (PDOException $e) {
    $users = [];
    error_log("Users query error: " . $e->getMessage());
}

// Get stats with error handling
try {
    $total_stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'user'");
    $total_users = $total_stmt ? $total_stmt->fetch()['count'] : 0;
} catch (Exception $e) {
    $total_users = 0;
    error_log("Total users count error: " . $e->getMessage());
}

try {
    $premium_stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'user' AND subscription_type = 'premium'");
    $premium_users = $premium_stmt ? $premium_stmt->fetch()['count'] : 0;
} catch (Exception $e) {
    $premium_users = 0;
    error_log("Premium users count error: " . $e->getMessage());
}

try {
    $free_stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'user' AND subscription_type = 'free'");
    $free_users = $free_stmt ? $free_stmt->fetch()['count'] : 0;
} catch (Exception $e) {
    $free_users = 0;
    error_log("Free users count error: " . $e->getMessage());
}

try {
    $active_stmt = $pdo->query("SELECT COUNT(DISTINCT user_id) as count FROM bookings WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
    $active_users = $active_stmt ? $active_stmt->fetch()['count'] : 0;
} catch (Exception $e) {
    $active_users = 0;
    error_log("Active users count error: " . $e->getMessage());
}

// =====================================================
// 🎯 EDIT/DETAILS MODE LOGIC
// =====================================================

$edit_user = null;
$user_details = null;
$user_bookings = [];
$user_reviews = [];

if (($action === 'edit' || $action === 'details') && $user_id) {
    try {
        $stmt = $pdo->prepare("SELECT *, COALESCE(trailer_views, 0) as trailer_views_fixed FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $edit_user = $stmt->fetch();
        
        if ($edit_user) {
            // For details view, fetch additional data
            if ($action === 'details') {
                $user_details = $edit_user;
                
                // Fetch user bookings with detailed information
                $bookings_stmt = $pdo->prepare("
                    SELECT 
                        b.*,
                        m.title as movie_title,
                        m.poster as movie_poster,
                        c.name as cinema_name,
                        c.location as cinema_location,
                        s.name as screen_name,
                        st.show_date,
                        st.show_time,
                        st.ticket_price
                    FROM bookings b
                    JOIN showtimes st ON b.showtime_id = st.id
                    JOIN movies m ON st.movie_id = m.id
                    JOIN cinemas c ON st.cinema_id = c.id
                    JOIN screens s ON st.screen_id = s.id
                    WHERE b.user_id = ?
                    ORDER BY b.created_at DESC
                ");
                $bookings_stmt->execute([$user_id]);
                $user_bookings = $bookings_stmt->fetchAll();
                
                // Fetch user reviews
                $reviews_stmt = $pdo->prepare("
                    SELECT r.*, m.title as movie_title
                    FROM reviews r
                    JOIN movies m ON r.movie_id = m.id
                    WHERE r.user_id = ?
                    ORDER BY r.created_at DESC
                ");
                $reviews_stmt->execute([$user_id]);
                $user_reviews = $reviews_stmt->fetchAll();
            }
        }
    } catch (PDOException $e) {
        $errors[] = "Database error: " . $e->getMessage();
    }
}

// Calculate statistics for details view
$total_bookings = count($user_bookings);
$total_spent = 0;
$completed_bookings = 0;

foreach ($user_bookings as $booking) {
    if ($booking['status'] === 'accepted' && $booking['payment_status'] === 'paid') {
        $total_spent += $booking['final_amount'] ?? $booking['ticket_price'];
        $completed_bookings++;
    }
}

// Flash messages
$flash_success = $_SESSION['success'] ?? '';
$flash_error = $_SESSION['error'] ?? '';
unset($_SESSION['success'], $_SESSION['error']);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>
        <?= $action === 'edit' ? 'Edit User' : ($action === 'details' ? 'User Details' : 'Manage Users'); ?> | NEXTFLIX ADMIN
    </title>
    
    <!-- Styles -->
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="../assets/js/jquery.min.js"></script>
    
    <style>
        :root {
            --netflix-red: #e50914;
            --netflix-dark: #141414;
            --netflix-black: #000;
            --netflix-gray: #2f2f2f;
            --netflix-light: #f5f5f5;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: var(--netflix-black);
            color: white;
            font-family: 'Helvetica Neue', Arial, sans-serif;
            min-height: 100vh;
            overflow-x: hidden;
        }
        
        /* Admin Layout */
        .admin-container {
            display: flex;
            min-height: 100vh;
        }
        
        /* Sidebar */
        .admin-sidebar {
            width: 260px;
            background: var(--netflix-dark);
            border-right: 1px solid #333;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            transition: all 0.3s ease;
            z-index: 1000;
        }
        
        .sidebar-header {
            padding: 25px 20px;
            border-bottom: 1px solid #333;
            background: var(--netflix-black);
        }
        
        .logo {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 22px;
            font-weight: bold;
            color: var(--netflix-red);
        }
        
        .logo i {
            font-size: 26px;
        }
        
        .sidebar-nav {
            padding: 20px 0;
        }
        
        .nav-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px 25px;
            color: #ccc;
            text-decoration: none;
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
            position: relative;
        }
        
        .nav-item:hover {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            border-left-color: var(--netflix-red);
        }
        
        .nav-item.active {
            background: var(--netflix-red);
            color: white;
            border-left-color: white;
        }
        
        .nav-badge {
            background: var(--netflix-red);
            color: white;
            border-radius: 12px;
            padding: 4px 10px;
            font-size: 12px;
            margin-left: auto;
        }
        
        /* Main Content */
        .admin-main {
            flex: 1;
            margin-left: 260px;
            padding: 0;
        }
        
        /* Header */
        .admin-header {
            background: var(--netflix-dark);
            padding: 20px 30px;
            border-bottom: 1px solid #333;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 100;
        }
        
        .header-left h1 {
            font-size: 28px;
            margin-bottom: 5px;
            background: linear-gradient(45deg, var(--netflix-red), #ff6b6b);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .header-left p {
            color: #888;
            font-size: 14px;
        }
        
        .header-right {
            display: flex;
            align-items: center;
            gap: 25px;
        }
        
        .admin-profile {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .admin-avatar {
            width: 45px;
            height: 45px;
            background: linear-gradient(45deg, var(--netflix-red), #ff6b6b);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
        }
        
        .admin-info {
            display: flex;
            flex-direction: column;
        }
        
        .admin-name {
            font-weight: bold;
            font-size: 16px;
        }
        
        .admin-role {
            font-size: 12px;
            color: #888;
        }
        
        /* Dashboard Content */
        .dashboard-content {
            padding: 30px;
        }
        
        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: var(--netflix-dark);
            padding: 20px;
            border-radius: 12px;
            border-left: 5px solid var(--netflix-red);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--netflix-red), transparent);
        }
        
        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(229, 9, 20, 0.2);
        }
        
        .stat-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 10px;
        }
        
        .stat-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            background: rgba(229, 9, 20, 0.1);
            color: var(--netflix-red);
        }
        
        .stat-info h3 {
            font-size: 12px;
            color: #888;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 5px;
        }
        
        .stat-number {
            font-size: 24px;
            font-weight: bold;
            color: white;
            display: block;
        }
        
        /* Enhanced Edit Mode Styles */
        .form-card.edit-mode {
            background: linear-gradient(135deg, var(--netflix-dark) 0%, #1a1a2e 100%);
            border: 1px solid #444;
            box-shadow: 0 10px 30px rgba(229, 9, 20, 0.15);
            border-radius: 12px;
            padding: 30px;
            margin-bottom: 30px;
        }

        .form-card.edit-mode h3 {
            background: linear-gradient(45deg, var(--netflix-red), #ff6b6b);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            border-bottom: 2px solid #333;
            padding-bottom: 15px;
            margin-bottom: 30px;
            font-size: 24px;
        }

        /* Enhanced Form Sections */
        .form-section {
            background: rgba(255, 255, 255, 0.03);
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 25px;
            border-left: 4px solid var(--netflix-red);
            transition: all 0.3s ease;
        }

        .form-section:hover {
            background: rgba(255, 255, 255, 0.05);
            transform: translateX(5px);
        }

        .form-section h5 {
            color: var(--netflix-red);
            font-weight: 600;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .form-section h5 i {
            font-size: 18px;
            width: 30px;
            height: 30px;
            background: rgba(229, 9, 20, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* Enhanced Form Controls */
        .form-control, .form-select {
            background: rgba(0, 0, 0, 0.3);
            border: 2px solid #333;
            color: white;
            border-radius: 8px;
            padding: 12px 15px;
            transition: all 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            background: rgba(0, 0, 0, 0.5);
            border-color: var(--netflix-red);
            color: white;
            box-shadow: 0 0 0 0.3rem rgba(229, 9, 20, 0.15);
            transform: translateY(-2px);
        }

        .form-label {
            font-weight: 600;
            color: #ddd;
            margin-bottom: 8px;
            font-size: 14px;
        }

        /* Enhanced Action Buttons */
        .action-buttons {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            margin-top: 30px;
            padding-top: 25px;
            border-top: 1px solid #333;
        }

        .btn-primary.enhanced {
            background: linear-gradient(135deg, var(--netflix-red), #ff6b6b);
            border: none;
            border-radius: 8px;
            padding: 12px 25px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(229, 9, 20, 0.3);
        }

        .btn-primary.enhanced:hover {
            background: linear-gradient(135deg, #b2070f, #ff5252);
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(229, 9, 20, 0.4);
        }

        .btn-secondary.enhanced {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid #666;
            color: #ccc;
            border-radius: 8px;
            padding: 12px 25px;
            transition: all 0.3s ease;
        }

        .btn-secondary.enhanced:hover {
            background: rgba(255, 255, 255, 0.2);
            border-color: #888;
            color: white;
            transform: translateY(-2px);
        }

        .btn-danger.enhanced {
            background: linear-gradient(135deg, #dc3545, #c82333);
            border: none;
            border-radius: 8px;
            padding: 12px 25px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(220, 53, 69, 0.3);
        }

        .btn-danger.enhanced:hover {
            background: linear-gradient(135deg, #c82333, #bd2130);
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(220, 53, 69, 0.4);
        }

        /* Enhanced Status Display */
        .current-user-details {
            background: linear-gradient(135deg, rgba(32, 201, 151, 0.1) 0%, rgba(40, 167, 69, 0.05) 100%);
            border: 1px solid rgba(32, 201, 151, 0.3);
            border-left: 4px solid #28a745;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 25px;
        }

        .current-user-details h6 {
            color: #28a745;
            font-weight: bold;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* Enhanced Form Validation */
        .is-invalid {
            border-color: #dc3545 !important;
            box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25) !important;
        }

        .is-valid {
            border-color: #28a745 !important;
            box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.25) !important;
        }

        /* Enhanced Animations for Edit Mode */
        @keyframes slideInEdit {
            from {
                opacity: 0;
                transform: translateY(30px) scale(0.95);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .edit-mode {
            animation: slideInEdit 0.6s ease-out;
        }

        /* Filters Section */
        .filters-card {
            background: var(--netflix-dark);
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 30px;
        }
        
        .filters-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .filters-header h3 {
            font-size: 18px;
            color: white;
            margin: 0;
        }
        
        .filters-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        
        .form-group {
            margin-bottom: 0;
        }
        
        .form-check-input:checked {
            background-color: var(--netflix-red);
            border-color: var(--netflix-red);
        }
        
        .btn-primary {
            background: var(--netflix-red);
            border: none;
            border-radius: 8px;
            padding: 10px 20px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            background: #b2070f;
            transform: translateY(-2px);
        }
        
        .btn-outline-light {
            border: 1px solid #666;
            color: #ccc;
            border-radius: 8px;
            padding: 10px 20px;
            transition: all 0.3s ease;
        }
        
        .btn-outline-light:hover {
            border-color: var(--netflix-red);
            color: var(--netflix-red);
            background: transparent;
        }
        
        /* Users Grid */
        .users-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }
        
        .user-card {
            background: var(--netflix-dark);
            border-radius: 12px;
            overflow: hidden;
            transition: all 0.3s ease;
            border: 1px solid #333;
            position: relative;
        }
        
        .user-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(229, 9, 20, 0.2);
            border-color: var(--netflix-red);
        }
        
        .user-header {
            background: linear-gradient(135deg, var(--netflix-red), #ff6b6b);
            padding: 25px;
            text-align: center;
            position: relative;
        }
        
        .user-avatar {
            width: 80px;
            height: 80px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            font-weight: bold;
            margin: 0 auto 15px;
            border: 4px solid rgba(255, 255, 255, 0.3);
        }
        
        .user-name {
            font-size: 20px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .user-email {
            font-size: 14px;
            opacity: 0.9;
        }
        
        .user-info {
            padding: 20px;
        }
        
        .user-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .stat-item {
            text-align: center;
            padding: 12px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 8px;
        }
        
        .stat-value {
            font-size: 18px;
            font-weight: bold;
            color: var(--netflix-red);
            display: block;
        }
        
        .stat-label {
            font-size: 12px;
            color: #888;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .user-details {
            margin-bottom: 20px;
        }
        
        .detail-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
            border-bottom: 1px solid #333;
        }
        
        .detail-item:last-child {
            border-bottom: none;
        }
        
        .detail-label {
            color: #888;
            font-size: 14px;
        }
        
        .detail-value {
            font-weight: 600;
            font-size: 14px;
        }
        
        .subscription-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
        }
        
        .badge-premium {
            background: #ffc107;
            color: black;
        }
        
        .badge-free {
            background: #6c757d;
            color: white;
        }
        
        .status-active {
            color: #28a745;
        }
        
        .status-inactive {
            color: #dc3545;
        }
        
        .user-actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        
        .btn-sm {
            padding: 6px 12px;
            font-size: 12px;
            border-radius: 6px;
            flex: 1;
            min-width: 80px;
        }
        
        .btn-success {
            background: #28a745;
            border: none;
        }
        
        .btn-warning {
            background: #ffc107;
            border: none;
            color: black;
        }
        
        .btn-danger {
            background: #dc3545;
            border: none;
        }
        
        .btn-info {
            background: #17a2b8;
            border: none;
        }
        
        /* User Profile Card for Details View */
        .user-profile-card {
            background: var(--netflix-dark);
            border-radius: 12px;
            padding: 30px;
            margin-bottom: 30px;
            border-left: 5px solid var(--netflix-red);
        }
        
        .user-profile-avatar {
            width: 100px;
            height: 100px;
            background: var(--netflix-red);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            font-weight: bold;
            color: white;
            margin: 0 auto 20px;
        }
        
        .details-stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin: 25px 0;
        }
        
        .details-stat-card {
            background: rgba(255,255,255,0.05);
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            border-left: 4px solid var(--netflix-red);
        }
        
        .details-stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: var(--netflix-red);
            display: block;
        }
        
        .details-stat-label {
            color: #ccc;
            font-size: 0.9rem;
        }
        
        .details-info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }
        
        .details-info-item {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #333;
        }
        
        .details-info-item:last-child {
            border-bottom: none;
        }
        
        .details-info-label {
            color: #ccc;
            font-weight: 500;
        }
        
        .details-info-value {
            color: white;
            font-weight: 600;
        }
        
        .section-card {
            background: var(--netflix-dark);
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 25px;
            border: 1px solid #333;
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #333;
        }
        
        .section-title {
            color: var(--netflix-red);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .booking-card {
            background: rgba(255,255,255,0.05);
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 15px;
            border-left: 4px solid;
            transition: all 0.3s ease;
        }
        
        .booking-card:hover {
            transform: translateX(5px);
        }
        
        .booking-pending { border-left-color: #ffc107; }
        .booking-accepted { border-left-color: #28a745; }
        .booking-rejected { border-left-color: #dc3545; }
        .booking-delayed { border-left-color: #17a2b8; }
        
        .review-card {
            background: rgba(255,255,255,0.05);
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 15px;
            border-left: 4px solid #ffc107;
        }
        
        .stars {
            color: #ffc107;
        }
        
        /* Delete Confirmation Styles */
        .delete-card {
            background: var(--netflix-dark);
            border-radius: 12px;
            padding: 30px;
            border-left: 5px solid #dc3545;
            box-shadow: 0 8px 25px rgba(0,0,0,0.3);
            max-width: 600px;
            margin: 0 auto;
        }
        
        .warning-section {
            background: rgba(220, 53, 69, 0.1);
            border: 1px solid #dc3545;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 25px;
            text-align: center;
        }
        
        .warning-icon {
            font-size: 3rem;
            color: #dc3545;
            margin-bottom: 15px;
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }
        
        .empty-state i {
            font-size: 64px;
            margin-bottom: 20px;
            opacity: 0.5;
        }
        
        .empty-state h3 {
            font-size: 24px;
            margin-bottom: 10px;
            color: #888;
        }
        
        .empty-state p {
            font-size: 16px;
            color: #666;
        }
        
        /* Responsive */
        @media (max-width: 1200px) {
            .admin-sidebar {
                width: 80px;
            }
            
            .admin-main {
                margin-left: 80px;
            }
            
            .nav-item span:not(.nav-badge) {
                display: none;
            }
            
            .logo span {
                display: none;
            }
        }
        
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .users-grid {
                grid-template-columns: 1fr;
            }
            
            .admin-header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            
            .dashboard-content {
                padding: 20px;
            }
            
            .filters-grid {
                grid-template-columns: 1fr;
            }
            
            .user-stats {
                grid-template-columns: 1fr;
            }
            
            .user-actions {
                flex-direction: column;
            }
            
            .form-section {
                padding: 20px 15px;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .action-buttons .btn {
                width: 100%;
                text-align: center;
            }
            
            .details-stats-grid {
                grid-template-columns: 1fr;
            }
            
            .details-info-grid {
                grid-template-columns: 1fr;
            }
        }
        
        /* Animations */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .fade-in {
            animation: fadeIn 0.6s ease-out;
        }
        
        .slide-in {
            animation: fadeIn 0.8s ease-out;
        }
        
        /* Enhanced Form Switch */
        .form-check-input:checked {
            background-color: var(--netflix-red);
            border-color: var(--netflix-red);
        }

        .form-check-input:focus {
            border-color: var(--netflix-red);
            box-shadow: 0 0 0 0.2rem rgba(229, 9, 20, 0.25);
        }

        .form-check-label {
            color: #ddd;
            font-weight: 500;
        }
        
        .password-toggle {
            cursor: pointer;
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #666;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <!-- Sidebar -->
        <aside class="admin-sidebar">
            <div class="sidebar-header">
                <div class="logo">
                    <i class="fas fa-film"></i>
                    <span>NEXTFLIX ADMIN</span>
                </div>
            </div>
            
            <nav class="sidebar-nav">
                <a href="dashboard.php" class="nav-item">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
                <a href="manage_movies.php" class="nav-item">
                    <i class="fas fa-film"></i>
                    <span>Manage Movies</span>
                </a>
                <a href="manage_cinemas.php" class="nav-item">
                    <i class="fas fa-theater-masks"></i>
                    <span>Manage Cinemas</span>
                </a>
                <a href="manage_bookings.php" class="nav-item">
                    <i class="fas fa-ticket-alt"></i>
                    <span>Manage Bookings</span>
                </a>
                <a href="manage_users.php" class="nav-item active">
                    <i class="fas fa-users"></i>
                    <span>Manage Users</span>
                    <span class="nav-badge"><?= $total_users; ?></span>
                </a>
                <a href="manage_offers.php" class="nav-item">
                    <i class="fas fa-tag"></i>
                    <span>Manage Offers</span>
                </a>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="admin-main">
            <!-- Header -->
            <header class="admin-header">
                <div class="header-left">
                    <h1>
                        <?php if ($action === 'edit'): ?>
                            Edit User
                        <?php elseif ($action === 'details'): ?>
                            User Details
                        <?php elseif ($action === 'delete'): ?>
                            Delete User
                        <?php else: ?>
                            Manage Users
                        <?php endif; ?>
                    </h1>
                    <p>
                        <?php if ($action === 'edit'): ?>
                            Update user information and settings
                        <?php elseif ($action === 'details'): ?>
                            Complete user information and activity
                        <?php elseif ($action === 'delete'): ?>
                            Remove user from the system
                        <?php else: ?>
                            View and manage all registered users
                        <?php endif; ?>
                    </p>
                </div>
                <div class="header-right">
                    <div class="admin-profile">
                        <div class="admin-avatar">
                            <i class="fas fa-user-shield"></i>
                        </div>
                        <div class="admin-info">
                            <span class="admin-name"><?= htmlspecialchars($_SESSION['admin_name'] ?? 'Admin'); ?></span>
                            <span class="admin-role">Administrator</span>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Dashboard Content -->
            <div class="dashboard-content">
                <!-- Flash Messages -->
                <?php if ($flash_success): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?= htmlspecialchars($flash_success); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if ($flash_error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?= htmlspecialchars($flash_error); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                                <li><?= htmlspecialchars($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?= htmlspecialchars($success); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- DELETE CONFIRMATION VIEW -->
                <?php if ($action === 'delete' && $edit_user): ?>
                    <div class="delete-card slide-in">
                        <!-- Warning Section -->
                        <div class="warning-section">
                            <div class="warning-icon">
                                <i class="fas fa-exclamation-triangle"></i>
                            </div>
                            <h4 class="text-danger mb-3">Warning: Irreversible Action</h4>
                            <p class="mb-0">
                                You are about to permanently delete this user account. This action cannot be undone 
                                and will remove all user data from the system.
                            </p>
                        </div>

                        <!-- User Details -->
                        <div class="current-user-details text-center">
                            <div class="user-avatar">
                                <?= strtoupper(substr($edit_user['name'], 0, 2)); ?>
                            </div>
                            
                            <h4 class="text-primary mb-3"><?= htmlspecialchars($edit_user['name']); ?></h4>
                            
                            <div class="details-info-grid">
                                <div class="details-info-item">
                                    <span class="details-info-label">Email:</span>
                                    <span class="details-info-value"><?= htmlspecialchars($edit_user['email']); ?></span>
                                </div>
                                
                                <div class="details-info-item">
                                    <span class="details-info-label">Phone:</span>
                                    <span class="details-info-value"><?= $edit_user['phone'] ? htmlspecialchars($edit_user['phone']) : 'N/A'; ?></span>
                                </div>
                                
                                <div class="details-info-item">
                                    <span class="details-info-label">Role:</span>
                                    <span class="details-info-value">
                                        <span class="subscription-badge <?= $edit_user['role'] === 'admin' ? 'badge-premium' : 'badge-free'; ?>">
                                            <?= ucfirst($edit_user['role']); ?>
                                        </span>
                                    </span>
                                </div>
                                
                                <div class="details-info-item">
                                    <span class="details-info-label">Subscription:</span>
                                    <span class="details-info-value">
                                        <span class="subscription-badge badge-<?= $edit_user['subscription_type']; ?>">
                                            <?= ucfirst($edit_user['subscription_type']); ?>
                                        </span>
                                    </span>
                                </div>
                                
                                <div class="details-info-item">
                                    <span class="details-info-label">Trailer Views:</span>
                                    <span class="details-info-value"><?= $edit_user['trailer_views_fixed'] ?? 0; ?></span>
                                </div>
                                
                                <div class="details-info-item">
                                    <span class="details-info-label">Member Since:</span>
                                    <span class="details-info-value">
                                        <?= date('M j, Y', strtotime($edit_user['created_at'])); ?>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Usage Check -->
                        <?php
                        try {
                            // Check bookings
                            $bookings_stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE user_id = ?");
                            $bookings_stmt->execute([$user_id]);
                            $booking_count = $bookings_stmt->fetchColumn();
                            
                            // Check reviews
                            $reviews_stmt = $pdo->prepare("SELECT COUNT(*) FROM reviews WHERE user_id = ?");
                            $reviews_stmt->execute([$user_id]);
                            $review_count = $reviews_stmt->fetchColumn();
                        } catch (PDOException $e) {
                            $booking_count = 0;
                            $review_count = 0;
                        }
                        ?>
                        
                        <?php if ($booking_count > 0 || $review_count > 0): ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-info-circle"></i>
                                <strong>Cannot Delete:</strong> This user has 
                                <strong><?= $booking_count; ?> booking(s)</strong> and 
                                <strong><?= $review_count; ?> review(s)</strong>.
                                <br>
                                <small>Please delete all user bookings and reviews first, or consider deactivating the account instead.</small>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle"></i>
                                This user has no bookings or reviews. Safe to delete.
                            </div>
                        <?php endif; ?>

                        <!-- Confirmation Form -->
                        <form method="POST">
                            <div class="text-center">
                                <p class="text-muted mb-4">
                                    <?php if ($booking_count > 0 || $review_count > 0): ?>
                                        This user cannot be deleted due to existing data.
                                    <?php else: ?>
                                        Please confirm that you want to delete this user permanently.
                                    <?php endif; ?>
                                </p>
                                
                                <div class="action-buttons">
                                    <?php if ($booking_count === 0 && $review_count === 0 && $edit_user['role'] !== 'admin'): ?>
                                        <button type="submit" name="confirm_delete" class="btn btn-danger enhanced" 
                                                onclick="return confirm('Are you absolutely sure? This action cannot be undone!')">
                                            <i class="fas fa-trash"></i> Yes, Delete User
                                        </button>
                                    <?php endif; ?>
                                    
                                    <a href="manage_users.php" class="btn btn-secondary enhanced">
                                        <i class="fas fa-times"></i> Cancel
                                    </a>
                                    
                                    <?php if ($booking_count > 0): ?>
                                        <a href="manage_bookings.php?user_id=<?= $user_id; ?>" class="btn btn-warning">
                                            <i class="fas fa-ticket-alt"></i> View Bookings
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </form>
                    </div>

                <!-- EDIT USER VIEW -->
                <?php elseif ($action === 'edit' && $edit_user): ?>
                    <div class="form-card edit-mode slide-in">
                        <h3>
                            <i class="fas fa-edit"></i>
                            Edit User
                            <span class="badge bg-warning ms-2">Editing: <?= htmlspecialchars($edit_user['name']); ?></span>
                        </h3>
                        
                        <form method="POST" class="row g-4" id="userForm">
                            <input type="hidden" name="user_id" value="<?= $edit_user['id']; ?>">
                            
                            <!-- User Profile Summary -->
                            <div class="current-user-details text-center">
                                <div class="user-avatar">
                                    <?= strtoupper(substr($edit_user['name'], 0, 2)); ?>
                                </div>
                                <h4 class="text-primary"><?= htmlspecialchars($edit_user['name']); ?></h4>
                                <p class="text-muted mb-3"><?= htmlspecialchars($edit_user['email']); ?></p>
                                <div class="d-flex justify-content-center gap-2 flex-wrap">
                                    <span class="subscription-badge badge-primary"><?= ucfirst($edit_user['role']); ?></span>
                                    <span class="subscription-badge badge-<?= $edit_user['subscription_type'] === 'premium' ? 'premium' : 'free'; ?>">
                                        <?= ucfirst($edit_user['subscription_type']); ?> User
                                    </span>
                                    <span class="subscription-badge badge-success">
                                        Member since <?= date('M Y', strtotime($edit_user['created_at'])); ?>
                                    </span>
                                </div>
                                
                                <div class="details-info-grid mt-4">
                                    <div class="details-info-item">
                                        <span class="details-info-label">User ID</span>
                                        <span class="details-info-value">#<?= $edit_user['id']; ?></span>
                                    </div>
                                    <div class="details-info-item">
                                        <span class="details-info-label">Trailer Views</span>
                                        <span class="details-info-value"><?= $edit_user['trailer_views_fixed'] ?? 0; ?></span>
                                    </div>
                                    <div class="details-info-item">
                                        <span class="details-info-label">Last Login</span>
                                        <span class="details-info-value">
                                            <?= $edit_user['last_trailer_view'] ? date('M j, Y', strtotime($edit_user['last_trailer_view'])) : 'Never'; ?>
                                        </span>
                                    </div>
                                    <div class="details-info-item">
                                        <span class="details-info-label">Status</span>
                                        <span class="subscription-badge badge-success">Active</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Basic Information -->
                            <div class="form-section">
                                <h5><i class="fas fa-user"></i> Basic Information</h5>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Full Name *</label>
                                        <input type="text" name="name" class="form-control" 
                                               value="<?= htmlspecialchars($edit_user['name']); ?>" 
                                               placeholder="Enter full name" required>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <label class="form-label">Email Address *</label>
                                        <input type="email" name="email" class="form-control" 
                                               value="<?= htmlspecialchars($edit_user['email']); ?>" 
                                               placeholder="Enter email address" required>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <label class="form-label">Phone Number</label>
                                        <input type="tel" name="phone" class="form-control" 
                                               value="<?= htmlspecialchars($edit_user['phone'] ?? ''); ?>" 
                                               placeholder="+92 300 1234567">
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <label class="form-label">User Role *</label>
                                        <select name="role" class="form-select" required>
                                            <option value="user" <?= $edit_user['role'] === 'user' ? 'selected' : ''; ?>>User</option>
                                            <option value="admin" <?= $edit_user['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <!-- Subscription Settings -->
                            <div class="form-section">
                                <h5><i class="fas fa-crown"></i> Subscription Settings</h5>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Subscription Type *</label>
                                        <select name="subscription_type" class="form-select" id="subscriptionType" required>
                                            <option value="free" <?= $edit_user['subscription_type'] === 'free' ? 'selected' : ''; ?>>Free</option>
                                            <option value="premium" <?= $edit_user['subscription_type'] === 'premium' ? 'selected' : ''; ?>>Premium</option>
                                        </select>
                                    </div>
                                    
                                    <div class="col-md-6" id="subscriptionExpiryField">
                                        <label class="form-label">Subscription Expiry</label>
                                        <input type="date" name="subscription_expiry" class="form-control" 
                                               value="<?= $edit_user['subscription_expiry'] ? htmlspecialchars($edit_user['subscription_expiry']) : ''; ?>"
                                               min="<?= date('Y-m-d'); ?>">
                                        <small class="text-muted">Leave empty for no expiry</small>
                                    </div>
                                    
                                    <div class="col-12">
                                        <label class="form-label">Trailer Views Count</label>
                                        <input type="number" name="trailer_views" class="form-control" 
                                               value="<?= $edit_user['trailer_views_fixed'] ?? 0; ?>" 
                                               min="0" placeholder="Number of trailer views">
                                        <small class="text-muted">Set the number of trailers this user can watch</small>
                                    </div>
                                </div>
                            </div>

                            <!-- Password Reset -->
                            <div class="form-section">
                                <h5><i class="fas fa-key"></i> Password Reset</h5>
                                <div class="alert alert-warning">
                                    <i class="fas fa-info-circle"></i>
                                    Leave password field empty to keep current password
                                </div>
                                
                                <div class="col-12">
                                    <label class="form-label">New Password</label>
                                    <div class="position-relative">
                                        <input type="password" name="password" class="form-control" 
                                               id="passwordField" placeholder="Enter new password (min 6 characters)">
                                        <span class="password-toggle" onclick="togglePassword()">
                                            <i class="fas fa-eye" id="passwordToggleIcon"></i>
                                        </span>
                                    </div>
                                    <small class="text-muted">Minimum 6 characters</small>
                                </div>
                            </div>
                            
                            <!-- Action Buttons -->
                            <div class="action-buttons">
                                <button type="submit" class="btn btn-primary enhanced">
                                    <i class="fas fa-save"></i> Update User
                                </button>
                                <a href="manage_users.php" class="btn btn-secondary enhanced">
                                    <i class="fas fa-times"></i> Cancel
                                </a>
                                <a href="manage_users.php?action=details&id=<?= $edit_user['id']; ?>" class="btn btn-warning">
                                    <i class="fas fa-eye"></i> View Details
                                </a>
                                <a href="manage_users.php?action=delete&id=<?= $edit_user['id']; ?>" 
                                   class="btn btn-danger enhanced ms-auto"
                                   onclick="return confirm('Are you sure you want to delete this user? This action cannot be undone.')">
                                    <i class="fas fa-trash"></i> Delete User
                                </a>
                            </div>
                        </form>
                    </div>

                <!-- USER DETAILS VIEW -->
                <?php elseif ($action === 'details' && $user_details): ?>
                    <!-- User Profile Section -->
                    <div class="user-profile-card slide-in">
                        <div class="user-profile-avatar">
                            <?= strtoupper(substr($user_details['name'], 0, 2)); ?>
                        </div>
                        
                        <div class="text-center mb-4">
                            <h2 class="text-primary"><?= htmlspecialchars($user_details['name']); ?></h2>
                            <p class="text-muted mb-2"><?= htmlspecialchars($user_details['email']); ?></p>
                            <div class="d-flex justify-content-center gap-2 flex-wrap">
                                <span class="subscription-badge badge-primary"><?= ucfirst($user_details['role']); ?></span>
                                <span class="subscription-badge badge-<?= $user_details['subscription_type'] === 'premium' ? 'premium' : 'free'; ?>">
                                    <?= ucfirst($user_details['subscription_type']); ?> User
                                </span>
                                <span class="subscription-badge badge-success">
                                    Member since <?= date('M Y', strtotime($user_details['created_at'])); ?>
                                </span>
                            </div>
                        </div>

                        <!-- Statistics -->
                        <div class="details-stats-grid">
                            <div class="details-stat-card">
                                <span class="details-stat-number"><?= $total_bookings; ?></span>
                                <span class="details-stat-label">Total Bookings</span>
                            </div>
                            <div class="details-stat-card">
                                <span class="details-stat-number"><?= $completed_bookings; ?></span>
                                <span class="details-stat-label">Completed</span>
                            </div>
                            <div class="details-stat-card">
                                <span class="details-stat-number">Rs. <?= number_format($total_spent, 2); ?></span>
                                <span class="details-stat-label">Total Spent</span>
                            </div>
                            <div class="details-stat-card">
                                <span class="details-stat-number"><?= $user_details['trailer_views_fixed'] ?? 0; ?></span>
                                <span class="details-stat-label">Trailer Views</span>
                            </div>
                        </div>

                        <!-- User Information -->
                        <div class="details-info-grid">
                            <div class="details-info-item">
                                <span class="details-info-label">User ID:</span>
                                <span class="details-info-value">#<?= $user_details['id']; ?></span>
                            </div>
                            <div class="details-info-item">
                                <span class="details-info-label">Phone:</span>
                                <span class="details-info-value"><?= $user_details['phone'] ? htmlspecialchars($user_details['phone']) : 'N/A'; ?></span>
                            </div>
                            <div class="details-info-item">
                                <span class="details-info-label">Subscription:</span>
                                <span class="details-info-value">
                                    <span class="subscription-badge badge-<?= $user_details['subscription_type'] === 'premium' ? 'premium' : 'free'; ?>">
                                        <?= ucfirst($user_details['subscription_type']); ?>
                                    </span>
                                </span>
                            </div>
                            <div class="details-info-item">
                                <span class="details-info-label">Expiry:</span>
                                <span class="details-info-value">
                                    <?= $user_details['subscription_expiry'] ? date('M j, Y', strtotime($user_details['subscription_expiry'])) : 'N/A'; ?>
                                </span>
                            </div>
                            <div class="details-info-item">
                                <span class="details-info-label">Last Trailer:</span>
                                <span class="details-info-value">
                                    <?= $user_details['last_trailer_view'] ? date('M j, Y g:i A', strtotime($user_details['last_trailer_view'])) : 'Never'; ?>
                                </span>
                            </div>
                            <div class="details-info-item">
                                <span class="details-info-label">Registered:</span>
                                <span class="details-info-value">
                                    <?= date('M j, Y g:i A', strtotime($user_details['created_at'])); ?>
                                </span>
                            </div>
                            <div class="details-info-item">
                                <span class="details-info-label">Last Updated:</span>
                                <span class="details-info-value">
                                    <?= $user_details['updated_at'] ? date('M j, Y g:i A', strtotime($user_details['updated_at'])) : 'Never'; ?>
                                </span>
                            </div>
                            <div class="details-info-item">
                                <span class="details-info-label">Status:</span>
                                <span class="details-info-value">
                                    <span class="subscription-badge badge-success">Active</span>
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Bookings Section -->
                    <div class="section-card slide-in">
                        <div class="section-header">
                            <h3 class="section-title">
                                <i class="fas fa-ticket-alt"></i>
                                Booking History (<?= $total_bookings; ?>)
                            </h3>
                            <a href="manage_bookings.php?user_id=<?= $user_id; ?>" class="btn btn-primary btn-sm">
                                <i class="fas fa-external-link-alt"></i> View All in Bookings
                            </a>
                        </div>

                        <?php if (empty($user_bookings)): ?>
                            <div class="empty-state">
                                <i class="fas fa-ticket-alt"></i>
                                <h4>No Bookings Found</h4>
                                <p>This user hasn't made any bookings yet.</p>
                            </div>
                        <?php else: ?>
                            <div class="bookings-list">
                                <?php foreach ($user_bookings as $booking): ?>
                                    <div class="booking-card booking-<?= $booking['status']; ?>">
                                        <div class="row align-items-center">
                                            <div class="col-md-6">
                                                <h6 class="mb-2"><?= htmlspecialchars($booking['movie_title']); ?></h6>
                                                <div class="d-flex flex-wrap gap-3 text-muted small">
                                                    <span><i class="fas fa-theater-masks"></i> <?= htmlspecialchars($booking['cinema_name']); ?></span>
                                                    <span><i class="fas fa-tv"></i> <?= htmlspecialchars($booking['screen_name']); ?></span>
                                                    <span><i class="fas fa-calendar"></i> <?= date('M j, Y', strtotime($booking['show_date'])); ?></span>
                                                    <span><i class="fas fa-clock"></i> <?= date('g:i A', strtotime($booking['show_time'])); ?></span>
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="d-flex flex-column">
                                                    <span class="fw-bold">Seat: <?= htmlspecialchars($booking['seat_no']); ?></span>
                                                    <span class="text-success">Rs. <?= number_format($booking['final_amount'] ?? $booking['ticket_price'], 2); ?></span>
                                                </div>
                                            </div>
                                            <div class="col-md-3 text-end">
                                                <div class="d-flex flex-column align-items-end gap-2">
                                                    <span class="subscription-badge badge-<?= 
                                                        $booking['status'] === 'accepted' ? 'success' : 
                                                        ($booking['status'] === 'pending' ? 'warning' : 
                                                        ($booking['status'] === 'rejected' ? 'danger' : 'info')); 
                                                    ?>">
                                                        <?= ucfirst($booking['status']); ?>
                                                    </span>
                                                    <span class="subscription-badge badge-<?= 
                                                        $booking['payment_status'] === 'paid' ? 'success' : 
                                                        ($booking['payment_status'] === 'unpaid' ? 'warning' : 'info'); 
                                                    ?>">
                                                        <?= ucfirst($booking['payment_status']); ?>
                                                    </span>
                                                    <small class="text-muted">
                                                        <?= date('M j, Y', strtotime($booking['created_at'])); ?>
                                                    </small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Reviews Section -->
                    <div class="section-card slide-in">
                        <div class="section-header">
                            <h3 class="section-title">
                                <i class="fas fa-star"></i>
                                Movie Reviews (<?= count($user_reviews); ?>)
                            </h3>
                        </div>

                        <?php if (empty($user_reviews)): ?>
                            <div class="empty-state">
                                <i class="fas fa-star"></i>
                                <h4>No Reviews Found</h4>
                                <p>This user hasn't reviewed any movies yet.</p>
                            </div>
                        <?php else: ?>
                            <div class="reviews-list">
                                <?php foreach ($user_reviews as $review): ?>
                                    <div class="review-card">
                                        <div class="row">
                                            <div class="col-md-8">
                                                <h6 class="mb-2"><?= htmlspecialchars($review['movie_title']); ?></h6>
                                                <div class="stars mb-2">
                                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                                        <i class="fas fa-star<?= $i <= $review['rating'] ? '' : '-empty'; ?>"></i>
                                                    <?php endfor; ?>
                                                    <span class="ms-2">(<?= $review['rating']; ?>/5)</span>
                                                </div>
                                                <?php if ($review['comment']): ?>
                                                    <p class="mb-0 text-muted">"<?= htmlspecialchars($review['comment']); ?>"</p>
                                                <?php endif; ?>
                                            </div>
                                            <div class="col-md-4 text-end">
                                                <small class="text-muted">
                                                    <?= date('M j, Y g:i A', strtotime($review['created_at'])); ?>
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Action Buttons -->
                    <div class="section-card text-center slide-in">
                        <div class="action-buttons">
                            <a href="manage_users.php?action=edit&id=<?= $user_id; ?>" class="btn btn-primary enhanced">
                                <i class="fas fa-edit"></i> Edit User
                            </a>
                            <a href="manage_users.php?action=delete&id=<?= $user_id; ?>" class="btn btn-danger enhanced"
                               onclick="return confirm('Are you sure you want to delete this user? This action cannot be undone.')">
                                <i class="fas fa-trash"></i> Delete User
                            </a>
                            <a href="manage_bookings.php?user_id=<?= $user_id; ?>" class="btn btn-warning">
                                <i class="fas fa-ticket-alt"></i> Manage Bookings
                            </a>
                            <a href="manage_users.php" class="btn btn-secondary enhanced">
                                <i class="fas fa-arrow-left"></i> Back to Users
                            </a>
                        </div>
                    </div>

                <!-- MAIN USERS LIST VIEW -->
                <?php else: ?>
                    <!-- Stats Grid -->
                    <div class="stats-grid">
                        <div class="stat-card fade-in">
                            <div class="stat-header">
                                <div class="stat-icon">
                                    <i class="fas fa-users"></i>
                                </div>
                            </div>
                            <div class="stat-info">
                                <h3>Total Users</h3>
                                <span class="stat-number"><?= $total_users; ?></span>
                            </div>
                        </div>
                        
                        <div class="stat-card fade-in">
                            <div class="stat-header">
                                <div class="stat-icon">
                                    <i class="fas fa-crown"></i>
                                </div>
                            </div>
                            <div class="stat-info">
                                <h3>Premium Users</h3>
                                <span class="stat-number"><?= $premium_users; ?></span>
                            </div>
                        </div>
                        
                        <div class="stat-card fade-in">
                            <div class="stat-header">
                                <div class="stat-icon">
                                    <i class="fas fa-user"></i>
                                </div>
                            </div>
                            <div class="stat-info">
                                <h3>Free Users</h3>
                                <span class="stat-number"><?= $free_users; ?></span>
                            </div>
                        </div>
                        
                        <div class="stat-card fade-in">
                            <div class="stat-header">
                                <div class="stat-icon">
                                    <i class="fas fa-chart-line"></i>
                                </div>
                            </div>
                            <div class="stat-info">
                                <h3>Active Users</h3>
                                <span class="stat-number"><?= $active_users; ?></span>
                            </div>
                        </div>
                    </div>

                    <!-- Filters -->
                    <div class="filters-card slide-in">
                        <div class="filters-header">
                            <h3><i class="fas fa-filter"></i> Filter Users</h3>
                        </div>
                        <form method="GET" class="filters-grid">
                            <input type="hidden" name="action" value="">
                            <div class="form-group">
                                <input type="text" name="search" class="form-control" 
                                       placeholder="Search by name, email, phone..." 
                                       value="<?= htmlspecialchars($search); ?>">
                            </div>
                            
                            <div class="form-group">
                                <select name="subscription" class="form-control">
                                    <option value="all">All Subscriptions</option>
                                    <option value="premium" <?= $subscription_filter === 'premium' ? 'selected' : ''; ?>>Premium</option>
                                    <option value="free" <?= $subscription_filter === 'free' ? 'selected' : ''; ?>>Free</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <select name="status" class="form-control">
                                    <option value="all">All Status</option>
                                    <option value="active" <?= $status_filter === 'active' ? 'selected' : ''; ?>>Active</option>
                                    <option value="inactive" <?= $status_filter === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="fas fa-search"></i> Apply Filters
                                </button>
                            </div>
                            
                            <div class="form-group">
                                <a href="manage_users.php" class="btn btn-outline-light w-100">
                                    <i class="fas fa-times"></i> Clear Filters
                                </a>
                            </div>
                        </form>
                    </div>

                    <!-- Users Grid -->
                    <div class="slide-in">
                        <?php if ($users): ?>
                            <div class="users-grid">
                                <?php foreach($users as $user): ?>
                                    <div class="user-card">
                                        <div class="user-header">
                                            <div class="user-avatar">
                                                <?= strtoupper(substr($user['name'], 0, 2)); ?>
                                            </div>
                                            <h3 class="user-name"><?= htmlspecialchars($user['name']); ?></h3>
                                            <p class="user-email"><?= htmlspecialchars($user['email']); ?></p>
                                        </div>
                                        
                                        <div class="user-info">
                                            <div class="user-stats">
                                                <div class="stat-item">
                                                    <span class="stat-value"><?= $user['total_bookings'] ?: 0; ?></span>
                                                    <span class="stat-label">Bookings</span>
                                                </div>
                                                <div class="stat-item">
                                                    <span class="stat-value"><?= $user['total_reviews'] ?: 0; ?></span>
                                                    <span class="stat-label">Reviews</span>
                                                </div>
                                                <div class="stat-item">
                                                    <span class="stat-value">$<?= number_format($user['total_spent'] ?? 0, 2); ?></span>
                                                    <span class="stat-label">Spent</span>
                                                </div>
                                            </div>
                                            
                                            <div class="user-details">
                                                <div class="detail-item">
                                                    <span class="detail-label">Phone:</span>
                                                    <span class="detail-value"><?= $user['phone'] ? htmlspecialchars($user['phone']) : 'N/A'; ?></span>
                                                </div>
                                                <div class="detail-item">
                                                    <span class="detail-label">Subscription:</span>
                                                    <span class="subscription-badge badge-<?= $user['subscription_type']; ?>">
                                                        <?= ucfirst($user['subscription_type']); ?>
                                                    </span>
                                                </div>
                                                <div class="detail-item">
                                                    <span class="detail-label">Trailer Views:</span>
                                                    <span class="detail-value"><?= $user['trailer_views_fixed'] ?? 0; ?></span>
                                                </div>
                                                <div class="detail-item">
                                                    <span class="detail-label">Member Since:</span>
                                                    <span class="detail-value"><?= date('M j, Y', strtotime($user['created_at'])); ?></span>
                                                </div>
                                                <div class="detail-item">
                                                    <span class="detail-label">Status:</span>
                                                    <span class="detail-value <?= ($user['trailer_views_fixed'] ?? 0) > 0 ? 'status-active' : 'status-inactive'; ?>">
                                                        <?= ($user['trailer_views_fixed'] ?? 0) > 0 ? 'Active' : 'Inactive'; ?>
                                                    </span>
                                                </div>
                                            </div>
                                            
                                            <div class="user-actions">
                                                <a href="manage_users.php?action=edit&id=<?= $user['id']; ?>" class="btn btn-warning btn-sm">
                                                    <i class="fas fa-edit"></i> Edit
                                                </a>
                                                <a href="manage_users.php?action=details&id=<?= $user['id']; ?>" class="btn btn-info btn-sm">
                                                    <i class="fas fa-eye"></i> Details
                                                </a>
                                                <?php if ($user['subscription_type'] === 'free'): ?>
                                                    <a href="#" class="btn btn-success btn-sm" onclick="alert('Upgrade feature coming soon!')">
                                                        <i class="fas fa-crown"></i> Upgrade
                                                    </a>
                                                <?php else: ?>
                                                    <a href="#" class="btn btn-secondary btn-sm" onclick="alert('Downgrade feature coming soon!')">
                                                        <i class="fas fa-user"></i> Downgrade
                                                    </a>
                                                <?php endif; ?>
                                                <a href="manage_users.php?action=delete&id=<?= $user['id']; ?>" 
                                                   class="btn btn-danger btn-sm"
                                                   onclick="return confirm('Are you sure you want to delete this user? This will also delete all their bookings and reviews.')">
                                                    <i class="fas fa-trash"></i> Delete
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="fas fa-users"></i>
                                <h3>No Users Found</h3>
                                <p>Try adjusting your search filters.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- Bootstrap JS -->
    <script src="../assets/js/bootstrap.bundle.min.js"></script>
    
    <script>
    $(document).ready(function() {
        // Auto-submit form on filter change
        $('select[name="subscription"], select[name="status"]').change(function() {
            $(this).closest('form').submit();
        });
        
        // User card hover effects
        $('.user-card').hover(
            function() {
                $(this).css('transform', 'translateY(-5px)');
            },
            function() {
                $(this).css('transform', 'translateY(0)');
            }
        );
        
        // Search focus
        $('input[name="search"]').focus();
        
        // Stats animation
        $('.stat-item').hover(
            function() {
                $(this).find('.stat-value').css('transform', 'scale(1.2)');
            },
            function() {
                $(this).find('.stat-value').css('transform', 'scale(1)');
            }
        );
    });

    // Enhanced form functionality
    function toggleSubscriptionFields() {
        const subscriptionType = document.getElementById('subscriptionType');
        if (subscriptionType) {
            const expiryField = document.getElementById('subscriptionExpiryField');
            
            if (subscriptionType.value === 'premium') {
                expiryField.style.display = 'block';
            } else {
                expiryField.style.display = 'none';
                document.querySelector('[name="subscription_expiry"]').value = '';
            }
        }
    }

    // Toggle password visibility
    function togglePassword() {
        const passwordField = document.getElementById('passwordField');
        const toggleIcon = document.getElementById('passwordToggleIcon');
        
        if (passwordField && toggleIcon) {
            if (passwordField.type === 'password') {
                passwordField.type = 'text';
                toggleIcon.className = 'fas fa-eye-slash';
            } else {
                passwordField.type = 'password';
                toggleIcon.className = 'fas fa-eye';
            }
        }
    }

    // Form validation
    document.getElementById('userForm')?.addEventListener('submit', function(e) {
        const name = document.querySelector('[name="name"]')?.value.trim();
        const email = document.querySelector('[name="email"]')?.value.trim();
        const password = document.querySelector('[name="password"]')?.value;
        
        if (!name || !email) {
            e.preventDefault();
            alert('Please fill in all required fields.');
            return false;
        }
        
        if (password && password.length < 6) {
            e.preventDefault();ng.');
     
            alert('Password must be at least 6 characters lo       return false;
        }
        
        return true;
    });

    // Delete confirmation
    document.querySelector('button[name="confirm_delete"]')?.addEventListener('click', function(e) {
        const userName = "<?= isset($edit_user) ? addslashes($edit_user['name']) : ''; ?>";
        const confirmation = confirm(`FINAL WARNING: You are about to delete user "${userName}" permanently.\n\nThis action cannot be undone!\n\nAll user data will be lost forever.\n\nClick OK to confirm deletion or Cancel to go back.`);
        
        if (!confirmation) {
            e.preventDefault();
        }
    });

    // Initialize on page load
    document.addEventListener('DOMContentLoaded', function() {
        // Set up event listeners
        const subscriptionType = document.getElementById('subscriptionType');
        if (subscriptionType) {
            subscriptionType.addEventListener('change', toggleSubscriptionFields);
            
            // Initial setup
            toggleSubscriptionFields();
        }
    });
    </script>
</body>
</html>