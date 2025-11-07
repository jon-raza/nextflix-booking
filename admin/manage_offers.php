<?php
require_once '../includes/auth.php';
require_admin();
require_once '../includes/db.php';
require_once '../includes/functions.php';

$action = $_GET['action'] ?? '';
$offer_id = $_GET['id'] ?? 0;

if ($action === 'delete' && $offer_id) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM offers WHERE id = ?");
        $stmt->execute([$offer_id]);
        $offer = $stmt->fetch();
        
        if ($offer) {
            $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE offer_id = ?");
            $check_stmt->execute([$offer_id]);
            $usage_count = $check_stmt->fetchColumn();
            
            if ($usage_count > 0) {
                $_SESSION['error'] = "Cannot delete this offer. It is being used by $usage_count booking(s).";
            } else {
                $stmt = $pdo->prepare("DELETE FROM offers WHERE id = ?");
                $stmt->execute([$offer_id]);
                $_SESSION['success'] = "Offer '{$offer['title']}' deleted successfully!";
            }
        } else {
            $_SESSION['error'] = "Offer not found!";
        }
        
        header("Location: manage_offers.php");
        exit;
        
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error deleting offer: " . $e->getMessage();
        header("Location: manage_offers.php");
        exit;
    }
}

if ($action === 'toggle' && $offer_id) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM offers WHERE id = ?");
        $stmt->execute([$offer_id]);
        $offer = $stmt->fetch();
        
        if ($offer) {
            $new_status = $offer['is_active'] ? 0 : 1;
            $stmt = $pdo->prepare("UPDATE offers SET is_active = ? WHERE id = ?");
            $stmt->execute([$new_status, $offer_id]);
            
            $status_text = $new_status ? 'activated' : 'deactivated';
            $_SESSION['success'] = "Offer '{$offer['title']}' $status_text successfully!";
        }
        
        header("Location: manage_offers.php");
        exit;
        
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error updating offer: " . $e->getMessage();
        header("Location: manage_offers.php");
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $discount_percent = (int)($_POST['discount_percent'] ?? 0);
    $valid_till = $_POST['valid_till'] ?? '';
    $type = $_POST['type'] ?? 'temporary';
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $offer_id = (int)($_POST['offer_id'] ?? 0);

    $errors = [];
    if (empty($title)) $errors[] = "Offer title is required";
    if (empty($description)) $errors[] = "Description is required";
    if ($discount_percent < 0 || $discount_percent > 100) $errors[] = "Discount percent must be between 0 and 100";
    if ($type === 'temporary' && empty($valid_till)) $errors[] = "Valid till date is required for temporary offers";

    if (empty($errors)) {
        try {
            $valid_till_value = ($type === 'permanent') ? NULL : $valid_till;
            
            if ($offer_id > 0) {
                $stmt = $pdo->prepare("
                    UPDATE offers 
                    SET title = ?, description = ?, discount_percent = ?, 
                        valid_till = ?, type = ?, is_active = ?
                    WHERE id = ?
                ");
                
                $stmt->execute([
                    $title, $description, $discount_percent,
                    $valid_till_value, $type, $is_active, $offer_id
                ]);
                
                $_SESSION['success'] = "Offer '{$title}' updated successfully!";
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO offers (title, description, discount_percent, valid_till, type, is_active) 
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                
                $stmt->execute([
                    $title, $description, $discount_percent,
                    $valid_till_value, $type, $is_active
                ]);
                
                $_SESSION['success'] = "Offer '{$title}' added successfully!";
            }
            
            header("Location: manage_offers.php");
            exit;
            
        } catch (PDOException $e) {
            $_SESSION['error'] = "Database error: " . $e->getMessage();
            header("Location: manage_offers.php");
            exit;
        }
    } else {
        $_SESSION['error'] = implode('<br>', $errors);
        header("Location: manage_offers.php");
        exit;
    }
}

$search = $_GET['search'] ?? '';
$type_filter = $_GET['type'] ?? 'all';
$status_filter = $_GET['status'] ?? 'all';

$query = "SELECT * FROM offers WHERE 1=1";
$params = [];

if (!empty($search)) {
    $query .= " AND (title LIKE ? OR description LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
}

if ($type_filter !== 'all') {
    $query .= " AND type = ?";
    $params[] = $type_filter;
}

