<?php
require_once '../includes/auth.php';
require_admin();
require_once '../includes/db.php';
require_once '../includes/functions.php';

$action = $_GET['action'] ?? 'manage';
$cinema_id = $_GET['id'] ?? 0;
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? $action;
    
    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        $location = trim($_POST['location'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $premium_price = floatval($_POST['premium_price'] ?? 0);
        $regular_price = floatval($_POST['regular_price'] ?? 0);
        
        // Validation
        if (empty($name)) $errors[] = "Cinema name is required";
        if (empty($location)) $errors[] = "Location is required";
        if ($premium_price <= 0) $errors[] = "Premium price must be greater than 0";
        if ($regular_price <= 0) $errors[] = "Regular price must be greater than 0";
        if ($premium_price <= $regular_price) $errors[] = "Premium price must be greater than regular price";
        
        $image_name = null;
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            try {
                $upload_result = uploadPoster($_FILES['image']);
                if ($upload_result['success']) $image_name = $upload_result['filename'];
                else $errors[] = $upload_result['error'];
            } catch (Exception $e) {
                $errors[] = "Image upload failed: " . $e->getMessage();
            }
        } elseif (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $errors[] = "File upload error: " . getFileUploadError($_FILES['image']['error']);
        }
        
        if (empty($errors)) {
            try {
                $pdo->beginTransaction();
                
                $stmt = $pdo->prepare("INSERT INTO cinemas (name, location, description, image, premium_price, regular_price) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$name, $location, $description, $image_name, $premium_price, $regular_price]);
                
                $cinema_id = $pdo->lastInsertId();
                $default_screens = [
                    ['Screen 1', 10, 15, 'premium'],
                    ['Screen 2', 8, 12, 'standard'],
                    ['Screen 3', 8, 12, 'standard']
                ];
                
                foreach ($default_screens as $screen) {
                    $stmt = $pdo->prepare("INSERT INTO screens (cinema_id, name, rows_count, cols_count, screen_type) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$cinema_id, $screen[0], $screen[1], $screen[2], $screen[3]]);
                }
                
                $pdo->commit();
                logActivity($_SESSION['admin_id'] ?? 0, 'cinema_add', "Admin added new cinema: {$name}");
                $success = "Cinema '{$name}' added successfully!";
                $action = 'manage';
                
            } catch (PDOException $e) {
                $pdo->rollBack();
                // Delete uploaded image if transaction failed
                if ($image_name && file_exists("../assets/images/movies/{$image_name}")) {
                    unlink("../assets/images/movies/{$image_name}");
                }
                $errors[] = "Database error: " . $e->getMessage();
            } catch (Exception $e) {
                $pdo->rollBack();
                $errors[] = "Error: " . $e->getMessage();
            }
        }
    }
    elseif ($action === 'edit') {
        $name = trim($_POST['name'] ?? '');
        $location = trim($_POST['location'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $premium_price = floatval($_POST['premium_price'] ?? 0);
        $regular_price = floatval($_POST['regular_price'] ?? 0);
        $remove_image = isset($_POST['remove_image']);
        
        // Validation
        if (empty($name)) $errors[] = "Cinema name is required";
        if (empty($location)) $errors[] = "Location is required";
        if ($premium_price <= 0) $errors[] = "Premium price must be greater than 0";
        if ($regular_price <= 0) $errors[] = "Regular price must be greater than 0";
        if ($premium_price <= $regular_price) $errors[] = "Premium price must be greater than regular price";
        
        try {
            $stmt = $pdo->prepare("SELECT * FROM cinemas WHERE id = ?");
            $stmt->execute([$cinema_id]);
            $cinema = $stmt->fetch();
            
            if (!$cinema) {
                $errors[] = "Cinema not found";
            } else {
                $image_name = $cinema['image'];
                if ($remove_image && $image_name) {
                    try {
                        deleteMoviePoster($image_name);
                        $image_name = null;
                    } catch (Exception $e) {
                        $errors[] = "Failed to remove image: " . $e->getMessage();
                    }
                } elseif (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                    try {
                        $upload_result = uploadPoster($_FILES['image']);
                        if ($upload_result['success']) {
                            if ($image_name) {
                                try {
                                    deleteMoviePoster($image_name);
                                } catch (Exception $e) {
                                    // Log but don't stop process for old image deletion failure
                                    error_log("Failed to delete old image: " . $e->getMessage());
                                }
                            }
                            $image_name = $upload_result['filename'];
                        } else {
                            $errors[] = $upload_result['error'];
                        }
                    } catch (Exception $e) {
                        $errors[] = "Image upload failed: " . $e->getMessage();
                    }
                } elseif (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
                    $errors[] = "File upload error: " . getFileUploadError($_FILES['image']['error']);
                }
                
                if (empty($errors)) {
                    $stmt = $pdo->prepare("UPDATE cinemas SET name = ?, location = ?, description = ?, image = ?, premium_price = ?, regular_price = ?, updated_at = NOW() WHERE id = ?");
                    $stmt->execute([$name, $location, $description, $image_name, $premium_price, $regular_price, $cinema_id]);
                    
                    logActivity($_SESSION['admin_id'] ?? 0, 'cinema_edit', "Admin updated cinema: {$name}");
                    $success = "Cinema '{$name}' updated successfully!";
                    $action = 'manage';
                }
            }
        } catch (PDOException $e) {
            $errors[] = "Database error: " . $e->getMessage();
        }
    }
    elseif ($action === 'delete') {
        $confirm = $_POST['confirm'] ?? '';
        if ($confirm === 'yes') {
            try {
                $stmt = $pdo->prepare("SELECT * FROM cinemas WHERE id = ?");
                $stmt->execute([$cinema_id]);
                $cinema = $stmt->fetch();
                
                if ($cinema) {
                    $pdo->beginTransaction();
                    
                    // Check for active showtimes
                    $stmt = $pdo->prepare("SELECT COUNT(*) as active_count FROM showtimes WHERE cinema_id = ? AND show_date >= CURDATE()");
                    $stmt->execute([$cinema_id]);
                    $active_showtimes = $stmt->fetch()['active_count'];
                    
                    if ($active_showtimes > 0) {
                        $errors[] = "Cannot delete cinema with {$active_showtimes} active showtimes. Cancel showtimes first.";
                        $pdo->rollBack();
                    } else {
                        // Delete image file
                        if ($cinema['image']) {
                            try {
                                deleteMoviePoster($cinema['image']);
                            } catch (Exception $e) {
                                error_log("Failed to delete cinema image: " . $e->getMessage());
                            }
                        }
                        
                        // Delete cinema (cascades to screens via foreign key)
                        $stmt = $pdo->prepare("DELETE FROM cinemas WHERE id = ?");
                        $stmt->execute([$cinema_id]);
                        
                        logActivity($_SESSION['admin_id'] ?? 0, 'cinema_delete', "Admin deleted cinema: {$cinema['name']}");
                        $pdo->commit();
                        $success = "Cinema '{$cinema['name']}' deleted successfully!";
                    }
                } else {
                    $errors[] = "Cinema not found";
                }
                $action = 'manage';
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $errors[] = "Failed to delete cinema: " . $e->getMessage();
            }
        } else {
            $success = 'Cinema deletion cancelled';
            $action = 'manage';
        }
    }
}

$cinema = null;
$cinemas = [];
$total_cinemas = 0;
$total_screens = 0;
$active_showtimes = 0;
$locations = [];
$screens = [];

try {
    if ($action === 'manage') {
        $search = $_GET['search'] ?? '';
        $location_filter = $_GET['location'] ?? 'all';

        $query = "SELECT c.*, COUNT(DISTINCT s.id) as screen_count, COUNT(DISTINCT st.id) as showtime_count FROM cinemas c LEFT JOIN screens s ON c.id = s.cinema_id LEFT JOIN showtimes st ON c.id = st.cinema_id WHERE 1=1";
        $params = [];

        if (!empty($search)) {
            $query .= " AND (c.name LIKE ? OR c.location LIKE ? OR c.description LIKE ?)";
            $search_term = "%$search%";
            $params[] = $search_term;
            $params[] = $search_term;
            $params[] = $search_term;
        }

        $query .= " GROUP BY c.id ORDER BY c.created_at DESC";
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $cinemas = $stmt->fetchAll();

        $locations = $pdo->query("SELECT DISTINCT location FROM cinemas WHERE location IS NOT NULL ORDER BY location")->fetchAll();
        $total_cinemas = $pdo->query("SELECT COUNT(*) as count FROM cinemas")->fetch()['count'];
        $total_screens = $pdo->query("SELECT COUNT(*) as count FROM screens")->fetch()['count'];
        $active_showtimes = $pdo->query("SELECT COUNT(DISTINCT cinema_id) as count FROM showtimes WHERE show_date >= CURDATE()")->fetch()['count'];
    }
    elseif (in_array($action, ['edit', 'delete']) && $cinema_id) {
        $stmt = $pdo->prepare("SELECT * FROM cinemas WHERE id = ?");
        $stmt->execute([$cinema_id]);
        $cinema = $stmt->fetch();
        
        if (!$cinema) {
            $errors[] = "Cinema not found";
            $action = 'manage';
        }
        
        if ($action === 'edit') {
            $stmt = $pdo->prepare("SELECT * FROM screens WHERE cinema_id = ? ORDER BY name");
            $stmt->execute([$cinema_id]);
            $screens = $stmt->fetchAll();
        }
    }
} catch (PDOException $e) {
    $errors[] = "Database error: " . $e->getMessage();
}

$page_title = $action === 'add' ? 'Add Cinema' : ($action === 'edit' ? 'Edit Cinema' : ($action === 'delete' ? 'Delete Cinema' : 'Manage Cinemas'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?> | NEXTFLIX ADMIN</title>
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="../assets/js/jquery.min.js"></script>
    <style>
        /* Previous CSS styles remain exactly the same */
        :root { --netflix-red: #e50914; --netflix-dark: #141414; --netflix-black: #000; --netflix-gray: #2f2f2f; --netflix-light: #f5f5f5; }
        body { background: var(--netflix-black); color: white; font-family: 'Helvetica Neue', Arial, sans-serif; min-height: 100vh; overflow-x: hidden; }
        .admin-container { display: flex; min-height: 100vh; }
        .admin-sidebar { width: 260px; background: var(--netflix-dark); border-right: 1px solid #333; position: fixed; height: 100vh; z-index: 1000; }
        .sidebar-header { padding: 25px 20px; border-bottom: 1px solid #333; background: var(--netflix-black); }
        .logo { display: flex; align-items: center; gap: 12px; font-size: 22px; font-weight: bold; color: var(--netflix-red); }
        .sidebar-nav { padding: 20px 0; }
        .nav-item { display: flex; align-items: center; gap: 15px; padding: 15px 25px; color: #ccc; text-decoration: none; transition: all 0.3s ease; border-left: 4px solid transparent; }
        .nav-item:hover { background: rgba(255,255,255,0.1); color: white; border-left-color: var(--netflix-red); }
        .nav-item.active { background: var(--netflix-red); color: white; border-left-color: white; }
        .nav-badge { background: var(--netflix-red); color: white; border-radius: 12px; padding: 4px 10px; font-size: 12px; margin-left: auto; }
        .admin-main { flex: 1; margin-left: 260px; padding: 0; }
        .admin-header { background: var(--netflix-dark); padding: 20px 30px; border-bottom: 1px solid #333; display: flex; justify-content: space-between; align-items: center; position: sticky; top: 0; z-index: 100; }
        .header-left h1 { font-size: 28px; margin-bottom: 5px; background: linear-gradient(45deg, var(--netflix-red), #ff6b6b); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .dashboard-content { padding: 30px; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: var(--netflix-dark); padding: 20px; border-radius: 12px; border-left: 5px solid var(--netflix-red); transition: all 0.3s ease; position: relative; overflow: hidden; }
        .stat-card::before { content: ''; position: absolute; top: 0; left: 0; right: 0; height: 3px; background: linear-gradient(90deg, var(--netflix-red), transparent); }
        .stat-card:hover { transform: translateY(-3px); box-shadow: 0 8px 25px rgba(229, 9, 20, 0.2); }
        .stat-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px; }
        .stat-icon { width: 40px; height: 40px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 18px; background: rgba(229, 9, 20, 0.1); color: var(--netflix-red); }
        .filters-card, .content-card { background: var(--netflix-dark); border-radius: 12px; padding: 25px; margin-bottom: 25px; border: 1px solid #333; }
        .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 1px solid #333; }
        .filters-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; }
        .form-control { background: #1a1a1a; border: 1px solid #333; color: white; border-radius: 8px; padding: 10px 15px; }
        .form-control:focus { background: #1a1a1a; border-color: var(--netflix-red); color: white; box-shadow: 0 0 0 0.2rem rgba(229, 9, 20, 0.25); }
        .btn-primary { background: var(--netflix-red); border: none; border-radius: 8px; padding: 10px 20px; font-weight: 500; transition: all 0.3s ease; }
        .btn-primary:hover { background: #b2070f; transform: translateY(-2px); }
        .btn-outline-light { border: 1px solid #666; color: #ccc; border-radius: 8px; padding: 10px 20px; transition: all 0.3s ease; }
        .btn-outline-light:hover { border-color: var(--netflix-red); color: var(--netflix-red); background: transparent; }
        .cinemas-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(350px, 1fr)); gap: 25px; margin-bottom: 30px; }
        .cinema-card { background: var(--netflix-dark); border-radius: 12px; overflow: hidden; transition: all 0.3s ease; border: 1px solid #333; position: relative; }
        .cinema-card:hover { transform: translateY(-5px); box-shadow: 0 15px 35px rgba(229, 9, 20, 0.2); border-color: var(--netflix-red); }
        .cinema-image { height: 200px; overflow: hidden; position: relative; }
        .cinema-image img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.3s ease; }
        .cinema-card:hover .cinema-image img { transform: scale(1.05); }
        .cinema-stats { position: absolute; top: 10px; right: 10px; display: flex; gap: 8px; }
        .stat-badge { background: rgba(0, 0, 0, 0.8); color: white; padding: 6px 12px; border-radius: 20px; font-size: 12px; font-weight: bold; backdrop-filter: blur(10px); }
        .cinema-info { padding: 20px; }
        .cinema-title { font-size: 20px; font-weight: bold; margin-bottom: 8px; color: white; line-height: 1.3; }
        .cinema-location { display: flex; align-items: center; gap: 8px; color: #ff6b6b; font-size: 14px; margin-bottom: 12px; }
        .cinema-description { color: #ccc; font-size: 14px; line-height: 1.4; margin-bottom: 15px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
        .cinema-pricing { background: rgba(255, 255, 255, 0.05); border-radius: 8px; padding: 15px; margin-bottom: 15px; }
        .price-item { display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; }
        .price-label { color: #888; font-size: 14px; }
        .price-value { color: white; font-weight: bold; font-size: 16px; }
        .price-premium { color: #ffc107; }
        .price-regular { color: #28a745; }
        .cinema-actions { display: flex; gap: 8px; flex-wrap: wrap; }
        .btn-sm { padding: 6px 12px; font-size: 12px; border-radius: 6px; }
        .btn-success { background: #28a745; border: none; }
        .btn-warning { background: #ffc107; border: none; color: black; }
        .btn-danger { background: #dc3545; border: none; }
        .btn-info { background: #17a2b8; border: none; }
        .empty-state { text-align: center; padding: 60px 20px; color: #666; }
        .empty-state i { font-size: 64px; margin-bottom: 20px; opacity: 0.5; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        .fade-in { animation: fadeIn 0.6s ease-out; }
        .slide-in { animation: fadeIn 0.8s ease-out; }
        .slide-in-up { animation: fadeIn 0.6s ease-out; }
        @media (max-width: 1200px) { .admin-sidebar { width: 80px; } .admin-main { margin-left: 80px; } .nav-item span:not(.nav-badge) { display: none; } .logo span { display: none; } }
        @media (max-width: 768px) { .stats-grid, .cinemas-grid, .filters-grid { grid-template-columns: 1fr; } .admin-header { flex-direction: column; gap: 15px; text-align: center; } .dashboard-content { padding: 20px; } }
    </style>
</head>
<body>
    <div class="admin-container">
        <aside class="admin-sidebar">
            <div class="sidebar-header"><div class="logo"><i class="fas fa-film"></i><span>NEXTFLIX ADMIN</span></div></div>
            <nav class="sidebar-nav">
                <a href="dashboard.php" class="nav-item"><i class="fas fa-tachometer-alt"></i><span>Dashboard</span></a>
                <a href="manage_movies.php" class="nav-item"><i class="fas fa-film"></i><span>Manage Movies</span></a>
                <a href="cinema_management.php" class="nav-item <?= $action === 'manage' ? 'active' : ''; ?>"><i class="fas fa-theater-masks"></i><span>Manage Cinemas</span><span class="nav-badge"><?= $total_cinemas; ?></span></a>
                <a href="manage_bookings.php" class="nav-item"><i class="fas fa-ticket-alt"></i><span>Manage Bookings</span></a>
                <a href="manage_users.php" class="nav-item"><i class="fas fa-users"></i><span>Manage Users</span></a>
                <a href="manage_offers.php" class="nav-item"><i class="fas fa-tag"></i><span>Manage Offers</span></a>
            </nav>
        </aside>

        <main class="admin-main">
            <header class="admin-header">
                <div class="header-left">
                    <h1><?= htmlspecialchars($page_title) ?></h1>
                    <p><?= $action === 'add' ? 'Add a new cinema location' : ($action === 'edit' ? 'Update cinema information' : ($action === 'delete' ? 'Permanently remove cinema' : 'Add, edit, and manage cinema locations')) ?></p>
                </div>
                <div class="header-right">
                    <div class="admin-profile">
                        <div class="admin-avatar"><i class="fas fa-user-shield"></i></div>
                        <div class="admin-info">
                            <span class="admin-name"><?= htmlspecialchars($_SESSION['admin_name'] ?? 'Admin'); ?></span>
                            <span class="admin-role">Administrator</span>
                        </div>
                    </div>
                </div>
            </header>

            <div class="dashboard-content">
                <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?= htmlspecialchars($success); ?>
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

                <?php if ($action === 'manage'): ?>
                    <div class="stats-grid">
                        <div class="stat-card fade-in"><div class="stat-header"><div class="stat-icon"><i class="fas fa-theater-masks"></i></div></div><div class="stat-info"><h3>Total Cinemas</h3><span class="stat-number"><?= $total_cinemas; ?></span></div></div>
                        <div class="stat-card fade-in"><div class="stat-header"><div class="stat-icon"><i class="fas fa-tv"></i></div></div><div class="stat-info"><h3>Total Screens</h3><span class="stat-number"><?= $total_screens; ?></span></div></div>
                        <div class="stat-card fade-in"><div class="stat-header"><div class="stat-icon"><i class="fas fa-calendar-alt"></i></div></div><div class="stat-info"><h3>Active Cinemas</h3><span class="stat-number"><?= $active_showtimes; ?></span></div></div>
                        <div class="stat-card fade-in"><div class="stat-header"><div class="stat-icon"><i class="fas fa-plus"></i></div></div><div class="stat-info"><h3>Actions</h3><a href="cinema_management.php?action=add" class="btn btn-primary btn-sm">Add New Cinema</a></div></div>
                    </div>

                    <div class="filters-card slide-in">
                        <div class="filters-header"><h3><i class="fas fa-filter"></i> Filter Cinemas</h3></div>
                        <form method="GET" class="filters-grid">
                            <input type="hidden" name="action" value="manage">
                            <div class="form-group"><input type="text" name="search" class="form-control" placeholder="Search by name, location..." value="<?= htmlspecialchars($search ?? ''); ?>"></div>
                            <div class="form-group">
                                <select name="location" class="form-control">
                                    <option value="all">All Locations</option>
                                    <?php foreach($locations as $location): ?>
                                        <option value="<?= htmlspecialchars($location['location']); ?>" <?= ($location_filter ?? 'all') === $location['location'] ? 'selected' : ''; ?>><?= htmlspecialchars($location['location']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group"><button type="submit" class="btn btn-primary w-100"><i class="fas fa-search"></i> Apply Filters</button></div>
                            <div class="form-group"><a href="cinema_management.php" class="btn btn-outline-light w-100"><i class="fas fa-times"></i> Clear Filters</a></div>
                        </form>
                    </div>

                    <?php if ($cinemas): ?>
                        <div class="cinemas-grid slide-in">
                            <?php foreach($cinemas as $cinema): ?>
                                <div class="cinema-card">
                                    <div class="cinema-image">
                                        <?php if ($cinema['image']): ?>
                                            <img src="../assets/images/movies/<?= htmlspecialchars($cinema['image']); ?>" alt="<?= htmlspecialchars($cinema['name']); ?>">
                                        <?php else: ?>
                                            <div style="background: linear-gradient(45deg, #333, #555); height: 100%; display: flex; align-items: center; justify-content: center;"><i class="fas fa-theater-masks fa-3x text-muted"></i></div>
                                        <?php endif; ?>
                                        <div class="cinema-stats">
                                            <span class="stat-badge"><i class="fas fa-tv"></i> <?= $cinema['screen_count']; ?> screens</span>
                                            <span class="stat-badge"><i class="fas fa-film"></i> <?= $cinema['showtime_count']; ?> shows</span>
                                        </div>
                                    </div>
                                    <div class="cinema-info">
                                        <h3 class="cinema-title"><?= htmlspecialchars($cinema['name']); ?></h3>
                                        <div class="cinema-location"><i class="fas fa-map-marker-alt"></i><span><?= htmlspecialchars($cinema['location']); ?></span></div>
                                        <?php if ($cinema['description']): ?><p class="cinema-description"><?= htmlspecialchars($cinema['description']); ?></p><?php endif; ?>
                                        <div class="cinema-pricing">
                                            <div class="price-item"><span class="price-label">Premium Seats:</span><span class="price-value price-premium">$<?= number_format($cinema['premium_price'], 2); ?></span></div>
                                            <div class="price-item"><span class="price-label">Regular Seats:</span><span class="price-value price-regular">$<?= number_format($cinema['regular_price'], 2); ?></span></div>
                                        </div>
                                        <div class="cinema-actions">
                                            <a href="cinema_management.php?action=edit&id=<?= $cinema['id']; ?>" class="btn btn-warning btn-sm"><i class="fas fa-edit"></i> Edit</a>
                                            <a href="cinema_management.php?action=delete&id=<?= $cinema['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure? This will delete all associated screens and showtimes.')"><i class="fas fa-trash"></i> Delete</a>
                                            <a href="screen_manage.php?cinema_id=<?= $cinema['id']; ?>" class="btn btn-info btn-sm"><i class="fas fa-tv"></i> Screens</a>
                                            <a href="showtime_add.php?cinema_id=<?= $cinema['id']; ?>" class="btn btn-success btn-sm"><i class="fas fa-plus"></i> Showtime</a>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-theater-masks"></i>
                            <h3>No Cinemas Found</h3>
                            <p>Try adjusting your search filters or add a new cinema.</p>
                            <a href="cinema_management.php?action=add" class="btn btn-primary mt-3"><i class="fas fa-plus"></i> Add Your First Cinema</a>
                        </div>
                    <?php endif; ?>

                <?php elseif ($action === 'add'): ?>
                    <div class="content-card slide-in-up">
                        <div class="card-header"><h3>🎬 Add New Cinema</h3></div>
                        <div class="card-body">
                            <form method="POST" enctype="multipart/form-data" class="row g-4">
                                <input type="hidden" name="action" value="add">
                                <div class="col-md-6"><label class="form-label">Cinema Name *</label><input type="text" name="name" class="form-control bg-dark text-white" value="<?= htmlspecialchars($_POST['name'] ?? ''); ?>" required></div>
                                <div class="col-md-6"><label class="form-label">Location *</label><input type="text" name="location" class="form-control bg-dark text-white" value="<?= htmlspecialchars($_POST['location'] ?? ''); ?>" required></div>
                                <div class="col-12"><label class="form-label">Description</label><textarea name="description" class="form-control bg-dark text-white" rows="3"><?= htmlspecialchars($_POST['description'] ?? ''); ?></textarea></div>
                                <div class="col-md-6"><label class="form-label">Premium Price (PKR) *</label><input type="number" name="premium_price" step="0.01" class="form-control bg-dark text-white" value="<?= htmlspecialchars($_POST['premium_price'] ?? 1500); ?>" required></div>
                                <div class="col-md-6"><label class="form-label">Regular Price (PKR) *</label><input type="number" name="regular_price" step="0.01" class="form-control bg-dark text-white" value="<?= htmlspecialchars($_POST['regular_price'] ?? 800); ?>" required></div>
                                <div class="col-12"><label class="form-label">Cinema Image</label><input type="file" name="image" class="form-control bg-dark text-white" accept="image/*"></div>
                                <div class="col-12"><button type="submit" class="btn btn-success"><i class="fas fa-plus"></i> Add Cinema</button><a href="cinema_management.php" class="btn btn-secondary"><i class="fas fa-times"></i> Cancel</a></div>
                            </form>
                        </div>
                    </div>

                <?php elseif ($action === 'edit' && $cinema): ?>
                    <div class="content-card slide-in-up">
                        <div class="card-header"><h3>🎬 Edit Cinema</h3><span class="badge bg-primary">ID: <?= $cinema_id; ?></span></div>
                        <div class="card-body">
                            <form method="POST" enctype="multipart/form-data" class="row g-4">
                                <input type="hidden" name="action" value="edit">
                                <input type="hidden" name="id" value="<?= $cinema_id; ?>">
                                <div class="col-md-6"><label class="form-label">Cinema Name *</label><input type="text" name="name" class="form-control bg-dark text-white" value="<?= htmlspecialchars($cinema['name']); ?>" required></div>
                                <div class="col-md-6"><label class="form-label">Location *</label><input type="text" name="location" class="form-control bg-dark text-white" value="<?= htmlspecialchars($cinema['location']); ?>" required></div>
                                <div class="col-12"><label class="form-label">Description</label><textarea name="description" class="form-control bg-dark text-white" rows="3"><?= htmlspecialchars($cinema['description']); ?></textarea></div>
                                <div class="col-md-6"><label class="form-label">Premium Price (PKR) *</label><input type="number" name="premium_price" step="0.01" class="form-control bg-dark text-white" value="<?= htmlspecialchars($cinema['premium_price']); ?>" required></div>
                                <div class="col-md-6"><label class="form-label">Regular Price (PKR) *</label><input type="number" name="regular_price" step="0.01" class="form-control bg-dark text-white" value="<?= htmlspecialchars($cinema['regular_price']); ?>" required></div>
                                <div class="col-12">
                                    <label class="form-label">Current Image</label>
                                    <div class="mb-3">
                                        <?php if ($cinema['image']): ?>
                                            <img src="../assets/images/movies/<?= htmlspecialchars($cinema['image']); ?>" alt="<?= htmlspecialchars($cinema['name']); ?>" class="rounded" style="max-width: 300px;">
                                            <div class="form-check mt-2"><input class="form-check-input" type="checkbox" name="remove_image" id="remove_image"><label class="form-check-label" for="remove_image">Remove current image</label></div>
                                        <?php else: ?><p class="text-muted">No image uploaded</p><?php endif; ?>
                                    </div>
                                    <label class="form-label">Upload New Image</label><input type="file" name="image" class="form-control bg-dark text-white" accept="image/*">
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Update Cinema</button>
                                    <a href="cinema_management.php" class="btn btn-secondary"><i class="fas fa-times"></i> Cancel</a>
                                    <a href="cinema_management.php?action=delete&id=<?= $cinema_id; ?>" class="btn btn-danger ms-auto" onclick="return confirm('Are you sure? This action cannot be undone.')"><i class="fas fa-trash"></i> Delete Cinema</a>
                                </div>
                            </form>
                        </div>
                    </div>

                <?php elseif ($action === 'delete' && $cinema): ?>
                    <div class="content-card slide-in-up">
                        <div class="card-header bg-danger"><h3 class="text-white"><i class="fas fa-exclamation-triangle"></i> Confirm Deletion</h3></div>
                        <div class="card-body">
                            <div class="alert alert-danger">
                                <h4 class="alert-heading">Warning!</h4>
                                <p>You are about to delete: <strong><?= htmlspecialchars($cinema['name']); ?></strong></p>
                                <?php 
                                try {
                                    $stmt = $pdo->prepare("SELECT COUNT(*) as showtime_count FROM showtimes WHERE cinema_id = ? AND show_date >= CURDATE()");
                                    $stmt->execute([$cinema_id]);
                                    $active_showtimes = $stmt->fetch()['showtime_count'];
                                    if ($active_showtimes > 0): ?>
                                        <div class="alert alert-warning mt-3"><i class="fas fa-calendar-times"></i><strong>This cinema has <?= $active_showtimes; ?> upcoming showtimes!</strong></div>
                                    <?php endif;
                                } catch (PDOException $e) {
                                    echo '<div class="alert alert-warning mt-3"><i class="fas fa-exclamation-triangle"></i><strong>Unable to verify showtimes</strong></div>';
                                }
                                ?>
                                <p class="mb-0"><strong>This action cannot be undone.</strong></p>
                            </div>
                            <form method="POST">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $cinema_id; ?>">
                                <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="confirm" value="yes" id="confirmDelete" required><label class="form-check-label text-danger fw-bold" for="confirmDelete">I understand this cannot be undone</label></div>
                                <div class="d-flex gap-3"><button type="submit" class="btn btn-danger" id="deleteBtn" disabled><i class="fas fa-trash"></i> Delete Permanently</button><a href="cinema_management.php" class="btn btn-secondary"><i class="fas fa-times"></i> Cancel</a></div>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script src="../assets/js/bootstrap.bundle.min.js"></script>
    <script>
    $(document).ready(function() {
        $('select[name="location"]').change(function() { $(this).closest('form').submit(); });
        $('.cinema-card').hover(function() { $(this).css('transform', 'translateY(-5px)'); }, function() { $(this).css('transform', 'translateY(0)'); });
        $('#confirmDelete').change(function() { $('#deleteBtn').prop('disabled', !this.checked); });
        $('#deleteBtn').click(function(e) { if(!confirm('Are you absolutely sure?')) e.preventDefault(); });
    });
    </script>
</body>
</html>