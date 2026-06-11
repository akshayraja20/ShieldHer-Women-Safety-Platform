<?php
error_reporting(0);
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$uid = (int)$_SESSION['user_id'];

// Send trip expiry alerts
function sendTripAlerts($conn, $uid, $destName, $expiresAt) {
    $userData = currentUser($conn);
    $contacts = $conn->query("SELECT * FROM emergency_contacts WHERE user_id=$uid")->fetch_all(MYSQLI_ASSOC);
    $trackLink = APP_URL . '/pages/live-map.php?user_id=' . $uid;

    foreach ($contacts as $c) {
        // Email
        if (!empty($c['email'])) {
            $subject = "🚨 TRIP ALERT — {$userData['name']} has not arrived!";
            $html = '<!DOCTYPE html><html><body style="margin:0;font-family:Arial,sans-serif;background:#0f0e1a">
<div style="max-width:520px;margin:40px auto;background:#1c1c26;border-radius:16px;overflow:hidden">
  <div style="background:linear-gradient(135deg,#e63946,#8b0000);padding:32px;text-align:center">
    <div style="font-size:56px">🚗</div>
    <h1 style="color:#fff;margin:10px 0 0;font-size:22px">TRIP ALERT</h1>
  </div>
  <div style="padding:40px">
    <p style="font-size:18px;color:#f0eff8"><strong>' . htmlspecialchars($userData['name']) . '</strong> started a trip to <strong>' . htmlspecialchars($destName) . '</strong> but has NOT arrived on time!</p>
    <p style="color:#a8a7bc">Their trip timer has expired. Please contact them immediately.</p>
    <div style="background:#0a0a0f;border-left:4px solid #e63946;padding:16px;border-radius:10px;margin:24px 0">
      <p style="margin:0 0 8px;color:#e63946;font-weight:bold">📍 Track Live Location</p>
      <a href="' . $trackLink . '" style="color:#e63946">' . $trackLink . '</a>
    </div>
    <div style="text-align:center">
      <a href="tel:112" style="background:#e63946;color:#fff;padding:14px 32px;border-radius:10px;text-decoration:none;font-weight:bold;display:inline-block">🆘 Call 112</a>
    </div>
  </div>
</div></body></html>';
            $headers = "MIME-Version: 1.0\r\nContent-Type: text/html;\r\nFrom: ShieldHer <noreply@shieldher.com>\r\n";
            @mail($c['email'], $subject, $html, $headers);
        }

        // Twilio Call
        if (!empty($c['phone']) && defined('TWILIO_SID') && TWILIO_SID !== 'ACxxxxxxxxx') {
            $phone = preg_replace('/[^0-9+]/', '', $c['phone']);
            if (substr($phone, 0, 1) !== '+') $phone = '+91' . ltrim($phone, '0');

            $twiml = '<Response><Say language="en-IN" voice="alice">Trip Alert! ' . htmlspecialchars($userData['name']) . ' was travelling to ' . htmlspecialchars($destName) . ' but has not arrived. Their trip timer has expired. Please contact them immediately. Track their location at ShieldHer app.</Say></Response>';

            $data = http_build_query(['To' => $phone, 'From' => TWILIO_FROM, 'Twiml' => $twiml]);
            $url  = "https://api.twilio.com/2010-04-01/Accounts/" . TWILIO_SID . "/Calls.json";
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_USERPWD, TWILIO_SID . ":" . TWILIO_TOKEN);
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_exec($ch);
            curl_close($ch);
        }
    }
}

// Check if active trip has expired
$trip = $_SESSION['trip'] ?? null;
if ($trip && isset($trip['expires']) && time() > $trip['expires']) {
    // Trip expired - send alerts
    sendTripAlerts($conn, $uid, $trip['dest_name'], $trip['expires']);
    // Mark timer as expired
    $conn->query("UPDATE safety_timers SET status='expired' WHERE user_id=$uid AND status='active'");
    unset($_SESSION['trip']);
    $trip = null;
    redirect(APP_URL . '/pages/trip-mode.php', '⚠️ Trip timer expired! Contacts have been alerted via Email + Call.', 'error');
}

