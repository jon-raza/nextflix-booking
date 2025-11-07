<?php
// OLD: require_once 'includes/db.php';
// NEW: 
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php'; 
require_once __DIR__ . '/../includes/functions.php';

// Check if session is not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
// Get featured movies
$featured_movies = getAllMovies('now_showing', 6);
// Get upcoming movies
$upcoming_movies = getAllMovies('upcoming', 4);
// Get active offers
$offers = getActiveOffers(null, 3);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>NEXTFLIX - Ultimate Premium Cinema Experience</title>
<link rel="stylesheet" href="../assets/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="../assets/css/style.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet" />
<script src="../assets/js/jquery.min.js"></script>
<script src="../assets/js/bootstrap.bundle.min.js"></script>
<style>
:root {
    --primary: #e50914;
    --primary-dark: #b2070f;
    --primary-glow: #ff6b6b;
    --dark: #0a0a0a;
    --darker: #000000;
    --light: #ffffff;
    --gray: #1a1a1a;
    --gray-light: #2d2d2d;
    --accent: #00ff88;
    --gold: #ffd700;
    --gradient: linear-gradient(135deg, var(--primary), var(--primary-glow));
    --gradient-gold: linear-gradient(135deg, var(--gold), #ffed4a);
    --gradient-premium: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    --shadow-glow: 0 0 30px rgba(229, 9, 20, 0.4);
    --shadow-strong: 0 10px 40px rgba(0, 0, 0, 0.6);
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    background: var(--darker);
    color: var(--light);
    font-family: 'Inter', sans-serif;
    line-height: 1.7;
    overflow-x: hidden;
    padding-top: 85px;
}

/* Premium Glassmorphism Navbar */
.navbar-premium {
    background: rgba(10, 10, 10, 0.92) !important;
    backdrop-filter: blur(25px) saturate(180%);
    border-bottom: 1px solid rgba(229, 9, 20, 0.3);
    padding: 1rem 0;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    z-index: 1000;
    display: flex;
    align-items: center;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.4);
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
}

.navbar-premium.scrolled {
    background: rgba(0, 0, 0, 0.96) !important;
    border-bottom-color: rgba(229, 9, 20, 0.5);
    box-shadow: var(--shadow-glow);
}

.container-nav {
    display: flex;
    align-items: center;
    justify-content: space-between;
    width: 100%;
    max-width: 1400px;
    margin: 0 auto;
    padding: 0 25px;
}

.logo {
    font-size: 2.2rem;
    font-weight: 900;
    background: var(--gradient);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    display: flex;
    align-items: center;
    gap: 12px;
    text-decoration: none;
    text-shadow: 0 4px 20px rgba(229, 9, 20, 0.3);
    transition: all 0.3s ease;
}

.logo:hover {
    transform: scale(1.05);
}

.logo-icon {
    font-size: 2rem;
    background: var(--gradient);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    filter: drop-shadow(0 4px 12px rgba(229, 9, 20, 0.4));
}

.nav-center {
    display: flex;
    gap: 8px;
    align-items: center;
    justify-content: center;
    background: rgba(255, 255, 255, 0.03);
    backdrop-filter: blur(10px);
    border-radius: 16px;
    padding: 6px;
    border: 1px solid rgba(255, 255, 255, 0.08);
}

.nav-link-premium {
    color: var(--light) !important;
    font-weight: 600;
    padding: 10px 20px;
    border-radius: 12px;
    border: 1px solid transparent;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
    font-size: 0.95rem;
}

.nav-link-premium::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: var(--gradient);
    transition: left 0.4s ease;
    z-index: -1;
}

.nav-link-premium:hover {
    color: var(--light) !important;
    border-color: rgba(229, 9, 20, 0.3);
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(229, 9, 20, 0.2);
}

.nav-link-premium:hover::before {
    left: 0;
}

.nav-link-premium.active {
    background: var(--gradient);
    box-shadow: 0 8px 25px rgba(229, 9, 20, 0.3);
    color: var(--light) !important;
    border-color: transparent;
    transform: translateY(-2px);
}

.nav-right {
    display: flex;
    align-items: center;
    gap: 12px;
}

