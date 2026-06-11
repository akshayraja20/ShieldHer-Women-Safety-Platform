<?php
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

// Handle area approval/rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'area_status') {
    $id     = (int)($_POST['area_id'] ?? 0);
    $status = in_array($_POST['status'] ?? '', ['approved','rejected']) ? $_POST['status'] : 'pending';
    if ($id) {
        $stmt = $conn->prepare("UPDATE unsafe_areas SET status=? WHERE id=?");
        if ($stmt) {
            $stmt->bind_param("si", $status, $id);
            $stmt->execute();
        }
    }
    redirect(APP_URL . '/admin/dashboard.php', "Area report {$status}.", 'success');
}

// Handle incident report review
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'report_status') {
    $id     = (int)($_POST['report_id'] ?? 0);
    $status = in_array($_POST['status'] ?? '', ['reviewed','closed']) ? $_POST['status'] : 'reviewed';
    if ($id) {
        $stmt = $conn->prepare("UPDATE incident_reports SET status=? WHERE id=?");
        if ($stmt) {
            $stmt->bind_param("si", $status, $id);
            $stmt->execute();
        }
    }
    redirect(APP_URL . '/admin/dashboard.php', "Report marked as {$status}.", 'success');
}

$totalUsers  = $conn->query("SELECT COUNT(*) as c FROM users WHERE is_admin=0")->fetch_assoc()['c'];
$totalAlerts = $conn->query("SELECT COUNT(*) as c FROM panic_alerts")->fetch_assoc()['c'];
$pendingAreas = $conn->query("SELECT COUNT(*) as c FROM unsafe_areas WHERE status='pending'")->fetch_assoc()['c'];
$pendingRpts  = $conn->query("SELECT COUNT(*) as c FROM incident_reports WHERE status='pending'")->fetch_assoc()['c'];

$alerts         = $conn->query("SELECT pa.*, u.name, u.email FROM panic_alerts pa JOIN users u ON u.id=pa.user_id ORDER BY pa.created_at DESC LIMIT 15")->fetch_all(MYSQLI_ASSOC);
$areasPending   = $conn->query("SELECT ua.*, u.name as reporter FROM unsafe_areas ua JOIN users u ON u.id=ua.user_id WHERE ua.status='pending' ORDER BY ua.created_at DESC")->fetch_all(MYSQLI_ASSOC);
$reportsPending = $conn->query("SELECT ir.*, u.name as reporter FROM incident_reports ir JOIN users u ON u.id=ir.user_id WHERE ir.status='pending' ORDER BY ir.created_at DESC")->fetch_all(MYSQLI_ASSOC);
$recentUsers    = $conn->query("SELECT * FROM users WHERE is_admin=0 ORDER BY created_at DESC LIMIT 12")->fetch_all(MYSQLI_ASSOC);
?>
<?php include '../includes/header.php'; ?>
<script>window.APP_URL = '<?= APP_URL ?>';</script>