// Start trip
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'start_trip') {
    $dest_name = sanitize($_POST['dest_name'] ?? '');
    $dest_lat  = (float)($_POST['dest_lat'] ?? 0);
    $dest_lng  = (float)($_POST['dest_lng'] ?? 0);
    $est_mins  = max(1, min(300, (int)($_POST['est_minutes'] ?? 30)));
    $start_lat = (float)($_POST['start_lat'] ?? 0);
    $start_lng = (float)($_POST['start_lng'] ?? 0);

    if (!$dest_name) {
        redirect(APP_URL . '/pages/trip-mode.php', 'Please enter destination name.', 'error');
    }

    // Cancel old timers
    $conn->query("UPDATE safety_timers SET status='expired' WHERE user_id=$uid AND status='active'");

    // Start safety timer
    $expires    = date('Y-m-d H:i:s', strtotime("+{$est_mins} minutes"));
    $expireUnix = strtotime("+{$est_mins} minutes");
    $stmt = $conn->prepare("INSERT INTO safety_timers (user_id, duration_minutes, expires_at) VALUES (?,?,?)");
    if ($stmt) { $stmt->bind_param("iis", $uid, $est_mins, $expires); $stmt->execute(); }

    // Store trip in session
    $_SESSION['trip'] = [
        'dest_name' => $dest_name,
        'dest_lat'  => $dest_lat,
        'dest_lng'  => $dest_lng,
        'start_lat' => $start_lat,
        'start_lng' => $start_lng,
        'est_mins'  => $est_mins,
        'started'   => time(),
        'expires'   => $expireUnix,
    ];

    // Notify contacts trip started
    $user     = currentUser($conn);
    $contacts = $conn->query("SELECT * FROM emergency_contacts WHERE user_id=$uid")->fetch_all(MYSQLI_ASSOC);
    $trackLink = APP_URL . '/pages/live-map.php?user_id=' . $uid;

    foreach ($contacts as $c) {
        if (!empty($c['email'])) {
            $subject = "🗺️ {$user['name']} started a trip to {$dest_name} | ShieldHer";
            $html = '<div style="font-family:Arial;max-width:500px;margin:auto;background:#1c1c26;padding:32px;border-radius:12px;color:#f0eff8">
                <h2 style="color:#e63946">🗺️ Trip Started</h2>
                <p><strong>' . htmlspecialchars($user['name']) . '</strong> is travelling to <strong>' . htmlspecialchars($dest_name) . '</strong>.</p>
                <p>Expected arrival in: <strong>' . $est_mins . ' minutes</strong></p>
                <p>If they do not arrive on time, you will receive an automatic <strong>Email + Phone Call</strong> alert.</p>
                <p><a href="' . $trackLink . '" style="color:#e63946">📍 Track Live Location</a></p>
            </div>';
            $headers = "MIME-Version: 1.0\r\nContent-Type: text/html;\r\nFrom: ShieldHer <noreply@shieldher.com>\r\n";
            @mail($c['email'], $subject, $html, $headers);
        }
    }

    redirect(APP_URL . '/pages/trip-mode.php', "🗺️ Trip started! Contacts notified. Timer: {$est_mins} min.", 'success');
}

// End trip safely
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'end_trip') {
    $conn->query("UPDATE safety_timers SET status='completed' WHERE user_id=$uid AND status='active'");
    unset($_SESSION['trip']);

    // Notify contacts arrived safely
    $user     = currentUser($conn);
    $contacts = $conn->query("SELECT * FROM emergency_contacts WHERE user_id=$uid")->fetch_all(MYSQLI_ASSOC);
    foreach ($contacts as $c) {
        if (!empty($c['email'])) {
            $subject = "✅ {$user['name']} has arrived safely | ShieldHer";
            $html = '<div style="font-family:Arial;max-width:500px;margin:auto;background:#1c1c26;padding:32px;border-radius:12px;color:#f0eff8">
                <h2 style="color:#00d97e">✅ Arrived Safely!</h2>
                <p><strong>' . htmlspecialchars($user['name']) . '</strong> has confirmed they have arrived safely.</p>
                <p style="color:#888;font-size:12px">ShieldHer Safety App</p>
            </div>';
            $headers = "MIME-Version: 1.0\r\nContent-Type: text/html;\r\nFrom: ShieldHer <noreply@shieldher.com>\r\n";
            @mail($c['email'], $subject, $html, $headers);
        }
    }

    redirect(APP_URL . '/pages/trip-mode.php', '✅ Trip ended. Contacts notified you arrived safely!', 'success');
}

$timer = $conn->query("SELECT * FROM safety_timers WHERE user_id=$uid AND status='active' ORDER BY id DESC LIMIT 1")->fetch_assoc();
?>
<?php include '../includes/header.php'; ?>
<script>window.APP_URL = '<?= APP_URL ?>';</script>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>

<style>
#tripMap { height: 380px; border-radius: var(--radius-lg); border: 1px solid var(--border); }
.dest-search { position:relative; }
.dest-results { position:absolute; top:100%; left:0; right:0; background:var(--surface); border:1px solid var(--border2); border-radius:var(--radius); z-index:1000; max-height:200px; overflow-y:auto; box-shadow:var(--shadow-lg); }
.dest-result-item { padding:10px 14px; cursor:pointer; font-size:14px; border-bottom:1px solid var(--border); transition:background .15s; }
.dest-result-item:hover { background:var(--surface2); color:var(--red); }
</style>

