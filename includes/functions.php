<?php
// includes/functions.php

if (!isset($pdo)) {
    require_once __DIR__ . '/db.php';
}

// 🔧 HELPER FUNCTIONS
function e($value) {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function redirect($url) {
    if (strpos($url, 'http') !== 0) {
        $url = BASE_URL . '/' . ltrim($url, '/');
    }
    header("Location: $url");
    exit;
}

function flash($key, $msg = null, $type = 'success') {
    if ($msg === null) {
        if (!empty($_SESSION['flash'][$key])) {
            $flash = $_SESSION['flash'][$key];
            unset($_SESSION['flash'][$key]);
            return '<div class="alert alert-' . e($flash['type'] ?? 'success') . '">' . e($flash['message']) . '</div>';
        }
        return null;
    } else {
        $_SESSION['flash'][$key] = ['message' => $msg, 'type' => $type];
    }
}

// 📊 DASHBOARD STATS
function getDashboardStats() {
    global $pdo;
    
    try {
        $stats = [];
        
        $queries = [
            'total_movies' => "SELECT COUNT(*) as count FROM movies WHERE status = 'active'",
            'total_users' => "SELECT COUNT(*) as count FROM users WHERE role = 'user' AND status = 'active'",
            'total_bookings' => "SELECT COUNT(*) as count FROM bookings",
            'total_revenue' => "SELECT SUM(final_amount) as total FROM bookings WHERE status = 'confirmed' AND payment_status = 'paid'",
            'pending_bookings' => "SELECT COUNT(*) as count FROM bookings WHERE status = 'pending'",
            'today_bookings' => "SELECT COUNT(*) as count FROM bookings WHERE DATE(booking_date) = CURDATE()"
        ];
        
        foreach ($queries as $key => $sql) {
            $stmt = $pdo->query($sql);
            $stats[$key] = $stmt->fetch()['count'] ?? 0;
        }
        
        return $stats;
    } catch (PDOException $e) {
        error_log("Dashboard stats error: " . $e->getMessage());
        return array_fill_keys(['total_movies', 'total_users', 'total_bookings', 'total_revenue', 'pending_bookings', 'today_bookings'], 0);
    }
}

// ⏰ TIME FUNCTIONS
function relative_time($datetime) {
    if (empty($datetime)) return 'Unknown';
    
    $time = strtotime($datetime);
    $diff = time() - $time;
    
    if ($diff < 60) return 'Just now';
    elseif ($diff < 3600) return floor($diff / 60) . ' min ago';
    elseif ($diff < 86400) return floor($diff / 3600) . ' hour' . (floor($diff / 3600) > 1 ? 's' : '') . ' ago';
    elseif ($diff < 2592000) return floor($diff / 86400) . ' day' . (floor($diff / 86400) > 1 ? 's' : '') . ' ago';
    else return date('M j, Y', $time);
}

function formatDate($date, $format = 'F j, Y') {
    return empty($date) ? 'N/A' : date($format, strtotime($date));
}

function formatDateTime($datetime, $format = 'F j, Y g:i A') {
    return empty($datetime) ? 'N/A' : date($format, strtotime($datetime));
}

function getCurrentDateTime() {
    return date('Y-m-d H:i:s');
}

// 🏷️ BADGE FUNCTIONS
function booking_status_badge($status) {
    $badges = ['pending' => 'warning', 'confirmed' => 'success', 'cancelled' => 'danger', 'completed' => 'info', 'refunded' => 'secondary'];
    $class = $badges[$status] ?? 'secondary';
    return '<span class="badge bg-' . $class . '">' . ucfirst($status) . '</span>';
}

function payment_status_badge($status) {
    $badges = ['pending' => 'warning', 'paid' => 'success', 'failed' => 'danger', 'refunded' => 'info', 'cancelled' => 'secondary'];
    $class = $badges[$status] ?? 'secondary';
    return '<span class="badge bg-' . $class . '">' . ucfirst($status) . '</span>';
}

// 💰 FORMAT FUNCTIONS
function formatCurrency($amount) {
    return '₹' . number_format($amount, 2);
}

// 📖 BOOKING FUNCTIONS
function getBookingById($id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT b.*, m.title as movie_title, u.name as user_name FROM bookings b LEFT JOIN movies m ON b.movie_id = m.id LEFT JOIN users u ON b.user_id = u.id WHERE b.id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Get booking error: " . $e->getMessage());
        return null;
    }
}

function generateBookingReference() {
    return 'BK' . date('Ymd') . strtoupper(generateRandomString(6));
}

// 📝 ACTIVITY LOGGING
function getClientIP() {
    $ip_keys = ['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_FORWARDED', 'HTTP_X_CLUSTER_CLIENT_IP', 'HTTP_FORWARDED_FOR', 'HTTP_FORWARDED', 'REMOTE_ADDR'];
    
    foreach ($ip_keys as $key) {
        if (isset($_SERVER[$key])) {
            foreach (explode(',', $_SERVER[$key]) as $ip) {
                $ip = trim($ip);
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
                    return $ip;
                }
            }
        }
    }
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function logActivity($action, $details = '') {
    global $pdo;
    try {
        $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, details, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$_SESSION['user_id'] ?? null, $action, $details, getClientIP(), $_SERVER['HTTP_USER_AGENT'] ?? '']);
        return true;
    } catch (PDOException $e) {
        error_log("Activity log error: " . $e->getMessage());
        return false;
    }
}

function getRecentActivities($limit = 10) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT al.*, u.name as user_name FROM activity_logs al LEFT JOIN users u ON al.user_id = u.id ORDER BY al.created_at DESC LIMIT ?");
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Get activities error: " . $e->getMessage());
        return [];
    }
}

// 🔐 SECURITY FUNCTIONS
function sanitizeInput($data) {
    if (is_array($data)) return array_map('sanitizeInput', $data);
    return trim(htmlspecialchars(strip_tags($data)));
}

function generateRandomString($length = 10) {
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[random_int(0, strlen($characters) - 1)];
    }
    return $randomString;
}

function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function validatePhone($phone) {
    return preg_match('/^[0-9]{10,15}$/', $phone);
}

// 🖼️ IMAGE FUNCTIONS
function validateImage($file, $max_size = 5) {
    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
    $max_size_bytes = $max_size * 1024 * 1024;
    
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) return 'File upload error.';
    if ($file['size'] > $max_size_bytes) return 'File size must be less than ' . $max_size . 'MB.';
    
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mime_type, $allowed_types)) return 'Only JPG, PNG, and GIF images are allowed.';
    return true;
}

function uploadImage($file, $target_dir, $filename = '') {
    if (!$filename) {
        $filename = uniqid() . '_' . time() . '.' . pathinfo($file['name'], PATHINFO_EXTENSION);
    }
    
    $target_file = rtrim($target_dir, '/') . '/' . $filename;
    return move_uploaded_file($file['tmp_name'], $target_file) ? $filename : false;
}

function deleteMoviePoster($filename) {
    if (!$filename || $filename === 'default.jpg') return true;
    
    $file_path = __DIR__ . '/../assets/images/movies/' . $filename;
    return file_exists($file_path) ? unlink($file_path) : true;
}

function ensure_writable($path) {
    if (!is_dir($path)) mkdir($path, 0755, true);
    return is_writable($path);
}
?>