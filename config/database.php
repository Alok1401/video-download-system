<?php
/**
 * Database Configuration
 * Video Download System with Premium Subscription
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'video_download_system');
define('DB_USER', 'root');
define('DB_PASS', '');

// Razorpay Test Keys
define('RAZORPAY_KEY_ID', 'rzp_test_XXXXXXXXXXXXXX');
define('RAZORPAY_KEY_SECRET', 'XXXXXXXXXXXXXXXXXXXXXXXX');

// Application Settings
define('SITE_NAME', 'VidVault');
define('SITE_URL', 'http://localhost/Video%20Download%20System%20with%20Premium%20Subscription');
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('VIDEO_DIR', __DIR__ . '/../uploads/videos/');
define('THUMB_DIR', __DIR__ . '/../uploads/thumbnails/');

// Premium Plan Price (in INR paise)
define('PREMIUM_PRICE', 49900); // ₹499
define('PREMIUM_PRICE_DISPLAY', '₹499');
define('PREMIUM_DURATION_DAYS', 30);

// Free User Download Limit
define('FREE_DAILY_LIMIT', 1);

// Session Configuration
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database Connection
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    // During setup, we may not have the DB yet
    $pdo = null;
}

// Timezone
date_default_timezone_set('Asia/Kolkata');
