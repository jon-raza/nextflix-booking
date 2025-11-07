<?php
// api/check_trailer_limit.php
require_once '../includes/db.php';

header('Content-Type: application/json');

session_start();
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['allowed' => false, 'message' => 'Please login to watch trailer']);
    exit;
}

$user_id = $_SESSION['user_id'];
$movie_id = isset($_GET['movie_id']) ? intval($_GET['movie_id']) : null;

try {
    // Get user info
    $user_stmt = $pdo->prepare("SELECT subscription_type, trailer_views, last_trailer_view FROM users WHERE id = ?");
    $user_stmt->execute([$user_id]);
    $user = $user_stmt->fetch();
    
    if (!$user) {
        echo json_encode(['allowed' => false, 'message' => 'User not found']);
        exit;
    }
    
    // Premium users have unlimited access
    if ($user['subscription_type'] == 'premium') {
        echo json_encode(['allowed' => true, 'message' => 'Premium access']);
        exit;
    }
    
    // Free users: check daily limit
    $today = date('Y-m-d');
    $last_view_date = $user['last_trailer_view'] ? date('Y-m-d', strtotime($user['last_trailer_view'])) : null;
    
    // Reset counter if it's a new day
    if ($last_view_date != $today) {
        $update_stmt = $pdo->prepare("UPDATE users SET trailer_views = 0, last_trailer_view = NOW() WHERE id = ?");
        $update_stmt->execute([$user_id]);
        $user['trailer_views'] = 0;
    }
    
    // Check if user has reached daily limit
    if ($user['trailer_views'] >= 3) {
        echo json_encode([
            'allowed' => false, 
            'message' => 'Daily trailer limit reached. Upgrade to premium for unlimited access.',
            'views_used' => $user['trailer_views'],
            'views_limit' => 3
        ]);
        exit;
    }
    
    // User can watch trailer
    echo json_encode([
        'allowed' => true,
        'message' => 'Access granted',
        'views_used' => $user['trailer_views'],
        'views_limit' => 3,
        'views_remaining' => 3 - $user['trailer_views']
    ]);
    
} catch (PDOException $e) {
    echo json_encode(['allowed' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>