.btn-premium {
    padding: 12px 24px;
    border-radius: 12px;
    font-weight: 700;
    border: none;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.btn-primary-premium {
    background: var(--gradient);
    color: var(--light);
    box-shadow: 0 8px 25px rgba(229, 9, 20, 0.3);
}

.btn-primary-premium:hover {
    transform: translateY(-3px);
    box-shadow: 0 12px 35px rgba(229, 9, 20, 0.5);
    color: var(--light);
}

.btn-secondary-premium {
    background: rgba(255, 255, 255, 0.08);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.15);
    color: var(--light);
}

.btn-secondary-premium:hover {
    background: rgba(255, 255, 255, 0.12);
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(255, 255, 255, 0.1);
    color: var(--light);
}

/* Ultimate Hero Section */
.hero-premium {
    min-height: 100vh;
    background: 
        radial-gradient(circle at 20% 80%, rgba(229, 9, 20, 0.15) 0%, transparent 50%),
        radial-gradient(circle at 80% 20%, rgba(0, 255, 136, 0.1) 0%, transparent 50%),
        radial-gradient(circle at 40% 40%, rgba(255, 215, 0, 0.08) 0%, transparent 50%),
        linear-gradient(135deg, var(--dark) 0%, var(--darker) 100%);
    display: flex;
    align-items: center;
    position: relative;
    margin-top: -85px;
    overflow: hidden;
}

.hero-premium::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: 
        url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1000 1000"><polygon fill="rgba(229,9,20,0.03)" points="0,1000 1000,0 1000,1000"/></svg>'),
        url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1000 1000"><circle fill="rgba(255,215,0,0.02)" cx="500" cy="500" r="400"/></svg>');
    animation: float 20s ease-in-out infinite;
}

@keyframes float {
    0%, 100% { transform: translateY(0px) rotate(0deg); }
    50% { transform: translateY(-20px) rotate(180deg); }
}

.hero-content {
    position: relative;
    z-index: 2;
    text-align: center;
    max-width: 1000px;
    margin: 0 auto;
    padding: 0 30px;
}

.hero-title {
    font-size: 4.5rem;
    font-weight: 900;
    line-height: 1.1;
    margin-bottom: 1.5rem;
    background: linear-gradient(135deg, var(--light) 0%, var(--primary) 50%, var(--gold) 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    text-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
    animation: titleGlow 3s ease-in-out infinite alternate;
}

@keyframes titleGlow {
    from { filter: drop-shadow(0 0 20px rgba(229, 9, 20, 0.3)); }
    to { filter: drop-shadow(0 0 30px rgba(229, 9, 20, 0.6)); }
}

.hero-subtitle {
    font-size: 1.4rem;
    color: rgba(255, 255, 255, 0.9);
    margin-bottom: 3rem;
    font-weight: 400;
    max-width: 600px;
    margin-left: auto;
    margin-right: auto;
    line-height: 1.6;
}

.hero-buttons {
    display: flex;
    gap: 1.5rem;
    justify-content: center;
    flex-wrap: wrap;
}

/* Premium Sections */
.section-premium {
    padding: 6rem 0;
    position: relative;
}

.section-dark {
    background: var(--dark);
}

.section-darker {
    background: var(--darker);
}

.section-header-premium {
    text-align: center;
    margin-bottom: 4rem;
}

.section-title {
    font-size: 3.2rem;
    font-weight: 800;
    margin-bottom: 1rem;
    background: linear-gradient(135deg, var(--light), var(--primary));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    position: relative;
    display: inline-block;
}

.section-title::after {
    content: '';
    position: absolute;
    bottom: -10px;
    left: 50%;
    transform: translateX(-50%);
    width: 80px;
    height: 4px;
    background: var(--gradient);
    border-radius: 2px;
}

.section-subtitle {
    font-size: 1.2rem;
    color: rgba(255, 255, 255, 0.8);
    max-width: 700px;
    margin: 0 auto;
    line-height: 1.6;
}

/* Ultimate Movie Cards */
.movies-grid-premium {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
    gap: 2.5rem;
    margin-top: 2rem;
}

.movie-card-premium {
    background: linear-gradient(145deg, rgba(42, 42, 42, 0.7), rgba(26, 26, 26, 0.9));
    backdrop-filter: blur(20px);
    border-radius: 20px;
    overflow: hidden;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    border: 1px solid rgba(255, 255, 255, 0.1);
    position: relative;
    display: flex;
    flex-direction: column;
    min-height: 520px;
    box-shadow: var(--shadow-strong);
}

.movie-card-premium::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: var(--gradient);
    z-index: 2;
}

