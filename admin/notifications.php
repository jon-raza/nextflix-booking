<?php
// admin/notifications.php
require_once '../includes/db.php';
require_once '../includes/auth.php';
requireAdmin();

// Handle notification actions
if (isset($_POST['action'])) {
    $action = $_POST['action'];
    
    try {
        switch ($action) {
            case 'mark_all_read':
                $stmt = $pdo->prepare("UPDATE notifications SET is_read = TRUE WHERE is_read = FALSE");
                $stmt->execute();
                $_SESSION['success'] = "All notifications marked as read!";
                break;
                
            case 'clear_all':
                $stmt = $pdo->prepare("DELETE FROM notifications");
                $stmt->execute();
                $_SESSION['success'] = "All notifications cleared!";
                break;
                
            case 'delete_selected':
                if (!empty($_POST['selected_notifications'])) {
                    $placeholders = str_repeat('?,', count($_POST['selected_notifications']) - 1) . '?';
                    $stmt = $pdo->prepare("DELETE FROM notifications WHERE id IN ($placeholders)");
                    $stmt->execute($_POST['selected_notifications']);
                    $_SESSION['success'] = "Selected notifications deleted successfully!";
                }
                break;
                
            case 'send_notification':
                $user_id = $_POST['user_id'];
                $title = trim($_POST['title']);
                $message = trim($_POST['message']);
                $type = $_POST['type'];
                $priority = $_POST['priority'] ?? 'medium';
                
                if (empty($title) || empty($message)) {
                    $_SESSION['error'] = "Title and message are required.";
                } else {
                    if ($user_id === 'all') {
                        // Send to all users
                        $users = $pdo->query("SELECT id FROM users WHERE role = 'user'")->fetchAll();
                        $sent_count = 0;
                        foreach ($users as $user) {
                            $stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, type, priority) VALUES (?, ?, ?, ?, ?)");
                            $stmt->execute([$user['id'], $title, $message, $type, $priority]);
                            $sent_count++;
                        }
                        $_SESSION['success'] = "Notification sent to {$sent_count} users!";
                    } else {
                        // Send to specific user
                        $stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, type, priority) VALUES (?, ?, ?, ?, ?)");
                        $stmt->execute([$user_id, $title, $message, $type, $priority]);
                        $_SESSION['success'] = "Notification sent successfully!";
                    }
                    
                    // Log activity
                    logActivity($_SESSION['admin_id'], 'notification_sent', "Sent notification: {$title}");
                }
                break;
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error: " . $e->getMessage();
    }
    
    header('Location: notifications.php');
    exit;
}

