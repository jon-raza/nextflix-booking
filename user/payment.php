<?php
require_once '../includes/auth.php';
require_once 'includes/db.php';

// All functions available
$movies = getAllMovies();
$stats = getDashboardStats();
// etc.
require_user();

$offer_id = $_GET['offer_id'] ?? 0;
$payment_type = $_GET['type'] ?? '';

// Get offer details
if ($offer_id) {
    $stmt = $pdo->prepare("SELECT * FROM offers WHERE id = ? AND is_active = 1");
    $stmt->execute([$offer_id]);
    $offer = $stmt->fetch();
    
    if (!$offer) {
        $_SESSION['error'] = "Offer not found or no longer available!";
        header("Location: offers.php");
        exit;
    }
}

// Handle payment form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $payment_method = $_POST['payment_method'] ?? '';
    $offer_id = $_POST['offer_id'] ?? 0;
    
    // Validate payment
    if (empty($payment_method)) {
        $errors[] = "Please select a payment method";
    }
    
    if (empty($errors)) {
        try {
            // Process payment (this would integrate with actual payment gateways)
            $pdo->beginTransaction();
            
            // Update user subscription if it's a subscription offer
            if ($offer && $offer['price'] > 0) {
                $expiry_date = date('Y-m-d', strtotime("+{$offer['duration_days']} days"));
                
                $stmt = $pdo->prepare("
                    UPDATE users 
                    SET subscription_type = 'premium', subscription_expiry = ?
                    WHERE id = ?
                ");
                $stmt->execute([$expiry_date, $_SESSION['user_id']]);
                
                // Record the purchase
                $stmt = $pdo->prepare("
                    INSERT INTO user_offers (user_id, offer_id, purchase_date, expiry_date, status) 
                    VALUES (?, ?, NOW(), ?, 'active')
                ");
                $stmt->execute([$_SESSION['user_id'], $offer_id, $expiry_date]);
            }
            
            $pdo->commit();
            
            $_SESSION['success'] = "Payment successful! Your subscription has been activated.";
            header("Location: profile.php");
            exit;
            
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = "Payment processing failed: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment - NEXTFLIX</title>
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>

    <div class="container mt-4" style="margin-top: 100px;">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="payment-card">
                    <h2 class="text-center mb-4">
                        <i class="fas fa-lock me-2"></i>Secure Payment
                    </h2>
                    
                    <?php if ($offer): ?>
                        <!-- Order Summary -->
                        <div class="order-summary mb-4">
                            <h4>Order Summary</h4>
                            <div class="summary-item">
                                <span>Offer:</span>
                                <span><?= htmlspecialchars($offer['title']); ?></span>
                            </div>
                            <div class="summary-item">
                                <span>Description:</span>
                                <span><?= htmlspecialchars($offer['description']); ?></span>
                            </div>
                            <div class="summary-item">
                                <span>Duration:</span>
                                <span><?= $offer['duration_days']; ?> days</span>
                            </div>
                            <div class="summary-item total">
                                <span>Total Amount:</span>
                                <span class="price">PKR <?= number_format($offer['price']); ?></span>
                            </div>
                        </div>
                        
                        <!-- Payment Form -->
                        <form method="POST" class="payment-form">
                            <input type="hidden" name="offer_id" value="<?= $offer_id; ?>">
                            
                            <div class="payment-methods mb-4">
                                <h5>Select Payment Method</h5>
                                <div class="methods-grid">
                                    <label class="method-option">
                                        <input type="radio" name="payment_method" value="easypaisa" required>
                                        <div class="method-card">
                                            <i class="fas fa-mobile-alt"></i>
                                            <span>Easypaisa</span>
                                        </div>
                                    </label>
                                    
                                    <label class="method-option">
                                        <input type="radio" name="payment_method" value="jazzcash">
                                        <div class="method-card">
                                            <i class="fas fa-wallet"></i>
                                            <span>JazzCash</span>
                                        </div>
                                    </label>
                                    
                                    <label class="method-option">
                                        <input type="radio" name="payment_method" value="paypal">
                                        <div class="method-card">
                                            <i class="fab fa-paypal"></i>
                                            <span>PayPal</span>
                                        </div>
                                    </label>
                                    
                                    <label class="method-option">
                                        <input type="radio" name="payment_method" value="bank_transfer">
                                        <div class="method-card">
                                            <i class="fas fa-university"></i>
                                            <span>Bank Transfer</span>
                                        </div>
                                    </label>
                                </div>
                            </div>
                            
                            <div class="text-center">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fas fa-lock me-2"></i>
                                    Pay PKR <?= number_format($offer['price']); ?>
                                </button>
                                <a href="offers.php" class="btn btn-secondary btn-lg ms-2">Cancel</a>
                            </div>
                        </form>
                    <?php else: ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            Invalid offer selected. Please go back and select a valid offer.
                        </div>
                        <div class="text-center">
                            <a href="offers.php" class="btn btn-primary">Back to Offers</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>
</body>
</html>