<div class="page-wrap">
  <div class="container" style="max-width:960px">

    <div class="page-header anim-fade-up">
      <h1>🗺️ Trip Mode</h1>
      <p>Share your route. If you don't arrive on time → contacts get <strong>Email + Phone Call</strong> automatically.</p>
    </div>

    <?php if ($trip && $timer): ?>
    <!-- Active Trip -->
    <div class="card anim-scale-in" style="border:2px solid var(--red);margin-bottom:20px;padding:32px;text-align:center">
      <div style="font-size:48px;margin-bottom:8px">🚗</div>
      <h2 style="color:var(--red)">Trip Active</h2>
      <p style="font-size:18px">Going to: <strong><?= sanitize($trip['dest_name']) ?></strong></p>

      <div class="timer-display" id="timerDisplay" data-expires="<?= $trip['expires'] ?>" style="margin:20px 0">--:--</div>

      <div style="background:rgba(230,57,70,0.08);border:1px solid rgba(230,57,70,0.2);border-radius:var(--radius);padding:12px;margin:16px 0;font-size:13px">
        ⚠️ If you don't arrive on time, contacts will get <strong>Email + Call</strong> alert automatically.
      </div>

      <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap">
        <form method="POST">
          <input type="hidden" name="action" value="end_trip">
          <button type="submit" class="btn btn-success" style="padding:14px 32px;font-size:16px">
            ✅ I Arrived Safely!
          </button>
        </form>
        <a href="<?= APP_URL ?>/pages/track.php" class="btn btn-ghost">📍 Share Location</a>
      </div>
    </div>

    <!-- Auto-check every 30 seconds -->
    <script>
    setInterval(() => {
      fetch(window.location.href, { method: 'GET' })
        .then(() => {
          const expires = <?= $trip['expires'] ?> * 1000;
          if (Date.now() > expires) {
            showToast('⚠️ Trip expired! Contacts being alerted...', 'error');
            setTimeout(() => location.reload(), 2000);
          }
        });
    }, 30000);
    </script>

    <?php else: ?>
    <!-- Start Trip Form -->
    <div class="grid-2" style="gap:24px;align-items:start">

      <div class="card anim-fade-up anim-delay-1">
        <h3 style="margin-bottom:6px">Start a New Trip</h3>
        <p style="font-size:13px;margin-bottom:20px">Contacts will get <strong>email when you start</strong> and <strong>Email + Call if you don't arrive</strong>.</p>
        <form method="POST" id="tripForm">
          <input type="hidden" name="action" value="start_trip">
          <input type="hidden" name="dest_lat" id="destLat">
          <input type="hidden" name="dest_lng" id="destLng">
          <input type="hidden" name="start_lat" id="startLat">
          <input type="hidden" name="start_lng" id="startLng">

          <div class="form-group">
            <label>📍 Your Current Location</label>
            <div style="display:flex;gap:8px">
              <input type="text" id="startDisplay" readonly placeholder="Click Detect" style="flex:1;background:var(--surface2);font-size:13px">
              <button type="button" class="btn btn-ghost btn-sm" onclick="detectStart()">📍 Detect</button>
            </div>
          </div>

          <div class="form-group dest-search">
            <label>🎯 Destination *</label>
            <input type="text" name="dest_name" id="destInput" placeholder="Search destination (e.g. Connaught Place, Delhi)" required autocomplete="off">
            <div class="dest-results" id="destResults" style="display:none"></div>
          </div>

          <div class="form-group">
            <label>⏱ Estimated Travel Time (minutes)</label>
            <input type="number" name="est_minutes" id="estMins" min="1" max="300" value="30" required>
          </div>

          <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:8px;margin-bottom:20px">
            <?php foreach([10,20,30,60] as $m): ?>
              <button type="button" class="btn btn-ghost btn-sm" onclick="document.getElementById('estMins').value=<?=$m?>"><?=$m?>m</button>
            <?php endforeach; ?>
          </div>

          <div class="alert alert-info" style="font-size:13px;margin-bottom:16px">
            📧 Contacts will get <strong>email when trip starts</strong>.<br>
            📞 If you don't arrive → <strong>Email + Phone Call automatically!</strong>
          </div>

          <button type="submit" class="btn btn-primary btn-full" style="padding:14px">🚀 Start Trip</button>
        </form>
      </div>

      <div class="anim-fade-up anim-delay-2">
        <div class="card">
          <h3 style="margin-bottom:14px">Route Preview</h3>
          <div id="tripMap"></div>
        </div>

        <div class="card" style="margin-top:14px">
          <h3 style="margin-bottom:10px;font-size:15px">🔗 Live Tracking Link</h3>
          <div style="display:flex;gap:8px">
            <input type="text" value="<?= APP_URL ?>/pages/live-map.php?user_id=<?= $uid ?>" readonly
              style="flex:1;font-size:11px;padding:8px 12px;border:1px solid var(--border2);border-radius:var(--radius);background:var(--surface2);color:var(--text2)">
            <button class="btn btn-ghost btn-sm"
              onclick="copyToClipboard('<?= APP_URL ?>/pages/live-map.php?user_id=<?= $uid ?>', this)">📋</button>
          </div>
        </div>
      </div>
    </div>
    <?php endif; ?>
  </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
