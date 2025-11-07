<?php
session_start();
// OLD: require_once 'includes/db.php';
// NEW: 
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php'; 
require_once __DIR__ . '/../includes/functions.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Get movie id and showtime id from GET parameters
$movie_id = isset($_GET['movie']) ? intval($_GET['movie']) : 0;
$showtime_id = isset($_GET['showtime']) ? intval($_GET['showtime']) : 0;

// Fetch selected movie
$movie = [];
if ($movie_id) {
    $stmt = $pdo->prepare("SELECT * FROM movies WHERE id = ?");
    $stmt->execute([$movie_id]);
    $movie = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Fetch showtimes for selected movie
$showtimes = [];
if ($movie_id) {
    $stmt = $pdo->prepare("SELECT s.*, c.name as cinema_name FROM showtimes s 
                           JOIN cinemas c ON s.cinema_id = c.id 
                           WHERE s.movie_id = ? ORDER BY s.show_date, s.show_time");
    $stmt->execute([$movie_id]);
    $showtimes = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Fetch selected showtime details
$selected_showtime = null;
if ($showtime_id) {
    $stmt = $pdo->prepare("SELECT s.*, c.name as cinema_name FROM showtimes s 
                           JOIN cinemas c ON s.cinema_id = c.id 
                           WHERE s.id = ?");
    $stmt->execute([$showtime_id]);
    $selected_showtime = $stmt->fetch(PDO::FETCH_ASSOC);

    // Fetch booked seats for this showtime
    $stmt = $pdo->prepare("SELECT seats FROM bookings WHERE showtime_id = ?");
    $stmt->execute([$showtime_id]);
    $bookedSeatsRaw = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $booked_seats = [];
    foreach($bookedSeatsRaw as $seats) {
        $booked_seats = array_merge($booked_seats, explode(',', $seats));
    }
} else {
    $booked_seats = [];
}

// Fetch offers
$stmt = $pdo->query("SELECT * FROM offers WHERE is_active = 1");
$offers = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Book Tickets - NEXTFLIX</title>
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

    /* Movie Booking Header */
    .movie-booking-header-premium {
        background: linear-gradient(145deg, rgba(42, 42, 42, 0.7), rgba(26, 26, 26, 0.9));
        backdrop-filter: blur(20px);
        border-radius: 20px;
        padding: 2rem;
        margin-bottom: 2rem;
        border: 1px solid rgba(255, 255, 255, 0.1);
    }

    .movie-poster-premium {
        border-radius: 12px;
        overflow: hidden;
        box-shadow: var(--shadow-strong);
    }

    .movie-poster-premium img {
        width: 100%;
        height: 300px;
        object-fit: cover;
    }

    .movie-info-premium h1 {
        font-size: 2.5rem;
        font-weight: 800;
        margin-bottom: 1rem;
        color: var(--light);
    }

    .movie-meta-premium {
        color: var(--primary);
        font-weight: 600;
        margin-bottom: 1rem;
        font-size: 1.1rem;
    }

    .movie-description-premium {
        color: rgba(255, 255, 255, 0.9);
        line-height: 1.6;
        margin-bottom: 1rem;
    }

    .movie-rating-premium {
        font-size: 1.1rem;
        font-weight: 600;
    }

    /* Showtime Selection */
    .showtime-selection-premium {
        margin-bottom: 2rem;
    }

    .showtimes-grid-premium {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 1rem;
    }

    .showtime-card-premium {
        background: linear-gradient(145deg, rgba(42, 42, 42, 0.7), rgba(26, 26, 26, 0.9));
        backdrop-filter: blur(20px);
        border-radius: 12px;
        padding: 1.5rem;
        border: 1px solid rgba(255, 255, 255, 0.1);
        transition: all 0.3s ease;
        text-decoration: none;
        color: inherit;
    }

    .showtime-card-premium:hover {
        border-color: var(--primary);
        transform: translateY(-3px);
        box-shadow: 0 10px 25px rgba(229, 9, 20, 0.2);
    }

    .showtime-card-premium.active {
        border-color: var(--primary);
        background: rgba(229, 9, 20, 0.1);
    }

    .cinema-name-premium {
        font-size: 1.2rem;
        font-weight: 700;
        color: var(--light);
        margin-bottom: 0.5rem;
    }

    .show-date-premium, .show-time-premium, .screen-name-premium, .ticket-price-premium {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        margin-bottom: 0.3rem;
        color: rgba(255, 255, 255, 0.8);
    }

    .ticket-price-premium {
        color: var(--gold);
        font-weight: 600;
    }

    /* Seat Selection */
    .seat-selection-premium {
        margin-bottom: 2rem;
    }

    .seat-map-premium {
        background: linear-gradient(145deg, rgba(42, 42, 42, 0.7), rgba(26, 26, 26, 0.9));
        backdrop-filter: blur(20px);
        border-radius: 20px;
        padding: 2rem;
        border: 1px solid rgba(255, 255, 255, 0.1);
    }

    .screen-premium {
        text-align: center;
        background: var(--gradient);
        color: white;
        padding: 1rem;
        border-radius: 8px;
        margin-bottom: 2rem;
        font-weight: 600;
    }

    .seats-grid-premium {
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
        align-items: center;
        margin-bottom: 2rem;
    }

    .seats-row-premium {
        display: flex;
        gap: 0.5rem;
    }

    .seat-premium {
        width: 40px;
        height: 40px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.8rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
        border: 2px solid transparent;
    }

    .seat-premium.available {
        background: rgba(255, 255, 255, 0.1);
        color: white;
        border-color: rgba(255, 255, 255, 0.3);
    }

    .seat-premium.available:hover {
        background: rgba(255, 255, 255, 0.2);
    }

    .seat-premium.selected {
        background: var(--primary);
        color: white;
        border-color: var(--primary);
    }

    .seat-premium.booked {
        background: rgba(255, 255, 255, 0.05);
        color: rgba(255, 255, 255, 0.3);
        border-color: rgba(255, 255, 255, 0.1);
        cursor: not-allowed;
    }

    .seat-premium.vip {
        background: linear-gradient(135deg, #ffd700, #ffed4a);
        color: #000;
        border-color: #ffd700;
    }

    .seat-legend-premium {
        display: flex;
        justify-content: center;
        gap: 2rem;
        flex-wrap: wrap;
    }

    .legend-item-premium {
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    /* Offers Selection */
    .offers-selection-premium {
        margin-bottom: 2rem;
    }

    .offers-list-premium {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }

    .offer-item-premium {
        display: flex;
        align-items: center;
        gap: 1rem;
    }

    .offer-content-premium {
        flex: 1;
        background: linear-gradient(145deg, rgba(42, 42, 42, 0.7), rgba(26, 26, 26, 0.9));
        backdrop-filter: blur(20px);
        border-radius: 12px;
        padding: 1.5rem;
        border: 1px solid rgba(255, 255, 255, 0.1);
        display: flex;
        justify-content: between;
        align-items: center;
        transition: all 0.3s ease;
    }

    .offer-content-premium.active {
        border-color: var(--primary);
        background: rgba(229, 9, 20, 0.1);
    }

    .offer-details-premium h5 {
        margin-bottom: 0.5rem;
    }

    .discount-premium {
        background: var(--gradient);
        color: white;
        padding: 0.5rem 1rem;
        border-radius: 20px;
        font-weight: 600;
        font-size: 0.9rem;
    }

    /* Booking Summary */
    .booking-summary-premium {
        background: linear-gradient(145deg, rgba(42, 42, 42, 0.7), rgba(26, 26, 26, 0.9));
        backdrop-filter: blur(20px);
        border-radius: 20px;
        padding: 2rem;
        border: 1px solid rgba(255, 255, 255, 0.1);
        position: sticky;
        top: 100px;
    }

    .summary-item-premium {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0.8rem 0;
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    }

    .summary-item-premium.total {
        border-top: 2px solid var(--primary);
        border-bottom: none;
        font-weight: 700;
        font-size: 1.1rem;
        margin-top: 1rem;
        padding-top: 1rem;
    }

    .btn-booking-action {
        width: 100%;
        padding: 1rem;
        font-size: 1.1rem;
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

    /* Responsive */
    @media (max-width: 768px) {
        .container-nav {
            flex-direction: column;
            gap: 1rem;
        }
        
        .nav-center {
            order: 3;
            width: 100%;
        }
        
        .movie-info-premium h1 {
            font-size: 2rem;
        }
        
        .showtimes-grid-premium {
            grid-template-columns: 1fr;
        }
        
        .seat-premium {
            width: 35px;
            height: 35px;
            font-size: 0.7rem;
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
                <a class="nav-link-premium" href="cinemas.php">
                    <i class="fas fa-map-marker-alt me-2"></i>Cinemas
                </a>
                <a class="nav-link-premium" href="offers.php">
                    <i class="fas fa-tag me-2"></i>Offers
                </a>
                <a class="nav-link-premium active" href="bookings.php">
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

    <!-- Main Content -->
    <section class="section-premium section-darker">
        <div class="container" style="max-width:1400px;margin:0 auto;padding:0 25px">
            <div class="row">
                <div class="col-lg-8">
                    <!-- Movie Info -->
                    <div class="movie-booking-header-premium scroll-reveal">
                        <div class="row align-items-center">
                            <div class="col-md-4">
                                <div class="movie-poster-premium">
                                    <img src="<?= $movie['poster'] ? '../assets/images/movies/' . htmlspecialchars($movie['poster']) : '../assets/images/default-movie.jpg'; ?>" 
                                         alt="<?= htmlspecialchars($movie['title']); ?>">
                                </div>
                            </div>
                            <div class="col-md-8">
                                <div class="movie-info-premium">
                                    <h1><?= htmlspecialchars($movie['title']); ?></h1>
                                    <div class="movie-meta-premium">
                                        <i class="fas fa-film me-2 text-primary"></i><?= htmlspecialchars($movie['genre']); ?> • 
                                        <i class="fas fa-clock me-2 text-primary"></i><?= floor($movie['duration']/60); ?>h <?= $movie['duration']%60; ?>m
                                    </div>
                                    <p class="movie-description-premium"><?= htmlspecialchars($movie['description']); ?></p>
                                    <div class="movie-rating-premium">
                                        <i class="fas fa-star text-warning me-1"></i>
                                        <span class="text-white"><?= $movie['rating']; ?>/10</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Showtime Selection -->
                    <div class="showtime-selection-premium scroll-reveal">
                        <div class="section-header-premium">
                            <h2 class="section-title">Select Showtime</h2>
                            <p class="section-subtitle">Choose your preferred cinema and showtime</p>
                        </div>
                        
                        <?php if (count($showtimes) > 0): ?>
                            <div class="showtimes-grid-premium">
                                <?php foreach($showtimes as $st): ?>
                                    <a href="bookings.php?movie=<?= $movie_id; ?>&showtime=<?= $st['id']; ?>" 
                                       class="showtime-card-premium <?= $showtime_id == $st['id'] ? 'active' : ''; ?>">
                                        <div class="cinema-name-premium"><?= htmlspecialchars($st['cinema_name']); ?></div>
                                        <div class="show-date-premium">
                                            <i class="fas fa-calendar-alt me-1"></i><?= date('D, M d', strtotime($st['show_date'])); ?>
                                        </div>
                                        <div class="show-time-premium">
                                            <i class="fas fa-clock me-1"></i><?= date('g:i A', strtotime($st['show_time'])); ?>
                                        </div>
                                        <div class="screen-name-premium">
                                            <i class="fas fa-video me-1"></i><?= htmlspecialchars($st['screen_name']); ?></div>
                                        <div class="ticket-price-premium">
                                            <i class="fas fa-ticket-alt me-1"></i>PKR <?= number_format($st['ticket_price']); ?>
                                        </div>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-4">
                                <i class="fas fa-calendar-times fa-3x text-muted mb-3 opacity-50"></i>
                                <h4 class="text-white">No Showtimes Available</h4>
                                <p class="text-muted">Check back later for new showtimes</p>
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php if ($selected_showtime): ?>
                    <!-- Seat Selection -->
                    <div class="seat-selection-premium scroll-reveal">
                        <div class="section-header-premium">
                            <h2 class="section-title">Select Seats</h2>
                            <p class="section-subtitle">Choose your preferred seats for the ultimate experience</p>
                        </div>
                        
                        <div class="seat-map-premium">
                            <div class="screen-premium">Premium Screen</div>
                            <div class="seats-grid-premium" id="seatsGrid" 
                                 data-rows="<?= $selected_showtime['rows_count']; ?>" 
                                 data-cols="<?= $selected_showtime['cols_count']; ?>">
                                <!-- Seats will be generated by JavaScript -->
                            </div>
                            
                            <div class="seat-legend-premium">
                                <div class="legend-item-premium">
                                    <div class="seat-premium available"></div>
                                    <span class="text-white">Available</span>
                                </div>
                                <div class="legend-item-premium">
                                    <div class="seat-premium selected"></div>
                                    <span class="text-white">Selected</span>
                                </div>
                                <div class="legend-item-premium">
                                    <div class="seat-premium booked"></div>
                                    <span class="text-white">Booked</span>
                                </div>
                                <div class="legend-item-premium">
                                    <div class="seat-premium vip"></div>
                                    <span class="text-white">VIP</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Offers -->
                    <div class="offers-selection-premium scroll-reveal">
                        <div class="section-header-premium">
                            <h2 class="section-title">Available Offers</h2>
                            <p class="section-subtitle">Apply special offers to save on your booking</p>
                        </div>
                        
                        <?php if (count($offers) > 0): ?>
                            <div class="offers-list-premium">
                                <?php foreach($offers as $offer): ?>
                                    <div class="offer-item-premium">
                                        <input type="radio" name="offer" value="<?= $offer['id']; ?>" id="offer_<?= $offer['id']; ?>">
                                        <div class="offer-content-premium">
                                            <div class="offer-details-premium">
                                                <h5 class="text-white"><?= htmlspecialchars($offer['title']); ?></h5>
                                                <p><?= htmlspecialchars($offer['description']); ?></p>
                                            </div>
                                            <?php if ($offer['discount_percent'] > 0): ?>
                                                <div class="discount-premium"><?= $offer['discount_percent']; ?>% OFF</div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-3">
                                <i class="fas fa-tag fa-2x text-muted mb-2 opacity-50"></i>
                                <p class="text-muted mb-0">No offers available at the moment</p>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="col-lg-4">
                    <div class="booking-summary-premium scroll-reveal">
                        <h3 class="text-white mb-3">Booking Summary</h3>
                        <div id="bookingDetails">
                            <?php if ($selected_showtime): ?>
                                <div class="summary-item-premium">
                                    <span>Movie:</span>
                                    <span><?= htmlspecialchars($movie['title']); ?></span>
                                </div>
                                <div class="summary-item-premium">
                                    <span>Cinema:</span>
                                    <span><?= htmlspecialchars($selected_showtime['cinema_name']); ?></span>
                                </div>
                                <div class="summary-item-premium">
                                    <span>Date & Time:</span>
                                    <span><?= date('M d, Y g:i A', strtotime($selected_showtime['show_date'] . ' ' . $selected_showtime['show_time'])); ?></span>
                                </div>
                                <div class="summary-item-premium">
                                    <span>Screen:</span>
                                    <span><?= htmlspecialchars($selected_showtime['screen_name']); ?></span>
                                </div>
                                <div class="summary-item-premium">
                                    <span>Seats:</span>
                                    <span id="selectedSeats" class="text-primary">None selected</span>
                                </div>
                                <div class="summary-item-premium">
                                    <span>Base Price:</span>
                                    <span id="basePrice">PKR 0</span>
                                </div>
                                <div class="summary-item-premium">
                                    <span>Discount:</span>
                                    <span id="discountAmount" class="text-success">PKR 0</span>
                                </div>
                                <div class="summary-item-premium total">
                                    <span>Total Amount:</span>
                                    <span id="totalAmount" class="text-warning">PKR 0</span>
                                </div>
                                
                                <button class="btn-primary-premium btn-booking-action mt-4" id="proceedToPayment" disabled>
                                    <i class="fas fa-credit-card me-2"></i>Proceed to Payment
                                </button>
                            <?php else: ?>
                                <div class="text-center py-3">
                                    <i class="fas fa-ticket-alt fa-2x text-muted mb-2 opacity-50"></i>
                                    <p class="text-muted">Please select a showtime to continue</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

   <?php include '../includes/footer.php'; ?>

    <script>
    let selectedSeats = [];
    const ticketPrice = <?= $selected_showtime ? $selected_showtime['ticket_price'] : 0; ?>;
    const bookedSeats = <?= json_encode($booked_seats); ?>;

    // Generate seat map
    function generateSeatMap() {
        const rows = <?= $selected_showtime ? $selected_showtime['rows_count'] : 0; ?>;
        const cols = <?= $selected_showtime ? $selected_showtime['cols_count'] : 0; ?>;
        const grid = $('#seatsGrid');
        grid.empty();
        
        for (let row = 0; row < rows; row++) {
            const rowDiv = $('<div class="seats-row-premium"></div>');
            for (let col = 0; col < cols; col++) {
                const seatNumber = String.fromCharCode(65 + row) + (col + 1);
                const isBooked = bookedSeats.includes(seatNumber);
                const isVip = (row < 2); // First 2 rows are VIP
                const seatClass = isBooked ? 'booked' : (isVip ? 'vip' : 'available');
                
                const seat = $(`
                    <div class="seat-premium ${seatClass}" 
                         data-seat="${seatNumber}"
                         title="${seatNumber} ${isVip ? '(VIP)' : ''}">
                        ${seatNumber}
                    </div>
                `);
                
                if (!isBooked) {
                    seat.click(function() {
                        toggleSeatSelection(seatNumber);
                    });
                }
                
                rowDiv.append(seat);
            }
            grid.append(rowDiv);
        }
    }

    function toggleSeatSelection(seatNumber) {
        const index = selectedSeats.indexOf(seatNumber);
        if (index === -1) {
            selectedSeats.push(seatNumber);
            $(`.seat-premium[data-seat="${seatNumber}"]`).removeClass('available vip').addClass('selected');
        } else {
            selectedSeats.splice(index, 1);
            const isVip = seatNumber.charCodeAt(0) - 65 < 2;
            $(`.seat-premium[data-seat="${seatNumber}"]`).removeClass('selected').addClass(isVip ? 'vip' : 'available');
        }
        updateBookingSummary();
    }

    function updateBookingSummary() {
        const basePrice = selectedSeats.length * ticketPrice;
        const discount = calculateDiscount(basePrice);
        const total = basePrice - discount;
        
        $('#selectedSeats').text(selectedSeats.join(', ') || 'None selected');
        $('#basePrice').text('PKR ' + basePrice.toLocaleString());
        $('#discountAmount').text('- PKR ' + discount.toLocaleString());
        $('#totalAmount').text('PKR ' + total.toLocaleString());
        
        $('#proceedToPayment').prop('disabled', selectedSeats.length === 0);
    }

    function calculateDiscount(basePrice) {
        const selectedOffer = $('input[name="offer"]:checked').val();
        // Calculate discount based on selected offer
        // This would need to be implemented based on your offer logic
        return 0;
    }

    // Initialize when page loads
    $(document).ready(function() {
        <?php if ($selected_showtime): ?>
            generateSeatMap();
        <?php endif; ?>
        
        // Handle offer selection
        $('input[name="offer"]').change(function() {
            $('.offer-content-premium').removeClass('active');
            $(this).siblings('.offer-content-premium').addClass('active');
            updateBookingSummary();
        });
        
        // Proceed to payment
        $('#proceedToPayment').click(function() {
            if (selectedSeats.length === 0) return;
            
            const form = $('<form method="POST" action="payment.php"></form>');
            form.append(`<input type="hidden" name="showtime_id" value="<?= $showtime_id; ?>">`);
            form.append(`<input type="hidden" name="seats" value="${selectedSeats.join(',')}">`);
            form.append(`<input type="hidden" name="offer_id" value="${$('input[name="offer"]:checked').val() || ''}">`);
            form.append(`<input type="hidden" name="total_amount" value="${$('#totalAmount').text().replace('PKR ', '').replace(/,/g, '')}">`);
            
            $('body').append(form);
            form.submit();
        });

        // Add scroll animations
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
    });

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
    </script>
</body>
</html>