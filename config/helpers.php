<?php
/**
 * Helper Functions
 * Video Download System
 */

require_once __DIR__ . '/database.php';

/**
 * Check if user is logged in
 */
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']);
}

/**
 * Check if user is admin
 */
function isAdmin(): bool {
    return isset($_SESSION['account_type']) && $_SESSION['account_type'] === 'admin';
}

/**
 * Check if user is premium
 */
function isPremium(): bool {
    if (!isLoggedIn()) return false;
    if ($_SESSION['account_type'] === 'admin') return true;
    if ($_SESSION['account_type'] !== 'premium') return false;
    
    // Check expiry
    global $pdo;
    $stmt = $pdo->prepare("SELECT premium_expiry FROM users WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    
    if (!$user || !$user['premium_expiry']) return false;
    return strtotime($user['premium_expiry']) > time();
}

/**
 * Get remaining downloads for today (free users)
 */
function getRemainingDownloads(): int {
    if (!isLoggedIn()) return 0;
    if (isPremium()) return -1; // unlimited
    
    global $pdo;
    $today = date('Y-m-d');
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM downloads WHERE user_id = ? AND DATE(download_time) = ? AND status = 'completed'");
    $stmt->execute([$_SESSION['user_id'], $today]);
    $count = $stmt->fetchColumn();
    
    return max(0, FREE_DAILY_LIMIT - $count);
}

/**
 * Get current user data
 */
function getCurrentUser(): ?array {
    if (!isLoggedIn()) return null;
    
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

/**
 * Redirect with message
 */
function redirect(string $url, string $message = '', string $type = 'success'): void {
    if ($message) {
        $_SESSION['flash_message'] = $message;
        $_SESSION['flash_type'] = $type;
    }
    header("Location: $url");
    exit;
}

/**
 * Display flash message
 */
function flashMessage(): string {
    if (!isset($_SESSION['flash_message'])) return '';
    
    $message = $_SESSION['flash_message'];
    $type = $_SESSION['flash_type'] ?? 'success';
    
    unset($_SESSION['flash_message'], $_SESSION['flash_type']);
    
    $icons = ['success' => '✅', 'error' => '❌', 'warning' => '⚠️', 'info' => 'ℹ️'];
    $icon = $icons[$type] ?? '';
    
    return "<div class='flash-message flash-{$type}' id='flashMsg'>
        <span>{$icon} {$message}</span>
        <button onclick='this.parentElement.remove()'>×</button>
    </div>";
}

/**
 * Format file size
 */
function formatFileSize(int $bytes): string {
    if ($bytes >= 1073741824) return number_format($bytes / 1073741824, 2) . ' GB';
    if ($bytes >= 1048576) return number_format($bytes / 1048576, 2) . ' MB';
    if ($bytes >= 1024) return number_format($bytes / 1024, 2) . ' KB';
    return $bytes . ' B';
}

/**
 * Format relative time
 */
function timeAgo(string $datetime): string {
    $now = new DateTime();
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);

    if ($diff->y > 0) return $diff->y . ' year' . ($diff->y > 1 ? 's' : '') . ' ago';
    if ($diff->m > 0) return $diff->m . ' month' . ($diff->m > 1 ? 's' : '') . ' ago';
    if ($diff->d > 0) return $diff->d . ' day' . ($diff->d > 1 ? 's' : '') . ' ago';
    if ($diff->h > 0) return $diff->h . ' hour' . ($diff->h > 1 ? 's' : '') . ' ago';
    if ($diff->i > 0) return $diff->i . ' minute' . ($diff->i > 1 ? 's' : '') . ' ago';
    return 'Just now';
}

/**
 * Sanitize output
 */
function e(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

/**
 * Generate CSRF token
 */
function csrfToken(): string {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 */
function verifyCsrf(string $token): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Create notification
 */
function createNotification(int $userId, string $title, string $message, string $type = 'system'): void {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)");
    $stmt->execute([$userId, $title, $message, $type]);
}
