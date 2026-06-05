<?php
/**
 * Pricing Page
 */
require_once __DIR__ . '/config/helpers.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pricing — VidVault</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
</head>
<body>
    <nav class="navbar">
        <a href="index.php" class="nav-brand">🎬 VidVault</a>
        <div class="nav-links">
            <a href="index.php" class="nav-link">Videos</a>
            <a href="pricing.php" class="nav-link active">Pricing</a>
            <?php if (isLoggedIn()): ?>
                <a href="profile.php?tab=downloads" class="nav-link">My Downloads</a>
            <?php endif; ?>
        </div>
        <div class="nav-user">
            <?php if (isLoggedIn()): ?>
                <?php if (isPremium()): ?><span class="premium-badge">⭐ Premium</span><?php endif; ?>
                <a href="profile.php" class="nav-avatar"><?= strtoupper(substr($_SESSION['user_name'], 0, 1)) ?></a>
                <a href="auth.php?action=logout" class="nav-link" style="font-size:0.8rem;">Logout</a>
            <?php else: ?>
                <a href="auth.php?action=login" class="btn btn-outline btn-sm">Sign In</a>
            <?php endif; ?>
        </div>
    </nav>

    <main class="main-content">
        <?= flashMessage() ?>
        <div class="container">
            <div class="hero" style="padding:40px 0;">
                <h1>Choose Your Plan</h1>
                <p>Unlock unlimited downloads and premium features.</p>
            </div>

            <div class="pricing-section">
                <div class="pricing-grid">
                    <!-- Free Plan -->
                    <div class="pricing-card">
                        <div class="plan-name">Basic</div>
                        <div class="plan-price">Free</div>
                        <div class="plan-period">Forever</div>
                        <ul class="plan-features">
                            <li>1 download per day</li>
                            <li>Standard download speed</li>
                            <li>Access to all free videos</li>
                        </ul>
                        <?php if (!isLoggedIn()): ?>
                            <a href="auth.php?action=register" class="btn btn-outline btn-block">Sign Up Free</a>
                        <?php elseif (!isPremium()): ?>
                            <button class="btn btn-outline btn-block" disabled>Current Plan</button>
                        <?php endif; ?>
                    </div>

                    <!-- Premium Plan -->
                    <div class="pricing-card featured">
                        <div class="popular-tag">Most Popular</div>
                        <div class="plan-name">Premium</div>
                        <div class="plan-price"><?= PREMIUM_PRICE_DISPLAY ?></div>
                        <div class="plan-period">per month</div>
                        <ul class="plan-features">
                            <li>Unlimited downloads</li>
                            <li>Premium badge on profile</li>
                            <li>Download history access</li>
                            <li>Priority support</li>
                        </ul>
                        <?php if (!isLoggedIn()): ?>
                            <a href="auth.php?action=login" class="btn btn-gold btn-block">Sign In to Upgrade</a>
                        <?php elseif (isPremium()): ?>
                            <button class="btn btn-gold btn-block" disabled>Active Plan</button>
                        <?php else: ?>
                            <button id="payBtn" class="btn btn-gold btn-block" onclick="startPayment()">Upgrade to Premium</button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
    function startPayment() {
        const btn = document.getElementById('payBtn');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner"></span> Processing...';

        fetch('api/create-payment.php', { method: 'POST' })
            .then(res => res.json())
            .then(data => {
                if (!data.success) {
                    alert(data.message);
                    btn.disabled = false;
                    btn.innerHTML = 'Upgrade to Premium';
                    return;
                }

                const options = {
                    "key": data.key,
                    "amount": data.amount,
                    "currency": data.currency,
                    "name": data.name,
                    "description": data.description,
                    "order_id": data.demo_mode ? undefined : data.order_id,
                    "handler": function (response) {
                        verifyPayment({
                            razorpay_payment_id: response.razorpay_payment_id || 'demo_payment_' + Date.now(),
                            razorpay_order_id: response.razorpay_order_id || data.order_id,
                            razorpay_signature: response.razorpay_signature || 'demo_signature',
                            demo_mode: data.demo_mode
                        });
                    },
                    "prefill": {
                        "name": data.user_name,
                        "email": data.user_email
                    },
                    "theme": {
                        "color": "#f59e0b"
                    },
                    "modal": {
                        "ondismiss": function() {
                            btn.disabled = false;
                            btn.innerHTML = 'Upgrade to Premium';
                        }
                    }
                };

                const rzp1 = new Razorpay(options);
                rzp1.open();
            })
            .catch(err => {
                alert('Payment initiation failed.');
                btn.disabled = false;
                btn.innerHTML = 'Upgrade to Premium';
            });
    }

    function verifyPayment(paymentData) {
        fetch('api/verify-payment.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(paymentData)
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                window.location.href = 'profile.php?success=1';
            } else {
                alert('Payment verification failed: ' + data.message);
                document.getElementById('payBtn').disabled = false;
                document.getElementById('payBtn').innerHTML = 'Upgrade to Premium';
            }
        });
    }
    </script>
</body>
</html>
