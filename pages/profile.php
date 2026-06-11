<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$uid = (int)$_SESSION['user_id'];
$user = currentUser($conn);

// Update profile info
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update') {
    $name  = sanitize($_POST['name'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
    if (!$name || !$email) { redirect(APP_URL . '/pages/profile.php', 'Name and email required.', 'error'); }

    $stmt = $conn->prepare("SELECT id FROM users WHERE email=? AND id!=?");
    if ($stmt) {
        $stmt->bind_param("si", $email, $uid);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            redirect(APP_URL . '/pages/profile.php', 'Email already in use.', 'error');
        }
    }

    // Handle profile photo upload
    $photoPath = $user['profile_photo'];
    if (!empty($_FILES['profile_photo']['name']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
        $file    = $_FILES['profile_photo'];
        $allowed = ['image/jpeg','image/png','image/gif','image/webp'];
        if (!in_array($file['type'], $allowed)) {
            redirect(APP_URL . '/pages/profile.php', 'Only JPG, PNG, GIF, WebP allowed.', 'error');
        }
        if ($file['size'] > 3 * 1024 * 1024) {
            redirect(APP_URL . '/pages/profile.php', 'Photo must be under 3MB.', 'error');
        }
        $uploadDir = __DIR__ . '/../assets/uploads/profiles/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

        // Delete old photo
        if ($photoPath && file_exists(__DIR__ . '/../' . $photoPath)) {
            @unlink(__DIR__ . '/../' . $photoPath);
        }

        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $fileName  = 'user_' . $uid . '_' . time() . '.' . $ext;
        $photoPath = 'assets/uploads/profiles/' . $fileName;

        if (!move_uploaded_file($file['tmp_name'], $uploadDir . $fileName)) {
            redirect(APP_URL . '/pages/profile.php', 'Failed to upload photo.', 'error');
        }
    }

    $stmt = $conn->prepare("UPDATE users SET name=?, email=?, phone=?, profile_photo=? WHERE id=?");
    if ($stmt) {
        $stmt->bind_param("ssssi", $name, $email, $phone, $photoPath, $uid);
        $stmt->execute();
        $_SESSION['user_name']  = $name;
        $_SESSION['user_photo'] = $photoPath;
        redirect(APP_URL . '/pages/profile.php', '✅ Profile updated successfully!', 'success');
    }
}

// Change password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'change_password') {
    $current = $_POST['current_password'] ?? '';
    $new     = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    if (!password_verify($current, $user['password'])) { redirect(APP_URL . '/pages/profile.php', 'Current password incorrect.', 'error'); }
    if (strlen($new) < 8)  { redirect(APP_URL . '/pages/profile.php', 'Password must be 8+ characters.', 'error'); }
    if ($new !== $confirm) { redirect(APP_URL . '/pages/profile.php', 'Passwords do not match.', 'error'); }
    $hashed = password_hash($new, PASSWORD_DEFAULT);
    $conn->prepare("UPDATE users SET password=? WHERE id=?")->bind_param("si", $hashed, $uid)->execute();
    redirect(APP_URL . '/pages/profile.php', '✅ Password changed!', 'success');
}

// Remove photo
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'remove_photo') {
    if ($user['profile_photo'] && file_exists(__DIR__ . '/../' . $user['profile_photo'])) {
        @unlink(__DIR__ . '/../' . $user['profile_photo']);
    }
    $conn->prepare("UPDATE users SET profile_photo=NULL WHERE id=?")->bind_param("i", $uid)->execute();
    $_SESSION['user_photo'] = null;
    redirect(APP_URL . '/pages/profile.php', 'Profile photo removed.', 'info');
}

// Stats
$alertsCount   = $conn->query("SELECT COUNT(*) as c FROM panic_alerts WHERE user_id=$uid")->fetch_assoc()['c'];
$contactsCount = $conn->query("SELECT COUNT(*) as c FROM emergency_contacts WHERE user_id=$uid")->fetch_assoc()['c'];
$reportsCount  = $conn->query("SELECT COUNT(*) as c FROM incident_reports WHERE user_id=$uid")->fetch_assoc()['c'];
?>
<?php include '../includes/header.php'; ?>
<script>window.APP_URL = '<?= APP_URL ?>';</script>

