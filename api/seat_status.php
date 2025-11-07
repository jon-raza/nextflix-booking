<?php
// api/seat_status.php
require_once '../includes/db.php';

header('Content-Type: application/json');

if (!isset($_GET['showtime_id'])) {
    echo json_encode(['error' => 'Showtime ID is required']);
    exit;
}

$showtime_id = intval($_GET['showtime_id']);

try {
    // Get booked seats for this showtime
    $stmt = $pdo->prepare("
        SELECT seat_no 
        FROM bookings 
        WHERE showtime_id = ? AND status IN ('pending', 'accepted', 'booked')
    ");
    $stmt->execute([$showtime_id]);
    $booked_seats = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Get showtime details
    $showtime_stmt = $pdo->prepare("
        SELECT s.*, scr.rows_count, scr.cols_count 
        FROM showtimes s 
        JOIN screens scr ON s.screen_id = scr.id 
        WHERE s.id = ?
    ");
    $showtime_stmt->execute([$showtime_id]);
    $showtime = $showtime_stmt->fetch();
    
    if (!$showtime) {
        echo json_encode(['error' => 'Showtime not found']);
        exit;
    }
    
    echo json_encode([
        'success' => true,
        'booked_seats' => $booked_seats,
        'total_rows' => $showtime['rows_count'],
        'total_cols' => $showtime['cols_count'],
        'available_seats' => $showtime['available_seats']
    ]);
    
} catch (PDOException $e) {
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>