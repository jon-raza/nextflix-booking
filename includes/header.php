<?php
define('SITE_URL', 'http://localhost/better/nextflix-booking');
$current_page = basename($_SERVER['PHP_SELF']);
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark fixed-top">
    <div class="container">
        <a class="navbar-brand fw-bold" href="<?= SITE_URL ?>">
            <i class="fas fa-film me-2"></i>NEXTFLIX
        </a>
        
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link <?= $current_page == 'index.php' ? 'active' : '' ?>" 
                       href="<?= SITE_URL ?>">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $current_page == 'movies.php' ? 'active' : '' ?>" 
                       href="<?= SITE_URL ?>/user/movies.php">Movies</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $current_page == 'cinemas.php' ? 'active' : '' ?>" 
                       href="<?= SITE_URL ?>/user/cinemas.php">Cinemas</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $current_page == 'offers.php' ? 'active' : '' ?>" 
                       href="<?= SITE_URL ?>/user/offers.php">Offers</a>
                </li>
            </ul>
            
            <ul class="navbar-nav">
                <?php if(isset($_SESSION['user_id'])): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                            <div class="bg-warning rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 30px; height: 30px;">
                                <span class="fw-bold text-dark">J</span>
                            </div>
                            <span>jan</span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="<?= SITE_URL ?>/user/profile.php"><i class="fas fa-user me-2"></i>Profile</a></li>
                            <li><a class="dropdown-item" href="<?= SITE_URL ?>/user/bookings.php"><i class="fas fa-ticket-alt me-2"></i>My Bookings</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="<?= SITE_URL ?>/logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= SITE_URL ?>/login.php">Login</a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-primary" href="<?= SITE_URL ?>/register.php">Register</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>