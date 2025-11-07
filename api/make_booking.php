<?php
// api/make_booking.php
require_once '../includes/db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

session_start();
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login to book tickets']);
    exit;
}

$user_id = $_SESSION['user_id'];
$showtime_id = intval($_POST['showtime_id']);
$selected_seats = $_POST['selected_seats'];
$offer_id = isset($_POST['offer_id']) ? intval($_POST['offer_id']) : null;
$total_amount = floatval($_POST['total_amount']);
$payment_method = $_POST['payment_method'];

try {
    $pdo->beginTransaction();
    
    // Get showtime details
    $stmt = $pdo->prepare("
        SELECT s.*, m.id as movie_id, m.title 
        FROM showtimes s 
        JOIN movies m ON s.movie_id = m.id 
        WHERE s.id = ?
    ");
    $stmt->execute([$showtime_id]);
    $showtime = $stmt->fetch();
    
    if (!$showtime) {
        throw new Exception('Showtime not found');
    }
    
    // Check if seats are still available
    $seats_array = explode(',', $selected_seats);
    foreach ($seats_array as $seat) {
        $check_stmt = $pdo->prepare("
            SELECT id FROM bookings 
            WHERE showtime_id = ? AND seat_no = ? AND status IN ('pending', 'accepted', 'booked')
        ");
        $check_stmt->execute([$showtime_id, trim($seat)]);
        
        if ($check_stmt->fetch()) {
            throw new Exception("Seat $seat is no longer available");
        }
    }
    
    // Calculate base price
    $base_price = count($seats_array) * $showtime['ticket_price'];
    $discount_amount = $base_price - $total_amount;
    
    // Create bookings for each seat
    foreach ($seats_array as $seat) {
        $booking_stmt = $pdo->prepare("
            INSERT INTO bookings (user_id, showtime_id, movie_id, seat_no, total_amount, discount_amount, final_amount, payment_method)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $booking_stmt->execute([
            $user_id,
            $showtime_id,
            $showtime['movie_id'],
            trim($seat),
            $base_price / count($seats_array),
            $discount_amount / count($seats_array),
            $total_amount / count($seats_array),
            $payment_method
        ]);
    }
    
    // Update available seats count
    $update_stmt = $pdo->prepare("
        UPDATE showtimes 
        SET available_seats = available_seats - ? 
        WHERE id = ?
    ");
    $update_stmt->execute([count($seats_array), $showtime_id]);
    
    // Create payment record
    $payment_stmt = $pdo->prepare("
        INSERT INTO payments (user_id, amount, method, status)
        VALUES (?, ?, ?, 'pending')
    ");
    $payment_stmt->execute([$user_id, $total_amount, $payment_method]);
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true, 
        'message' => 'Booking successful! Your booking is pending admin approval.',
        'booking_id' => $pdo->lastInsertId()
    ]);
    
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>