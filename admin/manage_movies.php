<?php
// admin/manage_movies.php

require_once '../includes/auth.php';
require_admin();
require_once '../includes/db.php';
require_once '../includes/functions.php';

$action = $_GET['action'] ?? '';
$movie_id = $_GET['id'] ?? 0;
$errors = [];
$success = '';

// Initialize variables
$movies = [];
$genres = ['Action', 'Comedy', 'Drama', 'Horror', 'Sci-Fi', 'Romance', 'Thriller', 'Adventure', 'Fantasy'];
$total_movies = 0;
$active_movies = 0;
$upcoming_movies = 0;
$edit_movie = null;

try {
    // Handle movie deletion
    if ($action === 'delete' && $movie_id) {
        $stmt = $pdo->prepare("SELECT * FROM movies WHERE id = ?");
        $stmt->execute([$movie_id]);
        $movie = $stmt->fetch();
        
        if ($movie) {
            // Check if movie has any shows before deletion
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM showtimes WHERE movie_id = ?");
            $stmt->execute([$movie_id]);
            $show_count = $stmt->fetchColumn();
            
            if ($show_count > 0) {
                $_SESSION['error'] = "Cannot delete movie! There are {$show_count} shows associated with this movie.";
            } else {
                $stmt = $pdo->prepare("DELETE FROM movies WHERE id = ?");
                $stmt->execute([$movie_id]);
                $_SESSION['success'] = "Movie '{$movie['title']}' deleted successfully!";
            }
        } else {
            $_SESSION['error'] = "Movie not found!";
        }
        header("Location: manage_movies.php");
        exit;
    }

    // Handle form submissions (add/edit)
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $genre = $_POST['genre'] ?? '';
        $duration = (int)($_POST['duration'] ?? 0);
        $release_date = $_POST['release_date'] ?? '';
        $director = trim($_POST['director'] ?? '');
        $cast = trim($_POST['cast'] ?? '');
        $rating = $_POST['rating'] ?? 'PG';
        $language = $_POST['language'] ?? 'English';
        $status = $_POST['status'] ?? 'now_showing';
        $movie_id = (int)($_POST['movie_id'] ?? 0);

        // Validation
        if (empty($title)) $errors[] = "Movie title is required";
        if (empty($description)) $errors[] = "Description is required";
        if (empty($genre)) $errors[] = "Genre is required";
        if ($duration <= 0) $errors[] = "Duration must be greater than 0";
        if (empty($release_date)) $errors[] = "Release date is required";

        // Process if no errors
        if (empty($errors)) {
            if ($movie_id > 0) {
                // Update existing movie
                $stmt = $pdo->prepare("UPDATE movies SET title=?, description=?, genre=?, duration=?, release_date=?, director=?, cast=?, rating=?, language=?, status=?, updated_at=NOW() WHERE id=?");
                $stmt->execute([$title, $description, $genre, $duration, $release_date, $director, $cast, $rating, $language, $status, $movie_id]);
                
                $success = "Movie '{$title}' updated successfully!";
            } else {
                // Add new movie
                $stmt = $pdo->prepare("INSERT INTO movies (title, description, genre, duration, release_date, director, cast, rating, language, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
                $stmt->execute([$title, $description, $genre, $duration, $release_date, $director, $cast, $rating, $language, $status]);
                
                $movie_id = $pdo->lastInsertId();
                $success = "Movie '{$title}' added successfully!";
            }
            
            // Log activity
            $admin_id = $_SESSION['admin_id'] ?? 1;
            logActivity($admin_id, $movie_id > 0 ? 'movie_edit' : 'movie_add', "Admin " . ($movie_id > 0 ? 'updated' : 'added') . " movie: {$title}");
            
            // Redirect after success
            $_SESSION['success'] = $success;
            header("Location: manage_movies.php");
            exit;
        }
    }

    // Get filter parameters
    $search = $_GET['search'] ?? '';
    $status_filter = $_GET['status'] ?? 'all';
    $genre_filter = $_GET['genre'] ?? 'all';

    // Build query with filters
    $query = "SELECT * FROM movies WHERE 1=1";
    $params = [];

    if (!empty($search)) {
        $query .= " AND (title LIKE ? OR director LIKE ? OR cast LIKE ?)";
        $search_term = "%$search%";
        $params[] = $search_term;
        $params[] = $search_term;
        $params[] = $search_term;
    }

    if ($status_filter !== 'all') {
        $query .= " AND status = ?";
        $params[] = $status_filter;
    }

    if ($genre_filter !== 'all') {
        $query .= " AND genre = ?";
        $params[] = $genre_filter;
    }

    $query .= " ORDER BY created_at DESC";

    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $movies = $stmt->fetchAll();

    // Get stats
    $total_movies = $pdo->query("SELECT COUNT(*) as count FROM movies")->fetch()['count'];
    $active_movies = $pdo->query("SELECT COUNT(*) as count FROM movies WHERE status = 'now_showing'")->fetch()['count'];
    $upcoming_movies = $pdo->query("SELECT COUNT(*) as count FROM movies WHERE status = 'upcoming'")->fetch()['count'];

    // Edit mode logic
    if ($action === 'edit' && $movie_id) {
        $stmt = $pdo->prepare("SELECT * FROM movies WHERE id = ?");
        $stmt->execute([$movie_id]);
        $edit_movie = $stmt->fetch();
        
        if (!$edit_movie) {
            $_SESSION['error'] = "Movie not found!";
            header("Location: manage_movies.php");
            exit;
        }
    }

} catch (PDOException $e) {
    error_log("Manage Movies Error: " . $e->getMessage());
    $errors[] = "Database error: " . $e->getMessage();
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
    <title><?= $edit_movie ? 'Edit Movie' : 'Manage Movies'; ?> | NEXTFLIX ADMIN</title>
    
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
        
        /* Form Styles */
        .form-card {
            background: var(--netflix-dark);
            border-radius: 12px;
            padding: 30px;
            margin-bottom: 30px;
            border: 1px solid #333;
        }
        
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
        
        .movies-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }
        
        /* Updated Movie Card Styles */
        .movie-card {
            background: var(--netflix-dark);
            border-radius: 12px;
            overflow: hidden;
            transition: all 0.3s ease;
            border: 1px solid #333;
            position: relative;
        }
        
        .movie-card:hover {
            transform: translateY(-8px);
            border-color: var(--netflix-red);
            box-shadow: 0 15px 40px rgba(229, 9, 20, 0.25);
        }
        
        .movie-header {
            padding: 20px 20px 15px;
            border-bottom: 1px solid #333;
            background: linear-gradient(135deg, rgba(229, 9, 20, 0.1), transparent);
        }
        
        .movie-title {
            font-size: 20px;
            font-weight: bold;
            margin-bottom: 8px;
            color: white;
            line-height: 1.3;
        }
        
        .movie-genre {
            color: var(--netflix-red);
            font-size: 14px;
            font-weight: 500;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .movie-status {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .status-now_showing {
            background: rgba(40, 167, 69, 0.2);
            color: #28a745;
            border: 1px solid rgba(40, 167, 69, 0.3);
        }
        
        .status-upcoming {
            background: rgba(255, 193, 7, 0.2);
            color: #ffc107;
            border: 1px solid rgba(255, 193, 7, 0.3);
        }
        
        .status-ended {
            background: rgba(108, 117, 125, 0.2);
            color: #6c757d;
            border: 1px solid rgba(108, 117, 125, 0.3);
        }
        
        .movie-details {
            padding: 20px;
        }
        
        .movie-meta {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            font-size: 14px;
        }
        
        .meta-item {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #ccc;
            font-size: 13px;
        }
        
        .meta-item i {
            color: var(--netflix-red);
            width: 16px;
        }
        
        .movie-description {
            color: #aaa;
            font-size: 14px;
            line-height: 1.5;
            margin-bottom: 20px;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .movie-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 20px;
            background: rgba(0, 0, 0, 0.3);
            border-top: 1px solid #333;
        }
        
        .movie-actions {
            display: flex;
            gap: 10px;
        }
        
        .btn-action {
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 6px;
            border: none;
        }
        
        .btn-edit {
            background: rgba(255, 193, 7, 0.15);
            color: #ffc107;
            border: 1px solid rgba(255, 193, 7, 0.3);
        }
        
        .btn-edit:hover {
            background: rgba(255, 193, 7, 0.25);
            color: #ffc107;
            transform: translateY(-2px);
        }
        
        .btn-delete {
            background: rgba(220, 53, 69, 0.15);
            color: #dc3545;
            border: 1px solid rgba(220, 53, 69, 0.3);
        }
        
        .btn-delete:hover {
            background: rgba(220, 53, 69, 0.25);
            color: #dc3545;
            transform: translateY(-2px);
        }
        
        .movie-release {
            color: #888;
            font-size: 12px;
            text-align: right;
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
            
            .movies-grid, .filters-grid {
                grid-template-columns: 1fr;
            }
            
            .movie-actions {
                flex-direction: column;
                width: 100%;
            }
            
            .btn-action {
                width: 100%;
                justify-content: center;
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
                <a href="manage_movies.php" class="nav-item active">
                    <i class="fas fa-film"></i>
                    <span>Manage Movies</span>
                    <span class="nav-badge"><?= $total_movies; ?></span>
                </a>
                <a href="manage_cinemas.php" class="nav-item">
                    <i class="fas fa-theater-masks"></i>
                    <span>Manage Cinemas</span>
                </a>
                <a href="manage_bookings.php" class="nav-item">
                    <i class="fas fa-ticket-alt"></i>
                    <span>Manage Bookings</span>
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
                    <h1><?= $edit_movie ? 'Edit Movie' : 'Manage Movies'; ?></h1>
                    <p><?= $edit_movie ? 'Update movie details' : 'Add, edit, and manage movies'; ?></p>
                </div>
                <div class="header-right">
                    <div class="notification-bell">
                        <i class="fas fa-bell"></i>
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
                <?php if (!empty($errors) && strpos($errors[0], 'Database error') !== false): ?>
                    <div class="error-alert">
                        <i class="fas fa-exclamation-triangle"></i> 
                        <strong>Database Error:</strong> <?= htmlspecialchars($errors[0]); ?>
                    </div>
                <?php endif; ?>

                <!-- Flash Messages -->
                <?php if ($flash_success): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <?= htmlspecialchars($flash_success); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if ($flash_error): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <?= htmlspecialchars($flash_error); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Form Errors -->
                <?php if (!empty($errors) && strpos($errors[0], 'Database error') === false): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                                <li><?= htmlspecialchars($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Add/Edit Movie Form -->
                <?php if ($action === 'add' || $edit_movie): ?>
                    <div class="form-card slide-in">
                        <h3>
                            <i class="fas fa-<?= $edit_movie ? 'edit' : 'plus'; ?>"></i>
                            <?= $edit_movie ? 'Edit Movie' : 'Add New Movie'; ?>
                        </h3>
                        
                        <form method="POST" class="row g-4">
                            <?php if ($edit_movie): ?>
                                <input type="hidden" name="movie_id" value="<?= $edit_movie['id']; ?>">
                            <?php endif; ?>
                            
                            <div class="col-md-6">
                                <label class="form-label">Movie Title *</label>
                                <input type="text" name="title" class="form-control" 
                                       value="<?= htmlspecialchars($edit_movie ? $edit_movie['title'] : ($_POST['title'] ?? '')); ?>" required>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">Genre *</label>
                                <select name="genre" class="form-control" required>
                                    <option value="">Select Genre</option>
                                    <?php foreach($genres as $genre): ?>
                                        <option value="<?= $genre; ?>" 
                                            <?= ($edit_movie ? $edit_movie['genre'] : ($_POST['genre'] ?? '')) === $genre ? 'selected' : ''; ?>>
                                            <?= $genre; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="col-12">
                                <label class="form-label">Description *</label>
                                <textarea name="description" class="form-control" rows="3" required><?= htmlspecialchars($edit_movie ? $edit_movie['description'] : ($_POST['description'] ?? '')); ?></textarea>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">Duration (minutes) *</label>
                                <input type="number" name="duration" class="form-control" 
                                       value="<?= $edit_movie ? $edit_movie['duration'] : ($_POST['duration'] ?? ''); ?>" min="1" required>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">Release Date *</label>
                                <input type="date" name="release_date" class="form-control" 
                                       value="<?= $edit_movie ? $edit_movie['release_date'] : ($_POST['release_date'] ?? ''); ?>" required>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">Director</label>
                                <input type="text" name="director" class="form-control" 
                                       value="<?= htmlspecialchars($edit_movie ? $edit_movie['director'] : ($_POST['director'] ?? '')); ?>">
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">Cast</label>
                                <input type="text" name="cast" class="form-control" 
                                       value="<?= htmlspecialchars($edit_movie ? $edit_movie['cast'] : ($_POST['cast'] ?? '')); ?>" placeholder="Actor 1, Actor 2, ...">
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">Rating</label>
                                <select name="rating" class="form-control">
                                    <option value="G" <?= ($edit_movie ? $edit_movie['rating'] : ($_POST['rating'] ?? '')) === 'G' ? 'selected' : ''; ?>>G</option>
                                    <option value="PG" <?= ($edit_movie ? $edit_movie['rating'] : ($_POST['rating'] ?? '')) === 'PG' ? 'selected' : ''; ?>>PG</option>
                                    <option value="PG-13" <?= ($edit_movie ? $edit_movie['rating'] : ($_POST['rating'] ?? '')) === 'PG-13' ? 'selected' : ''; ?>>PG-13</option>
                                    <option value="R" <?= ($edit_movie ? $edit_movie['rating'] : ($_POST['rating'] ?? '')) === 'R' ? 'selected' : ''; ?>>R</option>
                                </select>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">Language</label>
                                <input type="text" name="language" class="form-control" 
                                       value="<?= htmlspecialchars($edit_movie ? $edit_movie['language'] : ($_POST['language'] ?? 'English')); ?>">
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-control" required>
                                    <option value="now_showing" <?= ($edit_movie ? $edit_movie['status'] : ($_POST['status'] ?? '')) === 'now_showing' ? 'selected' : ''; ?>>Now Showing</option>
                                    <option value="upcoming" <?= ($edit_movie ? $edit_movie['status'] : ($_POST['status'] ?? '')) === 'upcoming' ? 'selected' : ''; ?>>Upcoming</option>
                                    <option value="ended" <?= ($edit_movie ? $edit_movie['status'] : ($_POST['status'] ?? '')) === 'ended' ? 'selected' : ''; ?>>Ended</option>
                                </select>
                            </div>
                            
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary me-3">
                                    <i class="fas fa-<?= $edit_movie ? 'save' : 'plus'; ?>"></i>
                                    <?= $edit_movie ? 'Update Movie' : 'Add Movie'; ?>
                                </button>
                                <a href="manage_movies.php" class="btn btn-secondary">
                                    <i class="fas fa-times"></i> Cancel
                                </a>
                            </div>
                        </form>
                    </div>
                <?php else: ?>
                    <!-- Stats -->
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
                                <span class="stat-number"><?= $total_movies; ?></span>
                                <div class="stat-description">In catalog</div>
                            </div>
                        </div>
                        
                        <div class="stat-card fade-in">
                            <div class="stat-header">
                                <div class="stat-icon">
                                    <i class="fas fa-check-circle"></i>
                                </div>
                                <div class="stat-trend">
                                    <i class="fas fa-arrow-up"></i>
                                    <span>+8%</span>
                                </div>
                            </div>
                            <div class="stat-info">
                                <h3>Now Showing</h3>
                                <span class="stat-number"><?= $active_movies; ?></span>
                                <div class="stat-description">Currently screening</div>
                            </div>
                        </div>
                        
                        <div class="stat-card fade-in">
                            <div class="stat-header">
                                <div class="stat-icon">
                                    <i class="fas fa-calendar-plus"></i>
                                </div>
                                <div class="stat-trend">
                                    <i class="fas fa-arrow-up"></i>
                                    <span>+15%</span>
                                </div>
                            </div>
                            <div class="stat-info">
                                <h3>Upcoming Movies</h3>
                                <span class="stat-number"><?= $upcoming_movies; ?></span>
                                <div class="stat-description">Coming soon</div>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Actions -->
                    <div class="form-card slide-in">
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
                            
                            <a href="manage_cinemas.php" class="action-card">
                                <div class="action-icon">
                                    <i class="fas fa-theater-masks"></i>
                                </div>
                                <h4>Manage Cinemas</h4>
                                <p>View and edit cinemas</p>
                            </a>
                            
                            <a href="manage_bookings.php" class="action-card">
                                <div class="action-icon">
                                    <i class="fas fa-ticket-alt"></i>
                                </div>
                                <h4>Manage Bookings</h4>
                                <p>View all bookings</p>
                            </a>
                            
                            <a href="dashboard.php" class="action-card">
                                <div class="action-icon">
                                    <i class="fas fa-tachometer-alt"></i>
                                </div>
                                <h4>Dashboard</h4>
                                <p>Back to overview</p>
                            </a>
                        </div>
                    </div>

                    <!-- Filters -->
                    <div class="filters-card slide-in">
                        <form method="GET" class="filters-grid">
                            <div>
                                <input type="text" name="search" class="form-control" 
                                       placeholder="Search movies..." value="<?= htmlspecialchars($search); ?>">
                            </div>
                            
                            <div>
                                <select name="status" class="form-control">
                                    <option value="all">All Status</option>
                                    <option value="now_showing" <?= $status_filter === 'now_showing' ? 'selected' : ''; ?>>Now Showing</option>
                                    <option value="upcoming" <?= $status_filter === 'upcoming' ? 'selected' : ''; ?>>Upcoming</option>
                                    <option value="ended" <?= $status_filter === 'ended' ? 'selected' : ''; ?>>Ended</option>
                                </select>
                            </div>
                            
                            <div>
                                <select name="genre" class="form-control">
                                    <option value="all">All Genres</option>
                                    <?php foreach($genres as $genre): ?>
                                        <option value="<?= $genre; ?>" 
                                            <?= $genre_filter === $genre ? 'selected' : ''; ?>>
                                            <?= $genre; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div>
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="fas fa-search"></i> Search
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Movies List -->
                    <?php if ($movies && count($movies) > 0): ?>
                        <div class="movies-grid">
                            <?php foreach($movies as $movie): ?>
                                <div class="movie-card slide-in">
                                    <div class="movie-header">
                                        <div class="movie-title"><?= htmlspecialchars($movie['title']); ?></div>
                                        <div class="movie-genre">
                                            <i class="fas fa-tag"></i>
                                            <?= htmlspecialchars($movie['genre']); ?>
                                        </div>
                                        <div class="movie-status status-<?= $movie['status']; ?>">
                                            <i class="fas fa-circle"></i> <?= ucfirst(str_replace('_', ' ', $movie['status'])); ?>
                                        </div>
                                    </div>
                                    
                                    <div class="movie-details">
                                        <div class="movie-meta">
                                            <div class="meta-item">
                                                <i class="fas fa-clock"></i>
                                                <?= $movie['duration']; ?> mins
                                            </div>
                                            <div class="meta-item">
                                                <i class="fas fa-star"></i>
                                                <?= $movie['rating']; ?>
                                            </div>
                                        </div>
                                        
                                        <div class="movie-description">
                                            <?= htmlspecialchars($movie['description']); ?>
                                        </div>
                                        
                                        <?php if ($movie['director']): ?>
                                            <div class="movie-meta">
                                                <div class="meta-item">
                                                    <i class="fas fa-user"></i>
                                                    <?= htmlspecialchars($movie['director']); ?>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="movie-footer">
                                        <div class="movie-actions">
                                            <a href="manage_movies.php?action=edit&id=<?= $movie['id']; ?>" class="btn-action btn-edit">
                                                <i class="fas fa-edit"></i> Edit
                                            </a>
                                            <a href="manage_movies.php?action=delete&id=<?= $movie['id']; ?>" 
                                               class="btn-action btn-delete"
                                               onclick="return confirm('Are you sure you want to delete this movie?')">
                                                <i class="fas fa-trash"></i> Delete
                                            </a>
                                        </div>
                                        <div class="movie-release">
                                            <?= date('M d, Y', strtotime($movie['release_date'])); ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5 text-muted slide-in">
                            <i class="fas fa-film fa-4x mb-3 opacity-50"></i>
                            <h3>No Movies Found</h3>
                            <p>Try adjusting your search filters or add a new movie</p>
                            <a href="manage_movies.php?action=add" class="btn btn-primary">
                                <i class="fas fa-plus"></i> Add New Movie
                            </a>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script src="../assets/js/bootstrap.bundle.min.js"></script>
    <script>
    $(document).ready(function() {
        // Add hover animations
        $('.stat-card, .movie-card, .action-card').hover(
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