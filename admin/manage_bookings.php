<?php
// admin/manage_bookings.php - FIXED VERSION

// Start session first
session_start();

require_once '../includes/auth.php';
require_admin();
require_once '../includes/db.php';
require_once '../includes/functions.php';

$action = $_GET['action'] ?? '';
$booking_id = $_GET['id'] ?? 0;
$errors = [];
$success = '';

// Initialize variables with default values
$bookings = [];
$total_bookings = 0;
$pending_bookings = 0;
$confirmed_bookings = 0;
$cancelled_bookings = 0;

try {
    // Handle booking status update
    if ($action === 'update_status' && $booking_id) {
        $new_status = $_GET['status'] ?? '';
        $valid_statuses = ['pending', 'confirmed', 'cancelled'];
        
        if (in_array($new_status, $valid_statuses)) {
            $stmt = $pdo->prepare("SELECT * FROM bookings WHERE id = ?");
            $stmt->execute([$booking_id]);
            $booking = $stmt->fetch();
            
            if ($booking) {
                $stmt = $pdo->prepare("UPDATE bookings SET status = ?, updated_at = NOW() WHERE id = ?");
                $stmt->execute([$new_status, $booking_id]);
                
                $_SESSION['success'] = "Booking status updated to " . ucfirst($new_status) . " successfully!";
                
                // Log activity
                $admin_id = $_SESSION['admin_id'] ?? 1;
                if (function_exists('logActivity')) {
                    logActivity($admin_id, 'booking_update', "Admin updated booking #{$booking_id} status to {$new_status}");
                }
            } else {
                $_SESSION['error'] = "Booking not found!";
            }
        } else {
            $_SESSION['error'] = "Invalid status!";
        }
        header("Location: manage_bookings.php");
        exit;
    }

    // Handle booking deletion
    if ($action === 'delete' && $booking_id) {
        $stmt = $pdo->prepare("SELECT * FROM bookings WHERE id = ?");
        $stmt->execute([$booking_id]);
        $booking = $stmt->fetch();
        
        if ($booking) {
            $stmt = $pdo->prepare("DELETE FROM bookings WHERE id = ?");
            $stmt->execute([$booking_id]);
            $_SESSION['success'] = "Booking #{$booking_id} deleted successfully!";
        } else {
            $_SESSION['error'] = "Booking not found!";
        }
        header("Location: manage_bookings.php");
        exit;
    }

    // Get filter parameters
    $search = $_GET['search'] ?? '';
    $status_filter = $_GET['status'] ?? 'all';
    $date_filter = $_GET['date'] ?? '';

    // Build query with filters - FIXED VERSION
    $query = "SELECT b.*, u.name as user_name, u.email 
              FROM bookings b
              JOIN users u ON b.user_id = u.id
              WHERE 1=1";
    
    $params = [];

    if (!empty($search)) {
        $query .= " AND (u.name LIKE ? OR u.email LIKE ? OR b.id LIKE ?)";
        $search_term = "%$search%";
        $params[] = $search_term;
        $params[] = $search_term;
        $params[] = $search_term;
    }

    if ($status_filter !== 'all') {
        $query .= " AND b.status = ?";
        $params[] = $status_filter;
    }

    if (!empty($date_filter)) {
        $query .= " AND DATE(b.created_at) = ?";
        $params[] = $date_filter;
    }

    $query .= " ORDER BY b.created_at DESC";

    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $bookings = $stmt->fetchAll();

    // Get stats with better error handling
    try {
        $total_stmt = $pdo->query("SELECT COUNT(*) as count FROM bookings");
        $total_bookings = $total_stmt ? $total_stmt->fetch()['count'] : 0;
    } catch (Exception $e) {
        $total_bookings = 0;
        error_log("Total bookings count error: " . $e->getMessage());
    }
    
    try {
        $pending_stmt = $pdo->query("SELECT COUNT(*) as count FROM bookings WHERE status = 'pending'");
        $pending_bookings = $pending_stmt ? $pending_stmt->fetch()['count'] : 0;
    } catch (Exception $e) {
        $pending_bookings = 0;
        error_log("Pending bookings count error: " . $e->getMessage());
    }
    
    try {
        $confirmed_stmt = $pdo->query("SELECT COUNT(*) as count FROM bookings WHERE status = 'confirmed'");
        $confirmed_bookings = $confirmed_stmt ? $confirmed_stmt->fetch()['count'] : 0;
    } catch (Exception $e) {
        $confirmed_bookings = 0;
        error_log("Confirmed bookings count error: " . $e->getMessage());
    }
    
    try {
        $cancelled_stmt = $pdo->query("SELECT COUNT(*) as count FROM bookings WHERE status = 'cancelled'");
        $cancelled_bookings = $cancelled_stmt ? $cancelled_stmt->fetch()['count'] : 0;
    } catch (Exception $e) {
        $cancelled_bookings = 0;
        error_log("Cancelled bookings count error: " . $e->getMessage());
    }

} catch (PDOException $e) {
    error_log("Manage Bookings Error: " . $e->getMessage());
    $errors[] = "Database error: " . $e->getMessage();
    
    // Check if it's a table doesn't exist error
    if (strpos($e->getMessage(), 'bookings') !== false || strpos($e->getMessage(), 'doesn\'t exist') !== false) {
        $errors[] = "The bookings table doesn't exist. Please run the database setup.";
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
    <title>Manage Bookings | NEXTFLIX ADMIN</title>
    
    <!-- Styles -->
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="../assets/js/jquery.min.js"></script>
    
    <style>
        /* Dashboard UI Styles */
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
        
        .notification-bell {
            position: relative;
            font-size: 20px;
            color: #ccc;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .notification-bell:hover {
            color: var(--netflix-red);
            transform: scale(1.1);
        }
        
        .notification-count {
            position: absolute;
            top: -8px;
            right: -8px;
            background: var(--netflix-red);
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            font-size: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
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
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }
        
        .stat-card {
            background: var(--netflix-dark);
            padding: 25px;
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
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(229, 9, 20, 0.2);
        }
        
        .stat-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 15px;
        }
        
        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            background: rgba(229, 9, 20, 0.1);
            color: var(--netflix-red);
        }
        
        .stat-trend {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 14px;
            color: #28a745;
        }
        
        .stat-info h3 {
            font-size: 14px;
            color: #888;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 8px;
        }
        
        .stat-number {
            font-size: 32px;
            font-weight: bold;
            color: white;
            display: block;
            margin-bottom: 5px;
        }
        
        .stat-description {
            font-size: 13px;
            color: #666;
        }
        
        /* Filters */
        .filters-card {
            background: var(--netflix-dark);
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 30px;
        }
        
        .filters-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        
        .form-control {
            background: #1a1a1a;
            border: 1px solid #333;
            color: white;
            border-radius: 8px;
            padding: 10px 15px;
        }
        
        .form-control:focus {
            background: #1a1a1a;
            border-color: var(--netflix-red);
            color: white;
            box-shadow: 0 0 0 0.2rem rgba(229, 9, 20, 0.25);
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
        
        /* Table Styles */
        .bookings-table {
            background: var(--netflix-dark);
            border-radius: 12px;
            overflow: hidden;
            margin-bottom: 30px;
        }
        
        .table {
            margin: 0;
            color: white;
        }
        
        .table thead th {
            background: var(--netflix-red);
            border: none;
            padding: 15px;
            font-weight: 600;
        }
        
        .table tbody td {
            background: var(--netflix-dark);
            border-color: #333;
            padding: 15px;
            vertical-align: middle;
        }
        
        .table tbody tr:hover td {
            background: rgba(255, 255, 255, 0.05);
        }
        
        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .status-pending { background: #ffc107; color: #000; }
        .status-confirmed { background: #28a745; color: white; }
        .status-cancelled { background: #dc3545; color: white; }
        
        /* Alert Styles */
        .alert {
            border-radius: 8px;
            border: none;
            margin-bottom: 20px;
        }
        
        .alert-success {
            background: #28a745;
            color: white;
        }
        
        .alert-danger {
            background: #dc3545;
            color: white;
        }
        
        /* Error Styles */
        .error-alert {
            background: #dc3545;
            color: white;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 5px solid #b02a37;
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
            
            .table-responsive {
                font-size: 14px;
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
                <a href="manage_bookings.php" class="nav-item active">
                    <i class="fas fa-ticket-alt"></i>
                    <span>Manage Bookings</span>
                    <?php if ($pending_bookings > 0): ?>
                        <span class="nav-badge"><?= htmlspecialchars($pending_bookings); ?></span>
                    <?php endif; ?>
                </a>
                <a href="manage_users.php" class="nav-item">
                    <i class="fas fa-users"></i>
                    <span>Manage Users</span>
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
                    <h1>Manage Bookings</h1>
                    <p>View, manage, and update booking status</p>
                </div>
                <div class="header-right">
                    <div class="notification-bell">
                        <i class="fas fa-bell"></i>
                        <?php if ($pending_bookings > 0): ?>
                            <span class="notification-count"><?= htmlspecialchars($pending_bookings); ?></span>
                        <?php endif; ?>
                    </div>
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
                <!-- Database Error Display -->
                <?php if (!empty($errors)): ?>
                    <div class="error-alert">
                        <i class="fas fa-exclamation-triangle"></i> 
                        <strong>Error:</strong> <?= htmlspecialchars($errors[0]); ?>
                        <br><small>Check if bookings table exists in database</small>
                    </div>
                <?php endif; ?>

                <!-- Flash Messages -->
                <?php if ($flash_success): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="fas fa-check-circle"></i> <?= htmlspecialchars($flash_success); ?>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if ($flash_error): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($flash_error); ?>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Stats -->
                <div class="stats-grid">
                    <div class="stat-card fade-in">
                        <div class="stat-header">
                            <div class="stat-icon">
                                <i class="fas fa-ticket-alt"></i>
                            </div>
                            <div class="stat-trend">
                                <i class="fas fa-arrow-up"></i>
                                <span>+15%</span>
                            </div>
                        </div>
                        <div class="stat-info">
                            <h3>Total Bookings</h3>
                            <span class="stat-number"><?= htmlspecialchars($total_bookings); ?></span>
                            <div class="stat-description">All bookings</div>
                        </div>
                    </div>
                    
                    <div class="stat-card fade-in">
                        <div class="stat-header">
                            <div class="stat-icon">
                                <i class="fas fa-clock"></i>
                            </div>
                            <div class="stat-trend">
                                <i class="fas fa-exclamation-triangle"></i>
                                <span><?= htmlspecialchars($pending_bookings); ?> pending</span>
                            </div>
                        </div>
                        <div class="stat-info">
                            <h3>Pending Bookings</h3>
                            <span class="stat-number"><?= htmlspecialchars($pending_bookings); ?></span>
                            <div class="stat-description">Need approval</div>
                        </div>
                    </div>
                    
                    <div class="stat-card fade-in">
                        <div class="stat-header">
                            <div class="stat-icon">
                                <i class="fas fa-check-circle"></i>
                            </div>
                            <div class="stat-trend">
                                <i class="fas fa-arrow-up"></i>
                                <span>+20%</span>
                            </div>
                        </div>
                        <div class="stat-info">
                            <h3>Confirmed</h3>
                            <span class="stat-number"><?= htmlspecialchars($confirmed_bookings); ?></span>
                            <div class="stat-description">Active bookings</div>
                        </div>
                    </div>
                </div>

                <!-- Filters -->
                <div class="filters-card slide-in">
                    <form method="GET" class="filters-grid">
                        <div>
                            <input type="text" name="search" class="form-control" 
                                   placeholder="Search by user, email, or booking ID..." value="<?= htmlspecialchars($search); ?>">
                        </div>
                        
                        <div>
                            <select name="status" class="form-control">
                                <option value="all">All Status</option>
                                <option value="pending" <?= $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="confirmed" <?= $status_filter === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                <option value="cancelled" <?= $status_filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                            </select>
                        </div>
                        
                        <div>
                            <input type="date" name="date" class="form-control" value="<?= htmlspecialchars($date_filter); ?>">
                        </div>
                        
                        <div>
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-search"></i> Search
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Bookings Table -->
                <div class="bookings-table slide-in">
                    <?php if (!empty($bookings) && count($bookings) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Booking ID</th>
                                        <th>User</th>
                                        <th>Email</th>
                                        <th>Seats</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                        <th>Booking Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($bookings as $booking): ?>
                                        <tr>
                                            <td><strong>#<?= htmlspecialchars($booking['id']); ?></strong></td>
                                            <td><?= htmlspecialchars($booking['user_name'] ?? 'N/A'); ?></td>
                                            <td><?= htmlspecialchars($booking['email'] ?? 'N/A'); ?></td>
                                            <td><?= htmlspecialchars($booking['seats_count'] ?? 'N/A'); ?> seats</td>
                                            <td>$<?= number_format($booking['total_amount'] ?? 0, 2); ?></td>
                                            <td>
                                                <span class="status-badge status-<?= htmlspecialchars($booking['status'] ?? 'pending'); ?>">
                                                    <?= ucfirst(htmlspecialchars($booking['status'] ?? 'Pending')); ?>
                                                </span>
                                            </td>
                                            <td><?= date('M j, Y g:i A', strtotime($booking['created_at'])); ?></td>
                                            <td>
                                                <div class="btn-group">
                                                    <?php if (($booking['status'] ?? '') === 'pending'): ?>
                                                        <a href="manage_bookings.php?action=update_status&id=<?= $booking['id']; ?>&status=confirmed" 
                                                           class="btn btn-success btn-sm" title="Confirm">
                                                            <i class="fas fa-check"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                    
                                                    <?php if (($booking['status'] ?? '') !== 'cancelled'): ?>
                                                        <a href="manage_bookings.php?action=update_status&id=<?= $booking['id']; ?>&status=cancelled" 
                                                           class="btn btn-warning btn-sm" title="Cancel"
                                                           onclick="return confirm('Are you sure you want to cancel this booking?')">
                                                            <i class="fas fa-times"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                    
                                                    <a href="manage_bookings.php?action=delete&id=<?= $booking['id']; ?>" 
                                                       class="btn btn-danger btn-sm"
                                                       onclick="return confirm('Are you sure you want to delete this booking?')"
                                                       title="Delete">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5 text-muted">
                            <i class="fas fa-ticket-alt fa-4x mb-3 opacity-50"></i>
                            <h3>No Bookings Found</h3>
                            <p><?= empty($errors) ? 'Try adjusting your search filters' : 'Database table might be missing'; ?></p>
                            <?php if (!empty($errors)): ?>
                                <div class="mt-3">
                                    <a href="create_tables.php" class="btn btn-warning">Create Database Tables</a>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <script src="../assets/js/bootstrap.bundle.min.js"></script>
    <script>
    $(document).ready(function() {
        // Add hover animations
        $('.stat-card').hover(
            function() {
                $(this).css('transform', 'translateY(-5px)');
            },
            function() {
                $(this).css('transform', 'translateY(0)');
            }
        );

        // Auto-dismiss alerts after 5 seconds
        setTimeout(function() {
            $('.alert').alert('close');
        }, 5000);
    });
    </script>
</body>
</html>