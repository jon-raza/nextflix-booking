<?php
// api/payment_notify.php
require_once '../includes/db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

session_start();
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login to process payment']);
    exit;
}

$user_id = $_SESSION['user_id'];
$booking_id = intval($_POST['booking_id']);
$payment_method = $_POST['payment_method'];
$payment_status = $_POST['payment_status']; // 'success', 'failed', 'pending'
$amount = floatval($_POST['amount']);
$transaction_id = isset($_POST['transaction_id']) ? $_POST['transaction_id'] : null;
$payment_details = isset($_POST['payment_details']) ? $_POST['payment_details'] : null;

// Supported payment methods
$supported_methods = [
    'paypal', 'venmo', 'zelle', 'easypaisa', 'jazzcash', 
    'sadapay', 'nayapay', 'bank_transfer', 'credit_card', 'debit_card'
];

// Validate payment method
if (!in_array($payment_method, $supported_methods)) {
    echo json_encode(['success' => false, 'message' => 'Unsupported payment method']);
    exit;
}

// Validate payment status
if (!in_array($payment_status, ['success', 'failed', 'pending', 'cancelled'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid payment status']);
    exit;
}

try {
    $pdo->beginTransaction();
    
    // Get booking details
    $booking_stmt = $pdo->prepare("
        SELECT b.*, s.show_time, m.title, m.id as movie_id
        FROM bookings b 
        JOIN showtimes s ON b.showtime_id = s.id 
        JOIN movies m ON b.movie_id = m.id 
        WHERE b.id = ? AND b.user_id = ?
    ");
    $booking_stmt->execute([$booking_id, $user_id]);
    $booking = $booking_stmt->fetch();
    
    if (!$booking) {
        throw new Exception('Booking not found');
    }
    
    // Verify amount matches
    if ($amount != $booking['final_amount']) {
        throw new Exception('Amount mismatch');
    }
    
    // Update booking status based on payment
    $new_booking_status = '';
    $payment_status_db = '';
    
    switch ($payment_status) {
        case 'success':
            $new_booking_status = 'confirmed';
            $payment_status_db = 'completed';
            
            // Update available seats
            $seats_stmt = $pdo->prepare("
                UPDATE showtimes 
                SET available_seats = available_seats - 1 
                WHERE id = ? AND available_seats > 0
            ");
            $seats_stmt->execute([$booking['showtime_id']]);
            break;
            
        case 'failed':
            $new_booking_status = 'cancelled';
            $payment_status_db = 'failed';
            break;
            
        case 'cancelled':
            $new_booking_status = 'cancelled';
            $payment_status_db = 'cancelled';
            break;
            
        default:
            $new_booking_status = 'pending';
            $payment_status_db = 'pending';
    }
    
    // Update booking status
    $update_booking_stmt = $pdo->prepare("
        UPDATE bookings 
        SET status = ?, payment_method = ?, updated_at = NOW() 
        WHERE id = ?
    ");
    $update_booking_stmt->execute([$new_booking_status, $payment_method, $booking_id]);
    
    // Create payment record
    $payment_stmt = $pdo->prepare("
        INSERT INTO payments (
            booking_id, 
            user_id, 
            amount, 
            payment_method, 
            status, 
            transaction_id, 
            payment_details,
            created_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    
    $payment_details_json = $payment_details ? json_encode($payment_details) : null;
    
    $payment_stmt->execute([
        $booking_id,
        $user_id,
        $amount,
        $payment_method,
        $payment_status_db,
        $transaction_id,
        $payment_details_json
    ]);
    
    $payment_id = $pdo->lastInsertId();
    
    // If payment successful, send confirmation notification
    if ($payment_status === 'success') {
        // Get user details for notification
        $user_stmt = $pdo->prepare("SELECT name, email FROM users WHERE id = ?");
        $user_stmt->execute([$user_id]);
        $user = $user_stmt->fetch();
        
        // Log successful payment (you can integrate with email service here)
        $notification_stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, type, title, message, created_at)
            VALUES (?, 'payment', 'Payment Successful', ?, NOW())
        ");
        $message = "Your payment of $" . $amount . " for " . $booking['title'] . " has been confirmed. Booking ID: " . $booking_id;
        $notification_stmt->execute([$user_id, $message]);
        
        // Update user's trailer views if this is their first successful booking
        $update_user_stmt = $pdo->prepare("
            UPDATE users SET trailer_views = 0 WHERE id = ?
        ");
        $update_user_stmt->execute([$user_id]);
    }
    
    $pdo->commit();
    
    // Prepare response based on payment method
    $response = [
        'success' => true,
        'message' => 'Payment processed successfully',
        'payment_id' => $payment_id,
        'booking_status' => $new_booking_status,
        'payment_status' => $payment_status_db,
        'transaction_id' => $transaction_id,
        'amount' => $amount,
        'payment_method' => $payment_method
    ];
    
    // Add method-specific messages
    switch ($payment_method) {
        case 'easypaisa':
        case 'jazzcash':
            $response['instructions'] = 'Please check your mobile wallet for transaction confirmation';
            break;
        case 'sadapay':
        case 'nayapay':
            $response['instructions'] = 'Digital wallet transaction processed';
            break;
        case 'bank_transfer':
            $response['instructions'] = 'Bank transfer initiated. Please allow 1-2 business days for processing';
            break;
        case 'paypal':
        case 'venmo':
        case 'zelle':
            $response['instructions'] = 'Payment processed through ' . ucfirst($payment_method);
            break;
    }
    
    echo json_encode($response);
    
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>