.movie-card-premium:hover {
    transform: translateY(-12px) scale(1.02);
    box-shadow: 
        0 25px 60px rgba(229, 9, 20, 0.3),
        0 0 0 1px rgba(229, 9, 20, 0.2);
    border-color: var(--primary);
}

.movie-poster-premium {
    height: 340px;
    overflow: hidden;
    position: relative;
}

.movie-poster-premium img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: all 0.6s cubic-bezier(0.4, 0, 0.2, 1);
}

.movie-card-premium:hover .movie-poster-premium img {
    transform: scale(1.15);
}

.movie-overlay-premium {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(to bottom, transparent 40%, rgba(0, 0, 0, 0.95));
    display: flex;
    align-items: flex-end;
    padding: 2rem;
    opacity: 0;
    transition: all 0.4s ease;
}

.movie-card-premium:hover .movie-overlay-premium {
    opacity: 1;
}

.movie-badge {
    position: absolute;
    top: 1rem;
    right: 1rem;
    background: var(--gradient);
    color: var(--light);
    padding: 0.7rem 1.4rem;
    border-radius: 25px;
    font-size: 0.85rem;
    font-weight: 700;
    box-shadow: 0 6px 20px rgba(0, 0, 0, 0.4);
    z-index: 3;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.movie-info-premium {
    padding: 1.8rem;
    flex: 1;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}

.movie-title-premium {
    font-size: 1.4rem;
    font-weight: 700;
    color: var(--light);
    margin-bottom: 0.8rem;
    line-height: 1.3;
}

.movie-meta-premium {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
}

.movie-genre-premium {
    color: var(--primary);
    font-weight: 600;
    background: rgba(229, 9, 20, 0.1);
    padding: 0.5rem 1rem;
    border-radius: 10px;
    border: 1px solid rgba(229, 9, 20, 0.2);
    font-size: 0.9rem;
}

.movie-rating-premium {
    color: var(--gold);
    font-weight: 700;
    font-size: 1rem;
    display: flex;
    align-items: center;
    gap: 4px;
}

.movie-duration {
    color: rgba(255, 255, 255, 0.7);
    font-size: 0.9rem;
    display: flex;
    align-items: center;
    gap: 8px;
    margin-top: 0.5rem;
}

.movie-actions-premium {
    display: flex;
    gap: 0.8rem;
    margin-top: 1.5rem;
}

.btn-movie-action {
    flex: 1;
    padding: 0.8rem;
    border: none;
    border-radius: 10px;
    font-weight: 600;
    transition: all 0.3s ease;
    font-size: 0.9rem;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
}

/* Premium Offers Grid */
.offers-grid-premium {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
    gap: 2rem;
    margin-top: 2rem;
}

.offer-card-premium {
    background: var(--gradient);
    border-radius: 20px;
    padding: 2.5rem;
    position: relative;
    overflow: hidden;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    border: 1px solid rgba(255, 255, 255, 0.2);
    box-shadow: 0 15px 40px rgba(229, 9, 20, 0.2);
}

.offer-card-premium::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.1) 0%, transparent 50%);
}

.offer-card-premium:hover {
    transform: translateY(-8px) scale(1.02);
    box-shadow: 0 25px 50px rgba(229, 9, 20, 0.4);
}

.offer-badge-premium {
    position: absolute;
    top: 1.5rem;
    right: 1.5rem;
    background: var(--light);
    color: var(--primary);
    padding: 0.7rem 1.4rem;
    border-radius: 25px;
    font-weight: 800;
    font-size: 1.1rem;
    box-shadow: 0 6px 20px rgba(0, 0, 0, 0.3);
}

.offer-content-premium h3 {
    font-size: 1.5rem;
    margin-bottom: 1rem;
    color: var(--light);
    font-weight: 700;
}

.offer-content-premium p {
    color: rgba(255, 255, 255, 0.95);
    margin-bottom: 1.5rem;
    line-height: 1.5;
}

.offer-price-premium {
    font-size: 1.8rem;
    font-weight: 800;
    color: var(--light);
    margin-bottom: 1rem;
}

