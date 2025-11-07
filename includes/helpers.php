<?php
// includes/helpers.php

// 📝 FORM HELPERS
function old($k, $default = '') {
    return isset($_POST[$k]) ? htmlspecialchars($_POST[$k]) : $default;
}

function old_array($k, $value, $default = false) {
    if (isset($_POST[$k]) && is_array($_POST[$k])) {
        return in_array($value, $_POST[$k]) ? 'checked' : '';
    }
    return $default ? 'checked' : '';
}

function selected($k, $value, $default = false) {
    if (isset($_POST[$k]) && $_POST[$k] == $value) return 'selected';
    return $default ? 'selected' : '';
}

function checked($k, $value, $default = false) {
    if (isset($_POST[$k]) && $_POST[$k] == $value) return 'checked';
    return $default ? 'checked' : '';
}

// 🎨 UI HELPERS
function display_stars($rating, $max = 5) {
    $stars = '';
    $full_stars = floor($rating);
    $half_star = ($rating - $full_stars) >= 0.5;
    $empty_stars = $max - $full_stars - ($half_star ? 1 : 0);
    
    for ($i = 0; $i < $full_stars; $i++) $stars .= '<i class="fas fa-star text-warning"></i>';
    if ($half_star) $stars .= '<i class="fas fa-star-half-alt text-warning"></i>';
    for ($i = 0; $i < $empty_stars; $i++) $stars .= '<i class="far fa-star text-warning"></i>';
    
    return $stars . ' <small class="text-muted">(' . number_format($rating, 1) . ')</small>';
}

function booking_status_badge($status) {
    $badges = ['pending' => 'secondary', 'accepted' => 'success', 'rejected' => 'danger', 'delayed' => 'warning', 'booked' => 'primary'];
    $class = $badges[$status] ?? 'secondary';
    return '<span class="badge bg-' . $class . '">' . ucfirst($status) . '</span>';
}

function payment_status_badge($status) {
    $badges = ['unpaid' => 'warning', 'paid' => 'success', 'refunded' => 'info'];
    $class = $badges[$status] ?? 'secondary';
    return '<span class="badge bg-' . $class . '">' . ucfirst($status) . '</span>';
}

function truncate($text, $length = 100, $ellipsis = '...') {
    return strlen($text) <= $length ? $text : substr($text, 0, $length) . $ellipsis;
}

// 💰 PRICING HELPERS
function price($amount) {
    return '₹' . number_format($amount, 2);
}

function discount_badge($percent) {
    return '<span class="badge bg-success ms-2">-' . $percent . '% OFF</span>';
}

function savings_amount($original, $discounted) {
    return $original - $discounted;
}

// 📅 DATE HELPERS
function nice_date($date, $format = 'M j, Y') {
    return $date ? date($format, strtotime($date)) : 'N/A';
}

function nice_datetime($datetime, $format = 'M j, Y g:i A') {
    return $datetime ? date($format, strtotime($datetime)) : 'N/A';
}

function is_today($date) {
    return date('Y-m-d') == date('Y-m-d', strtotime($date));
}

function is_past($date) {
    return strtotime($date) < time();
}

function is_future($date) {
    return strtotime($date) > time();
}

function relative_time($datetime) {
    $time = strtotime($datetime);
    $diff = time() - $time;
    
    if ($diff < 60) return 'Just now';
    elseif ($diff < 3600) return floor($diff / 60) . ' min ago';
    elseif ($diff < 86400) return floor($diff / 3600) . ' hour' . (floor($diff / 3600) > 1 ? 's' : '') . ' ago';
    elseif ($diff < 2592000) return floor($diff / 86400) . ' day' . (floor($diff / 86400) > 1 ? 's' : '') . ' ago';
    else return nice_date($datetime);
}

