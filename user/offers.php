<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

require_user();

// Get all active offers from database
$offers = $pdo->query("
    SELECT * FROM offers 
    WHERE is_active = 1 AND (valid_till IS NULL OR valid_till >= CURDATE())
    ORDER BY 
        CASE WHEN type = 'permanent' THEN 1 ELSE 2 END,
        created_at DESC
")->fetchAll();

// Get user's subscription info
$user_subscription = null;
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT subscription_type, subscription_expiry FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user_subscription = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Special Offers - NEXTFLIX</title>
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

    /* Ultimate Hero Section for Offers */
    .hero-offers-premium {
        min-height: 60vh;
        background: 
            radial-gradient(circle at 20% 80%, rgba(229, 9, 20, 0.15) 0%, transparent 50%),
            radial-gradient(circle at 80% 20%, rgba(255, 215, 0, 0.1) 0%, transparent 50%),
            radial-gradient(circle at 40% 40%, rgba(0, 255, 136, 0.08) 0%, transparent 50%),
            linear-gradient(135deg, var(--dark) 0%, var(--darker) 100%);
        display: flex;
        align-items: center;
        position: relative;
        margin-top: -85px;
        overflow: hidden;
    }

    .hero-offers-premium::before {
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

    .hero-content-premium {
        position: relative;
        z-index: 2;
        text-align: center;
        max-width: 1000px;
        margin: 0 auto;
        padding: 0 30px;
    }

    .hero-title-premium {
        font-size: 4rem;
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

    .hero-subtitle-premium {
        font-size: 1.4rem;
        color: rgba(255, 255, 255, 0.9);
        margin-bottom: 3rem;
        font-weight: 400;
        max-width: 600px;
        margin-left: auto;
        margin-right: auto;
        line-height: 1.6;
    }

    .hero-buttons-premium {
        display: flex;
        gap: 1.5rem;
        justify-content: center;
        flex-wrap: wrap;
    }

    /* Premium Offers Grid */
    .offers-grid-premium {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(380px, 1fr));
        gap: 2.5rem;
        margin-top: 2rem;
    }

    .offer-card-premium {
        background: linear-gradient(145deg, rgba(42, 42, 42, 0.7), rgba(26, 26, 26, 0.9));
        backdrop-filter: blur(20px);
        border-radius: 20px;
        overflow: hidden;
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        border: 1px solid rgba(255, 255, 255, 0.1);
        position: relative;
        box-shadow: var(--shadow-strong);
    }

    .offer-card-premium::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: var(--gradient);
        z-index: 2;
    }

    .offer-card-premium:hover {
        transform: translateY(-12px) scale(1.02);
        box-shadow: 
            0 25px 60px rgba(229, 9, 20, 0.3),
            0 0 0 1px rgba(229, 9, 20, 0.2);
        border-color: var(--primary);
    }

    .offer-card-premium.premium-offer::before {
        background: var(--gradient-gold);
    }

    .offer-card-premium.permanent-offer::before {
        background: var(--accent);
    }

    .offer-header-premium {
        padding: 2.5rem 2rem;
        position: relative;
        overflow: hidden;
        min-height: 200px;
        display: flex;
        flex-direction: column;
        justify-content: center;
    }

    .offer-card-premium:nth-child(1) .offer-header-premium {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    }

    .offer-card-premium:nth-child(2) .offer-header-premium {
        background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
    }

    .offer-card-premium:nth-child(3) .offer-header-premium {
        background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
    }

    .offer-card-premium:nth-child(4) .offer-header-premium {
        background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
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
        font-size: 0.9rem;
        box-shadow: 0 6px 20px rgba(0, 0, 0, 0.3);
        display: flex;
        align-items: center;
        gap: 6px;
        z-index: 3;
    }

    .offer-badge-premium.premium-badge {
        background: var(--gold);
        color: var(--darker);
    }

    .offer-badge-premium.permanent-badge {
        background: var(--accent);
        color: var(--darker);
    }

    .offer-title-premium {
        font-size: 1.8rem;
        font-weight: 800;
        color: var(--light);
        margin-bottom: 1rem;
        line-height: 1.3;
    }

    .offer-description-premium {
        color: rgba(255, 255, 255, 0.95);
        margin-bottom: 1.5rem;
        line-height: 1.5;
        font-size: 1rem;
    }

    .offer-price-premium {
        font-size: 2.5rem;
        font-weight: 900;
        color: var(--light);
        margin-bottom: 0.5rem;
        text-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
    }

    .offer-price-premium .currency {
        font-size: 1.2rem;
        vertical-align: super;
    }

    .offer-discount-premium {
        font-size: 3rem;
        font-weight: 900;
        color: var(--light);
        margin-bottom: 0.5rem;
        text-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
    }

    .offer-duration-premium {
        color: rgba(255, 255, 255, 0.9);
        font-size: 1rem;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .offer-features-premium {
        padding: 2rem;
    }

    .feature-list-premium {
        list-style: none;
        padding: 0;
        margin-bottom: 2rem;
    }

    .feature-list-premium li {
        padding: 0.8rem 0;
        display: flex;
        align-items: center;
        gap: 1rem;
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    }

    .feature-list-premium li:last-child {
        border-bottom: none;
    }

    .feature-list-premium li i {
        color: var(--primary);
        font-size: 1.1rem;
        width: 20px;
        text-align: center;
    }

    .savings-badge-premium {
        background: var(--accent);
        color: var(--darker);
        padding: 1rem 1.5rem;
        border-radius: 15px;
        font-size: 1rem;
        font-weight: 800;
        text-align: center;
        margin-bottom: 1.5rem;
        box-shadow: 0 6px 20px rgba(0, 255, 136, 0.3);
    }

    .validity-premium {
        text-align: center;
        color: rgba(255, 255, 255, 0.7);
        font-size: 0.95rem;
        margin-bottom: 1.5rem;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
    }

    .offer-actions-premium {
        display: flex;
        gap: 1rem;
    }

    .btn-offer-action {
        flex: 1;
        padding: 1.2rem;
        border: none;
        border-radius: 12px;
        font-weight: 700;
        transition: all 0.3s ease;
        font-size: 1rem;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
    }

    /* User Subscription Status */
    .subscription-status-premium {
        background: linear-gradient(145deg, rgba(42, 42, 42, 0.7), rgba(26, 26, 26, 0.9));
        backdrop-filter: blur(20px);
        border-radius: 20px;
        padding: 2rem;
        margin-bottom: 3rem;
        border: 1px solid rgba(255, 255, 255, 0.1);
        box-shadow: var(--shadow-strong);
        border-left: 4px solid var(--primary);
    }

    .subscription-status-premium.premium-status {
        border-left-color: var(--gold);
        background: linear-gradient(145deg, rgba(255, 215, 0, 0.1), rgba(26, 26, 26, 0.9));
    }

    /* Comparison Table Premium */
    .comparison-table-premium {
        background: linear-gradient(145deg, rgba(42, 42, 42, 0.7), rgba(26, 26, 26, 0.9));
        backdrop-filter: blur(20px);
        border-radius: 20px;
        padding: 2.5rem;
        margin: 3rem 0;
        border: 1px solid rgba(255, 255, 255, 0.1);
        box-shadow: var(--shadow-strong);
        overflow: hidden;
    }

    .comparison-table-premium table {
        width: 100%;
        border-collapse: collapse;
    }

    .comparison-table-premium th {
        background: var(--gradient);
        color: var(--light);
        padding: 1.5rem;
        text-align: center;
        font-weight: 700;
        font-size: 1.1rem;
    }

    .comparison-table-premium td {
        padding: 1.2rem 1.5rem;
        text-align: center;
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        color: rgba(255, 255, 255, 0.9);
    }

    .comparison-table-premium tr:hover {
        background: rgba(255, 255, 255, 0.05);
    }

    .comparison-table-premium td:first-child {
        text-align: left;
        font-weight: 600;
        color: var(--light);
    }

    .feature-check-premium {
        color: var(--accent);
        font-size: 1.3rem;
    }

    .feature-cross-premium {
        color: var(--primary);
        font-size: 1.3rem;
    }

    /* FAQ Section */
    .faq-grid-premium {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
        gap: 2rem;
        margin-top: 2rem;
    }

    .faq-item-premium {
        background: linear-gradient(145deg, rgba(42, 42, 42, 0.7), rgba(26, 26, 26, 0.9));
        backdrop-filter: blur(20px);
        border-radius: 15px;
        padding: 2rem;
        border: 1px solid rgba(255, 255, 255, 0.1);
        transition: all 0.3s ease;
    }

    .faq-item-premium:hover {
        border-color: var(--primary);
        transform: translateY(-5px);
    }

    .faq-item-premium h5 {
        color: var(--light);
        margin-bottom: 1rem;
        font-size: 1.2rem;
        font-weight: 600;
    }

    .faq-item-premium p {
        color: rgba(255, 255, 255, 0.8);
        line-height: 1.6;
        margin: 0;
    }

    /* Category Headers */
    .category-header-premium {
        display: flex;
        align-items: center;
        gap: 1.5rem;
        margin-bottom: 3rem;
        padding-bottom: 1.5rem;
        border-bottom: 2px solid rgba(255, 255, 255, 0.1);
    }

    .category-icon-premium {
        width: 70px;
        height: 70px;
        background: var(--gradient);
        border-radius: 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2rem;
        color: var(--light);
        box-shadow: 0 8px 25px rgba(229, 9, 20, 0.3);
    }

    .category-icon-premium.premium-icon {
        background: var(--gradient-gold);
    }

    .category-icon-premium.discount-icon {
        background: var(--gradient-premium);
    }

    .category-content-premium h2 {
        font-size: 2.5rem;
        font-weight: 800;
        background: linear-gradient(135deg, var(--light), var(--primary));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        margin-bottom: 0.5rem;
    }

    .category-content-premium p {
        color: rgba(255, 255, 255, 0.8);
        font-size: 1.1rem;
        margin: 0;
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
        
        .offers-grid-premium {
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
        
        .hero-title-premium {
            font-size: 3rem;
        }
        
        .offers-grid-premium {
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 2rem;
        }
        
        .faq-grid-premium {
            grid-template-columns: 1fr;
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
        
        .hero-title-premium {
            font-size: 2.5rem;
        }
        
        .hero-subtitle-premium {
            font-size: 1.1rem;
        }
        
        .offers-grid-premium {
            grid-template-columns: 1fr;
            gap: 1.5rem;
        }
        
        .offer-actions-premium {
            flex-direction: column;
        }
        
        .hero-buttons-premium {
            flex-direction: column;
            align-items: center;
        }
        
        .category-header-premium {
            flex-direction: column;
            text-align: center;
            gap: 1rem;
        }
    }

    @media (max-width: 576px) {
        .hero-title-premium {
            font-size: 2rem;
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
        
        .offer-header-premium {
            padding: 2rem 1.5rem;
        }
        
        .offer-title-premium {
            font-size: 1.5rem;
        }
        
        .comparison-table-premium {
            padding: 1.5rem;
            overflow-x: auto;
        }
        
        .comparison-table-premium table {
            min-width: 500px;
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
                <a class="nav-link-premium active" href="offers.php">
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

    <!-- Ultimate Hero Section for Offers -->
    <section class="hero-offers-premium" role="region" aria-label="Offers Hero">
        <div class="hero-content-premium">
            <h1 class="hero-title-premium">Exclusive Premium Offers</h1>
            <p class="hero-subtitle-premium">Unlock amazing discounts and premium benefits for the ultimate cinema experience</p>
            <div class="hero-buttons-premium">
                <a href="#subscription-offers" class="btn-primary-premium btn-premium">
                    <i class="fas fa-crown me-2"></i>Premium Plans
                </a>
                <a href="#discount-offers" class="btn-secondary-premium btn-premium">
                    <i class="fas fa-tag me-2"></i>Discount Offers
                </a>
            </div>
        </div>
    </section>

    <!-- User Subscription Status -->
    <?php if (isset($_SESSION['user_id'])): ?>
    <section class="section-premium section-dark">
        <div class="container" style="max-width:1400px;margin:0 auto;padding:0 25px">
            <div class="subscription-status-premium <?= $user_subscription && $user_subscription['subscription_type'] === 'premium' ? 'premium-status' : ''; ?> scroll-reveal">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h4 class="text-white mb-2">
                            <i class="fas fa-<?= $user_subscription && $user_subscription['subscription_type'] === 'premium' ? 'crown text-warning' : 'user text-primary'; ?> me-2"></i>
                            <?= $user_subscription && $user_subscription['subscription_type'] === 'premium' ? 'Premium Member' : 'Free Member'; ?>
                        </h4>
                        <p class="mb-0 text-white-50">
                            <?php if ($user_subscription && $user_subscription['subscription_type'] === 'premium'): ?>
                                Your premium subscription 
                                <?php if ($user_subscription['subscription_expiry']): ?>
                                    expires on <?= date('M j, Y', strtotime($user_subscription['subscription_expiry'])); ?>
                                <?php else: ?>
                                    is active
                                <?php endif; ?>
                            <?php else: ?>
                                Upgrade to premium for unlimited movies and exclusive benefits
                            <?php endif; ?>
                        </p>
                    </div>
                    <div class="col-md-4 text-md-end">
                        <?php if (!($user_subscription && $user_subscription['subscription_type'] === 'premium')): ?>
                            <a href="#subscription-offers" class="btn-primary-premium btn-premium">
                                <i class="fas fa-crown me-2"></i>Upgrade Now
                            </a>
                        <?php else: ?>
                            <span class="badge bg-success fs-6 p-3 rounded-pill">
                                <i class="fas fa-check me-2"></i>Premium Active
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Subscription Offers -->
    <section id="subscription-offers" class="section-premium section-darker">
        <div class="container" style="max-width:1400px;margin:0 auto;padding:0 25px">
            <div class="category-header-premium">
                <div class="category-icon-premium premium-icon">
                    <i class="fas fa-crown"></i>
                </div>
                <div class="category-content-premium">
                    <h2>Premium Subscription Plans</h2>
                    <p>Unlock unlimited movies and exclusive benefits with our premium plans</p>
                </div>
            </div>

            <div class="offers-grid-premium">
                <?php 
                $subscription_offers = array_filter($offers, function($offer) {
                    return $offer['type'] === 'subscription';
                });
                
                if (empty($subscription_offers)): ?>
                    <div class="col-12 text-center py-5 scroll-reveal">
                        <i class="fas fa-crown fa-4x text-muted mb-3 opacity-50"></i>
                        <h3 class="text-white">No Subscription Offers Available</h3>
                        <p class="text-muted mb-4">Check back later for new premium offers</p>
                        <a href="index.php" class="btn-primary-premium btn-premium">
                            <i class="fas fa-home me-2"></i>Return Home
                        </a>
                    </div>
                <?php else: ?>
                    <?php foreach($subscription_offers as $offer): ?>
                        <div class="offer-card-premium premium-offer scroll-reveal">
                            <div class="offer-badge-premium premium-badge">
                                <i class="fas fa-crown me-1"></i> PREMIUM
                            </div>
                            
                            <div class="offer-header-premium">
                                <h3 class="offer-title-premium"><?= htmlspecialchars($offer['title']); ?></h3>
                                <p class="offer-description-premium"><?= htmlspecialchars($offer['description']); ?></p>
                                
                                <div class="offer-discount-premium">
                                    <?= $offer['discount_percent']; ?>% OFF
                                </div>
                                
                                <div class="offer-duration-premium">
                                    <i class="fas fa-calendar-alt"></i>
                                    Valid till: <?= $offer['valid_till'] ? date('M j, Y', strtotime($offer['valid_till'])) : 'Forever'; ?>
                                </div>
                            </div>
                            
                            <div class="offer-features-premium">
                                <ul class="feature-list-premium">
                                    <li>
                                        <i class="fas fa-check"></i>
                                        <span><?= $offer['discount_percent']; ?>% discount on all movies</span>
                                    </li>
                                    <li>
                                        <i class="fas fa-check"></i>
                                        <span>Unlimited trailer access</span>
                                    </li>
                                    <li>
                                        <i class="fas fa-check"></i>
                                        <span>Priority booking</span>
                                    </li>
                                    <li>
                                        <i class="fas fa-check"></i>
                                        <span>Ad-free experience</span>
                                    </li>
                                </ul>
                                
                                <div class="validity-premium">
                                    <i class="fas fa-clock me-1"></i>
                                    <?php if ($offer['valid_till']): ?>
                                        Offer ends: <?= date('M j, Y', strtotime($offer['valid_till'])); ?>
                                    <?php else: ?>
                                        Limited time offer
                                    <?php endif; ?>
                                </div>
                                
                                <div class="offer-actions-premium">
                                    <?php if (isset($_SESSION['user_id'])): ?>
                                        <?php if ($user_subscription && $user_subscription['subscription_type'] === 'premium'): ?>
                                            <button class="btn-secondary-premium btn-offer-action" disabled>
                                                <i class="fas fa-check me-2"></i>Already Premium
                                            </button>
                                        <?php else: ?>
                                            <a href="payment.php?type=subscription&offer_id=<?= $offer['id']; ?>" class="btn-primary-premium btn-offer-action">
                                                <i class="fas fa-crown me-2"></i>Get Premium
                                            </a>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <button class="btn-primary-premium btn-offer-action" onclick="showLoginPopup()">
                                            <i class="fas fa-crown me-2"></i>Get Premium
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Discount Offers -->
    <section id="discount-offers" class="section-premium section-dark">
        <div class="container" style="max-width:1400px;margin:0 auto;padding:0 25px">
            <div class="category-header-premium">
                <div class="category-icon-premium discount-icon">
                    <i class="fas fa-tag"></i>
                </div>
                <div class="category-content-premium">
                    <h2>Special Discount Offers</h2>
                    <p>Limited time discounts and promotional offers for amazing savings</p>
                </div>
            </div>

            <div class="offers-grid-premium">
                <?php 
                $discount_offers = array_filter($offers, function($offer) {
                    return $offer['type'] !== 'subscription';
                });
                
                if (empty($discount_offers)): ?>
                    <div class="col-12 text-center py-5 scroll-reveal">
                        <i class="fas fa-tag fa-4x text-muted mb-3 opacity-50"></i>
                        <h3 class="text-white">No Discount Offers Available</h3>
                        <p class="text-muted mb-4">New offers coming soon!</p>
                        <a href="index.php" class="btn-primary-premium btn-premium">
                            <i class="fas fa-home me-2"></i>Return Home
                        </a>
                    </div>
                <?php else: ?>
                    <?php foreach($discount_offers as $index => $offer): ?>
                        <div class="offer-card-premium <?= $offer['type'] === 'permanent' ? 'permanent-offer' : ''; ?> scroll-reveal">
                            <?php if ($index === 0): ?>
                                <div class="offer-badge-premium" style="top: <?= $offer['type'] === 'permanent' ? '80px' : '20px'; ?>;">
                                    <i class="fas fa-fire me-1"></i> POPULAR
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($offer['type'] === 'permanent'): ?>
                                <div class="offer-badge-premium permanent-badge" style="top: 20px;">
                                    <i class="fas fa-infinity me-1"></i> PERMANENT
                                </div>
                            <?php endif; ?>
                            
                            <div class="offer-header-premium">
                                <h3 class="offer-title-premium"><?= htmlspecialchars($offer['title']); ?></h3>
                                <p class="offer-description-premium"><?= htmlspecialchars($offer['description']); ?></p>
                                
                                <div class="offer-discount-premium">
                                    <?= $offer['discount_percent']; ?>% OFF
                                </div>
                                
                                <?php if ($offer['type'] === 'temporary'): ?>
                                    <div class="offer-duration-premium">
                                        <i class="fas fa-bolt"></i>
                                        Limited time offer
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="offer-features-premium">
                                <ul class="feature-list-premium">
                                    <li>
                                        <i class="fas fa-check"></i>
                                        <span>Apply discount on ticket booking</span>
                                    </li>
                                    <li>
                                        <i class="fas fa-check"></i>
                                        <span>Instant savings at checkout</span>
                                    </li>
                                    <li>
                                        <i class="fas fa-check"></i>
                                        <span>No hidden charges</span>
                                    </li>
                                    <?php if ($offer['type'] === 'permanent'): ?>
                                        <li>
                                            <i class="fas fa-check"></i>
                                            <span>Available all the time</span>
                                        </li>
                                    <?php else: ?>
                                        <li>
                                            <i class="fas fa-check"></i>
                                            <span>Valid till: <?= $offer['valid_till'] ? date('M j, Y', strtotime($offer['valid_till'])) : 'Limited Time'; ?></span>
                                        </li>
                                    <?php endif; ?>
                                </ul>
                                
                                <?php if ($offer['valid_till']): ?>
                                    <div class="validity-premium">
                                        <i class="fas fa-clock me-1"></i>
                                        Valid until: <?= date('M j, Y', strtotime($offer['valid_till'])); ?>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="text-center">
                                    <small class="text-muted">
                                        This offer will be automatically applied during booking
                                    </small>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Features Comparison -->
    <section class="section-premium section-darker">
        <div class="container" style="max-width:1400px;margin:0 auto;padding:0 25px">
            <div class="section-header-premium">
                <h2 class="section-title">Plan Comparison</h2>
                <p class="section-subtitle">See how our plans compare and choose what's best for you</p>
            </div>

            <div class="comparison-table-premium scroll-reveal">
                <table>
                    <thead>
                        <tr>
                            <th>Features</th>
                            <th>Free</th>
                            <th>Premium</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Movie Bookings</td>
                            <td><i class="fas fa-check feature-check-premium"></i></td>
                            <td><i class="fas fa-check feature-check-premium"></i></td>
                        </tr>
                        <tr>
                            <td>Trailer Access</td>
                            <td>Limited</td>
                            <td><i class="fas fa-infinity feature-check-premium"></i> Unlimited</td>
                        </tr>
                        <tr>
                            <td>Discounts</td>
                            <td>Basic Offers</td>
                            <td>All Offers + Extra 10%</td>
                        </tr>
                        <tr>
                            <td>Priority Booking</td>
                            <td><i class="fas fa-times feature-cross-premium"></i></td>
                            <td><i class="fas fa-check feature-check-premium"></i></td>
                        </tr>
                        <tr>
                            <td>Ad-free Experience</td>
                            <td><i class="fas fa-times feature-cross-premium"></i></td>
                            <td><i class="fas fa-check feature-check-premium"></i></td>
                        </tr>
                        <tr>
                            <td>Customer Support</td>
                            <td>Standard</td>
                            <td>Priority 24/7</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <!-- FAQ Section -->
    <section class="section-premium section-dark">
        <div class="container" style="max-width:1400px;margin:0 auto;padding:0 25px">
            <div class="section-header-premium">
                <h2 class="section-title">Frequently Asked Questions</h2>
                <p class="section-subtitle">Get answers to common questions about our offers and subscriptions</p>
            </div>

            <div class="faq-grid-premium">
                <div class="faq-item-premium scroll-reveal">
                    <h5>How do I apply an offer?</h5>
                    <p>Offers are automatically applied during the booking process. For subscription offers, purchase them first to activate benefits.</p>
                </div>
                
                <div class="faq-item-premium scroll-reveal">
                    <h5>Can I use multiple offers together?</h5>
                    <p>Only one offer can be applied per booking. The system will automatically select the best available offer for you.</p>
                </div>
                
                <div class="faq-item-premium scroll-reveal">
                    <h5>How long do subscription offers last?</h5>
                    <p>Subscription offers are valid for the duration specified in the offer details, typically 30 days from purchase.</p>
                </div>
                
                <div class="faq-item-premium scroll-reveal">
                    <h5>What payment methods are accepted?</h5>
                    <p>We accept PayPal, Venmo, Zelle, Easypaisa, JazzCash, Sadapay, Nayapay, and bank transfers.</p>
                </div>
            </div>
        </div>
    </section>

    <?php include '../includes/footer.php'; ?>

    <script>
    function showLoginPopup() { 
        alert('Please login to purchase premium offers'); 
        // window.location.href = '../login.php';
    }

    window.addEventListener('scroll', function(){ 
        const nav = document.querySelector('.navbar-premium');
        if(!nav) return;
        if(window.scrollY > 50){ 
            nav.classList.add('scrolled'); 
        } else { 
            nav.classList.remove('scrolled'); 
        }
    });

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
        
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
    });
    </script>
</body>
</html>