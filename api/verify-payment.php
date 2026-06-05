<?php
/**
 * Razorpay Payment API — Verify Payment
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../config/helpers.php';

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please sign in.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$razorpayOrderId = $input['razorpay_order_id'] ?? '';
$razorpayPaymentId = $input['razorpay_payment_id'] ?? '';
$razorpaySignature = $input['razorpay_signature'] ?? '';
$demoMode = $input['demo_mode'] ?? false;

if (empty($razorpayOrderId) || empty($razorpayPaymentId)) {
    echo json_encode(['success' => false, 'message' => 'Invalid payment details.']);
    exit;
}

try {
    $pdo->beginTransaction();

    if ($demoMode) {
        $isValid = true;
    } else {
        // Verify signature
        $expectedSignature = hash_hmac('sha256', $razorpayOrderId . '|' . $razorpayPaymentId, RAZORPAY_KEY_SECRET);
        $isValid = hash_equals($expectedSignature, $razorpaySignature);
    }

    if ($isValid) {
        // Update payment status
        $stmt = $pdo->prepare("UPDATE payments SET razorpay_payment_id = ?, razorpay_signature = ?, status = 'successful' WHERE razorpay_order_id = ? AND user_id = ?");
        $stmt->execute([$razorpayPaymentId, $razorpaySignature, $razorpayOrderId, $_SESSION['user_id']]);

        // Upgrade user to premium
        $expiry = date('Y-m-d H:i:s', strtotime('+' . PREMIUM_DURATION_DAYS . ' days'));
        $stmt = $pdo->prepare("UPDATE users SET account_type = 'premium', premium_expiry = ? WHERE user_id = ?");
        $stmt->execute([$expiry, $_SESSION['user_id']]);
        
        $_SESSION['account_type'] = 'premium';

        // Notify user
        createNotification($_SESSION['user_id'], 'Premium Activated!', 'Your premium subscription is now active until ' . date('M j, Y', strtotime($expiry)), 'subscription');

        $pdo->commit();
        echo json_encode(['success' => true, 'message' => 'Payment successful. Premium activated!']);
    } else {
        // Payment failed signature verification
        $stmt = $pdo->prepare("UPDATE payments SET status = 'failed' WHERE razorpay_order_id = ? AND user_id = ?");
        $stmt->execute([$razorpayOrderId, $_SESSION['user_id']]);
        
        $pdo->commit();
        echo json_encode(['success' => false, 'message' => 'Payment verification failed.']);
    }
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => 'An error occurred during verification.']);
}
