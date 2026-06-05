<?php
/**
 * Video Player & Download Page
 */
require_once __DIR__ . '/config/helpers.php';

$videoId = (int)($_GET['id'] ?? 0);
if (!$videoId) { redirect('index.php', 'Video not found.', 'error'); }

// Fetch video
$stmt = $pdo->prepare("SELECT * FROM videos WHERE video_id = ? AND is_active = 1");
$stmt->execute([$videoId]);
$video = $stmt->fetch();
if (!$video) { redirect('index.php', 'Video not found.', 'error'); }

// Increment views
$pdo->prepare("UPDATE videos SET views = views + 1 WHERE video_id = ?")->execute([$videoId]);

// Download status
$canDownload = false;
$downloadMsg = '';
$remaining = 0;

if (isLoggedIn()) {
    if (isPremium()) {
        $canDownload = true;
        $downloadMsg = 'unlimited';
    } else {
        $remaining = getRemainingDownloads();
        $canDownload = $remaining > 0;
        $downloadMsg = $canDownload ? 'remaining' : 'limit';
    }
}

// Related videos
$stmt = $pdo->prepare("SELECT * FROM videos WHERE category = ? AND video_id != ? AND is_active = 1 ORDER BY RAND() LIMIT 4");
$stmt->execute([$video['category'], $videoId]);
$related = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($video['title']) ?> — VidVault</title>
    <meta name="description" content="<?= e(substr($video['description'], 0, 160)) ?>">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <nav class="navbar">
        <a href="index.php" class="nav-brand">🎬 VidVault</a>
        <div class="nav-links">
            <a href="index.php" class="nav-link">Videos</a>
            <a href="pricing.php" class="nav-link">Pricing</a>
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
        <div class="container" style="max-width:960px;">
            <!-- Player -->
            <div class="video-player-section">
                <div class="player-wrapper">
                    <?php 
                    $url = $video['video_url'];
                    $isYoutube = false;
                    $ytId = '';
                    if (preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/i', $url, $matches)) {
                        $isYoutube = true;
                        $ytId = $matches[1];
                    }
                    ?>
                    <?php if ($isYoutube): ?>
                        <iframe width="100%" height="100%" src="https://www.youtube.com/embed/<?= $ytId ?>" title="YouTube video player" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen style="position:absolute;top:0;left:0;"></iframe>
                    <?php else: ?>
                        <video controls preload="metadata" poster="<?= e($video['thumbnail_url']) ?>">
                            <source src="<?= e($video['video_url']) ?>" type="video/mp4">
                            Your browser does not support video playback.
                        </video>
                    <?php endif; ?>
                </div>

                <!-- Video Details -->
                <div class="video-details">
                    <h1><?= e($video['title']) ?></h1>
                    <div class="video-detail-meta">
                        <span>👁 <?= number_format($video['views']) ?> views</span>
                        <span>📥 <?= number_format($video['download_count']) ?> downloads</span>
                        <span>📁 <?= formatFileSize($video['file_size']) ?></span>
                        <span>🕐 <?= e($video['duration']) ?></span>
                        <span class="video-category"><?= e($video['category']) ?></span>
                    </div>
                </div>

                <!-- Download Section -->
                <div class="download-section">
                    <h3>📥 Download Video</h3>
                    <?php if (!isLoggedIn()): ?>
                        <div class="download-info">
                            <div class="download-status">
                                <span style="color:var(--text-secondary);">Sign in to download this video.</span>
                            </div>
                            <a href="auth.php?action=login" class="btn btn-primary">Sign In to Download</a>
                        </div>
                    <?php elseif ($downloadMsg === 'unlimited'): ?>
                        <div class="download-info">
                            <div class="download-status">
                                <span class="unlimited">⭐ Unlimited Downloads Available</span>
                            </div>
                            <button class="btn btn-primary" id="downloadBtn" onclick="downloadVideo(<?= $videoId ?>)">
                                📥 Download Video
                            </button>
                        </div>
                    <?php elseif ($downloadMsg === 'remaining'): ?>
                        <div class="download-info">
                            <div class="download-status">
                                <span class="remaining"><?= $remaining ?> download<?= $remaining !== 1 ? 's' : '' ?> remaining today</span>
                            </div>
                            <button class="btn btn-primary" id="downloadBtn" onclick="downloadVideo(<?= $videoId ?>)">
                                📥 Download Video
                            </button>
                        </div>
                        <div style="margin-top:12px;text-align:center;">
                            <a href="pricing.php" style="font-size:0.85rem;color:var(--accent-light);">Want unlimited downloads? Upgrade to Premium →</a>
                        </div>
                    <?php else: ?>
                        <div class="download-info">
                            <div class="download-status">
                                <span class="limit-reached">❌ You have reached your daily download limit.</span>
                            </div>
                            <a href="pricing.php" class="btn btn-gold">⭐ Upgrade to Premium</a>
                        </div>
                        <p style="margin-top:12px;font-size:0.85rem;color:var(--text-muted);">Upgrade to Premium for unlimited downloads. Your limit resets at midnight.</p>
                    <?php endif; ?>
                </div>

                <!-- Description -->
                <div class="card" style="margin-bottom:24px;">
                    <div class="card-body">
                        <h3 style="margin-bottom:12px;">Description</h3>
                        <p style="color:var(--text-secondary);line-height:1.8;"><?= nl2br(e($video['description'])) ?></p>
                    </div>
                </div>
            </div>

            <!-- Related Videos -->
            <?php if (!empty($related)): ?>
                <div class="section-header">
                    <h2 class="section-title">Related Videos</h2>
                </div>
                <div class="video-grid" style="grid-template-columns:repeat(auto-fill,minmax(220px,1fr));">
                    <?php foreach ($related as $rv): ?>
                        <a href="video.php?id=<?= $rv['video_id'] ?>" class="card video-card" style="text-decoration:none;color:inherit;">
                            <div class="video-thumb">
                                <?php
                                    $thumb = $rv['thumbnail_url'];
                                    if (empty($thumb) && preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/i', $rv['video_url'], $matches)) {
                                        $thumb = 'https://img.youtube.com/vi/' . $matches[1] . '/hqdefault.jpg';
                                    }
                                ?>
                                <?php if (!empty($thumb)): ?>
                                    <img src="<?= e($thumb) ?>" alt="<?= e($rv['title']) ?>" style="width:100%;height:100%;object-fit:cover;">
                                <?php else: ?>
                                    <?php $colors = ['#667eea','#764ba2','#f093fb','#f5576c','#4facfe','#00f2fe']; $c = $colors[$rv['video_id'] % count($colors)]; ?>
                                    <div style="width:100%;height:100%;background:linear-gradient(135deg,<?=$c?>,<?=$colors[($rv['video_id']+2)%count($colors)]?>);display:flex;align-items:center;justify-content:center;">
                                        <span style="font-size:2rem;opacity:0.3;">🎬</span>
                                    </div>
                                <?php endif; ?>
                                <span class="duration"><?= e($rv['duration']) ?></span>
                            </div>
                            <div class="video-info">
                                <div class="video-title" style="font-size:0.9rem;"><?= e($rv['title']) ?></div>
                                <div class="video-meta"><span>👁 <?= number_format($rv['views']) ?></span></div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <script>
    function downloadVideo(videoId) {
        const btn = document.getElementById('downloadBtn');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner"></span> Downloading...';

        fetch('api/download.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({video_id: videoId})
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                if (data.is_youtube) {
                    // For YouTube videos, redirect to a 3rd party downloader since we can't force native download without a backend processing server like yt-dlp
                    window.open(data.download_url, '_blank');
                    btn.innerHTML = '✅ Redirected!';
                } else {
                    // Native direct download for mp4s
                    const a = document.createElement('a');
                    a.href = data.download_url;
                    a.download = data.filename || 'video.mp4';
                    document.body.appendChild(a);
                    a.click();
                    a.remove();
                    btn.innerHTML = '✅ Downloaded!';
                }
                
                btn.style.background = 'var(--success)';
                setTimeout(() => location.reload(), 2000);
            } else {
                alert(data.message);
                btn.disabled = false;
                btn.innerHTML = '📥 Download Video';
            }
        })
        .catch(() => {
            alert('Download failed. Please try again.');
            btn.disabled = false;
            btn.innerHTML = '📥 Download Video';
        });
    }
    </script>
</body>
</html>
