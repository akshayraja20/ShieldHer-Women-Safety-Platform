<?php
require_once __DIR__ . '/../includes/functions.php';
$userId = (int)($_GET['user_id'] ?? 0);
if (!$userId) { http_response_code(404); die('Invalid tracking link.'); }

$stmt = $conn->prepare("SELECT u.name, l.latitude, l.longitude, l.accuracy, l.updated_at FROM users u LEFT JOIN user_locations l ON l.user_id=u.id WHERE u.id=? LIMIT 1");
$stmt->bind_param("i", $userId);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();
if (!$data) { die('User not found.'); }

$theme = $_COOKIE['sh_theme'] ?? 'dark';
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= $theme ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Live Location – <?= sanitize($data['name']) ?> | ShieldHer</title>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body>

<nav class="navbar">
  <a href="<?= APP_URL ?>" class="brand">
    <span class="brand-icon">🛡</span>
    <span class="brand-text">Shield<span>Her</span></span>
  </a>
  <div class="nav-links" style="display:flex">
    <span style="font-size:13px;color:var(--text3)">📡 Live Tracking</span>
    <button class="theme-toggle" id="themeToggle">
      <span class="theme-icon-dark">🌙</span>
      <span class="theme-icon-light">☀️</span>
    </button>
  </div>
</nav>

<div style="background:var(--surface);padding:14px 24px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px">
  <div>
    <strong style="font-size:16px"><?= sanitize($data['name']) ?></strong>
    <span style="font-size:13px;color:var(--text3);margin-left:12px">
      <?php if ($data['latitude']): ?>
        📍 <?= number_format((float)$data['latitude'], 6) ?>, <?= number_format((float)$data['longitude'], 6) ?>
        &nbsp;•&nbsp; 🕐 <?= $data['updated_at'] ?>
        <?= $data['accuracy'] ? '&nbsp;•&nbsp; ±' . round($data['accuracy']) . 'm' : '' ?>
      <?php else: ?>
        ⏸ Location not yet shared
      <?php endif; ?>
    </span>
  </div>
  <div style="display:flex;gap:8px">
    <button onclick="location.reload()" class="btn btn-ghost btn-sm">🔄 Refresh</button>
    <?php if ($data['latitude']): ?>
      <a href="https://maps.google.com/?q=<?= $data['latitude'] ?>,<?= $data['longitude'] ?>"
         target="_blank" class="btn btn-primary btn-sm">Open in Google Maps</a>
    <?php endif; ?>
  </div>
</div>

<?php if ($data['latitude']): ?>
  <iframe
    src="https://maps.google.com/maps?q=<?= $data['latitude'] ?>,<?= $data['longitude'] ?>&z=16&output=embed"
    style="width:100%;height:calc(100vh - 140px);border:none;display:block"
    allowfullscreen loading="lazy">
  </iframe>
<?php else: ?>
  <div style="display:flex;flex-direction:column;align-items:center;justify-content:center;height:calc(100vh - 140px);gap:16px">
    <div style="font-size:64px">📍</div>
    <h2><?= sanitize($data['name']) ?> hasn't shared location yet</h2>
    <p style="color:var(--text3)">Ask them to open ShieldHer and start location sharing.</p>
  </div>
<?php endif; ?>

<div style="background:var(--surface);border-top:1px solid var(--border);padding:10px;text-align:center;font-size:12px;color:var(--text3)">
  Auto-refreshes every 15 seconds &bull; Powered by <a href="<?= APP_URL ?>">ShieldHer</a>
</div>

<script src="<?= APP_URL ?>/assets/js/app.js"></script>
<script>setTimeout(() => location.reload(), 15000);</script>
</body>
</html>
