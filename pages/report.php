<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$uid = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitize($_POST['title'] ?? '');
    $desc  = sanitize($_POST['description'] ?? '');
    $lat   = (float)($_POST['lat'] ?? 0);
    $lng   = (float)($_POST['lng'] ?? 0);
    $imagePath = null;

    if (!$title || !$desc) {
        redirect(APP_URL . '/pages/report.php', 'Title and description are required.', 'error');
    }

    if (!empty($_FILES['incident_image']['name']) && $_FILES['incident_image']['error'] === UPLOAD_ERR_OK) {
        $file    = $_FILES['incident_image'];
        $allowed = ['image/jpeg','image/png','image/gif','image/webp'];
        if (!in_array($file['type'], $allowed)) {
            redirect(APP_URL . '/pages/report.php', 'Only JPG, PNG, GIF, WebP images allowed.', 'error');
        }
        if ($file['size'] > 5 * 1024 * 1024) {
            redirect(APP_URL . '/pages/report.php', 'Image must be under 5MB.', 'error');
        }
        $uploadDir = __DIR__ . '/../assets/uploads/incidents/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
        $fileName = 'inc_' . $uid . '_' . time() . '.' . $ext;
        $imagePath = 'assets/uploads/incidents/' . $fileName;
        if (!move_uploaded_file($file['tmp_name'], $uploadDir . $fileName)) {
            redirect(APP_URL . '/pages/report.php', 'Failed to upload image.', 'error');
        }
    }

    $stmt = $conn->prepare("INSERT INTO incident_reports (user_id,title,description,image_path,latitude,longitude) VALUES (?,?,?,?,?,?)");
    if ($stmt) {
        $stmt->bind_param("isssdd", $uid, $title, $desc, $imagePath, $lat, $lng);
        $stmt->execute();
        redirect(APP_URL . '/pages/my-reports.php', '✅ Incident report submitted successfully.', 'success');
    }
}
?>
<?php include '../includes/header.php'; ?>
<script>window.APP_URL = '<?= APP_URL ?>';</script>

<div class="page-wrap">
  <div class="container" style="max-width:680px">
    <div class="page-header anim-fade-up">
      <div class="flex-between">
        <div>
          <h1>📋 File Incident Report</h1>
          <p>Document an incident with photo and location evidence</p>
        </div>
        <a href="<?= APP_URL ?>/pages/my-reports.php" class="btn btn-ghost btn-sm">My Reports</a>
      </div>
    </div>

    <div class="card anim-fade-up anim-delay-1">
      <form method="POST" enctype="multipart/form-data">
        <div class="form-group">
          <label>Incident Title *</label>
          <input type="text" name="title" placeholder="e.g. Harassment near Station Road, Opp. Bus Stop" required>
        </div>

        <div class="form-group">
          <label>Description *</label>
          <textarea name="description" rows="5"
            placeholder="Describe what happened, when, where, and any relevant details. More detail helps." required></textarea>
        </div>

        <div class="form-group">
          <label>Photo Evidence (Optional)</label>
          <div class="upload-area">
            <input type="file" name="incident_image" id="incidentImage" accept="image/*">
            <div style="pointer-events:none">
              <div style="font-size:40px;margin-bottom:8px">📷</div>
              <p class="upload-label" style="font-weight:600;margin-bottom:4px">Click or drag photo here</p>
              <p style="font-size:12px;color:var(--text3)">JPG, PNG, GIF, WebP — max 5MB</p>
            </div>
          </div>
          <div id="imgPreviewWrap" style="display:none;margin-top:10px">
            <img id="imgPreview" style="max-height:180px;border-radius:var(--radius);border:1px solid var(--border)">
          </div>
        </div>

        <div class="form-group">
          <label>Location (Optional)</label>
          <div style="display:flex;gap:8px">
            <input type="text" id="locDisplay" readonly placeholder="Click detect to add location"
              style="flex:1;font-size:13px;background:var(--surface2)">
            <button type="button" class="btn btn-ghost btn-sm"
              onclick="detectLocation('repLat','repLng','locDisplay')">📍 Detect</button>
          </div>
          <input type="hidden" name="lat" id="repLat">
          <input type="hidden" name="lng" id="repLng">
        </div>

        <div class="alert alert-info" style="font-size:13px">
          🔒 Your report is <strong>private</strong> — only you and admins can see it.
          For immediate danger, press the <a href="<?= APP_URL ?>/index.php" style="color:var(--red)">SOS button</a> or call 112.
        </div>

        <button type="submit" class="btn btn-primary btn-full" style="margin-top:8px;padding:14px">
          Submit Report
        </button>
      </form>
    </div>
  </div>
</div>

<script>
// Image preview
document.getElementById('incidentImage').addEventListener('change', function() {
  if (!this.files[0]) return;
  const reader = new FileReader();
  reader.onload = e => {
    document.getElementById('imgPreview').src = e.target.result;
    document.getElementById('imgPreviewWrap').style.display = 'block';
    document.querySelector('.upload-label').textContent = '📎 ' + this.files[0].name;
  };
  reader.readAsDataURL(this.files[0]);
});
</script>

<?php include '../includes/footer.php'; ?>