// 🔢 NUMBER HELPERS
function format_number($n) {
    if ($n < 1000) return $n;
    elseif ($n < 1000000) return number_format($n / 1000, 1) . 'K';
    else return number_format($n / 1000000, 1) . 'M';
}

function random_number($min = 1000, $max = 9999) {
    return rand($min, $max);
}

// 🔐 SECURITY HELPERS
function random_string($length = 10) {
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $randomString = '';
    for ($i = 0; $i < $length; $i++) $randomString .= $characters[rand(0, strlen($characters) - 1)];
    return $randomString;
}

function mask_email($email) {
    $parts = explode('@', $email);
    $username = $parts[0];
    return substr($username, 0, 2) . '***' . substr($username, -1) . '@' . $parts[1];
}

function mask_phone($phone) {
    return substr($phone, 0, 4) . '***' . substr($phone, -3);
}

// 🎬 MOVIE HELPERS
function age_rating_badge($rating) {
    $ratings = ['G' => 'success', 'PG' => 'primary', 'PG-13' => 'warning', 'R' => 'danger', 'NC-17' => 'dark'];
    $class = $ratings[$rating] ?? 'secondary';
    return '<span class="badge bg-' . $class . '">' . $rating . '</span>';
}

function genre_badges($genres) {
    if (is_string($genres)) $genres = explode(',', $genres);
    
    $badges = '';
    $colors = ['primary', 'success', 'warning', 'info', 'danger', 'secondary'];
    
    foreach ($genres as $index => $genre) {
        $color = $colors[$index % count($colors)];
        $badges .= '<span class="badge bg-' . $color . ' me-1">' . trim($genre) . '</span>';
    }
    return $badges;
}

function is_upcoming($release_date) {
    return strtotime($release_date) > time();
}

function is_now_showing($release_date) {
    $release_time = strtotime($release_date);
    return $release_time <= time() && $release_time >= strtotime('-1 week');
}

// 👤 USER HELPERS
function user_avatar($avatar, $size = 50) {
    if ($avatar && file_exists(__DIR__ . '/../assets/images/avatars/' . $avatar)) {
        return BASE_URL . '/assets/images/avatars/' . $avatar;
    }
    return 'https://ui-avatars.com/api/?size=' . $size . '&name=User&background=random';
}

function user_initials($name) {
    $words = explode(' ', $name);
    $initials = '';
    foreach ($words as $word) $initials .= strtoupper(substr($word, 0, 1));
    return substr($initials, 0, 2);
}

function is_premium_user($user_data) {
    if (is_array($user_data)) {
        return $user_data['subscription_type'] === 'premium' && 
               (!$user_data['subscription_expiry'] || strtotime($user_data['subscription_expiry']) > time());
    }
    
    global $pdo;
    $stmt = $pdo->prepare("SELECT subscription_type, subscription_expiry FROM users WHERE id = ?");
    $stmt->execute([$user_data]);
    $user = $stmt->fetch();
    
    return $user && $user['subscription_type'] === 'premium' && 
           (!$user['subscription_expiry'] || strtotime($user['subscription_expiry']) > time());
}

// 🎯 VALIDATION HELPERS
function is_valid_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function is_valid_phone($phone) {
    return preg_match('/^\+?[\d\s\-\(\)]{10,}$/', $phone);
}

function is_alpha_space($string) {
    return preg_match('/^[a-zA-Z\s]+$/', $string);
}

// 🌐 URL HELPERS
function current_url() {
    return (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . 
           "://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
}

function base_url($path = '') {
    return BASE_URL . '/' . ltrim($path, '/');
}

function asset_url($path) {
    return BASE_URL . '/assets/' . ltrim($path, '/');
}

// 🎪 ARRAY HELPERS
function array_get($array, $key, $default = null) {
    return isset($array[$key]) ? $array[$key] : $default;
}

function array_pluck($array, $key) {
    return array_map(function($item) use ($key) {
        return is_array($item) ? $item[$key] : $item->$key;
    }, $array);
}
?>