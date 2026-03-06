<?php
require_once 'config.php';

// Get LAN IP so QR code works on other network devices automatically
$localIp = gethostbyname(gethostname());
if ($localIp === '::1' || $localIp === '127.0.0.1') {
    $localIp = $_SERVER['SERVER_ADDR'] ?? 'localhost';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(SITE_NAME) ?> — Event Photo Sharing</title>
    <meta name="description" content="Instant event photo sharing via QR code. Scan to view and download your photos.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="home-page">

    <!-- Decorative Background Elements -->
    <div class="bg-decor">
        <div class="bg-circle bg-circle--1"></div>
        <div class="bg-circle bg-circle--2"></div>
        <div class="bg-circle bg-circle--3"></div>
    </div>
    <div class="film-grain"></div>

    <!-- Navigation -->
    <nav class="navbar">
        <div class="navbar__inner">
            <a href="index.php" class="navbar__brand">
                <span class="navbar__brand-icon">◈</span>
                <span><?= htmlspecialchars(SITE_NAME) ?></span>
            </a>
            <div class="navbar__links">
                <a href="gallery.php" class="navbar__link">Gallery</a>
                <a href="login.php" class="navbar__link navbar__link--admin">Admin</a>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <main class="hero">
        <div class="hero__content">

            <!-- Photographer Badge -->
            <div class="hero__badge">
                <span class="hero__badge-dot"></span>
                Live Event Gallery
            </div>

            <!-- Title -->
            <h1 class="hero__title">
                <span class="hero__title-line">Capture</span>
                <span class="hero__title-line hero__title-line--accent">Every Moment</span>
            </h1>

            <p class="hero__subtitle">
                Scan the QR code below to instantly view and download your event photos — no app or account needed.
            </p>

            <!-- QR Code Card -->
            <div class="qr-card">
                <div class="qr-card__inner">
                    <div class="qr-card__label">Scan to View Photos</div>
                    <div id="qrcode" class="qr-card__code"></div>
                    <div class="qr-card__url" id="gallery-url-display"></div>
                </div>
            </div>

            <!-- Actions -->
            <div class="hero__actions">
                <a href="gallery.php" id="gallery-btn" class="btn btn--primary">
                    <span>Open Gallery</span>
                    <svg class="btn__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M5 12h14M12 5l7 7-7 7"/>
                    </svg>
                </a>
                <a href="login.php" class="btn btn--ghost">
                    Admin Login
                </a>
            </div>

            <!-- Photographer Credit -->
            <div class="hero__credit">
                <span>Photography by</span>
                <strong><?= htmlspecialchars(PHOTOGRAPHER) ?></strong>
            </div>

        </div>
    </main>

    <!-- Features Strip -->
    <section class="features">
        <div class="features__inner">
            <div class="feature-item">
                <div class="feature-item__icon">📷</div>
                <div class="feature-item__text">Instant Upload</div>
            </div>
            <div class="feature-item__sep">·</div>
            <div class="feature-item">
                <div class="feature-item__icon">📱</div>
                <div class="feature-item__text">Scan &amp; View</div>
            </div>
            <div class="feature-item__sep">·</div>
            <div class="feature-item">
                <div class="feature-item__icon">⬇️</div>
                <div class="feature-item__text">Free Download</div>
            </div>
            <div class="feature-item__sep">·</div>
            <div class="feature-item">
                <div class="feature-item__icon">🔒</div>
                <div class="feature-item__text">No Account Needed</div>
            </div>
        </div>
    </section>

    <!-- QR Code Library -->
    <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
    <script>
        // Auto-detect the gallery URL, ensuring we use LAN IP for mobile scanning
        let host = window.location.hostname;
        if (host === 'localhost' || host === '127.0.0.1' || host === '::1') {
            host = '<?= $localIp ?>';
        }
        
        const path = window.location.pathname.replace('index.php', '');
        const galleryUrl = window.location.protocol + '//' + host + ((window.location.port && window.location.port !== '80' && window.location.port !== '443') ? ':' + window.location.port : '') + path + 'gallery.php';

        document.getElementById('gallery-url-display').textContent = galleryUrl;
        document.getElementById('gallery-btn').href = galleryUrl;

        new QRCode(document.getElementById('qrcode'), {
            text: galleryUrl,
            width: 192,
            height: 192,
            colorDark: '#1a1a1a',
            colorLight: '#ffffff',
            correctLevel: QRCode.CorrectLevel.H
        });
    </script>
    <script src="js/script.js"></script>
</body>
</html>