<div class="page-wrap">
  <div class="container" style="max-width:760px">
    <div class="page-header anim-fade-up">
      <h1>👤 My Profile</h1>
      <p>Manage your account settings and profile photo</p>
    </div>

    <!-- Stats -->
    <div class="metric-grid anim-fade-up anim-delay-1" style="margin-bottom:28px">
      <div class="metric"><div class="metric-value"><?= $alertsCount ?></div><div class="metric-label">Alerts Sent</div></div>
      <div class="metric"><div class="metric-value"><?= $contactsCount ?></div><div class="metric-label">Contacts</div></div>
      <div class="metric"><div class="metric-value"><?= $reportsCount ?></div><div class="metric-label">Reports</div></div>
      <div class="metric"><div class="metric-value" style="font-size:16px"><?= date('M Y', strtotime($user['created_at'])) ?></div><div class="metric-label">Joined</div></div>
    </div>

    <!-- Profile Photo + Info -->
    <div class="card anim-fade-up anim-delay-2" style="margin-bottom:20px">
      <h3 style="margin-bottom:24px">Profile Information</h3>
      <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="action" value="update">

        <!-- Photo Upload -->
        <div class="text-center" style="margin-bottom:28px">
          <div class="avatar-wrap">
            <?php if ($user['profile_photo']): ?>
              <img src="<?= APP_URL . '/' . sanitize($user['profile_photo']) ?>" class="avatar-img" id="photoPreview" alt="Profile photo">
            <?php else: ?>
              <div class="avatar-placeholder" id="avatarPlaceholder"><?= strtoupper(substr($user['name'],0,1)) ?></div>
              <img src="" class="avatar-img" id="photoPreview" style="display:none" alt="Preview">
            <?php endif; ?>
            <label class="avatar-edit-btn" for="profile_photo" title="Change photo">✏️</label>
          </div>
          <input type="file" name="profile_photo" id="profile_photo" accept="image/*" style="display:none">
          <p style="font-size:12px;color:var(--text3);margin-top:6px">JPG, PNG, GIF, WebP · Max 3MB</p>
          <?php if ($user['profile_photo']): ?>
            <form method="POST" style="display:inline;margin-top:6px">
              <input type="hidden" name="action" value="remove_photo">
              <button type="submit" class="btn btn-ghost btn-xs" style="margin-top:6px" data-confirm="Remove profile photo?">Remove photo</button>
            </form>
          <?php endif; ?>
        </div>

        <div class="grid-2">
          <div class="form-group">
            <label>Full Name *</label>
            <input type="text" name="name" value="<?= sanitize($user['name']) ?>" required>
          </div>
          <div class="form-group">
            <label>Email *</label>
            <input type="email" name="email" value="<?= sanitize($user['email']) ?>" required>
          </div>
          <div class="form-group">
            <label>Phone Number</label>
            <input type="tel" name="phone" value="<?= sanitize($user['phone'] ?? '') ?>" placeholder="+91 98765 43210">
          </div>
        </div>
        <button type="submit" class="btn btn-primary">Save Changes</button>
      </form>
    </div>

    <!-- Change Password -->
    <div class="card anim-fade-up anim-delay-3">
      <h3 style="margin-bottom:24px">🔐 Change Password</h3>
      <form method="POST">
        <input type="hidden" name="action" value="change_password">
        <div class="form-group">
          <label>Current Password</label>
          <input type="password" name="current_password" required>
        </div>
        <div class="grid-2">
          <div class="form-group">
            <label>New Password</label>
            <input type="password" name="new_password" id="password" required>
            <div class="pw-strength-bar"><div class="pw-strength-fill" id="pwStrengthFill"></div></div>
            <div class="form-help" id="pwStrengthLabel"></div>
          </div>
          <div class="form-group">
            <label>Confirm New Password</label>
            <input type="password" name="confirm_password" required>
          </div>
        </div>
        <button type="submit" class="btn btn-outline">Update Password</button>
      </form>
    </div>
  </div>
</div>

<script>
// Profile photo preview
document.getElementById('profile_photo').addEventListener('change', function() {
  if (!this.files[0]) return;
  const reader = new FileReader();
  reader.onload = e => {
    const preview = document.getElementById('photoPreview');
    const placeholder = document.getElementById('avatarPlaceholder');
    preview.src = e.target.result;
    preview.style.display = 'block';
    if (placeholder) placeholder.style.display = 'none';
  };
  reader.readAsDataURL(this.files[0]);
});
</script>

<?php include '../includes/footer.php'; ?>