/* Premium Stats Section */
.stats-section-premium {
    background: linear-gradient(135deg, var(--dark) 0%, var(--darker) 100%);
    padding: 6rem 0;
    position: relative;
    overflow: hidden;
}

.stats-section-premium::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: 
        radial-gradient(circle at 20% 80%, rgba(229, 9, 20, 0.1) 0%, transparent 50%),
        radial-gradient(circle at 80% 20%, rgba(255, 215, 0, 0.08) 0%, transparent 50%);
}

.stats-grid-premium {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 2.5rem;
    margin-top: 2rem;
    position: relative;
    z-index: 2;
}

.stat-item-premium {
    padding: 3rem 2rem;
    background: rgba(255, 255, 255, 0.05);
    backdrop-filter: blur(20px);
    border-radius: 20px;
    text-align: center;
    border: 1px solid rgba(255, 255, 255, 0.1);
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
}

.stat-item-premium::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: var(--gradient);
}

.stat-item-premium:hover {
    background: rgba(229, 9, 20, 0.1);
    border-color: rgba(229, 9, 20, 0.3);
    transform: translateY(-8px);
    box-shadow: 0 20px 40px rgba(229, 9, 20, 0.2);
}

.stat-icon-premium {
    font-size: 3.5rem;
    background: var(--gradient);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    margin-bottom: 1.5rem;
    filter: drop-shadow(0 4px 12px rgba(229, 9, 20, 0.3));
}

.stat-number-premium {
    font-size: 3.2rem;
    font-weight: 800;
    color: var(--light);
    display: block;
    margin-bottom: 0.5rem;
    text-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
}

.stat-label-premium {
    color: rgba(255, 255, 255, 0.9);
    font-size: 1.1rem;
    font-weight: 500;
}

/* Enhanced Responsive Design */
@media (max-width: 1200px) {
    .container-nav {
        padding: 0 20px;
    }
    
    .hero-title {
        font-size: 3.8rem;
    }
    
    .section-title {
        font-size: 2.8rem;
    }
}

@media (max-width: 992px) {
    .hero-title {
        font-size: 3.2rem;
    }
    
    .nav-center {
        gap: 4px;
    }
    
    .nav-link-premium {
        padding: 8px 16px;
        font-size: 0.9rem;
    }
    
    .section-title {
        font-size: 2.4rem;
    }
    
    .movies-grid-premium {
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 2rem;
    }
}

@media (max-width: 768px) {
    body {
        padding-top: 75px;
    }
    
    .hero-premium {
        margin-top: -75px;
        min-height: 90vh;
    }
    
    .hero-title {
        font-size: 2.5rem;
    }
    
    .hero-subtitle {
        font-size: 1.1rem;
    }
    
    .container-nav {
        flex-direction: column;
        gap: 1rem;
        padding: 0 15px;
    }
    
    .nav-center {
        order: 3;
        width: 100%;
        justify-content: center;
        margin-top: 1rem;
    }
    
    .logo {
        font-size: 1.8rem;
    }
    
    .section-title {
        font-size: 2rem;
    }
    
    .movies-grid-premium {
        grid-template-columns: 1fr;
        gap: 1.5rem;
    }
    
    .movie-card-premium {
        min-height: 480px;
    }
    
    .movie-poster-premium {
        height: 300px;
    }
    
    .hero-buttons {
        flex-direction: column;
        align-items: center;
    }
    
    .btn-premium {
        width: 100%;
        max-width: 300px;
        justify-content: center;
    }
}

@media (max-width: 576px) {
    .hero-title {
        font-size: 2rem;
    }
    
    .movie-poster-premium {
        height: 250px;
    }
    
    .logo {
        font-size: 1.5rem;
    }
    
    .nav-link-premium {
        padding: 6px 12px;
        font-size: 0.85rem;
    }
    
    .section-title {
        font-size: 1.8rem;
    }
    
    .stats-grid-premium {
        grid-template-columns: 1fr;
    }
}

/* Scroll Animations */
.scroll-reveal {
    opacity: 0;
    transform: translateY(50px);
    transition: all 0.8s cubic-bezier(0.4, 0, 0.2, 1);
}

.scroll-reveal.revealed {
    opacity: 1;
    transform: translateY(0);
}