<div class="page-wrap">
  <div class="container">
    <div class="page-header anim-fade-up">
      <h1>⚙️ Admin Dashboard</h1>
      <p>ShieldHer management and moderation panel</p>
    </div>

    <!-- Stats -->
    <div class="metric-grid anim-fade-up anim-delay-1" style="margin-bottom:32px">
      <div class="metric"><div class="metric-value"><?= $totalUsers ?></div><div class="metric-label">Total Users</div></div>
      <div class="metric"><div class="metric-value"><?= $totalAlerts ?></div><div class="metric-label">Panic Alerts</div></div>
      <div class="metric"><div class="metric-value" style="color:var(--warning)"><?= $pendingAreas ?></div><div class="metric-label">Pending Areas</div></div>
      <div class="metric"><div class="metric-value" style="color:var(--warning)"><?= $pendingRpts ?></div><div class="metric-label">Pending Reports</div></div>
    </div>

    <div class="grid-2" style="gap:24px;margin-bottom:32px">

      <!-- Pending Area Reports -->
      <div class="anim-fade-up anim-delay-2">
        <h3 style="margin-bottom:16px">⚠️ Pending Area Reports</h3>
        <?php if (empty($areasPending)): ?>
          <p class="text-muted">No pending reports. ✅</p>
        <?php endif; ?>
        <?php foreach ($areasPending as $a): ?>
        <div class="card" style="margin-bottom:12px">
          <div class="flex-between" style="margin-bottom:8px">
            <span class="badge badge-<?= $a['severity']==='high'?'danger':($a['severity']==='medium'?'warning':'info') ?>"><?= ucfirst($a['severity']) ?></span>
            <span style="font-size:12px;color:var(--text3)"><?= sanitize($a['reporter']) ?></span>
          </div>
          <p style="font-size:13px;margin-bottom:10px"><?= sanitize($a['description']) ?></p>
          <p style="font-size:12px;color:var(--text3);margin-bottom:10px">📍 <?= $a['latitude'] ?>, <?= $a['longitude'] ?></p>
          <div style="display:flex;gap:8px">
            <form method="POST" style="display:inline">
              <input type="hidden" name="action" value="area_status">
              <input type="hidden" name="area_id" value="<?= (int)$a['id'] ?>">
              <input type="hidden" name="status" value="approved">
              <button type="submit" class="btn btn-success btn-sm">✅ Approve</button>
            </form>
            <form method="POST" style="display:inline">
              <input type="hidden" name="action" value="area_status">
              <input type="hidden" name="area_id" value="<?= (int)$a['id'] ?>">
              <input type="hidden" name="status" value="rejected">
              <button type="submit" class="btn btn-danger btn-sm">✕ Reject</button>
            </form>
          </div>
        </div>
        <?php endforeach; ?>
      </div>

      <!-- Pending Incident Reports -->
      <div class="anim-fade-up anim-delay-3">
        <h3 style="margin-bottom:16px">📋 Pending Incident Reports</h3>
        <?php if (empty($reportsPending)): ?>
          <p class="text-muted">No pending reports. ✅</p>
        <?php endif; ?>
        <?php foreach ($reportsPending as $r): ?>
        <div class="card" style="margin-bottom:12px">
          <div class="flex-between" style="margin-bottom:8px">
            <strong style="font-size:14px"><?= sanitize($r['title']) ?></strong>
            <span style="font-size:12px;color:var(--text3)"><?= sanitize($r['reporter']) ?></span>
          </div>
          <p style="font-size:13px;margin-bottom:10px"><?= substr(sanitize($r['description']),0,120) ?>...</p>
          <?php if ($r['image_path']): ?>
            <a href="<?= APP_URL . '/' . sanitize($r['image_path']) ?>" target="_blank">
              <img src="<?= APP_URL . '/' . sanitize($r['image_path']) ?>"
                style="height:80px;object-fit:cover;border-radius:6px;margin-bottom:10px;border:1px solid var(--border)">
            </a>
          <?php endif; ?>
          <div style="display:flex;gap:8px">
            <form method="POST" style="display:inline">
              <input type="hidden" name="action" value="report_status">
              <input type="hidden" name="report_id" value="<?= (int)$r['id'] ?>">
              <input type="hidden" name="status" value="reviewed">
              <button type="submit" class="btn btn-success btn-sm">✅ Reviewed</button>
            </form>
            <form method="POST" style="display:inline">
              <input type="hidden" name="action" value="report_status">
              <input type="hidden" name="report_id" value="<?= (int)$r['id'] ?>">
              <input type="hidden" name="status" value="closed">
              <button type="submit" class="btn btn-ghost btn-sm">Close</button>
            </form>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Panic Alerts Table -->
    <div class="card anim-fade-up" style="margin-bottom:24px">
      <h3 style="margin-bottom:16px">🚨 Recent Panic Alerts</h3>
      <?php if (empty($alerts)): ?>
        <p class="text-muted">No panic alerts yet.</p>
      <?php else: ?>
      <div class="table-wrap">
        <table>
          <thead>
            <tr><th>User</th><th>Email</th><th>Location</th><th>Status</th><th>Time</th></tr>
          </thead>
          <tbody>
            <?php foreach ($alerts as $a): ?>
            <tr>
              <td><?= sanitize($a['name']) ?></td>
              <td><?= sanitize($a['email']) ?></td>
              <td style="font-size:12px">
                <?= ($a['latitude'] && $a['longitude'])
                  ? '<a href="https://maps.google.com/?q='.$a['latitude'].','.$a['longitude'].'" target="_blank" style="color:var(--red)">View Map</a>'
                  : '—' ?>
              </td>
              <td><span class="badge <?= $a['status']==='resolved'?'badge-success':'badge-danger' ?>"><?= ucfirst($a['status']) ?></span></td>
              <td style="font-size:12px"><?= date('d M H:i', strtotime($a['created_at'])) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>

    <!-- Users Table -->
    <div class="card anim-fade-up">
      <h3 style="margin-bottom:16px">👥 Recent Registrations</h3>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Verified</th><th>Joined</th></tr></thead>
          <tbody>
            <?php foreach ($recentUsers as $u): ?>
            <tr>
              <td>
                <div class="flex-center" style="gap:8px">
                  <?php if ($u['profile_photo']): ?>
                    <img src="<?= APP_URL . '/' . sanitize($u['profile_photo']) ?>" style="width:28px;height:28px;border-radius:50%;object-fit:cover">
                  <?php else: ?>
                    <div style="width:28px;height:28px;border-radius:50%;background:var(--red);display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;color:#fff">
                      <?= strtoupper(substr($u['name'],0,1)) ?>
                    </div>
                  <?php endif; ?>
                  <?= sanitize($u['name']) ?>
                </div>
              </td>
              <td style="font-size:13px"><?= sanitize($u['email']) ?></td>
              <td style="font-size:13px"><?= sanitize($u['phone'] ?? '—') ?></td>
              <td><span class="badge <?= $u['is_verified']?'badge-success':'badge-danger' ?>"><?= $u['is_verified']?'Yes':'No' ?></span></td>
              <td style="font-size:12px"><?= date('d M Y', strtotime($u['created_at'])) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

  </div>
</div>

<?php include '../includes/footer.php'; ?>
