<?php
require_once __DIR__ . '/../includes/functions.php';
startSession();
$flash = getFlash();
$loggedIn = isLoggedIn();
$isAdmin = isset($_SESSION['is_admin']) && $_SESSION['is_admin'];
$currentPage = basename($_SERVER['PHP_SELF']);
$userPhoto = $_SESSION['user_photo'] ?? null;
$userName = $_SESSION['user_name'] ?? '';

// Apply theme from session/cookie
$theme = $_COOKIE['sh_theme'] ?? 'dark';
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= $theme ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>ShieldHer – Women's Safety Platform</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&family=Space+Grotesk:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body>

<?php if ($flash): ?>
<div class="flash flash-<?= $flash['type'] ?>" id="flashMsg">
  <span><?= sanitize($flash['msg']) ?></span>
  <button onclick="this.parentElement.remove()">✕</button>
</div>
<?php endif; ?>

<nav class="navbar" id="mainNav">
  <a href="<?= APP_URL ?>/index.php" class="brand">
    <span class="brand-icon">🛡</span>
    <span class="brand-text">Shield<span>Her</span></span>
  </a>

  <button class="nav-toggle" id="navToggle" aria-label="Menu">
    <span></span><span></span><span></span>
  </button>

  <div class="nav-links" id="navLinks">
    <?php if ($loggedIn): ?>
      <a href="<?= APP_URL ?>/index.php" class="nav-link <?= $currentPage==='index.php'?'active':'' ?>">
        <span class="nav-icon">🏠</span> Home
      </a>
      <a href="<?= APP_URL ?>/pages/contacts.php" class="nav-link <?= $currentPage==='contacts.php'?'active':'' ?>">
        <span class="nav-icon">👥</span> Contacts
      </a>
      <a href="<?= APP_URL ?>/pages/track.php" class="nav-link <?= $currentPage==='track.php'?'active':'' ?>">
        <span class="nav-icon">📍</span> Track
      </a>
      <a href="<?= APP_URL ?>/pages/timer.php" class="nav-link <?= $currentPage==='timer.php'?'active':'' ?>">
        <span class="nav-icon">⏱</span> Timer
      </a>
      <a href="<?= APP_URL ?>/pages/report.php" class="nav-link <?= $currentPage==='report.php'?'active':'' ?>">
        <span class="nav-icon">📋</span> Report
      </a>
      <a href="<?= APP_URL ?>/pages/police-stations.php" class="nav-link <?= $currentPage==='police-stations.php'?'active':'' ?>">
        <span class="nav-icon">🚔</span> Police
      </a>
      <a href="<?= APP_URL ?>/pages/trip-mode.php" class="nav-link <?= $currentPage==='trip-mode.php'?'active':'' ?>">
        <span class="nav-icon">🗺️</span> Trip
      </a>
      <a href="<?= APP_URL ?>/pages/self-defense.php" class="nav-link <?= $currentPage==='self-defense.php'?'active':'' ?>">
        <span class="nav-icon">🥊</span> Safety Tips
      </a>
      <a href="<?= APP_URL ?>/pages/chat.php" class="nav-link <?= $currentPage==='chat.php'?'active':'' ?>">
        <span class="nav-icon">💬</span> Chat
      </a>
      <?php if ($isAdmin): ?>
        <a href="<?= APP_URL ?>/admin/dashboard.php" class="nav-link admin-link">
          <span class="nav-icon">⚙️</span> Admin
        </a>
      <?php endif; ?>

      <div class="nav-profile-wrap">
        <a href="<?= APP_URL ?>/pages/profile.php" class="nav-profile">
          <?php if ($userPhoto): ?>
            <img src="<?= APP_URL . '/' . sanitize($userPhoto) ?>" alt="Profile" class="nav-avatar-img">
          <?php else: ?>
            <div class="nav-avatar"><?= strtoupper(substr($userName, 0, 1)) ?></div>
          <?php endif; ?>
          <span><?= sanitize(explode(' ', $userName)[0]) ?></span>
        </a>
        <a href="<?= APP_URL ?>/logout.php" class="nav-logout" title="Logout">⏻</a>
      </div>
    <?php else: ?>
      <a href="<?= APP_URL ?>/login.php" class="nav-link">Login</a>
      <a href="<?= APP_URL ?>/register.php" class="btn-nav-cta">Get Protected</a>
    <?php endif; ?>

    <button class="theme-toggle" id="themeToggle" title="Toggle theme">
      <span class="theme-icon-dark">🌙</span>
      <span class="theme-icon-light">☀️</span>
    </button>
  </div>
</nav>