/* Premium Modal */
.modal-premium .modal-content {
    background: rgba(10, 10, 10, 0.95);
    backdrop-filter: blur(25px);
    border: 1px solid rgba(229, 9, 20, 0.3);
    border-radius: 20px;
    box-shadow: 0 25px 50px rgba(0, 0, 0, 0.5);
}

.modal-premium .modal-header {
    border-bottom: 1px solid rgba(229, 9, 20, 0.3);
    padding: 1.5rem 2rem;
}

.modal-premium .modal-footer {
    border-top: 1px solid rgba(229, 9, 20, 0.3);
    padding: 1.5rem 2rem;
}
</style>
</head>
<body>
<!-- Ultimate Premium Navbar -->
<nav class="navbar-premium" role="navigation" aria-label="Main navigation">
  <div class="container-nav">
    <a class="logo" href="index.php">
      <i class="fas fa-crown logo-icon"></i>
      <span>NEXTFLIX</span>
    </a>
    
    <div class="nav-center" role="menu" aria-label="Primary">
      <a class="nav-link-premium <?= (basename($_SERVER['PHP_SELF'])==='index.php')?'active':''?>" href="index.php">
        <i class="fas fa-home me-2"></i>Home
      </a>
      <a class="nav-link-premium <?= (basename($_SERVER['PHP_SELF'])==='movies.php')?'active':''?>" href="movies.php">
        <i class="fas fa-film me-2"></i>Movies
      </a>
      <a class="nav-link-premium <?= (basename($_SERVER['PHP_SELF'])==='cinemas.php')?'active':''?>" href="cinemas.php">
        <i class="fas fa-map-marker-alt me-2"></i>Cinemas
      </a>
      <a class="nav-link-premium <?= (basename($_SERVER['PHP_SELF'])==='offers.php')?'active':''?>" href="offers.php">
        <i class="fas fa-tag me-2"></i>Offers
      </a>
      <a class="nav-link-premium <?= (basename($_SERVER['PHP_SELF'])==='bookings.php')?'active':''?>" href="bookings.php">
        <i class="fas fa-ticket-alt me-2"></i>My Bookings
      </a>
    </div>
    
    <div class="nav-right">
                <?php if(isset($_SESSION['user_id'])): ?>
                    <a class="btn-secondary-premium btn-premium" href="../login.php">
                        <i class="fas fa-sign-in-alt me-2"></i>Login
                    </a>
                    <a class="btn-primary-premium btn-premium" href="../register.php">
                        <i class="fas fa-crown me-2"></i>Get Started
                    </a>
                <?php else: ?>
                    <a class="btn-secondary-premium btn-premium" href="profile.php" title="Profile">
                        <i class="fas fa-user me-2"></i><?= htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?>
                    </a>
                    <a class="btn-secondary-premium btn-premium" href="../logout.php" style="color:#ffdddd">
            <i class="fas fa-sign-out-alt me-2"></i>Logout
        </a>
                <?php endif; ?>
            </div>
  </div>
</nav>
<!-- Ultimate Hero Section -->
<section class="hero-premium" role="region" aria-label="Hero">
  <div class="hero-content">
    <h1 class="hero-title">Experience Cinema Like Never Before</h1>
      <a href="movies.php" class="btn-primary-premium btn-premium">
        <i class="fas fa-play-circle me-2"></i>Explore Blockbusters
      </a>
      <a href="cinemas.php" class="btn-secondary-premium btn-premium">
        <i class="fas fa-map-marked-alt me-2"></i>Discover Locations
      </a>
    </div>
  </div>
</section>

<!-- Premium Stats Section -->
<section class="section-premium stats-section-premium" aria-label="Statistics">
  <div class="container" style="max-width:1400px;margin:0 auto;padding:0 25px">
    <div class="section-header-premium">
      <h2 class="section-title">Why We're Unmatched</h2>
      <p class="section-subtitle">Join millions of satisfied customers who have experienced the NEXTFLIX difference</p>
    </div>
    <div class="stats-grid-premium">
      <div class="stat-item-premium scroll-reveal">
        <div class="stat-icon-premium"><i class="fas fa-film"></i></div>
        <div class="stat-number-premium">1,250+</div>
        <div class="stat-label-premium">Premium Movies</div>
      </div>
      <div class="stat-item-premium scroll-reveal">
        <div class="stat-icon-premium"><i class="fas fa-theater-masks"></i></div>
        <div class="stat-number-premium">75+</div>
        <div class="stat-label-premium">Luxury Cinemas</div>
      </div>
      <div class="stat-item-premium scroll-reveal">
        <div class="stat-icon-premium"><i class="fas fa-users"></i></div>
        <div class="stat-number-premium">2M+</div>
        <div class="stat-label-premium">Happy Customers</div>
      </div>
      <div class="stat-item-premium scroll-reveal">
        <div class="stat-icon-premium"><i class="fas fa-star"></i></div>
        <div class="stat-number-premium">4.9/5</div>
        <div class="stat-label-premium">Customer Rating</div>
      </div>
    </div>
  </div>
