<?php
error_reporting(0);
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$uid = (int)$_SESSION['user_id'];

// ── Check expired timers & send alerts ─────────────────
function sendTimerAlerts($conn, $uid, $timer) {
    $userData = currentUser($conn);
    $contacts = $conn->query("SELECT * FROM emergency_contacts WHERE user_id=$uid")->fetch_all(MYSQLI_ASSOC);

    foreach ($contacts as $c) {
        // Email
        if (!empty($c['email'])) {
            $subject = "⚠️ Safety Timer Expired — {$userData['name']} may need help!";
            $html = '<!DOCTYPE html><html><body style="margin:0;font-family:Arial,sans-serif;background:#0f0e1a">
<div style="max-width:520px;margin:40px auto;background:#1c1c26;border-radius:16px;overflow:hidden">
  <div style="background:linear-gradient(135deg,#ff9800,#e65100);padding:32px;text-align:center">
    <div style="font-size:56px">⏰</div>
    <h1 style="color:#fff;margin:10px 0 0;font-size:22px">SAFETY TIMER EXPIRED</h1>
  </div>
  <div style="padding:40px">
    <p style="font-size:18px;color:#f0eff8"><strong>' . htmlspecialchars($userData['name']) . '</strong> ka safety timer expire ho gaya!</p>
    <p style="color:#a8a7bc">Unhone check-in nahi kiya. Please inhe turant contact karein.</p>
    <div style="background:#0a0a0f;border-left:4px solid #ff9800;padding:16px;border-radius:10px;margin:24px 0">
      <p style="margin:0;color:#ff9800">⏰ Timer expired at: ' . $timer['expires_at'] . '</p>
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

            $twiml = '<Response><Say language="en-IN" voice="alice">Emergency Alert! ' . htmlspecialchars($userData['name']) . ' safety timer has expired. They did not check in and may be in danger. Please contact them immediately. This is ShieldHer Safety App.</Say></Response>';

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

// Check for expired active timers
$expired = $conn->query("SELECT * FROM safety_timers WHERE user_id=$uid AND status='active' AND expires_at < NOW()")->fetch_assoc();
if ($expired) {
    $conn->query("UPDATE safety_timers SET status='expired' WHERE id={$expired['id']}");
    sendTimerAlerts($conn, $uid, $expired);
}

// Start timer
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'start') {
    $mins = max(1, min(180, (int)($_POST['duration'] ?? 30)));
    $expires = date('Y-m-d H:i:s', strtotime("+{$mins} minutes"));
    $conn->query("UPDATE safety_timers SET status='expired' WHERE user_id=$uid AND status='active'");
    $stmt = $conn->prepare("INSERT INTO safety_timers (user_id, duration_minutes, expires_at) VALUES (?,?,?)");
    if ($stmt) {
        $stmt->bind_param("iis", $uid, $mins, $expires);
        $stmt->execute();
        redirect(APP_URL . '/pages/timer.php', "⏱ Safety timer set for {$mins} minutes. Stay safe!", 'success');
    }
}

// Cancel timer
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel') {
    $conn->query("UPDATE safety_timers SET status='expired' WHERE user_id=$uid AND status='active'");
    redirect(APP_URL . '/pages/timer.php', 'Timer cancelled.', 'info');
}

// Get active timer
$timer = $conn->query("SELECT * FROM safety_timers WHERE user_id=$uid AND status='active' ORDER BY id DESC LIMIT 1")->fetch_assoc();
$expiresTimestamp = $timer ? strtotime($timer['expires_at']) : 0;
?>
<?php include '../includes/header.php'; ?>
<script>window.APP_URL = '<?= APP_URL ?>';</script>

<div class="page-wrap">
  <div class="container" style="max-width:600px">
    <div class="page-header text-center anim-fade-up">
      <h1>⏱️ Safety Timer</h1>
      <p>Set a countdown. If you don't check in, your emergency contacts are alerted automatically via <strong>Email + Phone Call</strong>.</p>
    </div>

    <?php if ($timer): ?>
    <!-- Active Timer -->
    <div class="card anim-scale-in text-center" style="padding:48px 32px;position:relative;overflow:hidden">
      <div style="position:absolute;inset:0;background:radial-gradient(circle at 50% 50%,rgba(230,57,70,0.06),transparent);pointer-events:none"></div>
      <p style="font-size:13px;text-transform:uppercase;letter-spacing:1px;color:var(--text3);margin-bottom:12px">
        Expires at <?= date('h:i A', strtotime($timer['expires_at'])) ?>
      </p>
      <div class="timer-display" id="timerDisplay" data-expires="<?= $expiresTimestamp ?>">--:--</div>
      <p style="margin-top:12px;font-size:14px">Duration: <strong><?= $timer['duration_minutes'] ?> minutes</strong></p>

      <!-- Alert info -->
      <div style="background:rgba(230,57,70,0.08);border:1px solid rgba(230,57,70,0.2);border-radius:var(--radius);padding:12px 16px;margin:20px 0;font-size:13px">
        ⚠️ If you don't click "I'm Safe", your contacts will receive an <strong>Email + Phone Call</strong> alert automatically.
      </div>

      <div style="display:flex;gap:12px;justify-content:center;margin-top:24px;flex-wrap:wrap">
        <button id="confirmSafe" class="btn btn-success" style="padding:14px 32px;font-size:16px">
          ✅ I'm Safe!
        </button>
        <form method="POST" style="display:inline">
          <input type="hidden" name="action" value="cancel">
          <button type="submit" class="btn btn-ghost" data-confirm="Cancel this safety timer?">✕ Cancel</button>
        </form>
      </div>
    </div>

    <!-- Auto check every 30 seconds -->
    <script>
    setInterval(() => {
      fetch('<?= APP_URL ?>/api/check-alerts.php')
        .then(r => r.json())
        .then(d => {
          if (d.notified > 0) {
            showToast('⚠️ Timer expired! Contacts have been alerted.', 'error');
            setTimeout(() => location.reload(), 3000);
          }
        }).catch(() => {});
    }, 30000); // Check every 30 seconds
    </script>

    <?php else: ?>
    <!-- Set New Timer -->
    <div class="card anim-fade-up anim-delay-1">
      <h3 style="margin-bottom:6px">⏱ Set Safety Timer</h3>
      <p style="margin-bottom:24px;font-size:14px">
        When timer expires → Contacts get <strong>Email + Phone Call</strong> automatically!
      </p>
      <form method="POST">
        <input type="hidden" name="action" value="start">
        <div class="form-group">
          <label>Duration (Minutes)</label>
          <input type="number" name="duration" id="durationInput" min="1" max="180" value="30" required>
          <div class="form-help">Between 1 – 180 minutes</div>
        </div>
        <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:8px;margin-bottom:24px">
          <?php foreach ([5,15,30,60] as $m): ?>
          <button type="button" class="btn btn-ghost btn-sm preset-btn" data-mins="<?= $m ?>"><?= $m ?>m</button>
          <?php endforeach; ?>
        </div>
        <button type="submit" class="btn btn-primary btn-full" style="padding:14px">Start Timer</button>
      </form>
    </div>

    <!-- How it works -->
    <div class="card mt-8 anim-fade-up anim-delay-2" style="margin-top:20px">
      <h3 style="margin-bottom:20px">How Safety Timer Works</h3>
      <div style="display:flex;flex-direction:column;gap:16px">
        <?php $steps = [
          ['1️⃣','Set Duration','Choose how long — from 5 to 180 minutes'],
          ['2️⃣','Do your activity','Walk, travel, meeting — whatever it is'],
          ['3️⃣','Confirm when safe','Press "I\'m Safe" before timer ends'],
          ['4️⃣','Auto Email + Call','Timer expires → contacts get Email AND Phone Call immediately'],
        ]; foreach($steps as $s): ?>
        <div class="flex-center">
          <span style="font-size:28px;flex-shrink:0"><?= $s[0] ?></span>
          <div>
            <div style="font-weight:600;font-size:14px"><?= $s[1] ?></div>
            <div style="font-size:13px;color:var(--text3)"><?= $s[2] ?></div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>
  </div>
</div>

<script>
document.querySelectorAll('.preset-btn').forEach(btn => {
  btn.addEventListener('click', function() {
    document.getElementById('durationInput').value = this.dataset.mins;
    document.querySelectorAll('.preset-btn').forEach(b => { b.classList.remove('btn-primary'); b.classList.add('btn-ghost'); });
    this.classList.add('btn-primary');
    this.classList.remove('btn-ghost');
  });
});
</script>

<?php include '../includes/footer.php'; ?>