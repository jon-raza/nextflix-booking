<?php
// includes/db.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database config
define('DB_HOST', 'localhost');
define('DB_NAME', 'nextflix_complete'); 
define('DB_USER', 'root'); 
define('DB_PASS', '');
define('SITE_NAME', 'NEXTFLIX');
define('BASE_URL', 'http://localhost/better/nextflix-booking');

// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
date_default_timezone_set('Asia/Karachi');

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// 🔐 AUTH FUNCTIONS
function isLoggedIn() { return isset($_SESSION['user_id']); }
function isAdmin() { return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true; }

function requireLogin() {
    if (!isLoggedIn()) {
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
}

function requireAdmin() {
    if (!isAdmin()) {
        header('Location: ' . BASE_URL . '/admin/login.php');
        exit;
    }
}

// 🎬 MOVIE FUNCTIONS
function getAllMovies($status = null, $limit = null, $search = null) {
    global $pdo;
    try {
        $sql = "SELECT * FROM movies WHERE 1=1";
        $params = [];
        
        if ($status) { $sql .= " AND status = ?"; $params[] = $status; }
        if ($search) { 
            $sql .= " AND (title LIKE ? OR genre LIKE ? OR director LIKE ? OR cast LIKE ?)";
            $search_term = "%$search%";
            $params = array_merge($params, [$search_term, $search_term, $search_term, $search_term]);
        }
        
        $sql .= " ORDER BY release_date DESC, created_at DESC";
        if ($limit) { $sql .= " LIMIT ?"; $params[] = $limit; }
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Get movies error: " . $e->getMessage());
        return [];
    }
}

function getMovieById($id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT * FROM movies WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Get movie error: " . $e->getMessage());
        return null;
    }
}

function getFeaturedMovies($limit = 6) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("
            SELECT m.*, COUNT(b.id) as booking_count 
            FROM movies m 
            LEFT JOIN showtimes s ON m.id = s.movie_id 
            LEFT JOIN bookings b ON s.id = b.showtime_id 
            WHERE m.status = 'now_showing' 
            GROUP BY m.id 
            ORDER BY m.rating DESC, booking_count DESC 
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Get featured movies error: " . $e->getMessage());
        return [];
    }
}

// 🎦 CINEMA FUNCTIONS
function getAllCinemas($city = null, $limit = null) {
    global $pdo;
    try {
        $sql = "SELECT * FROM cinemas WHERE status = 'active'";
        $params = [];
        if ($city) { $sql .= " AND city = ?"; $params[] = $city; }
        $sql .= " ORDER BY city, name";
        if ($limit) { $sql .= " LIMIT ?"; $params[] = $limit; }
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Get cinemas error: " . $e->getMessage());
        return [];
    }
}

function getCinemaById($id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT * FROM cinemas WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Get cinema error: " . $e->getMessage());
        return null;
    }
}

// 🕒 SHOWTIME FUNCTIONS
function getMovieShowtimes($movie_id, $cinema_id = null, $date = null) {
    global $pdo;
    try {
        $sql = "
            SELECT st.*, c.name as cinema_name, c.location, c.city, 
                   s.name as screen_name, s.screen_type
            FROM showtimes st
            JOIN cinemas c ON st.cinema_id = c.id
            JOIN screens s ON st.screen_id = s.id
            WHERE st.movie_id = ? AND st.status = 'scheduled' AND st.show_date >= CURDATE()
        ";
        $params = [$movie_id];
        if ($cinema_id) { $sql .= " AND st.cinema_id = ?"; $params[] = $cinema_id; }
        if ($date) { $sql .= " AND st.show_date = ?"; $params[] = $date; }
        
        $sql .= " ORDER BY st.show_date, st.show_time";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Get movie showtimes error: " . $e->getMessage());
        return [];
    }
}

function getShowtimeById($id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("
            SELECT st.*, m.title as movie_title, m.duration,
                   c.name as cinema_name, c.location,
                   s.name as screen_name, s.rows_count, s.cols_count
            FROM showtimes st
            JOIN movies m ON st.movie_id = m.id
            JOIN cinemas c ON st.cinema_id = c.id
            JOIN screens s ON st.screen_id = s.id
            WHERE st.id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Get showtime error: " . $e->getMessage());
        return null;
    }
}

// 💸 OFFER FUNCTIONS
function getActiveOffers($type = null, $limit = null) {
    global $pdo;
    try {
        $sql = "SELECT * FROM offers WHERE is_active = TRUE AND (valid_till IS NULL OR valid_till >= CURDATE())";
        $params = [];
        if ($type) { $sql .= " AND type = ?"; $params[] = $type; }
        $sql .= " ORDER BY type, created_at DESC";
        if ($limit) { $sql .= " LIMIT ?"; $params[] = $limit; }
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Get active offers error: " . $e->getMessage());
        return [];
    }
}

function getOfferById($id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT * FROM offers WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Get offer error: " . $e->getMessage());
        return null;
    }
}

// 👥 USER FUNCTIONS
function getUserById($id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Get user error: " . $e->getMessage());
        return null;
    }
}

function emailExists($email) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
        $stmt->execute([$email]);
        return $stmt->fetchColumn() > 0;
    } catch (PDOException $e) {
        error_log("Email exists check error: " . $e->getMessage());
        return false;
    }
}

// 🛠️ UTILITY FUNCTIONS
function executeQuery($sql, $params = []) {
    global $pdo;
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    } catch (PDOException $e) {
        error_log("Query error: " . $e->getMessage() . " - SQL: " . $sql);
        return false;
    }
}
?>