<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

require_user();

$errors = [];
$cinemas = [];

try {
    $cinemas = $pdo->query("SELECT * FROM cinemas WHERE status = 'active'")->fetchAll();
} catch (PDOException $e) {
    $errors[] = "Unable to load cinemas. Please try again later.";
    error_log("Database error in cinemas.php: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Cinemas - NEXTFLIX</title>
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
        text-decoration: none;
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
        text-decoration: none;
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

    /* Premium Sections */
    .section-premium {
        padding: 4rem 0;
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
        margin-bottom: 3rem;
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

    /* Ultimate Cinema Cards */
    .cinemas-grid-premium {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
        gap: 2.5rem;
        margin-top: 2rem;
    }

    .cinema-card-premium {
        background: linear-gradient(145deg, rgba(42, 42, 42, 0.7), rgba(26, 26, 26, 0.9));
        backdrop-filter: blur(20px);
        border-radius: 20px;
        overflow: hidden;
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        border: 1px solid rgba(255, 255, 255, 0.1);
        position: relative;
        display: flex;
        flex-direction: column;
        box-shadow: var(--shadow-strong);
    }

    .cinema-card-premium::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: var(--gradient);
        z-index: 2;
    }

    .cinema-card-premium:hover {
        transform: translateY(-12px) scale(1.02);
        box-shadow: 
            0 25px 60px rgba(229, 9, 20, 0.3),
            0 0 0 1px rgba(229, 9, 20, 0.2);
        border-color: var(--primary);
    }

    .cinema-image-premium {
        height: 250px;
        overflow: hidden;
        position: relative;
    }

    .cinema-image-premium img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: all 0.6s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .cinema-card-premium:hover .cinema-image-premium img {
        transform: scale(1.15);
    }

    .cinema-badge-premium {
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

    .cinema-info-premium {
        padding: 2rem;
        flex: 1;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }

    .cinema-title-premium {
        font-size: 1.6rem;
        font-weight: 700;
        color: var(--light);
        margin-bottom: 1rem;
        line-height: 1.3;
    }

    .cinema-location-premium {
        color: var(--primary);
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 1rem;
        font-size: 1rem;
    }

    .cinema-amenities-premium {
        color: rgba(255, 255, 255, 0.9);
        margin-bottom: 1.5rem;
        line-height: 1.5;
    }

    .cinema-amenities-premium strong {
        color: var(--light);
    }

    .cinema-pricing-premium {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1.5rem;
        padding: 1rem;
        background: rgba(255, 255, 255, 0.05);
        border-radius: 12px;
        border: 1px solid rgba(255, 255, 255, 0.1);
    }

    .price-tier {
        text-align: center;
        flex: 1;
    }

    .price-tier:first-child {
        border-right: 1px solid rgba(255, 255, 255, 0.1);
    }

    .price-label {
        font-size: 0.85rem;
        color: rgba(255, 255, 255, 0.7);
        margin-bottom: 0.5rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .price-amount {
        font-size: 1.3rem;
        font-weight: 800;
        color: var(--light);
    }

    .regular-price .price-amount {
        color: var(--light);
    }

    .premium-price .price-amount {
        color: var(--gold);
        background: var(--gradient-gold);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    .cinema-actions-premium {
        display: flex;
        gap: 0.8rem;
    }

    .btn-cinema-action {
        flex: 1;
        padding: 1rem;
        border: none;
        border-radius: 12px;
        font-weight: 600;
        transition: all 0.3s ease;
        font-size: 0.95rem;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
    }

    /* Stats Section Premium */
    .stats-section-premium {
        background: linear-gradient(135deg, var(--dark) 0%, var(--darker) 100%);
        padding: 4rem 0;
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

    /* Error Alert Styles */
    .alert-premium {
        background: rgba(229, 9, 20, 0.1);
        backdrop-filter: blur(20px);
        border: 1px solid rgba(229, 9, 20, 0.3);
        border-radius: 12px;
        padding: 1.5rem;
        margin: 2rem auto;
        max-width: 800px;
        color: var(--light);
    }

    .alert-premium h4 {
        color: var(--primary);
        margin-bottom: 0.5rem;
    }

    .alert-premium ul {
        margin-bottom: 0;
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

    /* Enhanced Responsive Design */
    @media (max-width: 1200px) {
        .container-nav {
            padding: 0 20px;
        }
        
        .section-title {
            font-size: 2.8rem;
        }
        
        .cinemas-grid-premium {
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
        }
    }

    @media (max-width: 992px) {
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
        
        .cinemas-grid-premium {
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 2rem;
        }
    }

    @media (max-width: 768px) {
        body {
            padding-top: 75px;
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
        
        .cinemas-grid-premium {
            grid-template-columns: 1fr;
            gap: 1.5rem;
        }
        
        .cinema-image-premium {
            height: 200px;
        }
        
        .cinema-pricing-premium {
            flex-direction: column;
            gap: 1rem;
        }
        
        .price-tier:first-child {
            border-right: none;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            padding-bottom: 1rem;
        }
    }

    @media (max-width: 576px) {
        .cinema-image-premium {
            height: 180px;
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
        
        .cinema-actions-premium {
            flex-direction: column;
        }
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
                <a class="nav-link-premium" href="index.php">
                    <i class="fas fa-home me-2"></i>Home
                </a>
                <a class="nav-link-premium" href="movies.php">
                    <i class="fas fa-film me-2"></i>Movies
                </a>
                <a class="nav-link-premium active" href="cinemas.php">
                    <i class="fas fa-map-marker-alt me-2"></i>Cinemas
                </a>
                <a class="nav-link-premium" href="offers.php">
                    <i class="fas fa-tag me-2"></i>Offers
                </a>
                <a class="nav-link-premium" href="bookings.php">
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
                     <a class="btn-secondary-premium btn-premium" href="logout.php" style="color:#ffdddd">
            <i class="fas fa-sign-out-alt me-2"></i>Logout
        </a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <!-- Error Display -->
    <?php if (!empty($errors)): ?>
        <div class="container" style="max-width:1400px;margin:0 auto;padding:0 25px">
            <div class="alert-premium scroll-reveal">
                <h4><i class="fas fa-exclamation-triangle me-2"></i>Unable to Load Cinemas</h4>
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
                <p class="mt-2 mb-0">Please try refreshing the page or contact support if the problem persists.</p>
            </div>
        </div>
    <?php endif; ?>

    <!-- Premium Stats Section -->
    <section class="stats-section-premium" aria-label="Statistics">
        <div class="container" style="max-width:1400px;margin:0 auto;padding:0 25px">
            <div class="section-header-premium">
                <h2 class="section-title">Premium Cinema Experience</h2>
                <p class="section-subtitle">Discover our luxury cinemas with state-of-the-art facilities and unparalleled comfort</p>
            </div>
            <div class="stats-grid-premium">
                <div class="stat-item-premium scroll-reveal">
                    <div class="stat-icon-premium"><i class="fas fa-theater-masks"></i></div>
                    <div class="stat-number-premium"><?= count($cinemas) ?>+</div>
                    <div class="stat-label-premium">Luxury Cinemas</div>
                </div>
                <div class="stat-item-premium scroll-reveal">
                    <div class="stat-icon-premium"><i class="fas fa-map-marker-alt"></i></div>
                    <div class="stat-number-premium">15+</div>
                    <div class="stat-label-premium">Cities Covered</div>
                </div>
                <div class="stat-item-premium scroll-reveal">
                    <div class="stat-icon-premium"><i class="fas fa-couch"></i></div>
                    <div class="stat-number-premium">5000+</div>
                    <div class="stat-label-premium">Premium Seats</div>
                </div>
                <div class="stat-item-premium scroll-reveal">
                    <div class="stat-icon-premium"><i class="fas fa-star"></i></div>
                    <div class="stat-number-premium">4.9/5</div>
                    <div class="stat-label-premium">Customer Rating</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Cinemas Section -->
    <section class="section-premium section-darker">
        <div class="container" style="max-width:1400px;margin:0 auto;padding:0 25px">
            <div class="section-header-premium">
                <h2 class="section-title">Our Premium Cinemas</h2>
                <p class="section-subtitle">Experience movies like never before in our state-of-the-art luxury theaters</p>
            </div>
            
            <?php if (empty($errors) && count($cinemas) > 0): ?>
                <div class="cinemas-grid-premium">
                    <?php foreach($cinemas as $cinema): ?>
                        <article class="cinema-card-premium scroll-reveal" role="article" aria-label="<?= htmlspecialchars($cinema['name']); ?> cinema">
                            <div class="cinema-image-premium">
                                <?php 
                                $image_path = $cinema['image'] ? '../assets/images/cinemas/' . htmlspecialchars($cinema['image']) : '../assets/images/default-cinema.jpg';
                                ?>
                                <img src="<?= $image_path; ?>" 
                                     alt="<?= htmlspecialchars($cinema['name']); ?>" 
                                     loading="lazy"
                                     onerror="this.src='../assets/images/default-cinema.jpg'">
                                <div class="cinema-badge-premium">Premium</div>
                            </div>
                            <div class="cinema-info-premium">
                                <div>
                                    <h3 class="cinema-title-premium"><?= htmlspecialchars($cinema['name']); ?></h3>
                                    <p class="cinema-location-premium">
                                        <i class="fas fa-map-marker-alt"></i> 
                                        <?= htmlspecialchars($cinema['location']); ?>, <?= htmlspecialchars($cinema['city']); ?>
                                    </p>
                                    <p class="cinema-amenities-premium">
                                        <strong>Premium Amenities:</strong> <?= htmlspecialchars($cinema['amenities'] ?? 'Luxury seating, Dolby sound, Premium food service'); ?>
                                    </p>
                                    
                                    <div class="cinema-pricing-premium">
                                        <div class="price-tier regular-price">
                                            <div class="price-label">Regular</div>
                                            <div class="price-amount">PKR <?= number_format($cinema['regular_price'] ?? 800); ?></div>
                                        </div>
                                        <div class="price-tier premium-price">
                                            <div class="price-label">Premium</div>
                                            <div class="price-amount">PKR <?= number_format($cinema['premium_price'] ?? 1200); ?></div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="cinema-actions-premium">
                                    <a href="movies.php?cinema=<?= $cinema['id']; ?>" class="btn-primary-premium btn-cinema-action">
                                        <i class="fas fa-ticket-alt me-2"></i>View Showtimes
                                    </a>
                                    <button class="btn-secondary-premium btn-cinema-action" onclick="showCinemaDetails(<?= $cinema['id']; ?>)">
                                        <i class="fas fa-info-circle me-2"></i>Details
                                    </button>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php elseif (empty($errors)): ?>
                <div class="text-center py-5 scroll-reveal">
                    <i class="fas fa-theater-masks fa-4x text-muted mb-3 opacity-50"></i>
                    <h3 class="text-white">No Cinemas Available</h3>
                    <p class="text-muted mb-4">We're working on bringing premium cinema experiences to your city</p>
                    <a href="index.php" class="btn-primary-premium btn-premium">
                        <i class="fas fa-home me-2"></i>Return Home
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <?php include '../includes/footer.php'; ?>

    <script>
    function showCinemaDetails(cinemaId) {
        // You can implement modal or redirect to cinema details page
        alert('Cinema details for ID: ' + cinemaId + ' - Feature coming soon!');
    }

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
        
        // Add hover effects to cinema cards
        const cinemaCards = document.querySelectorAll('.cinema-card-premium');
        cinemaCards.forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.zIndex = '10';
            });
            card.addEventListener('mouseleave', function() {
                this.style.zIndex = '1';
            });
        });

        // Handle image loading errors
        document.querySelectorAll('.cinema-image-premium img').forEach(img => {
            img.addEventListener('error', function() {
                this.src = '../assets/images/default-cinema.jpg';
            });
        });
    });
    </script>
</body>
</html>