</section>

<!-- Featured Movies Section -->
<section class="section-premium section-darker" aria-label="Featured Movies">
  <div class="container" style="max-width:1400px;margin:0 auto;padding:0 25px">
    <div class="section-header-premium">
      <h2 class="section-title">Blockbuster Collection</h2>
      <p class="section-subtitle">Curated selection of the hottest movies currently showing in our premium theaters</p>
    </div>
    <div class="movies-grid-premium">
      <?php if(!empty($featured_movies)): foreach($featured_movies as $movie): ?>
        <article class="movie-card-premium scroll-reveal" role="article" aria-label="<?= htmlspecialchars($movie['title']); ?> card">
          <div class="movie-poster-premium">
            <img src="<?= htmlspecialchars($movie['poster'] ?: '../assets/images/default-movie.jpg'); ?>" alt="<?= htmlspecialchars($movie['title']); ?>" loading="lazy">
            <div class="movie-overlay-premium">
              <div class="movie-actions-premium">
                <a href="movie.php?id=<?= $movie['id']; ?>" class="btn btn-primary-premium btn-movie-action">
                  <i class="fas fa-info-circle me-2"></i>Details
                </a>
                <?php if(isset($_SESSION['user_id'])): ?>
                  <a href="booking.php?movie=<?= $movie['id']; ?>" class="btn btn-secondary-premium btn-movie-action">
                    <i class="fas fa-ticket-alt me-2"></i>Book Now
                  </a>
                <?php else: ?>
                  <button class="btn btn-secondary-premium btn-movie-action" onclick="showLoginPopup()">
                    <i class="fas fa-ticket-alt me-2"></i>Book Now
                  </button>
                <?php endif; ?>
              </div>
            </div>
          </div>
          <div class="movie-info-premium">
            <div>
              <h3 class="movie-title-premium"><?= htmlspecialchars($movie['title']); ?></h3>
              <div class="movie-meta-premium">
                <span class="movie-genre-premium"><?= htmlspecialchars($movie['genre']); ?></span>
                <span class="movie-rating-premium">
                  <i class="fas fa-star text-warning"></i> <?= $movie['rating']; ?>
                </span>
              </div>
              <div class="movie-duration">
                <i class="fas fa-clock me-1"></i><?= floor($movie['duration']/60); ?>h <?= $movie['duration']%60; ?>m
              </div>
            </div>
          </div>
        </article>
      <?php endforeach; else: ?>
        <div style="grid-column:1/-1;text-align:center;padding:4rem 1rem;color:rgba(255,255,255,0.7)">
          <i class="fas fa-film fa-3x mb-3 opacity-50"></i>
          <p>No movies currently showing. Check back soon for new releases!</p>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- Upcoming Movies Section -->
<section class="section-premium section-dark" aria-label="Upcoming Movies">
  <div class="container" style="max-width:1400px;margin:0 auto;padding:0 25px">
    <div class="section-header-premium">
      <h2 class="section-title">Coming Soon</h2>
      <p class="section-subtitle">Get ready for these highly anticipated releases coming exclusively to NEXTFLIX</p>
    </div>
    <div class="movies-grid-premium">
      <?php if(!empty($upcoming_movies)): foreach($upcoming_movies as $movie): ?>
        <article class="movie-card-premium scroll-reveal" role="article" aria-label="<?= htmlspecialchars($movie['title']); ?> upcoming">
          <div class="movie-poster-premium">
            <img src="<?= htmlspecialchars($movie['poster'] ?: '../assets/images/default-movie.jpg'); ?>" alt="<?= htmlspecialchars($movie['title']); ?>" loading="lazy">
            <div class="movie-badge">Coming Soon</div>
          </div>
          <div class="movie-info-premium">
            <div>
              <h3 class="movie-title-premium"><?= htmlspecialchars($movie['title']); ?></h3>
              <div class="movie-meta-premium">
                <span class="movie-genre-premium"><?= htmlspecialchars($movie['genre']); ?></span>
                <span class="text-muted">
                  <i class="fas fa-calendar me-1"></i><?= date('M d, Y', strtotime($movie['release_date'])); ?>
                </span>
              </div>
            </div>
          </div>
        </article>
      <?php endforeach; else: ?>
        <div style="grid-column:1/-1;text-align:center;padding:4rem 1rem;color:rgba(255,255,255,0.7)">
          <i class="fas fa-calendar-plus fa-3x mb-3 opacity-50"></i>
          <p>No upcoming movies announced yet. Stay tuned for exciting releases!</p>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- Special Offers Section -->
