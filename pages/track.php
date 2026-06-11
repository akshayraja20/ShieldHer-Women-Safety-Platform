<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$uid  = (int)$_SESSION['user_id'];
$loc  = $conn->query("SELECT * FROM user_locations WHERE user_id=$uid LIMIT 1")->fetch_assoc();
$trackLink = APP_URL . '/pages/live-map.php?user_id=' . $uid;
?>
<?php include '../includes/header.php'; ?>
<script>window.APP_URL = '<?= APP_URL ?>';</script>

<div class="page-wrap">
  <div class="container" style="max-width:800px">

    <div class="page-header anim-fade-up">
      <h1>📍 Live Location Sharing</h1>
      <p>Share your real-time GPS location with trusted contacts</p>
    </div>

    <!-- Status Card -->
    <div class="card anim-fade-up anim-delay-1" style="margin-bottom:20px">
      <div class="flex-between flex-wrap" style="gap:16px">
        <div>
          <h3 style="margin-bottom:6px">Location Status</h3>
          <p id="trackStatus" style="margin:0;font-size:15px">⏸ Not sharing</p>
          <p id="trackCoords" style="margin:4px 0 0;font-size:12px;color:var(--text3)">
            <?= $loc ? '📍 Last known: ' . $loc['latitude'] . ', ' . $loc['longitude'] . ' (' . $loc['updated_at'] . ')' : 'No location data yet' ?>
          </p>
        </div>
        <div style="display:flex;gap:10px">
          <button id="startTrack" class="btn btn-primary">▶ Start Sharing</button>
          <button id="stopTrack"  class="btn btn-ghost" disabled>⏹ Stop</button>
        </div>
      </div>
    </div>

    <!-- Shareable Link -->
    <div class="card anim-fade-up anim-delay-2" style="margin-bottom:20px">
      <h3 style="margin-bottom:10px">🔗 Your Shareable Tracking Link</h3>
      <p style="font-size:14px;margin-bottom:14px">Send this link to anyone — they can watch your live location in real time.</p>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <input type="text" id="trackLink" value="<?= htmlspecialchars($trackLink) ?>" readonly
          style="flex:1;min-width:200px;font-size:12px;padding:10px 14px;border:1.5px solid var(--border2);border-radius:var(--radius);background:var(--surface2);color:var(--text2)">
        <button class="btn btn-ghost btn-sm" onclick="copyToClipboard('<?= htmlspecialchars($trackLink) ?>', this)">📋 Copy</button>
        <a href="https://wa.me/?text=<?= urlencode('Track my live location: ' . $trackLink) ?>"
           target="_blank" class="btn btn-success btn-sm">WhatsApp</a>
      </div>
    </div>

    <!-- Map -->
    <div class="card anim-fade-up anim-delay-3">
      <h3 style="margin-bottom:16px">🗺️ Map Preview</h3>
      <div style="border-radius:var(--radius-lg);overflow:hidden;background:var(--surface2);min-height:320px;display:flex;align-items:center;justify-content:center">
        <?php if ($loc): ?>
          <iframe
            width="100%" height="360" style="border:0;display:block"
            loading="lazy"
            src="https://maps.google.com/maps?q=<?= $loc['latitude'] ?>,<?= $loc['longitude'] ?>&z=15&output=embed"
            allowfullscreen>
          </iframe>
        <?php else: ?>
          <div class="text-center" style="padding:40px">
            <div style="font-size:48px;margin-bottom:12px">🗺️</div>
            <p>Start sharing your location to see the map here.</p>
          </div>
        <?php endif; ?>
      </div>
    </div>

  </div>
</div>

<script>
// Reload map after location is shared
document.getElementById('startTrack')?.addEventListener('click', () => {
  setTimeout(() => location.reload(), 10000);
});
</script>

<?php include '../includes/footer.php'; ?>