// Handle GET actions
if (isset($_GET['action'])) {
    $action = $_GET['action'];
    $id = $_GET['id'] ?? null;
    
    try {
        switch ($action) {
            case 'mark_read':
                $stmt = $pdo->prepare("UPDATE notifications SET is_read = TRUE WHERE id = ?");
                $stmt->execute([$id]);
                $_SESSION['success'] = "Notification marked as read!";
                break;
                
            case 'mark_unread':
                $stmt = $pdo->prepare("UPDATE notifications SET is_read = FALSE WHERE id = ?");
                $stmt->execute([$id]);
                $_SESSION['success'] = "Notification marked as unread!";
                break;
                
            case 'delete':
                $stmt = $pdo->prepare("DELETE FROM notifications WHERE id = ?");
                $stmt->execute([$id]);
                $_SESSION['success'] = "Notification deleted successfully!";
                break;
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error: " . $e->getMessage();
    }
    
    header('Location: notifications.php');
    exit;
}

// Get filter parameters
$filter_type = $_GET['type'] ?? 'all';
$filter_status = $_GET['status'] ?? 'all';
$filter_priority = $_GET['priority'] ?? 'all';
$search = $_GET['search'] ?? '';

// Build query with filters
$query = "
    SELECT n.*, u.name as user_name, u.email as user_email 
    FROM notifications n 
    LEFT JOIN users u ON n.user_id = u.id 
    WHERE 1=1
";
$params = [];

if ($filter_type !== 'all') {
    $query .= " AND n.type = ?";
    $params[] = $filter_type;
}

if ($filter_status !== 'all') {
    if ($filter_status === 'read') {
        $query .= " AND n.is_read = TRUE";
    } else {
        $query .= " AND n.is_read = FALSE";
    }
}

if ($filter_priority !== 'all') {
    $query .= " AND n.priority = ?";
    $params[] = $filter_priority;
}

if (!empty($search)) {
    $query .= " AND (n.title LIKE ? OR n.message LIKE ? OR u.name LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

$query .= " ORDER BY n.created_at DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$notifications = $stmt->fetchAll();

// Get statistics
$stats = [
    'total' => $pdo->query("SELECT COUNT(*) FROM notifications")->fetchColumn(),
    'unread' => $pdo->query("SELECT COUNT(*) FROM notifications WHERE is_read = FALSE")->fetchColumn(),
    'today' => $pdo->query("SELECT COUNT(*) FROM notifications WHERE DATE(created_at) = CURDATE()")->fetchColumn(),
    'users' => $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn(),
    'system' => $pdo->query("SELECT COUNT(*) FROM notifications WHERE type = 'system'")->fetchColumn(),
    'booking' => $pdo->query("SELECT COUNT(*) FROM notifications WHERE type = 'booking_update'")->fetchColumn(),
    'offers' => $pdo->query("SELECT COUNT(*) FROM notifications WHERE type = 'offer'")->fetchColumn()
];

// Get users for sending notifications
$users = $pdo->query("SELECT id, name, email FROM users WHERE role = 'user' ORDER BY name")->fetchAll();

// Get notification types and priorities
$notification_types = ['system', 'booking_update', 'offer'];
$priority_levels = ['low', 'medium', 'high'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications Management | NEXTFLIX ADMIN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .admin-container {
            display: flex;
            min-height: 100vh;
            background: var(--dark);
        }
        
        .admin-sidebar {
            width: 280px;
            background: var(--dark-light);
            min-height: 100vh;
        }
        
        .admin-main {
            flex: 1;
            padding: 2rem;
            background: var(--dark);
        }
        
        .admin-header {
            background: var(--dark-light);
            padding: 1.5rem;
            border-radius: 10px;
            margin-bottom: 2rem;
            display: flex;
            justify-content: between;
            align-items: center;
        }
        
        .admin-header h1 {
            color: var(--primary);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: var(--dark-light);
            padding: 1.5rem;
            border-radius: 10px;
            display: flex;
            align-items: center;
            gap: 1rem;
            border-left: 4px solid var(--primary);
            transition: transform 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-icon {
            font-size: 2.5rem;
            color: var(--primary);
        }
        
        .stat-info h3 {
            font-size: 2rem;
            color: var(--white);
            margin: 0;
        }
        
        .stat-info p {
            color: var(--gray-light);
            margin: 0;
            font-size: 0.9rem;
        }
        
        .filters-section {
            background: var(--dark-light);
            padding: 1.5rem;
            border-radius: 10px;
            margin-bottom: 2rem;
        }
        
        .filters-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }
        
        .form-control, .form-select {
            background: var(--dark);
            border: 1px solid var(--gray);
            color: var(--text);
        }
        
        .form-control:focus, .form-select:focus {
            background: var(--dark);
            border-color: var(--primary);
            color: var(--text);
            box-shadow: 0 0 0 0.2rem rgba(229, 9, 20, 0.25);
        }
        
        .action-buttons {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
            flex-wrap: wrap;
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        
        .btn-primary {
            background: var(--primary);
            color: white;
        }
        
        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }
        
        .btn-success {
            background: #28a745;
            color: white;
        }
        
        .btn-warning {
            background: #ffc107;
            color: black;
        }
        
        .btn-danger {
            background: #dc3545;
            color: white;
        }
        
        .btn-secondary {
            background: var(--gray);
            color: var(--text);
        }
        
        .notifications-container {
            background: var(--dark-light);
            border-radius: 10px;
            overflow: hidden;
        }
        
        .table-header {
            background: var(--gray);
            padding: 1.5rem;
            display: flex;
            justify-content: between;
            align-items: center;
        }
        
        .notifications-list {
            max-height: 600px;
            overflow-y: auto;
        }
        
        .notification-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1.5rem;
            border-bottom: 1px solid var(--gray);
            transition: background 0.3s ease;
        }
        
        .notification-item:last-child {
            border-bottom: none;
        }
        
        .notification-item:hover {
            background: rgba(255,255,255,0.05);
        }
        
        .notification-item.unread {
            background: rgba(229, 9, 20, 0.05);
            border-left: 4px solid var(--primary);
        }
        
        .notification-checkbox {
            flex-shrink: 0;
        }
        
        .notification-icon {
            flex-shrink: 0;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
        }
        
        .icon-system { background: #3498db; color: white; }
        .icon-booking_update { background: #f39c12; color: white; }
        .icon-offer { background: #27ae60; color: white; }
        
        .notification-content {
            flex: 1;
        }
        
        .notification-title {
            font-weight: bold;
            color: var(--white);
            margin-bottom: 0.5rem;
            font-size: 1.1rem;
        }
        
        .notification-message {
            color: var(--text);
            margin-bottom: 0.5rem;
            line-height: 1.5;
        }
        
        .notification-meta {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }
        
        .meta-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.8rem;
            color: var(--gray-light);
        }
        
        .priority-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.7rem;
            font-weight: bold;
            text-transform: uppercase;
        }
        
        .priority-high { background: #e74c3c; color: white; }
        .priority-medium { background: #f39c12; color: white; }
        .priority-low { background: #27ae60; color: white; }
        
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.7rem;
            font-weight: bold;
            text-transform: uppercase;
        }
        
        .status-unread { background: var(--primary); color: white; }
        .status-read { background: var(--gray); color: var(--text); }
        
        .notification-actions {
            display: flex;
            gap: 0.5rem;
            flex-shrink: 0;
        }
        
        .btn-sm {
            padding: 0.5rem 1rem;
            font-size: 0.8rem;
        }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.8);
        }
        
        .modal-content {
            background: var(--dark-light);
            margin: 5% auto;
            padding: 2rem;
            border-radius: 10px;
            width: 90%;
            max-width: 600px;
            position: relative;
        }
        
        .close-modal {
            position: absolute;
            right: 1rem;
            top: 1rem;
            font-size: 2rem;
            cursor: pointer;
            color: var(--gray-light);
        }
        
        .close-modal:hover {
            color: var(--primary);
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: var(--text);
            font-weight: 600;
        }
        
        .no-data {
            text-align: center;
            padding: 3rem;
            color: var(--gray-light);
        }
        
        .no-data i {
            font-size: 4rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }
        
        @media (max-width: 768px) {
            .admin-container {
                flex-direction: column;
            }
            
            .admin-sidebar {
                width: 100%;
                min-height: auto;
            }
            
            .notification-item {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .notification-actions {
                align-self: flex-end;
            }
            
            .filters-grid {
                grid-template-columns: 1fr;
            }
            
            .action-buttons {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <?php include 'includes/sidebar.php'; ?>
        
        <div class="admin-main">
            <!-- Header -->
            <div class="admin-header">
                <h1>
                    <i class="fas fa-bell"></i>
                    Notifications Management
                </h1>
                <div class="header-actions">
                    <button type="button" class="btn btn-primary" onclick="showSendModal()">
                        <i class="fas fa-paper-plane"></i> Send New Notification
                    </button>
                </div>
            </div>

            <!-- Flash Messages -->
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="fas fa-check-circle"></i> 
                    <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <i class="fas fa-exclamation-circle"></i> 
                    <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Statistics -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-bell"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['total']; ?></h3>
                        <p>Total Notifications</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['unread']; ?></h3>
                        <p>Unread Notifications</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-calendar-day"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['today']; ?></h3>
                        <p>Today's Notifications</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['users']; ?></h3>
                        <p>Total Users</p>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="filters-section">
                <form method="GET" class="filters-grid">
                    <div class="form-group">
                        <label>Search</label>
                        <input type="text" name="search" class="form-control" placeholder="Search notifications..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label>Type</label>
                        <select name="type" class="form-select">
                            <option value="all" <?php echo $filter_type === 'all' ? 'selected' : ''; ?>>All Types</option>
                            <option value="system" <?php echo $filter_type === 'system' ? 'selected' : ''; ?>>System</option>
                            <option value="booking_update" <?php echo $filter_type === 'booking_update' ? 'selected' : ''; ?>>Booking Updates</option>
                            <option value="offer" <?php echo $filter_type === 'offer' ? 'selected' : ''; ?>>Offers</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status" class="form-select">
                            <option value="all" <?php echo $filter_status === 'all' ? 'selected' : ''; ?>>All Status</option>
                            <option value="unread" <?php echo $filter_status === 'unread' ? 'selected' : ''; ?>>Unread</option>
                            <option value="read" <?php echo $filter_status === 'read' ? 'selected' : ''; ?>>Read</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Priority</label>
                        <select name="priority" class="form-select">
                            <option value="all" <?php echo $filter_priority === 'all' ? 'selected' : ''; ?>>All Priorities</option>
                            <option value="high" <?php echo $filter_priority === 'high' ? 'selected' : ''; ?>>High</option>
                            <option value="medium" <?php echo $filter_priority === 'medium' ? 'selected' : ''; ?>>Medium</option>
                            <option value="low" <?php echo $filter_priority === 'low' ? 'selected' : ''; ?>>Low</option>
                        </select>
                    </div>
                    
                    <div class="form-group d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-filter"></i> Apply Filters
                        </button>
                    </div>
                </form>
            </div>

            <!-- Action Buttons -->
            <div class="action-buttons">
                <form method="POST" class="d-inline">
                    <input type="hidden" name="action" value="mark_all_read">
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-check-double"></i> Mark All as Read
                    </button>
                </form>
                
                <form method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to clear all notifications?')">
                    <input type="hidden" name="action" value="clear_all">
                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-trash"></i> Clear All Notifications
                    </button>
                </form>
                
                <form method="POST" id="deleteSelectedForm" class="d-inline">
                    <input type="hidden" name="action" value="delete_selected">
                    <button type="submit" class="btn btn-warning" onclick="return confirm('Delete selected notifications?')">
                        <i class="fas fa-trash-alt"></i> Delete Selected
                    </button>
                </form>
            </div>

            <!-- Notifications List -->
            <div class="notifications-container">
                <div class="table-header">
                    <h3 class="mb-0">Notifications (<?php echo count($notifications); ?>)</h3>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="selectAll">
                        <label class="form-check-label text-light" for="selectAll">Select All</label>
                    </div>
                </div>

                <?php if (empty($notifications)): ?>
                    <div class="no-data">
                        <i class="fas fa-bell-slash"></i>
                        <h4>No notifications found</h4>
                        <p>No notifications match your current filters.</p>
                    </div>
                <?php else: ?>
                    <div class="notifications-list">
                        <?php foreach ($notifications as $notification): ?>
                            <div class="notification-item <?php echo $notification['is_read'] ? '' : 'unread'; ?>">
                                <div class="notification-checkbox">
                                    <input type="checkbox" class="form-check-input notification-checkbox" name="selected_notifications[]" value="<?php echo $notification['id']; ?>">
                                </div>
                                
                                <div class="notification-icon icon-<?php echo $notification['type']; ?>">
                                    <i class="fas fa-<?php echo getNotificationIcon($notification['type']); ?>"></i>
                                </div>
                                
                                <div class="notification-content">
                                    <div class="notification-title">
                                        <?php echo htmlspecialchars($notification['title']); ?>
                                    </div>
                                    <div class="notification-message">
                                        <?php echo htmlspecialchars($notification['message']); ?>
                                    </div>
                                    <div class="notification-meta">
                                        <?php if ($notification['user_id']): ?>
                                            <div class="meta-item">
                                                <i class="fas fa-user"></i>
                                                <?php echo htmlspecialchars($notification['user_name'] ?: 'User'); ?>
                                            </div>
                                        <?php else: ?>
                                            <div class="meta-item">
                                                <i class="fas fa-users"></i>
                                                All Users
                                            </div>
                                        <?php endif; ?>
                                        
                                        <div class="meta-item">
                                            <i class="fas fa-clock"></i>
                                            <?php echo time_elapsed_string($notification['created_at']); ?>
                                        </div>
                                        
                                        <?php if ($notification['priority']): ?>
                                            <span class="priority-badge priority-<?php echo $notification['priority']; ?>">
                                                <?php echo ucfirst($notification['priority']); ?> Priority
                                            </span>
                                        <?php endif; ?>
                                        
                                        <span class="type-badge">
                                            <?php echo ucfirst(str_replace('_', ' ', $notification['type'])); ?>
                                        </span>
                                    </div>
                                </div>
                                
                                <div class="notification-actions">
                                    <?php if (!$notification['is_read']): ?>
                                        <a href="?action=mark_read&id=<?php echo $notification['id']; ?>" class="btn btn-success btn-sm" title="Mark as Read">
                                            <i class="fas fa-check"></i>
                                        </a>
                                    <?php else: ?>
                                        <a href="?action=mark_unread&id=<?php echo $notification['id']; ?>" class="btn btn-warning btn-sm" title="Mark as Unread">
                                            <i class="fas fa-envelope"></i>
                                        </a>
                                    <?php endif; ?>
                                    
                                    <a href="?action=delete&id=<?php echo $notification['id']; ?>" class="btn btn-danger btn-sm" title="Delete" onclick="return confirm('Delete this notification?')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Send Notification Modal -->
    <div id="sendModal" class="modal">
        <div class="modal-content">
            <span class="close-modal" onclick="closeSendModal()">&times;</span>
            <h3><i class="fas fa-paper-plane"></i> Send New Notification</h3>
            
            <form method="POST" id="sendNotificationForm">
                <input type="hidden" name="action" value="send_notification">
                
                <div class="form-group">
                    <label for="user_id">Send To *</label>
                    <select id="user_id" name="user_id" class="form-select" required>
                        <option value="all">All Users</option>
                        <?php foreach ($users as $user): ?>
                            <option value="<?php echo $user['id']; ?>">
                                <?php echo htmlspecialchars($user['name']); ?> (<?php echo htmlspecialchars($user['email']); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="type">Notification Type *</label>
                            <select id="type" name="type" class="form-select" required>
                                <?php foreach ($notification_types as $type): ?>
                                    <option value="<?php echo $type; ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $type)); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="priority">Priority</label>
                            <select id="priority" name="priority" class="form-select">
                                <?php foreach ($priority_levels as $priority): ?>
                                    <option value="<?php echo $priority; ?>" <?php echo $priority === 'medium' ? 'selected' : ''; ?>>
                                        <?php echo ucfirst($priority); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="title">Title *</label>
                    <input type="text" id="title" name="title" class="form-control" required 
                           placeholder="Enter notification title" maxlength="255">
                </div>
                
                <div class="form-group">
                    <label for="message">Message *</label>
                    <textarea id="message" name="message" class="form-control" required rows="4"
                              placeholder="Enter notification message"></textarea>
                </div>
                
                <div class="form-actions d-flex gap-2 justify-content-end">
                    <button type="button" class="btn btn-secondary" onclick="closeSendModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary">Send Notification</button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Modal functions
        function showSendModal() {
            document.getElementById('sendModal').style.display = 'block';
        }

        function closeSendModal() {
            document.getElementById('sendModal').style.display = 'none';
            document.getElementById('sendNotificationForm').reset();
        }

        // Close modal when clicking outside
        window.addEventListener('click', function(e) {
            const modal = document.getElementById('sendModal');
            if (e.target === modal) {
                closeSendModal();
            }
        });

        // Select All functionality
        document.getElementById('selectAll').addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('.notification-checkbox');
            checkboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
        });

        // Form validation
        document.getElementById('sendNotificationForm').addEventListener('submit', function(e) {
            const title = document.getElementById('title').value.trim();
            const message = document.getElementById('message').value.trim();
            
            if (!title || !message) {
                e.preventDefault();
                alert('Please fill in all required fields.');
                return false;
            }
            
            return true;
        });

        // Handle delete selected form
        document.getElementById('deleteSelectedForm').addEventListener('submit', function(e) {
            const selected = document.querySelectorAll('.notification-checkbox:checked');
            if (selected.length === 0) {
                e.preventDefault();
                alert('Please select at least one notification to delete.');
                return false;
            }
        });
    </script>
</body>
</html>

<?php
function getNotificationIcon($type) {
    $icons = [
        'system' => 'cog',
        'booking_update' => 'ticket-alt',
        'offer' => 'gift'
    ];
    return $icons[$type] ?? 'bell';
}

function time_elapsed_string($datetime, $full = false) {
    $now = new DateTime;
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);

    $diff->w = floor($diff->d / 7);
    $diff->d -= $diff->w * 7;

    $string = array(
        'y' => 'year',
        'm' => 'month',
        'w' => 'week',
        'd' => 'day',
        'h' => 'hour',
        'i' => 'minute',
        's' => 'second',
    );
    
    foreach ($string as $k => &$v) {
        if ($diff->$k) {
            $v = $diff->$k . ' ' . $v . ($diff->$k > 1 ? 's' : '');
        } else {
            unset($string[$k]);
        }
    }

    if (!$full) $string = array_slice($string, 0, 1);
    return $string ? implode(', ', $string) . ' ago' : 'just now';
}
?>
<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    log_security_event('unauthorized_admin_access', null, 
        "Unauthorized access attempt to admin panel from IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
    $_SESSION['login_redirect'] = 'Unauthorized access. Please login as administrator.';
    header('Location: login.php');
    exit;
}
if (empty($_SESSION['admin_id']) || empty($_SESSION['admin_name'])) {
    session_unset();
    session_destroy();
    
    log_security_event('invalid_admin_session', null, 
        "Invalid admin session data detected");
    
    header('Location: login.php?error=invalid_session');
    exit;
}
if (isset($_SESSION['admin_last_activity']) && 
    (time() - $_SESSION['admin_last_activity'] > $session_timeout)) {
    session_unset();
    session_destroy();
    
    log_security_event('admin_session_expired', $_SESSION['admin_id'] ?? null, 
        "Admin session expired due to inactivity");
    
    header('Location: login.php?error=session_expired');
    exit;
}
$_SESSION['admin_last_activity'] = time();
logActivity($_SESSION['admin_id'], 'admin_login', 
    "Admin accessed dashboard from IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
header('Location: dashboard.php');
exit;

?>