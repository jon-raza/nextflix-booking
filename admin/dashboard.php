<?php
// admin/dashboard.php

require_once '../includes/auth.php';
require_admin();
require_once '../includes/db.php';
require_once '../includes/functions.php';

// Initialize variables
$stats_query = [];
$recent_activities = [];
$weekly_revenue = [];
$top_movies = [];
$error = '';

try {
    // Get all stats in single query for performance
    $stats_query = $pdo->query("
        SELECT 
            (SELECT COUNT(*) FROM movies) as total_movies,
            (SELECT COUNT(*) FROM users WHERE role = 'user') as total_users,
            (SELECT COUNT(*) FROM bookings) as total_bookings,
            (SELECT COUNT(*) FROM bookings WHERE status = 'pending') as pending_bookings,
            (SELECT COALESCE(SUM(final_amount), 0) FROM bookings WHERE status = 'accepted' AND payment_status = 'paid') as total_revenue,
            (SELECT COUNT(*) FROM cinemas) as total_cinemas,
            (SELECT COUNT(*) FROM showtimes WHERE show_date >= CURDATE()) as upcoming_shows,
            (SELECT COUNT(*) FROM offers WHERE is_active = 1) as active_offers
    ")->fetch();

    // Recent activities (CORRECTED QUERY)
    $recent_activities = $pdo->query("
        (SELECT 'booking' as type, b.id, u.name, m.title, b.created_at, b.status, NULL as action 
         FROM bookings b 
         JOIN users u ON b.user_id = u.id 
         JOIN showtimes s ON b.showtime_id = s.id
         JOIN movies m ON s.movie_id = m.id 
         ORDER BY b.created_at DESC LIMIT 3)
        
        UNION ALL 
        
        (SELECT 'user' as type, u.id, u.name, 'Registered' as title, u.created_at, 'success' as status, NULL as action 
         FROM users u 
         ORDER BY u.created_at DESC LIMIT 2)
         
        ORDER BY created_at DESC LIMIT 5
    ")->fetchAll();

    // Weekly revenue data for chart (CORRECTED QUERY)
    $weekly_revenue = $pdo->query("
        SELECT 
            DATE(created_at) as date,
            COALESCE(SUM(final_amount), 0) as revenue,
            COUNT(*) as bookings
        FROM bookings 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) 
        AND status = 'accepted'
        GROUP BY DATE(created_at)
        ORDER BY date
    ")->fetchAll();

    // Top movies by bookings (CORRECTED QUERY)
    $top_movies = $pdo->query("
        SELECT m.title, COUNT(b.id) as bookings_count, m.rating
        FROM movies m
        LEFT JOIN showtimes s ON m.id = s.movie_id
        LEFT JOIN bookings b ON s.id = b.showtime_id
        GROUP BY m.id
        ORDER BY bookings_count DESC
        LIMIT 5
    ")->fetchAll();

} catch (PDOException $e) {
    $error = "Database error: " . $e->getMessage();
    error_log("Dashboard Error: " . $e->getMessage());
}

// Default values if query fails
if (!$stats_query) {
    $stats_query = [
        'total_movies' => 0,
        'total_users' => 0,
        'total_bookings' => 0,
        'pending_bookings' => 0,
        'total_revenue' => 0,
        'total_cinemas' => 0,
        'upcoming_shows' => 0,
        'active_offers' => 0
    ];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | NEXTFLIX</title>
    
    <!-- Styles -->
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="../assets/js/jquery.min.js"></script>
    <script src="../assets/js/chart.min.js"></script>
    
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
        
        /* Content Grid */
        .content-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
            margin-bottom: 30px;
        }
        
        /* Charts & Activities */
        .chart-container, .activities-container {
            background: var(--netflix-dark);
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 30px;
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }
        
        .section-header h2 {
            font-size: 20px;
            color: white;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .section-header h2 i {
            color: var(--netflix-red);
        }
        
        .view-all {
            color: var(--netflix-red);
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .view-all:hover {
            text-decoration: underline;
        }
        
        /* Activities List */
        .activities-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        
        .activity-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        
        .activity-item:hover {
            background: rgba(255, 255, 255, 0.1);
            transform: translateX(5px);
        }
        
        .activity-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            background: var(--netflix-red);
            color: white;
        }
        
        .activity-details {
            flex: 1;
        }
        
        .activity-details p {
            margin: 0;
            color: #ccc;
            font-size: 14px;
        }
        
        .activity-details strong {
            color: white;
        }
        
        .activity-meta {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 5px;
        }
        
        .activity-time {
            font-size: 12px;
            color: #666;
        }
        
        /* Quick Actions */
        .quick-actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .action-card {
            background: var(--netflix-dark);
            padding: 25px;
            border-radius: 12px;
            text-decoration: none;
            color: white;
            transition: all 0.3s ease;
            border: 1px solid #333;
            text-align: center;
        }
        
        .action-card:hover {
            background: var(--netflix-red);
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(229, 9, 20, 0.3);
            border-color: var(--netflix-red);
        }
        
        .action-icon {
            width: 60px;
            height: 60px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin: 0 auto 15px;
            transition: all 0.3s ease;
        }
        
        .action-card:hover .action-icon {
            background: rgba(255, 255, 255, 0.2);
            transform: scale(1.1);
        }
        
        .action-card h4 {
            margin-bottom: 8px;
            font-size: 16px;
        }
        
        .action-card p {
            color: #888;
            font-size: 13px;
            margin: 0;
        }
        
        /* Responsive */
        @media (max-width: 1200px) {
            .content-grid {
                grid-template-columns: 1fr;
            }
            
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
        
        /* Chart Container */
        .chart-wrapper {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 8px;
            padding: 20px;
            margin-top: 15px;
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
                <a href="dashboard.php" class="nav-item active">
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
                    <?php if (isset($stats_query['pending_bookings']) && $stats_query['pending_bookings'] > 0): ?>
                        <span class="nav-badge"><?= $stats_query['pending_bookings']; ?></span>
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
                    <h1>Admin Dashboard</h1>
                    <p>Welcome back, <?= htmlspecialchars($_SESSION['admin_name'] ?? 'Admin'); ?>! Here's your overview.</p>
                </div>
                <div class="header-right">
                    <div class="notification-bell">
                        <i class="fas fa-bell"></i>
                        <?php if (isset($stats_query['pending_bookings']) && $stats_query['pending_bookings'] > 0): ?>
                            <span class="notification-count"><?= $stats_query['pending_bookings']; ?></span>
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
                <!-- Error Display -->
                <?php if ($error): ?>
                    <div class="error-alert">
                        <i class="fas fa-exclamation-triangle"></i> 
                        <strong>Error:</strong> <?= htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <!-- Stats Grid -->
                <div class="stats-grid">
                    <div class="stat-card fade-in">
                        <div class="stat-header">
                            <div class="stat-icon">
                                <i class="fas fa-film"></i>
                            </div>
                            <div class="stat-trend">
                                <i class="fas fa-arrow-up"></i>
                                <span>+12%</span>
                            </div>
                        </div>
                        <div class="stat-info">
                            <h3>Total Movies</h3>
                            <span class="stat-number"><?= $stats_query['total_movies'] ?? 0; ?></span>
                            <div class="stat-description">Active in catalog</div>
                        </div>
                    </div>
                    
                    <div class="stat-card fade-in">
                        <div class="stat-header">
                            <div class="stat-icon">
                                <i class="fas fa-users"></i>
                            </div>
                            <div class="stat-trend">
                                <i class="fas fa-arrow-up"></i>
                                <span>+8%</span>
                            </div>
                        </div>
                        <div class="stat-info">
                            <h3>Total Users</h3>
                            <span class="stat-number"><?= $stats_query['total_users'] ?? 0; ?></span>
                            <div class="stat-description">Registered users</div>
                        </div>
                    </div>
                    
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
                            <span class="stat-number"><?= $stats_query['total_bookings'] ?? 0; ?></span>
                            <div class="stat-description">All-time bookings</div>
                        </div>
                    </div>
                    
                    <div class="stat-card fade-in">
                        <div class="stat-header">
                            <div class="stat-icon">
                                <i class="fas fa-dollar-sign"></i>
                            </div>
                            <div class="stat-trend">
                                <i class="fas fa-arrow-up"></i>
                                <span>+20%</span>
                            </div>
                        </div>
                        <div class="stat-info">
                            <h3>Total Revenue</h3>
                            <span class="stat-number">$<?= number_format($stats_query['total_revenue'] ?? 0); ?></span>
                            <div class="stat-description">Total earnings</div>
                        </div>
                    </div>
                </div>

                <!-- Content Grid -->
                <div class="content-grid">
                    <!-- Recent Activities -->
                    <div class="activities-container slide-in">
                        <div class="section-header">
                            <h2><i class="fas fa-history"></i> Recent Activities</h2>
                            <a href="manage_bookings.php" class="view-all">View All</a>
                        </div>
                        <div class="activities-list">
                            <?php if ($recent_activities && count($recent_activities) > 0): ?>
                                <?php foreach($recent_activities as $activity): ?>
                                    <div class="activity-item">
                                        <div class="activity-icon">
                                            <i class="fas fa-<?= $activity['type'] == 'booking' ? 'ticket-alt' : 'user-plus'; ?>"></i>
                                        </div>
                                        <div class="activity-details">
                                            <p>
                                                <strong><?= htmlspecialchars($activity['name'] ?? 'Unknown'); ?></strong> 
                                                <?= $activity['type'] == 'booking' ? 'booked' : 'registered'; ?>
                                                <?php if (isset($activity['title']) && $activity['title'] != 'Registered'): ?>
                                                    <strong><?= htmlspecialchars($activity['title']); ?></strong>
                                                <?php endif; ?>
                                            </p>
                                            <div class="activity-meta">
                                                <span class="activity-time">
                                                    <?= isset($activity['created_at']) ? relative_time($activity['created_at']) : 'Recently'; ?>
                                                </span>
                                                <?php if (isset($activity['status']) && $activity['status'] != 'success'): ?>
                                                    <span class="badge <?= $activity['status'] == 'pending' ? 'bg-warning' : ($activity['status'] == 'accepted' ? 'bg-success' : 'bg-danger'); ?>">
                                                        <?= ucfirst($activity['status']); ?>
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="activity-item">
                                    <div class="activity-icon">
                                        <i class="fas fa-info-circle"></i>
                                    </div>
                                    <div class="activity-details">
                                        <p>No recent activities</p>
                                        <div class="activity-meta">
                                            <span class="activity-time">Just now</span>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- System Overview -->
                    <div class="chart-container slide-in">
                        <div class="section-header">
                            <h2><i class="fas fa-chart-bar"></i> System Overview</h2>
                        </div>
                        <div class="chart-wrapper">
                            <canvas id="systemChart" width="400" height="200"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="chart-container slide-in">
                    <div class="section-header">
                        <h2><i class="fas fa-bolt"></i> Quick Actions</h2>
                    </div>
                    <div class="quick-actions-grid">
                        <a href="manage_movies.php?action=add" class="action-card">
                            <div class="action-icon">
                                <i class="fas fa-plus"></i>
                            </div>
                            <h4>Add Movie</h4>
                            <p>Add new movie to catalog</p>
                        </a>
                        
                        <a href="manage_cinemas.php?action=add" class="action-card">
                            <div class="action-icon">
                                <i class="fas fa-theater-masks"></i>
                            </div>
                            <h4>Add Cinema</h4>
                            <p>Register new cinema</p>
                        </a>
                        
                        <a href="manage_bookings.php" class="action-card">
                            <div class="action-icon">
                                <i class="fas fa-ticket-alt"></i>
                            </div>
                            <h4>Manage Bookings</h4>
                            <p>View and manage bookings</p>
                            <?php if (isset($stats_query['pending_bookings']) && $stats_query['pending_bookings'] > 0): ?>
                                <div style="margin-top: 8px;">
                                    <span class="nav-badge"><?= $stats_query['pending_bookings']; ?> pending</span>
                                </div>
                            <?php endif; ?>
                        </a>
                        
                        <a href="manage_offers.php?action=add" class="action-card">
                            <div class="action-icon">
                                <i class="fas fa-tag"></i>
                            </div>
                            <h4>Create Offer</h4>
                            <p>Add promotional offers</p>
                        </a>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
    $(document).ready(function() {
        // Notification bell animation
        $('.notification-bell').click(function() {
            $(this).addClass('ringing');
            setTimeout(() => {
                $(this).removeClass('ringing');
            }, 1000);
        });

        // System Overview Chart
        const ctx = document.getElementById('systemChart').getContext('2d');
        const systemChart = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Movies', 'Users', 'Bookings', 'Revenue'],
                datasets: [{
                    data: [
                        <?= $stats_query['total_movies'] ?? 0; ?>,
                        <?= $stats_query['total_users'] ?? 0; ?>,
                        <?= $stats_query['total_bookings'] ?? 0; ?>,
                        <?= (($stats_query['total_revenue'] ?? 0) > 0 ? ($stats_query['total_revenue'] / 1000) : 1); ?>
                    ],
                    backgroundColor: [
                        '#e50914',
                        '#007bff', 
                        '#28a745',
                        '#ffc107'
                    ],
                    borderWidth: 2,
                    borderColor: '#141414'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            color: 'white',
                            font: {
                                size: 12
                            }
                        }
                    }
                }
            }
        });

        // Add hover animations
        $('.stat-card, .action-card').hover(
            function() {
                $(this).css('transform', 'translateY(-5px)');
            },
            function() {
                $(this).css('transform', 'translateY(0)');
            }
        );
    });
    </script>
</body>
</html>