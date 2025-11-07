<?php
// api/add_review.php
require_once '../includes/db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

session_start();
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login to add review']);
    exit;
}

$user_id = $_SESSION['user_id'];
$movie_id = intval($_POST['movie_id']);
$rating = intval($_POST['rating']);
$comment = trim($_POST['comment']);

// Validation
if ($rating < 1 || $rating > 5) {
    echo json_encode(['success' => false, 'message' => 'Rating must be between 1 and 5']);
    exit;
}

if (empty($comment)) {
    echo json_encode(['success' => false, 'message' => 'Comment is required']);
    exit;
}

try {
    // Check if user already reviewed this movie
    $check_stmt = $pdo->prepare("SELECT id FROM reviews WHERE user_id = ? AND movie_id = ?");
    $check_stmt->execute([$user_id, $movie_id]);
    
    if ($check_stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'You have already reviewed this movie']);
        exit;
    }
    
    // Add review
    $stmt = $pdo->prepare("INSERT INTO reviews (user_id, movie_id, rating, comment) VALUES (?, ?, ?, ?)");
    $stmt->execute([$user_id, $movie_id, $rating, $comment]);
    
    // Update movie rating
    $update_rating_stmt = $pdo->prepare("
        UPDATE movies 
        SET rating = (
            SELECT AVG(rating) FROM reviews WHERE movie_id = ?
        ),
        total_ratings = total_ratings + 1
        WHERE id = ?
    ");
    $update_rating_stmt->execute([$movie_id, $movie_id]);
    
    echo json_encode([
        'success' => true, 
        'message' => 'Review added successfully!',
        'review_id' => $pdo->lastInsertId()
    ]);
    
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>