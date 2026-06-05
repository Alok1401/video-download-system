<?php
/**
 * Download API Endpoint
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../config/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please sign in to download videos.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$videoId = (int)($input['video_id'] ?? 0);

if (!$videoId) {
    echo json_encode(['success' => false, 'message' => 'Invalid video ID.']);
    exit;
}

// Fetch video
$stmt = $pdo->prepare("SELECT * FROM videos WHERE video_id = ? AND is_active = 1");
$stmt->execute([$videoId]);
$video = $stmt->fetch();

if (!$video) {
    echo json_encode(['success' => false, 'message' => 'Video not found.']);
    exit;
}

$userId = $_SESSION['user_id'];

// Check download eligibility
if (!isPremium()) {
    $today = date('Y-m-d');
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM downloads WHERE user_id = ? AND DATE(download_time) = ? AND status = 'completed'");
    $stmt->execute([$userId, $today]);
    $todayCount = $stmt->fetchColumn();

    if ($todayCount >= FREE_DAILY_LIMIT) {
        echo json_encode([
            'success' => false,
            'message' => 'You have reached your daily download limit. Upgrade to Premium for unlimited downloads.'
        ]);
        exit;
    }
}

// Record download
$stmt = $pdo->prepare("INSERT INTO downloads (user_id, video_id, status) VALUES (?, ?, 'completed')");
$stmt->execute([$userId, $videoId]);

// Update video download count
$pdo->prepare("UPDATE videos SET download_count = download_count + 1 WHERE video_id = ?")->execute([$videoId]);

// Create notification
createNotification($userId, 'Download Complete', "'{$video['title']}' downloaded successfully.", 'download');

// Generate download URL
$downloadUrl = $video['video_url'];
$isYoutube = false;
$filename = preg_replace('/[^a-zA-Z0-9._-]/', '_', $video['title']) . '.mp4';

if (preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/i', $downloadUrl, $matches)) {
    $isYoutube = true;
    $ytId = $matches[1];
    // Since direct downloading YouTube videos requires backend processing (like yt-dlp) or a 3rd party API,
    // we'll provide a 3rd party tool link for the demo or instruct the frontend to handle it.
    // Cobalt API can be used if available, or we just redirect the user to a free web downloader with the URL pre-filled.
    $downloadUrl = "https://cobalt.tools/?u=" . urlencode($video['video_url']);
}

echo json_encode([
    'success' => true,
    'message' => 'Video downloaded successfully.',
    'download_url' => $downloadUrl,
    'filename' => $filename,
    'is_youtube' => $isYoutube
]);
