<?php
require_once __DIR__ . '/includes/functions.php';
startSession();
$user = currentUser($conn);

$alertsCount = 0; $contactsCount = 0; $timerActive = false;
if ($user) {
    $uid = (int)$user['id'];
    $alertsCount   = $conn->query("SELECT COUNT(*) as c FROM panic_alerts WHERE user_id=$uid")->fetch_assoc()['c'];
    $contactsCount = $conn->query("SELECT COUNT(*) as c FROM emergency_contacts WHERE user_id=$uid")->fetch_assoc()['c'];
    $timerActive   = (bool)$conn->query("SELECT id FROM safety_timers WHERE user_id=$uid AND status='active' LIMIT 1")->fetch_assoc();
}
?>
<?php include 'includes/header.php'; ?>
<script>window.APP_URL = '<?= APP_URL ?>';</script>

<?php if (!$user): ?>
<!-- ═══ LANDING PAGE ═══════════════════════════════════════ -->

<!-- Floating particles -->
<div class="particles" id="particles"></div>

<section class="hero">
  <div class="hero-bg"></div>
  <div class="hero-content">
    <div class="hero-eyebrow">🛡 Women's Safety Platform</div>
    <h1>Your Safety<br>is Our <em>Mission</em></h1>
    <p class="hero-sub">ShieldHer gives you one-tap emergency alerts, live location sharing, and a full safety toolkit — always ready when you need it.</p>
    <div class="hero-btns">
      <a href="<?= APP_URL ?>/register.php" class="btn btn-primary" style="padding:14px 32px;font-size:16px">
        🛡 Get Protected Free
      </a>
      <a href="<?= APP_URL ?>/login.php" class="btn btn-outline" style="padding:14px 28px;font-size:16px">
        Login →
      </a>
    </div>
    <div class="hero-stats">
      <div><div class="hero-stat-val">1-Tap</div><div class="hero-stat-label">SOS Alert</div></div>
      <div><div class="hero-stat-val">Live</div><div class="hero-stat-label">GPS Tracking</div></div>
      <div><div class="hero-stat-val">24/7</div><div class="hero-stat-label">Safety Timer</div></div>
      <div><div class="hero-stat-val">Free</div><div class="hero-stat-label">Forever</div></div>
    </div>
  </div>
</section>

<!-- Features Section -->
<section style="padding:80px 24px;background:var(--bg2)">
  <div class="container">
    <h2 class="text-center anim-fade-up" style="margin-bottom:8px">Everything You Need</h2>
    <p class="text-center text-muted anim-fade-up anim-delay-1" style="margin-bottom:48px">Built specifically for women's safety with powerful, easy-to-use features.</p>
    <div class="card-grid">
      <?php
      $features = [
        ['🆘','SOS Panic Button','One tap sends emergency alerts with your GPS location to all emergency contacts instantly.'],
        ['📍','Live Location','Share your real-time GPS location. Contacts get a live tracking link that auto-refreshes.'],
        ['👥','Emergency Contacts','Add 3 trusted people. They receive instant alerts when you trigger the panic button.'],
        ['⏱️','Safety Timer','Set a countdown. Miss the check-in? Your contacts are alerted automatically.'],
        ['🗺️','Unsafe Zone Map','Report and browse community-flagged unsafe areas to stay informed.'],
        ['📋','Incident Reports','Document incidents with photos and location for official records.'],
        ['👤','Profile Photo','Personalize your account with a profile photo.'],
        ['🌙','Dark & Light Mode','Switch between themes. Your preference is saved automatically.'],
      ];
      foreach ($features as $i => $f): ?>
      <div class="card feature-card-landing card-stagger card-hover card-glow" style="animation-delay:<?= $i*.08 ?>s">
        <span class="feature-icon-big"><?= $f[0] ?></span>
        <h3><?= $f[1] ?></h3>
        <p style="font-size:14px"><?= $f[2] ?></p>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Emergency Numbers Section -->
