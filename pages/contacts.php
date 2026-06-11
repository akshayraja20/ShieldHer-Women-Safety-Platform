<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
startSession();
$uid = (int)$_SESSION['user_id'];

// Add contact
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    $name     = sanitize($_POST['name'] ?? '');
    $phone    = sanitize($_POST['phone'] ?? '');
    $email    = sanitize($_POST['email'] ?? '');
    $relation = sanitize($_POST['relation'] ?? '');

    if (!$name || !$phone) {
        redirect(APP_URL . '/pages/contacts.php', 'Name and phone are required.', 'error');
    }

    $res = $conn->query("SELECT COUNT(*) as c FROM emergency_contacts WHERE user_id=$uid");
    if (!$res) { redirect(APP_URL . '/pages/contacts.php', 'Database error.', 'error'); }
    $count = $res->fetch_assoc()['c'];

    if ($count >= 3) {
        redirect(APP_URL . '/pages/contacts.php', 'Maximum 3 contacts allowed. Remove one first.', 'error');
    }

    $stmt = $conn->prepare("INSERT INTO emergency_contacts (user_id, name, phone, email, relation) VALUES (?,?,?,?,?)");
    if (!$stmt) {
        redirect(APP_URL . '/pages/contacts.php', 'DB prepare error: ' . $conn->error, 'error');
    }
    $stmt->bind_param("issss", $uid, $name, $phone, $email, $relation);
    if ($stmt->execute()) {
        redirect(APP_URL . '/pages/contacts.php', '✅ Contact added successfully!', 'success');
    } else {
        redirect(APP_URL . '/pages/contacts.php', 'Failed to add contact.', 'error');
    }
}

// Delete contact
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $id = (int)($_POST['contact_id'] ?? 0);
    $stmt = $conn->prepare("DELETE FROM emergency_contacts WHERE id=? AND user_id=?");
    if ($stmt) {
        $stmt->bind_param("ii", $id, $uid);
        $stmt->execute();
    }
    redirect(APP_URL . '/pages/contacts.php', 'Contact removed.', 'info');
}

$contacts = $conn->query("SELECT * FROM emergency_contacts WHERE user_id=$uid ORDER BY id ASC");
$contactList = $contacts ? $contacts->fetch_all(MYSQLI_ASSOC) : [];
?>
<?php include '../includes/header.php'; ?>
<script>window.APP_URL = '<?= APP_URL ?>';</script>

<div class="page-wrap">
  <div class="container" style="max-width:760px">

    <div class="page-header">
      <div class="flex-between">
        <div class="anim-fade-up">
          <h1>👥 Emergency Contacts</h1>
          <p>Up to 3 trusted people who receive alerts when you press SOS</p>
        </div>
        <span class="badge <?= count($contactList)>=3?'badge-danger':'badge-success' ?> anim-fade-up">
          <?= count($contactList) ?>/3 Added
        </span>
      </div>
    </div>

    <?php if (empty($contactList)): ?>
      <div class="alert alert-warning anim-fade-up">
        ⚠️ No contacts yet! Add at least one emergency contact so the panic button can alert someone.
      </div>
    <?php endif; ?>

    <!-- Contact Cards -->
    <?php foreach ($contactList as $i => $c): ?>
    <div class="card card-stagger" style="margin-bottom:16px;animation-delay:<?= $i*.1 ?>s">
      <div class="flex-between flex-wrap gap-12">
        <div class="contact-card">
          <div class="contact-avatar">
            <?= in_array($c['relation'],['Mother','Father','Sister','Brother']) ? ['Mother'=>'👩','Father'=>'👨','Sister'=>'👧','Brother'=>'👦'][$c['relation']] : '👤' ?>
          </div>
          <div>
            <div style="font-weight:700;font-size:16px"><?= sanitize($c['name']) ?></div>
            <div style="font-size:13px;color:var(--text3)"><?= sanitize($c['relation'] ?: 'Emergency Contact') ?></div>
            <div style="font-size:13px;color:var(--text2);margin-top:2px">
              📞 <?= sanitize($c['phone']) ?>
              <?= $c['email'] ? '&nbsp;•&nbsp; ✉️ ' . sanitize($c['email']) : '' ?>
            </div>
          </div>
        </div>
        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
          <!-- CALL BUTTON - actual phone call -->
          <a href="tel:<?= sanitize($c['phone']) ?>" class="btn btn-success btn-sm">📞 Call</a>
          <?php if ($c['email']): ?>
            <a href="mailto:<?= sanitize($c['email']) ?>" class="btn btn-ghost btn-sm">✉️ Email</a>
          <?php endif; ?>
          <a href="https://wa.me/<?= preg_replace('/[^0-9]/','',$c['phone']) ?>" target="_blank" class="btn btn-ghost btn-sm" style="color:#25d366">💬 WhatsApp</a>
          <form method="POST" style="display:inline">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="contact_id" value="<?= $c['id'] ?>">
            <button type="submit" class="btn btn-danger btn-sm btn-xs"
              data-confirm="Remove <?= sanitize($c['name']) ?> from emergency contacts?">✕</button>
          </form>
        </div>
      </div>
    </div>
    <?php endforeach; ?>

    <!-- Add Form -->
    <?php if (count($contactList) < 3): ?>
    <div class="card mt-8 anim-fade-up" style="margin-top:24px">
      <h3 style="margin-bottom:6px">➕ Add Emergency Contact</h3>
      <p style="margin-bottom:24px;font-size:14px">This person will receive an email alert when you press SOS.</p>
      <form method="POST">
        <input type="hidden" name="action" value="add">
        <div class="grid-2">
          <div class="form-group">
            <label>Full Name *</label>
            <input type="text" name="name" placeholder="Riya Sharma" required>
          </div>
          <div class="form-group">
            <label>Phone Number *</label>
            <input type="tel" name="phone" placeholder="+91 98765 43210" required>
          </div>
          <div class="form-group">
            <label>Email (for alerts)</label>
            <input type="email" name="email" placeholder="riya@email.com">
          </div>
          <div class="form-group">
            <label>Relation</label>
            <select name="relation">
              <option value="">Select relation</option>
              <option>Mother</option><option>Father</option><option>Sister</option>
              <option>Brother</option><option>Friend</option><option>Partner</option>
              <option>Colleague</option><option>Other</option>
            </select>
          </div>
        </div>
        <div class="alert alert-info" style="margin-bottom:16px;font-size:13px">
          💡 <strong>Tip:</strong> Add their email so they get automatic alerts. Phone numbers are used for direct calling from the app.
        </div>
        <button type="submit" class="btn btn-primary">Add Contact</button>
      </form>
    </div>
    <?php else: ?>
    <div class="alert alert-info mt-4" style="margin-top:16px">
      ✅ You have 3 contacts. Remove one to add a different person.
    </div>
    <?php endif; ?>

  </div>
</div>

<?php include '../includes/footer.php'; ?>
