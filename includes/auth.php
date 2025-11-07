<?php
// includes/auth.php - FIXED VERSION

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 👤 USER AUTH - FIXED VERSION
function require_user() {
    if (empty($_SESSION['user_id']) || empty($_SESSION['user_logged_in'])) {
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        
        header("Location: ../login.php");
        exit;
    }
    
    $_SESSION['user_last_activity'] = time();
    return true;
}

// 🔐 ADMIN AUTH
function require_admin() {
    if (empty($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        header("Location: ../admin/login.php");
        exit;
    }
    
    $_SESSION['admin_last_activity'] = time();
}

// 🎬 TRAILER ACCESS
function require_trailer_access() {
    if (!require_user()) return false;
    
    if (!canViewTrailer($_SESSION['user_id'])) {
        echo '<script>showPremiumPopup("Daily trailer limit reached. Upgrade to premium.");</script>';
        return false;
    }
    
    return true;
}

// 💰 PREMIUM ACCESS
function require_premium() {
    if (!require_user()) return false;
    
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT subscription_type, subscription_expiry FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    
    if ($user['subscription_type'] !== 'premium' || ($user['subscription_expiry'] && strtotime($user['subscription_expiry']) < time())) {
        echo '<script>showPremiumPopup("This feature requires premium subscription");</script>';
        return false;
    }
    
    return true;
}

// 🔒 CSRF PROTECTION
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validate_csrf_token($token) {
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        die("CSRF token validation failed");
    }
}

// 📊 ROLE PERMISSIONS
function has_permission($permission) {
    if (!isset($_SESSION['user_id'])) return false;
    
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    
    $permissions = [
        'user' => ['view_movies', 'book_tickets', 'view_trailers'],
        'admin' => ['view_movies', 'book_tickets', 'view_trailers', 'manage_users', 'manage_movies', 'manage_bookings']
    ];
    
    return isset($permissions[$user['role']]) && in_array($permission, $permissions[$user['role']]);
}

// 🚫 RATE LIMITING
function check_rate_limit($action, $limit = 5, $timeframe = 60) {
    $key = "rate_limit_{$action}_" . ($_SESSION['user_id'] ?? $_SERVER['REMOTE_ADDR']);
    
    if (!isset($_SESSION[$key])) {
        $_SESSION[$key] = ['count' => 1, 'first_request' => time()];
        return true;
    }
    
    $rate_data = $_SESSION[$key];
    
    if ((time() - $rate_data['first_request']) > $timeframe) {
        $_SESSION[$key] = ['count' => 1, 'first_request' => time()];
        return true;
    }
    
    if ($rate_data['count'] >= $limit) return false;
    
    $_SESSION[$key]['count']++;
    return true;
}

// 🔍 INPUT VALIDATION
function sanitize_input($data) {
    if (is_array($data)) return array_map('sanitize_input', $data);
    
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

function validate_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function validate_phone($phone) {
    return preg_match('/^\+?[\d\s\-\(\)]{10,}$/', $phone);
}

// 📝 LOGGING
function log_security_event($event, $user_id = null, $details = '') {
    $log_entry = [
        'timestamp' => date('Y-m-d H:i:s'),
        'event' => $event,
        'user_id' => $user_id ?? ($_SESSION['user_id'] ?? 'guest'),
        'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        'details' => $details
    ];
    
    $log_file = __DIR__ . '/../logs/security.log';
    file_put_contents($log_file, json_encode($log_entry) . PHP_EOL, FILE_APPEND | LOCK_EX);
}

// 🧹 CLEANUP
function cleanup_old_sessions() {
    $threshold = time() - (24 * 3600);
    
    foreach ($_SESSION as $key => $value) {
        if (strpos($key, 'rate_limit_') === 0 && isset($value['first_request']) && $value['first_request'] < $threshold) {
            unset($_SESSION[$key]);
        }
    }
}

cleanup_old_sessions();
?>