if ($status_filter !== 'all') {
    if ($status_filter === 'active') {
        $query .= " AND is_active = 1 AND (valid_till IS NULL OR valid_till >= CURDATE())";
    } elseif ($status_filter === 'expired') {
        $query .= " AND valid_till < CURDATE()";
    } elseif ($status_filter === 'inactive') {
        $query .= " AND is_active = 0";
    }
}

$query .= " ORDER BY created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$offers = $stmt->fetchAll();

$total_offers = $pdo->query("SELECT COUNT(*) as count FROM offers")->fetch()['count'];
$active_offers = $pdo->query("SELECT COUNT(*) as count FROM offers WHERE is_active = 1 AND (valid_till IS NULL OR valid_till >= CURDATE())")->fetch()['count'];
$permanent_offers = $pdo->query("SELECT COUNT(*) as count FROM offers WHERE type = 'permanent' AND is_active = 1")->fetch()['count'];

$flash_success = $_SESSION['success'] ?? '';
$flash_error = $_SESSION['error'] ?? '';
unset($_SESSION['success'], $_SESSION['error']);

$edit_offer = null;
if ($action === 'edit' && $offer_id) {
    $stmt = $pdo->prepare("SELECT * FROM offers WHERE id = ?");
    $stmt->execute([$offer_id]);
    $edit_offer = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $edit_offer ? 'Edit Offer' : 'Manage Offers'; ?> | NEXTFLIX ADMIN</title>
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="../assets/js/jquery.min.js"></script>
    <style>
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
        .offers-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(350px, 1fr)); gap: 25px; margin-bottom: 30px; }
        .offer-card { background: var(--netflix-dark); border-radius: 12px; overflow: hidden; transition: all 0.3s ease; border: 1px solid #333; position: relative; }
        .offer-card:hover { transform: translateY(-5px); box-shadow: 0 15px 35px rgba(229, 9, 20, 0.2); border-color: var(--netflix-red); }
        .offer-header { background: linear-gradient(135deg, #28a745, #20c997); padding: 20px; position: relative; overflow: hidden; }
        .offer-card.permanent .offer-header { background: linear-gradient(135deg, #007bff, #0056b3); }
        .offer-card.expired .offer-header { background: linear-gradient(135deg, #6c757d, #495057); }
        .offer-card.inactive .offer-header { background: linear-gradient(135deg, #dc3545, #c82333); }
        .offer-badge { position: absolute; top: 15px; right: 15px; padding: 6px 12px; border-radius: 20px; font-size: 12px; font-weight: bold; text-transform: uppercase; background: rgba(0, 0, 0, 0.8); color: white; }
        .offer-title { font-size: 22px; font-weight: bold; margin-bottom: 10px; color: white; }
        .offer-description { font-size: 14px; opacity: 0.9; margin-bottom: 15px; }
        .offer-info { padding: 20px; }
        .offer-stats { display: grid; grid-template-columns: repeat(2, 1fr); gap: 15px; margin-bottom: 20px; }
        .stat-item { text-align: center; padding: 12px; background: rgba(255, 255, 255, 0.05); border-radius: 8px; }
        .stat-value { font-size: 18px; font-weight: bold; color: var(--netflix-red); display: block; }
        .stat-label { font-size: 12px; color: #888; text-transform: uppercase; letter-spacing: 1px; }
        .offer-details { margin-bottom: 20px; }
        .detail-item { display: flex; justify-content: space-between; align-items: center; padding: 8px 0; border-bottom: 1px solid #333; }
        .detail-item:last-child { border-bottom: none; }
        .detail-label { color: #888; font-size: 14px; }
        .detail-value { font-weight: 600; font-size: 14px; }
        .discount-badge { background: #28a745; color: white; padding: 4px 12px; border-radius: 20px; font-size: 14px; font-weight: bold; }
        .offer-actions { display: flex; gap: 8px; flex-wrap: wrap; }
        .btn-sm { padding: 6px 12px; font-size: 12px; border-radius: 6px; flex: 1; min-width: 80px; }
        .btn-success { background: #28a745; border: none; }
        .btn-warning { background: #ffc107; border: none; color: black; }
        .btn-danger { background: #dc3545; border: none; }
        .btn-info { background: #17a2b8; border: none; }
        .type-badge { padding: 4px 12px; border-radius: 20px; font-size: 0.8rem; font-weight: bold; text-transform: uppercase; }
        .type-temporary { background: #f39c12; color: black; }
        .type-permanent { background: #27ae60; color: white; }
        .type-subscription { background: #9b59b6; color: white; }
        .status-badge { padding: 4px 12px; border-radius: 20px; font-size: 0.8rem; font-weight: bold; }
        .status-active { background: #28a745; color: white; }
        .status-inactive { background: #6c757d; color: white; }
        .empty-state { text-align: center; padding: 60px 20px; color: #666; }
        .empty-state i { font-size: 64px; margin-bottom: 20px; opacity: 0.5; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        .fade-in { animation: fadeIn 0.6s ease-out; }
        .slide-in { animation: fadeIn 0.8s ease-out; }
        @media (max-width: 1200px) { .admin-sidebar { width: 80px; } .admin-main { margin-left: 80px; } .nav-item span:not(.nav-badge) { display: none; } .logo span { display: none; } }
        @media (max-width: 768px) { .stats-grid, .offers-grid, .filters-grid { grid-template-columns: 1fr; } .admin-header { flex-direction: column; gap: 15px; text-align: center; } .dashboard-content { padding: 20px; } }
    </style>
</head>
<body>
    <div class="admin-container">
        <aside class="admin-sidebar">
            <div class="sidebar-header"><div class="logo"><i class="fas fa-film"></i><span>NEXTFLIX ADMIN</span></div></div>
            <nav class="sidebar-nav">
                <a href="dashboard.php" class="nav-item"><i class="fas fa-tachometer-alt"></i><span>Dashboard</span></a>
                <a href="manage_movies.php" class="nav-item"><i class="fas fa-film"></i><span>Manage Movies</span></a>
                <a href="manage_cinemas.php" class="nav-item"><i class="fas fa-theater-masks"></i><span>Manage Cinemas</span></a>
                <a href="manage_bookings.php" class="nav-item"><i class="fas fa-ticket-alt"></i><span>Manage Bookings</span></a>
                <a href="manage_users.php" class="nav-item"><i class="fas fa-users"></i><span>Manage Users</span></a>
                <a href="manage_offers.php" class="nav-item active"><i class="fas fa-tag"></i><span>Manage Offers</span><span class="nav-badge"><?= $total_offers; ?></span></a>
            </nav>
        </aside>

        <main class="admin-main">
            <header class="admin-header">
                <div class="header-left">
                    <h1><?= $edit_offer ? 'Edit Offer' : 'Manage Offers'; ?></h1>
                    <p><?= $edit_offer ? 'Update promotional offer details' : 'Create and manage promotional offers & discounts'; ?></p>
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

                <?php if ($action === 'add' || $edit_offer): ?>
                    <div class="content-card slide-in">
                        <div class="card-header"><h3><?= $edit_offer ? 'Edit Offer' : 'Add New Offer'; ?></h3></div>
                        <div class="card-body">
                            <form method="POST" class="row g-4">
                                <?php if ($edit_offer): ?><input type="hidden" name="offer_id" value="<?= $edit_offer['id']; ?>"><?php endif; ?>
                                <div class="col-md-6"><label class="form-label">Offer Title *</label><input type="text" name="title" class="form-control" value="<?= htmlspecialchars($edit_offer ? $edit_offer['title'] : ($_POST['title'] ?? '')); ?>" required></div>
                                <div class="col-md-6"><label class="form-label">Offer Type *</label><select name="type" class="form-select" id="offerType" required>
                                    <option value="temporary" <?= ($edit_offer ? $edit_offer['type'] : ($_POST['type'] ?? 'temporary')) === 'temporary' ? 'selected' : ''; ?>>Temporary Offer</option>
                                    <option value="permanent" <?= ($edit_offer ? $edit_offer['type'] : ($_POST['type'] ?? 'temporary')) === 'permanent' ? 'selected' : ''; ?>>Permanent Offer</option>
                                    <option value="subscription" <?= ($edit_offer ? $edit_offer['type'] : ($_POST['type'] ?? 'temporary')) === 'subscription' ? 'selected' : ''; ?>>Subscription Offer</option>
                                </select></div>
                                <div class="col-12"><label class="form-label">Description *</label><textarea name="description" class="form-control" rows="3" required><?= htmlspecialchars($edit_offer ? $edit_offer['description'] : ($_POST['description'] ?? '')); ?></textarea></div>
                                <div class="col-md-6"><label class="form-label">Discount Percentage *</label><input type="number" name="discount_percent" class="form-control" value="<?= $edit_offer ? $edit_offer['discount_percent'] : ($_POST['discount_percent'] ?? 0); ?>" min="0" max="100" required></div>
                                <div class="col-md-6" id="validTillField"><label class="form-label">Valid Till *</label><input type="date" name="valid_till" class="form-control" value="<?= $edit_offer ? ($edit_offer['valid_till'] ? htmlspecialchars($edit_offer['valid_till']) : '') : ($_POST['valid_till'] ?? ''); ?>" min="<?= date('Y-m-d'); ?>"></div>
                                <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" id="is_active" <?= ($edit_offer ? $edit_offer['is_active'] : ($_POST['is_active'] ?? 1)) ? 'checked' : ''; ?>><label class="form-check-label" for="is_active">Activate this offer</label></div></div>
                                <div class="col-12"><button type="submit" class="btn btn-success"><?= $edit_offer ? 'Update Offer' : 'Create Offer'; ?></button><a href="manage_offers.php" class="btn btn-secondary">Cancel</a><?php if ($edit_offer): ?><a href="manage_offers.php?action=delete&id=<?= $edit_offer['id']; ?>" class="btn btn-danger ms-auto" onclick="return confirm('Are you sure? This action cannot be undone.')">Delete Offer</a><?php endif; ?></div>
                            </form>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="stats-grid">
                        <div class="stat-card fade-in"><div class="stat-header"><div class="stat-icon"><i class="fas fa-tag"></i></div></div><div class="stat-info"><h3>Total Offers</h3><span class="stat-number"><?= $total_offers; ?></span></div></div>
                        <div class="stat-card fade-in"><div class="stat-header"><div class="stat-icon"><i class="fas fa-bolt"></i></div></div><div class="stat-info"><h3>Active Offers</h3><span class="stat-number"><?= $active_offers; ?></span></div></div>
                        <div class="stat-card fade-in"><div class="stat-header"><div class="stat-icon"><i class="fas fa-infinity"></i></div></div><div class="stat-info"><h3>Permanent Offers</h3><span class="stat-number"><?= $permanent_offers; ?></span></div></div>
                    </div>

                    <div class="filters-card slide-in">
                        <div class="filters-header"><h3><i class="fas fa-filter"></i> Filter Offers</h3></div>
                        <form method="GET" class="filters-grid">
                            <div class="form-group"><input type="text" name="search" class="form-control" placeholder="Search by title, description..." value="<?= htmlspecialchars($search); ?>"></div>
                            <div class="form-group"><select name="type" class="form-control"><option value="all">All Types</option><option value="temporary" <?= $type_filter === 'temporary' ? 'selected' : ''; ?>>Temporary</option><option value="permanent" <?= $type_filter === 'permanent' ? 'selected' : ''; ?>>Permanent</option><option value="subscription" <?= $type_filter === 'subscription' ? 'selected' : ''; ?>>Subscription</option></select></div>
                            <div class="form-group"><select name="status" class="form-control"><option value="all">All Status</option><option value="active" <?= $status_filter === 'active' ? 'selected' : ''; ?>>Active</option><option value="expired" <?= $status_filter === 'expired' ? 'selected' : ''; ?>>Expired</option><option value="inactive" <?= $status_filter === 'inactive' ? 'selected' : ''; ?>>Inactive</option></select></div>
                            <div class="form-group"><button type="submit" class="btn btn-primary w-100"><i class="fas fa-search"></i> Apply Filters</button></div>
                            <div class="form-group"><a href="manage_offers.php" class="btn btn-outline-light w-100"><i class="fas fa-times"></i> Clear Filters</a></div>
                        </form>
                    </div>

                    <div class="filters-card slide-in">
                        <div class="filters-header"><h3><i class="fas fa-plus"></i> Quick Actions</h3></div>
                        <div class="filters-grid"><div class="form-group"><a href="manage_offers.php?action=add" class="btn btn-primary w-100"><i class="fas fa-plus-circle"></i> Add New Offer</a></div></div>
                    </div>

                    <div class="slide-in">
                        <?php if ($offers): ?>
                            <div class="offers-grid">
                                <?php foreach($offers as $offer): 
                                    $card_class = '';
                                    if (!$offer['is_active']) $card_class = 'inactive';
                                    elseif ($offer['valid_till'] && strtotime($offer['valid_till']) < time()) $card_class = 'expired';
                                    elseif ($offer['type'] === 'permanent') $card_class = 'permanent';
                                    elseif ($offer['type'] === 'subscription') $card_class = 'permanent';
                                ?>
                                    <div class="offer-card <?= $card_class; ?>">
                                        <div class="offer-header">
                                            <span class="offer-badge type-<?= $offer['type']; ?>"><?= ucfirst($offer['type']); ?></span>
                                            <h3 class="offer-title"><?= htmlspecialchars($offer['title']); ?></h3>
                                            <p class="offer-description"><?= htmlspecialchars($offer['description']); ?></p>
                                        </div>
                                        <div class="offer-info">
                                            <div class="offer-stats">
                                                <div class="stat-item"><span class="stat-value"><?= $offer['discount_percent']; ?>%</span><span class="stat-label">Discount</span></div>
                                                <div class="stat-item"><span class="stat-value"><?= $offer['used_count'] ?? 0; ?></span><span class="stat-label">Times Used</span></div>
                                            </div>
                                            <div class="offer-details">
                                                <div class="detail-item"><span class="detail-label">Type:</span><span class="type-badge type-<?= $offer['type']; ?>"><?= ucfirst($offer['type']); ?></span></div>
                                                <div class="detail-item"><span class="detail-label">Discount:</span><span class="discount-badge"><?= $offer['discount_percent']; ?>% OFF</span></div>
                                                <div class="detail-item"><span class="detail-label">Valid Till:</span><span class="detail-value <?= $offer['valid_till'] && strtotime($offer['valid_till']) < time() ? 'status-expired' : 'status-active'; ?>"><?= $offer['valid_till'] ? date('M j, Y', strtotime($offer['valid_till'])) : 'Forever'; ?></span></div>
                                                <div class="detail-item"><span class="detail-label">Status:</span><span class="detail-value <?= $offer['is_active'] ? 'status-active' : 'status-inactive'; ?>"><?= $offer['is_active'] ? 'Active' : 'Inactive'; ?></span></div>
                                            </div>
                                            <div class="offer-actions">
                                                <a href="manage_offers.php?action=edit&id=<?= $offer['id']; ?>" class="btn btn-warning btn-sm"><i class="fas fa-edit"></i> Edit</a>
                                                <?php if ($offer['is_active']): ?><a href="manage_offers.php?action=toggle&id=<?= $offer['id']; ?>" class="btn btn-secondary btn-sm"><i class="fas fa-pause"></i> Deactivate</a>
                                                <?php else: ?><a href="manage_offers.php?action=toggle&id=<?= $offer['id']; ?>" class="btn btn-success btn-sm"><i class="fas fa-play"></i> Activate</a><?php endif; ?>
                                                <a href="manage_offers.php?action=delete&id=<?= $offer['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure? This action cannot be undone.')"><i class="fas fa-trash"></i> Delete</a>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="fas fa-tag"></i>
                                <h3>No Offers Found</h3>
                                <p>Try adjusting your search filters or create your first offer.</p>
                                <a href="manage_offers.php?action=add" class="btn btn-primary mt-3"><i class="fas fa-plus"></i> Create Your First Offer</a>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script src="../assets/js/bootstrap.bundle.min.js"></script>
    <script>
    $(document).ready(function() {
        function toggleValidTillField() {
            const offerType = document.getElementById('offerType').value;
            const validTillField = document.getElementById('validTillField');
            if (offerType === 'permanent') {
                validTillField.style.display = 'none';
            } else {
                validTillField.style.display = 'block';
            }
        }
        
        <?php if ($action === 'add' || $edit_offer): ?>
            document.getElementById('offerType').addEventListener('change', toggleValidTillField);
            toggleValidTillField();
        <?php endif; ?>
    });
    </script>
</body>
</html>