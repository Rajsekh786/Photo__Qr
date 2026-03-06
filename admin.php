<?php
require_once 'config.php';
require_login();

// Handle logout
if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    header('Location: login.php');
    exit;
}

// Scan photos for the admin grid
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
    usort($photos, fn($a, $b) => $b['time'] - $a['time']);
}

$count = count($photos);

function format_size(int $bytes): string {
    if ($bytes >= 1048576) return round($bytes / 1048576, 1) . ' MB';
    if ($bytes >= 1024)    return round($bytes / 1024, 1) . ' KB';
    return $bytes . ' B';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard — <?= htmlspecialchars(SITE_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="admin-page">

    <div class="film-grain"></div>

    <!-- Admin Navbar -->
    <nav class="navbar navbar--admin">
        <div class="navbar__inner">
            <a href="index.php" class="navbar__brand">
                <span class="navbar__brand-icon">◈</span>
                <span><?= htmlspecialchars(SITE_NAME) ?></span>
            </a>
            <div class="navbar__links">
                <a href="gallery.php" class="navbar__link" target="_blank">View Gallery ↗</a>
                <a href="admin.php?logout=1" class="navbar__link navbar__link--danger"
                   onclick="return confirm('Are you sure you want to logout?')">Logout</a>
            </div>
        </div>
    </nav>

    <main class="admin-main">

        <!-- Dashboard Header -->
        <div class="admin-header">
            <div>
                <h1 class="admin-header__title">Admin Dashboard</h1>
                <p class="admin-header__sub">Manage your event photos</p>
            </div>
            <div class="admin-header__stats">
                <div class="stat-badge">
                    <span class="stat-badge__num"><?= $count ?></span>
                    <span class="stat-badge__label">Photo<?= $count !== 1 ? 's' : '' ?></span>
                </div>
            </div>
        </div>

        <!-- Upload Section -->
        <section class="admin-section" id="upload-section">
            <div class="admin-section__header">
                <h2 class="admin-section__title">Upload Photos</h2>
                <span class="admin-section__hint">JPG, JPEG, PNG — max 10 MB each</span>
            </div>

            <!-- Drop Zone -->
            <div class="drop-zone" id="drop-zone">
                <div class="drop-zone__inner">
                    <div class="drop-zone__icon">
                        <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="1.5">
                            <path d="M24 32V16M16 24l8-8 8 8"/>
                            <rect x="4" y="36" width="40" height="8" rx="2"/>
                            <path d="M40 20a8 8 0 0 0-8-8 8 8 0 0 0-15.3 2.3A7 7 0 0 0 8 22"/>
                        </svg>
                    </div>
                    <p class="drop-zone__text">Drag &amp; drop photos here</p>
                    <p class="drop-zone__sub">or</p>
                    <label class="btn btn--outline" for="file-input">Browse Files</label>
                    <input type="file" id="file-input" name="photos[]" multiple accept=".jpg,.jpeg,.png,.nef" style="display:none">
                </div>
            </div>

            <!-- Selected Files Preview -->
            <div class="upload-preview" id="upload-preview" style="display:none">
                <div class="upload-preview__header">
                    <span id="preview-count">0 files selected</span>
                    <button class="btn btn--ghost btn--sm" id="clear-selection">Clear</button>
                </div>
                <div class="upload-file-list" id="upload-file-list"></div>
                <button class="btn btn--primary btn--full" id="upload-btn">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                        <polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>
                    </svg>
                    Upload Photos
                </button>
            </div>

            <!-- Progress Area -->
            <div class="upload-progress" id="upload-progress" style="display:none">
                <div class="progress-bar">
                    <div class="progress-bar__fill" id="progress-fill"></div>
                </div>
                <p class="progress-bar__label" id="progress-label">Uploading...</p>
            </div>

            <!-- Upload Result -->
            <div id="upload-result" class="upload-result" style="display:none"></div>
        </section>
        <!-- Import from Laptop Folder Section -->
        <section class="admin-section admin-section--folder" id="folder-section">
            <div class="admin-section__header">
                <div>
                    <h2 class="admin-section__title">Import from Laptop</h2>
                    <p class="admin-section__hint">Browse any folder on this laptop and import images directly</p>
                </div>
                <button class="btn btn--outline" id="folder-toggle-btn" onclick="toggleFolderSection()">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/>
                    </svg>
                    <span id="folder-toggle-label">Open Folder Browser</span>
                </button>
            </div>

            <!-- Folder Browser Body (hidden by default) -->
            <div id="folder-browser-body" style="display:none">

                <!-- Path Input -->
                <div class="folder-path-row">
                    <div class="folder-path-input-wrap">
                        <svg class="folder-path-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/>
                        </svg>
                        <input
                            type="text"
                            id="folder-path-input"
                            class="folder-path-input"
                            placeholder="e.g.  C:\Users\YourName\Pictures\Event or  /home/user/photos"
                            autocomplete="off"
                            spellcheck="false"
                        >
                    </div>
                    <button class="btn btn--primary" id="folder-scan-btn" onclick="scanFolder()">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/>
                        </svg>
                        Scan Folder
                    </button>
                </div>

                <!-- Quick path suggestions -->
                <div class="folder-suggestions" id="folder-suggestions">
                    <span class="folder-suggestions__label">Quick paths:</span>
                    <button class="folder-chip" onclick="setFolderPath('C:\\Users\\<?= htmlspecialchars(get_current_user()) ?>\\Pictures')">Pictures</button>
                    <button class="folder-chip" onclick="setFolderPath('C:\\Users\\<?= htmlspecialchars(get_current_user()) ?>\\Downloads')">Downloads</button>
                    <button class="folder-chip" onclick="setFolderPath('C:\\Users\\<?= htmlspecialchars(get_current_user()) ?>\\Desktop')">Desktop</button>
                    <button class="folder-chip" onclick="setFolderPath('C:\\Users\\<?= htmlspecialchars(get_current_user()) ?>\\OneDrive\\Pictures')">OneDrive</button>
                </div>

                <!-- Scanning indicator -->
                <div class="folder-scanning" id="folder-scanning" style="display:none">
                    <div class="folder-scanning__spinner"></div>
                    <span>Scanning folder...</span>
                </div>

                <!-- Scan error -->
                <div id="folder-scan-error" class="upload-result" style="display:none"></div>

                <!-- Scan Results -->
                <div id="folder-results" style="display:none">

                    <!-- Results header -->
                    <div class="folder-results-header">
                        <div class="folder-results-meta">
                            <span id="folder-found-count">0 images found</span>
                            <span class="folder-results-path" id="folder-results-path"></span>
                        </div>
                        <div class="folder-results-actions">
                            <button class="btn btn--ghost btn--sm" onclick="selectAllFolderImages()">Select All</button>
                            <button class="btn btn--ghost btn--sm" onclick="deselectAllFolderImages()">Deselect All</button>
                        </div>
                    </div>

                    <!-- Image grid -->
                    <div class="folder-image-grid" id="folder-image-grid"></div>

                    <!-- Import bar -->
                    <div class="folder-import-bar" id="folder-import-bar" style="display:none">
                        <span class="folder-import-bar__count" id="folder-selected-count">0 selected</span>
                        <button class="btn btn--primary" id="folder-import-btn" onclick="importSelectedImages()">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                <polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>
                            </svg>
                            Import Selected to Gallery
                        </button>
                    </div>

                    <!-- Import progress -->
                    <div class="upload-progress" id="folder-import-progress" style="display:none">
                        <div class="progress-bar"><div class="progress-bar__fill" id="folder-progress-fill" style="width:0%"></div></div>
                        <p class="progress-bar__label" id="folder-progress-label">Importing...</p>
                    </div>

                    <!-- Import result -->
                    <div id="folder-import-result" class="upload-result" style="display:none"></div>
                </div>

            </div>
        </section>

        <!-- Live Camera Section -->

        <section class="admin-section admin-section--camera" id="camera-section">
            <div class="admin-section__header">
                <div>
                    <h2 class="admin-section__title">Live Camera</h2>
                    <p class="admin-section__hint">Capture photos directly from your laptop camera — they appear instantly in the gallery for all clients</p>
                </div>
                <button class="btn btn--primary" id="toggle-camera-btn">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" id="camera-btn-icon">
                        <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/>
                        <circle cx="12" cy="13" r="4"/>
                    </svg>
                    <span id="camera-btn-label">Connect Camera</span>
                </button>
            </div>

            <!-- Camera Off State -->
            <div class="camera-off-state" id="camera-off-state">
                <div class="camera-placeholder">
                    <div class="camera-placeholder__icon">📷</div>
                    <p class="camera-placeholder__text">Camera is not connected</p>
                    <p class="camera-placeholder__sub">Click <strong>Connect Camera</strong> to start your laptop webcam. Captured photos go directly into the gallery.</p>
                </div>
            </div>

            <!-- Camera Active State -->
            <div class="camera-active-state" id="camera-active-state" style="display:none">

                <!-- Live indicator -->
                <div class="camera-live-bar">
                    <span class="live-dot"></span>
                    <span class="live-label">LIVE</span>
                    <span class="camera-device-name" id="camera-device-name">Camera Active</span>
                    <span class="live-spacer"></span>
                    <span class="camera-capture-count" id="capture-count-badge">0 captured this session</span>
                </div>

                <!-- Video + Canvas (hidden) -->
                <div class="camera-viewport">
                    <video id="camera-video" autoplay playsinline muted class="camera-video"></video>
                    <canvas id="camera-canvas" style="display:none"></canvas>

                    <!-- Shutter flash overlay -->
                    <div class="camera-flash" id="camera-flash"></div>

                    <!-- Countdown overlay -->
                    <div class="camera-countdown" id="camera-countdown" style="display:none">
                        <span id="countdown-number">3</span>
                    </div>
                </div>

                <!-- Controls -->
                <div class="camera-controls">
                    <!-- Camera selector -->
                    <div class="camera-select-wrap">
                        <label class="form-label" for="camera-select">Camera</label>
                        <select id="camera-select" class="camera-select"></select>
                    </div>

                    <!-- Capture mode -->
                    <div class="camera-mode-wrap">
                        <label class="form-label" for="capture-mode">Mode</label>
                        <select id="capture-mode" class="camera-select">
                            <option value="manual">Manual (click to capture)</option>
                            <option value="auto5">Auto every 5 seconds</option>
                            <option value="auto10">Auto every 10 seconds</option>
                            <option value="auto30">Auto every 30 seconds</option>
                            <option value="auto60">Auto every 60 seconds</option>
                        </select>
                    </div>

                    <!-- Capture button -->
                    <button class="btn btn--capture" id="capture-btn">
                        <span class="capture-btn__ring"></span>
                        <span class="capture-btn__circle"></span>
                    </button>
                </div>

                <!-- Capture status -->
                <div class="camera-status" id="camera-status" style="display:none"></div>

                <!-- Recent captures strip -->
                <div class="camera-recent" id="camera-recent-strip" style="display:none">
                    <p class="camera-recent__label">This Session</p>
                    <div class="camera-recent__list" id="camera-recent-list"></div>
                </div>

            </div>
        </section>

        <!-- Photos Management Section -->
        <section class="admin-section" id="photos-section">
            <div class="admin-section__header">
                <h2 class="admin-section__title">Manage Photos</h2>
                <?php if ($count > 0): ?>
                <button class="btn btn--danger btn--sm" id="delete-all-btn">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/>
                        <path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                    </svg>
                    Delete All (<?= $count ?>)
                </button>
                <?php endif; ?>
            </div>

            <?php if ($count === 0): ?>
            <div class="empty-state empty-state--sm">
                <div class="empty-state__icon">📂</div>
                <p class="empty-state__text">No photos uploaded yet. Use the form above to upload your first photos.</p>
            </div>

            <?php else: ?>
            <div class="admin-photo-grid" id="admin-photo-grid">
                <?php foreach ($photos as $photo): ?>
                <div class="admin-photo-card" id="card-<?= md5($photo['name']) ?>">
                    <div class="admin-photo-card__thumb">
                        <?php $ext = strtolower(pathinfo($photo['name'], PATHINFO_EXTENSION)); ?>
                        <?php if (in_array($ext, ['jpg', 'jpeg', 'png'])): ?>
                            <img src="<?= htmlspecialchars($photo['url']) ?>" alt="<?= htmlspecialchars($photo['name']) ?>" loading="lazy">
                        <?php elseif ($ext === 'nef'): ?>
                            <img src="thumb.php?file=<?= rawurlencode($photo['name']) ?>" alt="<?= htmlspecialchars($photo['name']) ?> (RAW)" loading="lazy">
                        <?php else: ?>
                            <div class="admin-photo-card__no-preview">
                                <span class="admin-photo-card__no-preview-icon">🖼️</span>
                                <span><?= strtoupper($ext) ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="admin-photo-card__info">
                        <span class="admin-photo-card__name" title="<?= htmlspecialchars($photo['name']) ?>">
                            <?= htmlspecialchars($photo['name']) ?>
                        </span>
                        <span class="admin-photo-card__size"><?= format_size($photo['size']) ?></span>
                    </div>
                    <button class="admin-photo-card__delete btn-icon"
                            onclick="deletePhoto('<?= htmlspecialchars($photo['name'], ENT_QUOTES) ?>', '<?= md5($photo['name']) ?>')"
                            title="Delete photo"
                            aria-label="Delete <?= htmlspecialchars($photo['name']) ?>">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="3 6 5 6 21 6"/>
                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/>
                            <path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                        </svg>
                    </button>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

        </section>

    </main>

    <script src="js/admin.js?v=<?= time() ?>"></script>
</body>
</html>
