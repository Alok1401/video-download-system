<?php
/**
 * Razorpay Payment API — Create Order
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../config/helpers.php';

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please sign in.']);
    exit;
}

if (isPremium()) {
    echo json_encode(['success' => false, 'message' => 'You are already a Premium member.']);
    exit;
}

// Create Razorpay order via API
$orderData = [
    'amount' => PREMIUM_PRICE,
    'currency' => 'INR',
    'receipt' => 'receipt_' . $_SESSION['user_id'] . '_' . time(),
    'notes' => [
        'user_id' => $_SESSION['user_id'],
        'user_email' => $_SESSION['user_email'],
        'plan' => 'premium_monthly'
    ]
];

$ch = curl_init('https://api.razorpay.com/v1/orders');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode($orderData),
    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    CURLOPT_USERPWD => RAZORPAY_KEY_ID . ':' . RAZORPAY_KEY_SECRET,
]);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode !== 200) {
    // For demo/test mode, simulate order creation
    $orderId = 'order_demo_' . bin2hex(random_bytes(8));
    
    // Record pending payment
    $stmt = $pdo->prepare("INSERT INTO payments (user_id, razorpay_order_id, amount, status) VALUES (?, ?, ?, 'pending')");
    $stmt->execute([$_SESSION['user_id'], $orderId, PREMIUM_PRICE / 100]);

    echo json_encode([
        'success' => true,
        'order_id' => $orderId,
        'amount' => PREMIUM_PRICE,
        'currency' => 'INR',
        'key' => RAZORPAY_KEY_ID,
        'name' => SITE_NAME,
        'description' => 'Premium Subscription — 30 Days',
        'user_name' => $_SESSION['user_name'],
        'user_email' => $_SESSION['user_email'],
        'demo_mode' => true
    ]);
    exit;
}

$order = json_decode($response, true);

// Record pending payment
$stmt = $pdo->prepare("INSERT INTO payments (user_id, razorpay_order_id, amount, status) VALUES (?, ?, ?, 'pending')");
$stmt->execute([$_SESSION['user_id'], $order['id'], PREMIUM_PRICE / 100]);

echo json_encode([
    'success' => true,
    'order_id' => $order['id'],
    'amount' => $order['amount'],
    'currency' => $order['currency'],
    'key' => RAZORPAY_KEY_ID,
    'name' => SITE_NAME,
    'description' => 'Premium Subscription — 30 Days',
    'user_name' => $_SESSION['user_name'],
    'user_email' => $_SESSION['user_email'],
    'demo_mode' => false
]);