<section class="section-premium section-darker" aria-label="Offers">
  <div class="container" style="max-width:1400px;margin:0 auto;padding:0 25px">
    <div class="section-header-premium">
      <h2 class="section-title">Exclusive Offers</h2>
      <p class="section-subtitle">Limited time deals and premium member benefits crafted for the ultimate cinema experience</p>
    </div>
    <div class="offers-grid-premium">
      <?php if(!empty($offers)): foreach($offers as $offer): ?>
        <div class="offer-card-premium scroll-reveal">
          <div class="offer-badge-premium"><?= intval($offer['discount_percent']); ?>% OFF</div>
          <div class="offer-content-premium">
            <h3><?= htmlspecialchars($offer['title']); ?></h3>
            <p><?= htmlspecialchars($offer['description']); ?></p>
            <?php if($offer['price']>0): ?>
              <div class="offer-price-premium">₹<?= number_format($offer['price']); ?></div>
            <?php endif; ?>
            <div class="text-light opacity-85">
              <small>
                <?php if($offer['valid_till']): ?>
                  <i class="fas fa-clock me-1"></i>Valid till <?= date('M d, Y', strtotime($offer['valid_till'])); ?>
                <?php else: ?>
                  <i class="fas fa-infinity me-1"></i>Permanent Offer
                <?php endif; ?>
              </small>
            </div>
          </div>
        </div>
      <?php endforeach; else: ?>
        <div style="grid-column:1/-1;text-align:center;padding:4rem 1rem;color:rgba(255,255,255,0.7)">
          <i class="fas fa-tag fa-3x mb-3 opacity-50"></i>
          <p>No current offers available. Check back later for exclusive deals!</p>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- Premium Login Modal -->
<div class="modal fade modal-premium" id="loginModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
</div>
<?php include '../includes/footer.php'; ?>


<script>
function showLoginPopup(){ $('#loginModal').modal('show'); }

// Enhanced Navbar scroll effect
window.addEventListener('scroll', function(){ 
  const nav = document.querySelector('.navbar-premium');
  if(!nav) return;
  if(window.scrollY > 50){ 
    nav.classList.add('scrolled'); 
  } else { 
    nav.classList.remove('scrolled'); 
  }
});

// Advanced Scroll reveal animation
document.addEventListener('DOMContentLoaded', function(){
  const reveals = document.querySelectorAll('.scroll-reveal');
  const handler = () => {
    reveals.forEach((el, index) => {
      const windowHeight = window.innerHeight;
      const elementTop = el.getBoundingClientRect().top;
      const elementVisible = 150;
      if(elementTop < windowHeight - elementVisible) {
        setTimeout(() => {
          el.classList.add('revealed');
        }, index * 200);
      }
    });
  };
  window.addEventListener('scroll', handler);
  handler();
  
  // Add hover effects to movie cards
  const movieCards = document.querySelectorAll('.movie-card-premium');
  movieCards.forEach(card => {
    card.addEventListener('mouseenter', function() {
      this.style.zIndex = '10';
    });
    card.addEventListener('mouseleave', function() {
      this.style.zIndex = '1';
    });
  });
});

// Add parallax effect to hero section
window.addEventListener('scroll', function() {
  const scrolled = window.pageYOffset;
  const hero = document.querySelector('.hero-premium');
  if(hero) {
    hero.style.transform = `translateY(${scrolled * 0.5}px)`;
  }
});
</script>
</body>
</html>