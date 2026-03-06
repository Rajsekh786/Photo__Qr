<?php
require_once 'config.php';

// Scan photos directory
$photos = [];
if (is_dir(PHOTOS_DIR)) {
    $files = scandir(PHOTOS_DIR);
    foreach ($files as $file) {
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        if (in_array($ext, ALLOWED_EXTENSIONS, true)) {
            $photos[] = [
                'name' => $file,
                'url'  => PHOTOS_URL . rawurlencode($file),
                'size' => filesize(PHOTOS_DIR . $file),
                'time' => filemtime(PHOTOS_DIR . $file),
            ];
        }
    }
    // Sort newest first
    usort($photos, fn($a, $b) => $b['time'] - $a['time']);
}

$count = count($photos);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gallery — <?= htmlspecialchars(SITE_NAME) ?></title>
    <meta name="description" content="View and download your event photos from <?= htmlspecialchars(SITE_NAME) ?>.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="gallery-page">

    <div class="film-grain"></div>

    <!-- Navigation -->
    <nav class="navbar">
        <div class="navbar__inner">
            <a href="index.php" class="navbar__brand">
                <span class="navbar__brand-icon">◈</span>
                <span><?= htmlspecialchars(SITE_NAME) ?></span>
            </a>
            <div class="navbar__links">
                <a href="index.php" class="navbar__link">Home</a>
                <a href="login.php" class="navbar__link navbar__link--admin">Admin</a>
            </div>
        </div>
    </nav>

    <!-- Gallery Header -->
    <header class="page-header">
        <h1 class="page-header__title">Photo Gallery</h1>
        <p class="page-header__meta" id="gallery-meta">
            <?php if ($count > 0): ?>
                <span id="photo-count-label"><?= $count ?> photo<?= $count !== 1 ? 's' : '' ?></span> available &mdash; Click any photo to enlarge
                <span class="gallery-live-badge">
                    <span class="gallery-live-badge__dot"></span>
                    Live
                </span>
            <?php else: ?>
                No photos yet &mdash; Check back soon!
            <?php endif; ?>
        </p>
    </header>


    <!-- Main Gallery -->
    <main class="gallery-container">

        <?php if ($count === 0): ?>
            <!-- Empty State -->
            <div class="empty-state">
                <div class="empty-state__icon">🖼️</div>
                <h2 class="empty-state__title">No Photos Yet</h2>
                <p class="empty-state__text">Photos will appear here once the photographer uploads them. Please check back soon!</p>
                <a href="index.php" class="btn btn--ghost">← Back to Home</a>
            </div>

        <?php else: ?>
            <!-- Photo Grid -->
            <div class="photo-grid" id="photo-grid">
                <?php foreach ($photos as $i => $photo): ?>
                <div class="photo-card" data-index="<?= $i ?>">
                    <div class="photo-card__thumb" onclick="openLightbox(<?= $i ?>)">
                        <?php $ext = strtolower(pathinfo($photo['name'], PATHINFO_EXTENSION)); ?>
                        <?php if (in_array($ext, ['jpg', 'jpeg', 'png'])): ?>
                            <img
                                src="<?= htmlspecialchars($photo['url']) ?>"
                                alt="Event photo <?= $i + 1 ?>"
                                loading="lazy"
                                class="photo-card__img"
                            >
                        <?php elseif ($ext === 'nef'): ?>
                            <img
                                src="thumb.php?file=<?= rawurlencode($photo['name']) ?>"
                                alt="Event photo <?= $i + 1 ?> (RAW)"
                                loading="lazy"
                                class="photo-card__img"
                            >
                        <?php else: ?>
                            <div class="photo-card__no-preview">
                                <span class="photo-card__no-preview-icon">🖼️</span>
                                <span><?= strtoupper($ext) ?> RAW</span>
                            </div>
                        <?php endif; ?>
                        <div class="photo-card__overlay">
                            <svg class="photo-card__zoom-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/>
                                <line x1="11" y1="8" x2="11" y2="14"/><line x1="8" y1="11" x2="14" y2="11"/>
                            </svg>
                        </div>
                    </div>
                    <div class="photo-card__footer">
                        <a href="<?= htmlspecialchars($photo['url']) ?>"
                           download="<?= htmlspecialchars($photo['name']) ?>"
                           class="btn btn--download"
                           title="Download <?= htmlspecialchars($photo['name']) ?>">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                <polyline points="7 10 12 15 17 10"/>
                                <line x1="12" y1="15" x2="12" y2="3"/>
                            </svg>
                            Download
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    </main>

    <!-- Lightbox -->
    <?php if ($count > 0): ?>
    <div class="lightbox" id="lightbox" role="dialog" aria-modal="true" aria-label="Photo Viewer">
        <div class="lightbox__backdrop" onclick="closeLightbox()"></div>

        <button class="lightbox__close" onclick="closeLightbox()" aria-label="Close">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
            </svg>
        </button>

        <button class="lightbox__nav lightbox__nav--prev" id="lb-prev" onclick="prevPhoto()" aria-label="Previous photo">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polyline points="15 18 9 12 15 6"/>
            </svg>
        </button>

        <div class="lightbox__content">
            <img id="lb-img" src="" alt="Full resolution photo" class="lightbox__img">
        </div>

        <button class="lightbox__nav lightbox__nav--next" id="lb-next" onclick="nextPhoto()" aria-label="Next photo">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polyline points="9 18 15 12 9 6"/>
            </svg>
        </button>

        <div class="lightbox__footer">
            <span id="lb-counter" class="lightbox__counter"></span>
            <a id="lb-download" href="#" download class="btn btn--download lightbox__download">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                    <polyline points="7 10 12 15 17 10"/>
                    <line x1="12" y1="15" x2="12" y2="3"/>
                </svg>
                Download Full Resolution
            </a>
        </div>
    </div>

    <!-- Photo Data for JS -->
    <script>
        const PHOTOS = <?= json_encode(array_map(fn($p) => [
            'url'  => $p['url'],
            'name' => $p['name'],
        ], $photos)) ?>;
    </script>
    <?php endif; ?>

    <!-- Live Polling Toast -->
    <div class="new-photo-toast" id="new-photo-toast">📸 New photo added!</div>

    <!-- Live Gallery Polling -->
    <script>
        const INITIAL_COUNT = <?= $count ?>;
    </script>

    <script src="js/script.js"></script>
</body>
</html>

