<?php
// admin/includes/sidebar.php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<div class="admin-sidebar">
    <div class="sidebar-header">
        <div class="admin-logo">
            <i class="fas fa-film"></i>
            <span>NEXTFLIX</span>
        </div>
        <p>Admin Panel</p>
    </div>
    
    <div class="admin-info">
        <div class="admin-avatar">
            <?php echo strtoupper(substr($_SESSION['admin_name'], 0, 1)); ?>
        </div>
        <div class="admin-details">
            <h4><?php echo htmlspecialchars($_SESSION['admin_name']); ?></h4>
            <p>Administrator</p>
        </div>
    </div>
    
    <nav class="sidebar-nav">
        <a href="dashboard.php" class="nav-item <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">
            <i class="fas fa-tachometer-alt"></i>
            <span>Dashboard</span>
        </a>
        
        <a href="manage_movies.php" class="nav-item <?php echo $current_page == 'manage_movies.php' ? 'active' : ''; ?>">
            <i class="fas fa-film"></i>
            <span>Manage Movies</span>
        </a>
        
        <a href="manage_bookings.php" class="nav-item <?php echo $current_page == 'manage_bookings.php' ? 'active' : ''; ?>">
            <i class="fas fa-ticket-alt"></i>
            <span>Manage Bookings</span>
        </a>
        
        <a href="manage_users.php" class="nav-item <?php echo $current_page == 'manage_users.php' ? 'active' : ''; ?>">
            <i class="fas fa-users"></i>
            <span>Manage Users</span>
        </a>
        
        <a href="manage_offers.php" class="nav-item <?php echo $current_page == 'manage_offers.php' ? 'active' : ''; ?>">
            <i class="fas fa-gift"></i>
            <span>Manage Offers</span>
        </a>
        
        <a href="notifications.php" class="nav-item <?php echo $current_page == 'notifications.php' ? 'active' : ''; ?>">
            <i class="fas fa-bell"></i>
            <span>Notifications</span>
        </a>
    </nav>
</div>

<style>
.admin-sidebar {
    width: 280px;
    background: var(--dark-light);
    min-height: 100vh;
    border-right: 1px solid var(--gray);
}

.sidebar-header {
    padding: 2rem 1.5rem 1.5rem;
    border-bottom: 1px solid var(--gray);
}

.admin-logo {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    color: var(--primary);
    font-size: 1.5rem;
    font-weight: bold;
    margin-bottom: 0.5rem;
}

.admin-logo i {
    font-size: 2rem;
}

.sidebar-header p {
    color: var(--gray-light);
    font-size: 0.9rem;
    margin: 0;
}

.admin-info {
    padding: 1.5rem;
    display: flex;
    align-items: center;
    gap: 1rem;
    border-bottom: 1px solid var(--gray);
}

.admin-avatar {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    background: var(--primary);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: bold;
    font-size: 1.2rem;
}

.admin-details h4 {
    color: var(--white);
    margin: 0 0 0.25rem 0;
    font-size: 1rem;
}

.admin-details p {
    color: var(--gray-light);
    margin: 0;
    font-size: 0.8rem;
}

.sidebar-nav {
    padding: 1rem 0;
}

.nav-item {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1rem 1.5rem;
    color: var(--text);
    text-decoration: none;
    transition: all 0.3s ease;
    border-left: 3px solid transparent;
}

.nav-item:hover {
    background: rgba(255,255,255,0.05);
    color: var(--primary);
    border-left-color: var(--primary);
}

.nav-item.active {
    background: rgba(229, 9, 20, 0.1);
    color: var(--primary);
    border-left-color: var(--primary);
}

.nav-item i {
    width: 20px;
    text-align: center;
}

.nav-item.logout {
    color: #e74c3c;
}

.nav-item.logout:hover {
    background: rgba(231, 76, 60, 0.1);
    border-left-color: #e74c3c;
}

@media (max-width: 768px) {
    .admin-sidebar {
        width: 100%;
        min-height: auto;
    }
}
</style>