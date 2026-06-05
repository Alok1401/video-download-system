<?php
/**
 * Homepage - Video Listing
 */
require_once __DIR__ . '/config/helpers.php';

$category = $_GET['category'] ?? 'all';
$search = trim($_GET['search'] ?? '');

// Build query
$where = ["v.is_active = 1"];
$params = [];

if ($category !== 'all') {
    $where[] = "v.category = ?";
    $params[] = $category;
}
if ($search) {
    $where[] = "(v.title LIKE ? OR v.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$whereClause = implode(' AND ', $where);
$stmt = $pdo->prepare("SELECT * FROM videos v WHERE $whereClause ORDER BY v.created_at DESC");
$stmt->execute($params);
$videos = $stmt->fetchAll();

// Get categories
$categories = $pdo->query("SELECT DISTINCT category FROM videos WHERE is_active = 1 ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);

// Get download remaining
$remaining = isLoggedIn() ? getRemainingDownloads() : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VidVault — Video Download Platform</title>
    <meta name="description" content="Download premium videos with VidVault. Free and premium plans available.">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar">
        <a href="index.php" class="nav-brand">🎬 VidVault</a>
        <div class="nav-links">
            <a href="index.php" class="nav-link active">Videos</a>
            <a href="pricing.php" class="nav-link">Pricing</a>
            <?php if (isLoggedIn()): ?>
                <a href="profile.php?tab=downloads" class="nav-link">My Downloads</a>
                <?php if (isAdmin()): ?>
                    <a href="admin.php" class="nav-link">Admin</a>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        <div class="nav-user">
            <?php if (isLoggedIn()): ?>
                <?php if (isPremium()): ?>
                    <span class="premium-badge">⭐ Premium</span>
                <?php endif; ?>
                <a href="profile.php" class="nav-avatar"><?= strtoupper(substr($_SESSION['user_name'], 0, 1)) ?></a>
                <a href="auth.php?action=logout" class="nav-link" style="font-size:0.8rem;">Logout</a>
            <?php else: ?>
                <a href="auth.php?action=login" class="btn btn-outline btn-sm">Sign In</a>
                <a href="auth.php?action=register" class="btn btn-primary btn-sm">Sign Up</a>
            <?php endif; ?>
        </div>
    </nav>

    <main class="main-content">
        <?= flashMessage() ?>
        <div class="container">
            <!-- Hero -->
            <div class="hero">
                <h1>Download <span class="gradient-text">Premium Videos</span><br>Anytime, Anywhere</h1>
                <p>Access a curated library of high-quality videos. Download for offline viewing with our free and premium plans.</p>
                <?php if (!isLoggedIn()): ?>
                    <a href="auth.php?action=register" class="btn btn-primary btn-lg">Get Started Free</a>
                <?php elseif (!isPremium()): ?>
                    <div style="display:flex;align-items:center;gap:12px;justify-content:center;">
                        <span style="color:var(--text-secondary);">📥 <?= $remaining ?> download<?= $remaining !== 1 ? 's' : '' ?> remaining today</span>
                        <a href="pricing.php" class="btn btn-gold btn-sm">⭐ Upgrade to Premium</a>
                    </div>
                <?php else: ?>
                    <span style="color:var(--warning);font-weight:600;">⭐ Unlimited Downloads Available</span>
                <?php endif; ?>
            </div>

            <!-- Search -->
            <div style="display:flex;align-items:center;gap:16px;margin-bottom:24px;flex-wrap:wrap;">
                <div class="search-bar" style="flex:1;min-width:250px;">
                    <span class="search-icon">🔍</span>
                    <input type="text" id="searchInput" placeholder="Search videos..." value="<?= e($search) ?>">
                </div>
            </div>

            <!-- Categories -->
            <div class="category-filter">
                <button class="category-btn <?= $category === 'all' ? 'active' : '' ?>" onclick="filterCategory('all')">All</button>
                <?php foreach ($categories as $cat): ?>
                    <button class="category-btn <?= $category === $cat ? 'active' : '' ?>" onclick="filterCategory('<?= e($cat) ?>')"><?= e($cat) ?></button>
                <?php endforeach; ?>
            </div>

            <!-- Video Grid -->
            <?php if (empty($videos)): ?>
                <div class="empty-state">
                    <div class="empty-icon">🎬</div>
                    <h3>No videos found</h3>
                    <p>Try a different search or category.</p>
                </div>
            <?php else: ?>
                <div class="video-grid">
                    <?php foreach ($videos as $v): ?>
                        <a href="video.php?id=<?= $v['video_id'] ?>" class="card video-card" style="text-decoration:none;color:inherit;">
                            <div class="video-thumb">
                                <?php
                                    $thumb = $v['thumbnail_url'];
                                    if (empty($thumb) && preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/i', $v['video_url'], $matches)) {
                                        $thumb = 'https://img.youtube.com/vi/' . $matches[1] . '/hqdefault.jpg';
                                    }
                                ?>
                                <?php if (!empty($thumb)): ?>
                                    <img src="<?= e($thumb) ?>" alt="<?= e($v['title']) ?>" style="width:100%;height:100%;object-fit:cover;">
                                <?php else: ?>
                                    <?php
                                        $colors = ['#667eea','#764ba2','#f093fb','#f5576c','#4facfe','#00f2fe','#43e97b','#fa709a'];
                                        $color = $colors[$v['video_id'] % count($colors)];
                                    ?>
                                    <div style="width:100%;height:100%;background:linear-gradient(135deg, <?= $color ?>, <?= $colors[($v['video_id'] + 3) % count($colors)] ?>);display:flex;align-items:center;justify-content:center;">
                                        <span style="font-size:3rem;opacity:0.3;">🎬</span>
                                    </div>
                                <?php endif; ?>
                                <span class="duration"><?= e($v['duration'] ?? '00:00') ?></span>
                                <div class="play-overlay">
                                    <div class="play-icon">▶</div>
                                </div>
                            </div>
                            <div class="video-info">
                                <div class="video-title"><?= e($v['title']) ?></div>
                                <div class="video-meta">
                                    <span>👁 <?= number_format($v['views']) ?> views</span>
                                    <span>📥 <?= number_format($v['download_count']) ?></span>
                                    <span><?= timeAgo($v['created_at']) ?></span>
                                </div>
                                <span class="video-category"><?= e($v['category']) ?></span>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <script>
    function filterCategory(cat) {
        const params = new URLSearchParams(window.location.search);
        params.set('category', cat);
        window.location.href = 'index.php?' + params.toString();
    }

    document.getElementById('searchInput').addEventListener('keyup', function(e) {
        if (e.key === 'Enter') {
            const params = new URLSearchParams(window.location.search);
            params.set('search', this.value);
            window.location.href = 'index.php?' + params.toString();
        }
    });

    // Auto-dismiss flash messages
    setTimeout(() => {
        const flash = document.getElementById('flashMsg');
        if (flash) flash.style.opacity = '0';
        setTimeout(() => { if (flash) flash.remove(); }, 400);
    }, 4000);
    </script>
</body>
</html>