const map = L.map('tripMap').setView([20.5937, 78.9629], 5);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '© OpenStreetMap', maxZoom: 18 }).addTo(map);
let startMarker, destMarker, routeLine;

function detectStart() {
  if (!navigator.geolocation) return showToast('Location not supported', 'error');
  showToast('Detecting...', 'info');
  navigator.geolocation.getCurrentPosition(pos => {
    const lat = pos.coords.latitude, lng = pos.coords.longitude;
    document.getElementById('startLat').value = lat;
    document.getElementById('startLng').value = lng;
    document.getElementById('startDisplay').value = lat.toFixed(5) + ', ' + lng.toFixed(5);
    if (startMarker) map.removeLayer(startMarker);
    startMarker = L.marker([lat, lng], { icon: L.divIcon({ html: '<div style="background:#4361ee;width:14px;height:14px;border-radius:50%;border:3px solid #fff"></div>', iconSize:[14,14], iconAnchor:[7,7], className:'' }) }).addTo(map);
    map.setView([lat, lng], 13);
    drawRoute();
    showToast('📍 Location detected!', 'success');
  }, () => showToast('Could not get location', 'error'), { enableHighAccuracy: true });
}

let searchTimeout;
document.getElementById('destInput').addEventListener('input', function() {
  const q = this.value.trim();
  clearTimeout(searchTimeout);
  if (q.length < 3) { document.getElementById('destResults').style.display='none'; return; }
  searchTimeout = setTimeout(() => {
    fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(q)}&limit=5&countrycodes=in`)
      .then(r => r.json())
      .then(results => {
        const res = document.getElementById('destResults');
        if (!results.length) { res.style.display='none'; return; }
        res.innerHTML = results.map(r => `<div class="dest-result-item" onclick="selectDest(${r.lat},${r.lon},'${r.display_name.replace(/'/g,"\\'")}')">📍 ${r.display_name}</div>`).join('');
        res.style.display = 'block';
      });
  }, 400);
});

function selectDest(lat, lng, name) {
  document.getElementById('destLat').value = lat;
  document.getElementById('destLng').value = lng;
  document.getElementById('destInput').value = name.split(',').slice(0,3).join(',').trim();
  document.getElementById('destResults').style.display = 'none';
  if (destMarker) map.removeLayer(destMarker);
  destMarker = L.marker([lat, lng], { icon: L.divIcon({ html: '<div style="background:#e63946;width:32px;height:32px;border-radius:50%;border:3px solid #fff;display:flex;align-items:center;justify-content:center;font-size:16px">🎯</div>', iconSize:[32,32], iconAnchor:[16,16], className:'' }) }).addTo(map);
  map.setView([lat, lng], 13);
  drawRoute();
}

function drawRoute() {
  const sLat = parseFloat(document.getElementById('startLat').value);
  const sLng = parseFloat(document.getElementById('startLng').value);
  const dLat = parseFloat(document.getElementById('destLat').value);
  const dLng = parseFloat(document.getElementById('destLng').value);
  if (!sLat || !sLng || !dLat || !dLng) return;
  if (routeLine) map.removeLayer(routeLine);
  routeLine = L.polyline([[sLat,sLng],[dLat,dLng]], { color:'#e63946', weight:3, opacity:0.8, dashArray:'8,6' }).addTo(map);
  map.fitBounds([[sLat,sLng],[dLat,dLng]], { padding:[40,40] });
  const dist = getDistKm(sLat, sLng, dLat, dLng);
  const mins = Math.max(5, Math.round((dist/30)*60));
  document.getElementById('estMins').value = mins;
  showToast(`📏 ~${dist.toFixed(1)}km — est. ${mins} min`, 'info');
}

function getDistKm(lat1,lon1,lat2,lon2) {
  const R=6371, dLat=(lat2-lat1)*Math.PI/180, dLon=(lon2-lon1)*Math.PI/180;
  const a=Math.sin(dLat/2)**2+Math.cos(lat1*Math.PI/180)*Math.cos(lat2*Math.PI/180)*Math.sin(dLon/2)**2;
  return R*2*Math.atan2(Math.sqrt(a),Math.sqrt(1-a));
}

document.addEventListener('click', e => {
  if (!e.target.closest('.dest-search')) document.getElementById('destResults').style.display='none';
});
</script>

<?php include '../includes/footer.php'; ?>