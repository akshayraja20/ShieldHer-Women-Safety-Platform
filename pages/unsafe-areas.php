<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$uid = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'report') {
    $lat  = (float)($_POST['lat'] ?? 0);
    $lng  = (float)($_POST['lng'] ?? 0);
    $desc = sanitize($_POST['description'] ?? '');
    $sev  = in_array($_POST['severity'] ?? '', ['low','medium','high']) ? $_POST['severity'] : 'medium';
    if (!$lat || !$lng || !$desc) {
        redirect(APP_URL . '/pages/unsafe-areas.php', 'Please fill all fields and allow location.', 'error');
    }
    $stmt = $conn->prepare("INSERT INTO unsafe_areas (user_id,latitude,longitude,description,severity) VALUES (?,?,?,?,?)");
    if ($stmt) {
        $stmt->bind_param("iddss", $uid, $lat, $lng, $desc, $sev);
        $stmt->execute();
        redirect(APP_URL . '/pages/unsafe-areas.php', '✅ Report submitted! It will be reviewed soon.', 'success');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'upvote') {
    $id = (int)($_POST['area_id'] ?? 0);
    $conn->query("UPDATE unsafe_areas SET upvotes=upvotes+1 WHERE id=$id AND status='approved'");
    redirect(APP_URL . '/pages/unsafe-areas.php');
}

$areas = $conn->query("SELECT ua.*, u.name as reporter FROM unsafe_areas ua JOIN users u ON u.id=ua.user_id WHERE ua.status='approved' ORDER BY ua.created_at DESC LIMIT 50")->fetch_all(MYSQLI_ASSOC);
?>
<?php include '../includes/header.php'; ?>
<script>window.APP_URL = '<?= APP_URL ?>';</script>

<div class="page-wrap">
  <div class="container">
    <div class="page-header anim-fade-up">
      <h1>🗺️ Unsafe Areas</h1>
      <p>Community-reported unsafe zones. Stay informed, stay safe.</p>
    </div>

    <div class="grid-2" style="gap:28px;align-items:start">

      <!-- Reports List -->
      <div>
        <h3 style="margin-bottom:16px">Reported Zones</h3>
        <?php if (empty($areas)): ?>
          <div class="alert alert-info">No approved reports yet. Be the first to report!</div>
        <?php endif; ?>
        <?php foreach ($areas as $i => $a): ?>
        <div class="card card-stagger" style="margin-bottom:14px;animation-delay:<?= $i*.08 ?>s">
          <div class="flex-between" style="margin-bottom:10px">
            <span class="badge <?= $a['severity']==='high'?'badge-danger':($a['severity']==='medium'?'badge-warning':'badge-info') ?>">
              <?= $a['severity']==='high'?'🔴':($a['severity']==='medium'?'🟠':'🟡') ?> <?= ucfirst($a['severity']) ?> Risk
            </span>
            <span style="font-size:12px;color:var(--text3)"><?= date('d M Y', strtotime($a['created_at'])) ?></span>
          </div>
          <p style="font-size:14px;margin-bottom:10px"><?= sanitize($a['description']) ?></p>
          <div class="flex-between">
            <span style="font-size:12px;color:var(--text3)">
              📍 <?= number_format((float)$a['latitude'],4) ?>, <?= number_format((float)$a['longitude'],4) ?>
              &nbsp;•&nbsp; by <?= sanitize($a['reporter']) ?>
            </span>
            <form method="POST" style="display:inline">
              <input type="hidden" name="action" value="upvote">
              <input type="hidden" name="area_id" value="<?= $a['id'] ?>">
              <button type="submit" class="btn btn-ghost btn-xs">⚠️ Confirm (<?= $a['upvotes'] ?>)</button>
            </form>
          </div>
        </div>
        <?php endforeach; ?>
      </div>

      <!-- Report Form -->
      <div>
        <div class="card anim-fade-up anim-delay-2" style="position:sticky;top:80px">
          <h3 style="margin-bottom:6px">📌 Report Unsafe Area</h3>
          <p style="font-size:14px;margin-bottom:20px">Help the community by reporting dangerous zones.</p>
          <form method="POST">
            <input type="hidden" name="action" value="report">
            <input type="hidden" name="lat" id="reportLat">
            <input type="hidden" name="lng" id="reportLng">
            <div class="form-group">
              <label>Your Location *</label>
              <div style="display:flex;gap:8px">
                <input type="text" id="coordsDisplay" readonly placeholder="Click detect to get location"
                  style="flex:1;font-size:13px;background:var(--surface2)">
                <button type="button" class="btn btn-ghost btn-sm"
                  onclick="detectLocation('reportLat','reportLng','coordsDisplay')">📍 Detect</button>
              </div>
            </div>
            <div class="form-group">
              <label>Description *</label>
              <textarea name="description" placeholder="Describe why this area is unsafe — poor lighting, frequent harassment, isolated path..." required></textarea>
            </div>
            <div class="form-group">
              <label>Risk Level</label>
              <select name="severity">
                <option value="low">🟡 Low Risk</option>
                <option value="medium" selected>🟠 Medium Risk</option>
                <option value="high">🔴 High Risk</option>
              </select>
            </div>
            <button type="submit" class="btn btn-danger btn-full">Submit Report</button>
            <p class="form-help text-center" style="margin-top:8px">Reports are reviewed by admin before going live</p>
          </form>
        </div>
      </div>

    </div>
  </div>
</div>

<?php include '../includes/footer.php'; ?>