<section style="padding:60px 24px;background:var(--bg)">
  <div class="container" style="max-width:720px;text-align:center">
    <h2 class="anim-fade-up">Emergency Numbers</h2>
    <p class="text-muted anim-fade-up anim-delay-1" style="margin-bottom:24px">Save these in your phone right now</p>
    <div class="sos-strip anim-fade-up anim-delay-2">
      <a href="tel:100"  class="sos-pill sos-police">🚔 Police: 100</a>
      <a href="tel:112"  class="sos-pill sos-emergency">🆘 Emergency: 112</a>
      <a href="tel:1091" class="sos-pill sos-women">👩 Women Helpline: 1091</a>
      <a href="tel:102"  class="sos-pill sos-ambulance">🚑 Ambulance: 102</a>
      <a href="tel:1930" class="sos-pill sos-cyber">💻 Cyber Crime: 1930</a>
    </div>
    <a href="<?= APP_URL ?>/register.php" class="btn btn-primary mt-8 anim-fade-up anim-delay-3" style="margin-top:32px">
      Join ShieldHer Today →
    </a>
  </div>
</section>

<?php else: ?>
<!-- ═══ DASHBOARD ══════════════════════════════════════════ -->
<div class="page-wrap">
  <div class="container">

    <!-- Welcome Bar -->
    <div class="flex-between mb-8 anim-fade-up" style="margin-bottom:28px;flex-wrap:wrap;gap:16px">
      <div class="flex-center">
        <?php if ($user['profile_photo']): ?>
          <img src="<?= APP_URL . '/' . sanitize($user['profile_photo']) ?>" style="width:52px;height:52px;border-radius:50%;object-fit:cover;border:2px solid var(--red)">
        <?php else: ?>
          <div style="width:52px;height:52px;border-radius:50%;background:linear-gradient(135deg,var(--red),var(--red-dark));display:flex;align-items:center;justify-content:center;font-size:22px;font-weight:800;color:#fff;font-family:var(--font-head)"><?= strtoupper(substr($user['name'],0,1)) ?></div>
        <?php endif; ?>
        <div>
          <h2 style="font-size:22px;margin:0">Hello, <?= sanitize(explode(' ',$user['name'])[0]) ?> 👋</h2>
          <p style="margin:0;font-size:13px">Stay protected &bull; <?= date('l, d M Y') ?></p>
        </div>
      </div>
      <?php if ($timerActive): ?>
        <a href="<?= APP_URL ?>/pages/timer.php" class="badge badge-warning" style="padding:8px 16px;font-size:13px">⏱ Timer Active</a>
      <?php endif; ?>
    </div>

    <!-- Stats -->
    <div class="metric-grid anim-fade-up anim-delay-1" style="margin-bottom:28px">
      <div class="metric"><div class="metric-value"><?= $contactsCount ?></div><div class="metric-label">Contacts</div></div>
      <div class="metric"><div class="metric-value"><?= $alertsCount ?></div><div class="metric-label">Alerts Sent</div></div>
      <div class="metric"><div class="metric-value" style="color:var(--success)">🟢</div><div class="metric-label">Status: Safe</div></div>
    </div>

    <!-- PANIC BUTTON -->
    <div class="card anim-fade-up anim-delay-2 text-center" style="margin-bottom:28px;padding:48px 24px;position:relative;overflow:hidden">
      <div style="position:absolute;top:-60px;right:-60px;width:200px;height:200px;background:radial-gradient(circle,rgba(230,57,70,0.08),transparent);border-radius:50%;pointer-events:none"></div>
      <h2 style="margin-bottom:6px">Emergency SOS</h2>
      <p style="margin-bottom:0">Press to instantly alert all your emergency contacts with your location</p>
      <div class="panic-wrap" style="padding:32px 0">
        <div class="panic-rings">
          <div class="panic-ring"></div>
          <div class="panic-ring"></div>
          <div class="panic-ring"></div>
        </div>
        <button class="panic-btn" id="panicBtn">
          <span class="panic-icon">🆘</span>
          <span class="panic-label">SOS</span>
        </button>
      </div>
      <!-- Emergency Call Buttons -->
      <div class="sos-strip" style="justify-content:center">
        <a href="tel:100"  class="sos-pill sos-police">🚔 100</a>
        <a href="tel:112"  class="sos-pill sos-emergency">🆘 112</a>
        <a href="tel:1091" class="sos-pill sos-women">👩 1091</a>
        <a href="tel:102"  class="sos-pill sos-ambulance">🚑 102</a>
      </div>
      <p style="font-size:11px;margin-top:12px">Tap number to call directly</p>
    </div>

    <!-- Quick Actions Grid -->
    <h3 class="anim-fade-up anim-delay-3" style="margin-bottom:16px">Quick Actions</h3>
    <div class="card-grid" style="grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:14px;margin-bottom:32px">
      <?php
      $actions = [
        [APP_URL.'/pages/contacts.php','👥','Contacts','Manage emergency contacts'],
        [APP_URL.'/pages/track.php','📍','Track Me','Share live location'],
        [APP_URL.'/pages/timer.php','⏱️','Safety Timer','Set check-in countdown'],
        [APP_URL.'/pages/police-stations.php','🚔','Police Stations','Find nearby stations'],
        [APP_URL.'/pages/trip-mode.php','🗺️','Trip Mode','Safe travel with alerts'],
        [APP_URL.'/pages/self-defense.php','🥊','Safety Tips','Self defense guide'],
        [APP_URL.'/pages/chat.php','💬','Chat','Message your contacts'],
        [APP_URL.'/pages/unsafe-areas.php','⚠️','Unsafe Areas','View & report zones'],
        [APP_URL.'/pages/report.php','📋','Report','File an incident'],
        [APP_URL.'/pages/profile.php','👤','Profile','Account settings'],
      ];
      foreach ($actions as $i => $a): ?>
      <a href="<?= $a[0] ?>" class="quick-action card-stagger" style="animation-delay:<?= .3+$i*.06 ?>s">
        <div class="quick-action-icon"><?= $a[1] ?></div>
        <div style="font-weight:700;font-size:14px"><?= $a[2] ?></div>
        <div class="quick-action-label"><?= $a[3] ?></div>
      </a>
      <?php endforeach; ?>
    </div>

    <?php if ($contactsCount === 0): ?>
    <div class="alert alert-warning anim-fade-up">
      ⚠️ <strong>Add emergency contacts!</strong> The panic button won't notify anyone until you add contacts.
      <a href="<?= APP_URL ?>/pages/contacts.php" style="color:inherit;text-decoration:underline;margin-left:8px">Add Now →</a>
    </div>
    <?php endif; ?>

  </div>
</div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>

<script>
// Floating particles on landing
const particlesEl = document.getElementById('particles');
if (particlesEl) {
  for (let i = 0; i < 18; i++) {
    const p = document.createElement('div');
    p.className = 'particle';
    p.style.left = Math.random() * 100 + '%';
    p.style.animationDuration = (8 + Math.random() * 14) + 's';
    p.style.animationDelay = (Math.random() * 8) + 's';
    p.style.width = p.style.height = (1 + Math.random() * 2) + 'px';
    p.style.opacity = (0.2 + Math.random() * 0.4).toString();
    particlesEl.appendChild(p);
  }
}

// Scroll reveal
const observer = new IntersectionObserver(entries => {
  entries.forEach(e => {
    if (e.isIntersecting) {
      e.target.style.opacity = '1';
      e.target.style.transform = 'translateY(0)';
    }
  });
}, { threshold: 0.1 });
document.querySelectorAll('.anim-fade-up').forEach(el => {
  el.style.opacity = '0';
  el.style.transform = 'translateY(20px)';
  el.style.transition = 'opacity .6s ease, transform .6s ease';
  observer.observe(el);
});
</script>
