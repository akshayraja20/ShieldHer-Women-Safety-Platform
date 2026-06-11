<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$uid = (int)$_SESSION['user_id'];

// Create chat_messages table if not exists
$conn->query("CREATE TABLE IF NOT EXISTS chat_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    from_user_id INT NOT NULL,
    to_contact_id INT NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (from_user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (to_contact_id) REFERENCES emergency_contacts(id) ON DELETE CASCADE
)");

// Send message via AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'send') {
    header('Content-Type: application/json');
    $contactId = (int)($_POST['contact_id'] ?? 0);
    $message   = trim($_POST['message'] ?? '');

    if (!$contactId || !$message) {
        echo json_encode(['error' => 'Missing data']);
        exit;
    }

    // Verify contact belongs to this user
    $stmt = $conn->prepare("SELECT * FROM emergency_contacts WHERE id=? AND user_id=?");
    if (!$stmt) { echo json_encode(['error' => 'DB error']); exit; }
    $stmt->bind_param("ii", $contactId, $uid);
    $stmt->execute();
    $contact = $stmt->get_result()->fetch_assoc();

    if (!$contact) { echo json_encode(['error' => 'Contact not found']); exit; }

    // Save message
    $stmt2 = $conn->prepare("INSERT INTO chat_messages (from_user_id, to_contact_id, message) VALUES (?,?,?)");
    if (!$stmt2) { echo json_encode(['error' => 'DB error 2']); exit; }
    $stmt2->bind_param("iis", $uid, $contactId, $message);
    $stmt2->execute();
    $msgId = $conn->insert_id;

    // Send email to contact
    $user = currentUser($conn);
    if (!empty($contact['email'])) {
        $subject = "💬 Message from {$user['name']} via ShieldHer";
        $html = "<div style='font-family:Arial;max-width:500px;margin:auto;background:#1c1c26;padding:32px;border-radius:12px;color:#f0eff8'>
            <h2 style='color:#e63946'>💬 New Message from ShieldHer</h2>
            <p><strong style='color:#fff'>{$user['name']}</strong> sent you a message:</p>
            <div style='background:#0a0a0f;padding:16px;border-radius:8px;border-left:4px solid #e63946;margin:16px 0'>
              <p style='margin:0;font-size:16px;color:#f0eff8'>" . htmlspecialchars($message) . "</p>
            </div>
            <p style='color:#888;font-size:12px'>Sent via ShieldHer Safety App</p>
          </div>";
        $headers = "MIME-Version: 1.0\r\nContent-Type: text/html;\r\nFrom: ShieldHer <noreply@shieldher.com>\r\n";
        @mail($contact['email'], $subject, $html, $headers);
    }

    echo json_encode([
        'success' => true,
        'id'      => $msgId,
        'time'    => date('d M, h:i A')
    ]);
    exit;
}

// Get contacts
$contacts = $conn->query("SELECT * FROM emergency_contacts WHERE user_id=$uid ORDER BY id ASC")->fetch_all(MYSQLI_ASSOC);

// Selected contact
$selectedId = (int)($_GET['contact'] ?? 0);
// If no contact selected, auto select first
if (!$selectedId && !empty($contacts)) {
    $selectedId = $contacts[0]['id'];
}

$selectedContact = null;
foreach ($contacts as $c) {
    if ((int)$c['id'] === (int)$selectedId) { $selectedContact = $c; break; }
}

// If still not found, use first contact
if (!$selectedContact && !empty($contacts)) {
    $selectedContact = $contacts[0];
    $selectedId = (int)$contacts[0]['id'];
}

// Get messages for selected contact
$messages = [];
if ($selectedId) {
    $stmt = $conn->prepare("SELECT * FROM chat_messages WHERE from_user_id=? AND to_contact_id=? ORDER BY created_at ASC LIMIT 100");
    if ($stmt) {
        $stmt->bind_param("ii", $uid, $selectedId);
        $stmt->execute();
        $messages = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}
?>
<?php include '../includes/header.php'; ?>
<script>window.APP_URL = '<?= APP_URL ?>';</script>

<style>
.chat-layout {
  display: grid;
  grid-template-columns: 260px 1fr;
  gap: 0;
  height: calc(100vh - var(--nav-h) - 120px);
  min-height: 500px;
  border: 1px solid var(--border);
  border-radius: var(--radius-lg);
  overflow: hidden;
  background: var(--surface);
}
.chat-sidebar {
  border-right: 1px solid var(--border);
  overflow-y: auto;
  background: var(--surface2);
  display: flex;
  flex-direction: column;
}
.chat-sidebar-header {
  padding: 16px;
  border-bottom: 1px solid var(--border);
  font-weight: 700;
  font-size: 15px;
  flex-shrink: 0;
}
.contact-item {
  padding: 14px 16px;
  display: flex;
  align-items: center;
  gap: 12px;
  cursor: pointer;
  transition: background .15s;
  border-bottom: 1px solid var(--border);
  text-decoration: none;
  color: var(--text);
}
.contact-item:hover { background: var(--surface3); color: var(--text); }
.contact-item.active { background: var(--red-soft); border-right: 3px solid var(--red); }
.contact-av {
  width: 42px; height: 42px; border-radius: 50%;
  background: linear-gradient(135deg, var(--red), var(--red-dark));
  display: flex; align-items: center; justify-content: center;
  font-size: 17px; font-weight: 700; color: #fff; flex-shrink: 0;
}
.chat-main {
  display: flex;
  flex-direction: column;
  overflow: hidden;
}
.chat-header {
  padding: 14px 20px;
  border-bottom: 1px solid var(--border);
  display: flex;
  align-items: center;
  gap: 12px;
  background: var(--surface);
  flex-shrink: 0;
}
.chat-messages {
  flex: 1;
  overflow-y: auto;
  padding: 20px;
  display: flex;
  flex-direction: column;
  gap: 10px;
  background: var(--bg2);
}
.msg-bubble {
  max-width: 70%;
  padding: 10px 14px;
  border-radius: 18px;
  font-size: 14px;
  line-height: 1.5;
  word-break: break-word;
}
.msg-out {
  background: var(--red);
  color: #fff;
  border-bottom-right-radius: 4px;
  align-self: flex-end;
}
.msg-time {
  font-size: 10px;
  color: var(--text3);
  margin-top: 2px;
  text-align: right;
}
.chat-input-area {
  padding: 14px 16px;
  border-top: 1px solid var(--border);
  display: flex;
  gap: 10px;
  background: var(--surface);
  flex-shrink: 0;
}
.chat-input {
  flex: 1;
  padding: 10px 16px;
  border: 1.5px solid var(--border2);
  border-radius: 24px;
  background: var(--surface2);
  color: var(--text);
  font-size: 14px;
  outline: none;
  font-family: var(--font-body);
}
.chat-input:focus { border-color: var(--red); }
.empty-chat {
  flex: 1;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  color: var(--text3);
  gap: 12px;
}
@media(max-width:600px) {
  .chat-layout { grid-template-columns: 1fr; }
}
</style>

<div class="page-wrap" style="padding-top:24px;padding-bottom:24px">
  <div class="container" style="max-width:900px">

    <div class="page-header anim-fade-up" style="margin-bottom:16px">
      <div class="flex-between flex-wrap" style="gap:12px">
        <div>
          <h1>💬 Chat with Contacts</h1>
          <p>Messages delivered to contact's email</p>
        </div>
        <a href="<?= APP_URL ?>/pages/contacts.php" class="btn btn-ghost btn-sm">Manage Contacts</a>
      </div>
    </div>

    <?php if (empty($contacts)): ?>
      <div class="alert alert-warning">
        ⚠️ No emergency contacts yet.
        <a href="<?= APP_URL ?>/pages/contacts.php" style="color:inherit;font-weight:600">Add contacts first →</a>
      </div>
    <?php else: ?>

    <div class="chat-layout anim-fade-up anim-delay-1">

      <!-- Sidebar -->
      <div class="chat-sidebar">
        <div class="chat-sidebar-header">💬 Contacts</div>
        <?php foreach($contacts as $c): ?>
        <div class="contact-item <?= $c['id']===$selectedId?'active':'' ?>"
             onclick="selectContact(<?= $c['id'] ?>, '<?= addslashes(sanitize($c['name'])) ?>', '<?= addslashes(sanitize($c['phone'])) ?>', '<?= addslashes(sanitize($c['email'] ?? '')) ?>', '<?= addslashes(sanitize($c['relation'] ?? '')) ?>')">
          <div class="contact-av"><?= strtoupper(substr($c['name'],0,1)) ?></div>
          <div>
            <div style="font-weight:600;font-size:14px"><?= sanitize($c['name']) ?></div>
            <div style="font-size:12px;color:var(--text3)"><?= sanitize($c['relation'] ?: 'Contact') ?></div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>

      <!-- Chat Main -->
      <div class="chat-main" id="chatMain">

        <?php if ($selectedContact): ?>
        <!-- Header -->
        <div class="chat-header" id="chatHeader">
          <div class="contact-av"><?= strtoupper(substr($selectedContact['name'],0,1)) ?></div>
          <div style="flex:1">
            <div style="font-weight:700"><?= sanitize($selectedContact['name']) ?></div>
            <div style="font-size:12px;color:var(--text3)">
              <?= sanitize($selectedContact['relation'] ?: 'Contact') ?>
              <?= $selectedContact['email'] ? ' • ✉️ ' . sanitize($selectedContact['email']) : '' ?>
            </div>
          </div>
          <a href="tel:<?= sanitize($selectedContact['phone']) ?>" class="btn btn-success btn-sm">📞 Call</a>
          <a href="https://wa.me/<?= preg_replace('/[^0-9]/','', $selectedContact['phone']) ?>" target="_blank" class="btn btn-ghost btn-sm" style="color:#25d366">💬 WA</a>
        </div>

        <!-- Messages -->
        <div class="chat-messages" id="chatMessages">
          <?php if (empty($messages)): ?>
          <div class="empty-chat">
            <div style="font-size:48px">💬</div>
            <p>No messages yet. Say hi!</p>
          </div>
          <?php else: ?>
          <?php foreach($messages as $msg): ?>
          <div>
            <div class="msg-bubble msg-out"><?= sanitize($msg['message']) ?></div>
            <div class="msg-time">You • <?= date('d M, h:i A', strtotime($msg['created_at'])) ?> • 📧 Emailed</div>
          </div>
          <?php endforeach; ?>
          <?php endif; ?>
        </div>

        <!-- Input -->
        <div class="chat-input-area">
          <input type="text" class="chat-input" id="msgInput"
            placeholder="Type a message..."
            maxlength="500"
            onkeydown="if(event.key==='Enter' && !event.shiftKey){ event.preventDefault(); sendMsg(); }">
          <button class="btn btn-primary btn-sm" onclick="sendMsg()" id="sendBtn">Send ➤</button>
        </div>

        <?php else: ?>
        <div class="empty-chat">
          <div style="font-size:48px">👈</div>
          <p>Select a contact to start chatting</p>
        </div>
        <?php endif; ?>

      </div>
    </div>
    <?php endif; ?>
  </div>
</div>

<script>
let currentContactId = <?= $selectedId ?: 0 ?>;

// Scroll to bottom
function scrollBottom() {
  const el = document.getElementById('chatMessages');
  if (el) el.scrollTop = el.scrollHeight;
}
scrollBottom();

// Select contact - reload page with contact id
function selectContact(id, name, phone, email, relation) {
  // Update active state
  document.querySelectorAll('.contact-item').forEach(el => el.classList.remove('active'));
  event.currentTarget.classList.add('active');

  // Reload with selected contact
  window.location.href = '<?= APP_URL ?>/pages/chat.php?contact=' + id;
}

// Send message
function sendMsg() {
  const input  = document.getElementById('msgInput');
  const msg    = input.value.trim();
  if (!msg || !currentContactId) return;

  const btn = document.getElementById('sendBtn');
  btn.disabled = true;
  btn.textContent = '...';

  const fd = new FormData();
  fd.append('action', 'send');
  fd.append('contact_id', currentContactId);
  fd.append('message', msg);

  fetch('', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(d => {
      if (d.success) {
        input.value = '';
        const chatEl = document.getElementById('chatMessages');

        // Remove empty state
        const emptyEl = chatEl.querySelector('.empty-chat');
        if (emptyEl) emptyEl.remove();

        // Add bubble
        const div = document.createElement('div');
        div.innerHTML = `<div class="msg-bubble msg-out">${msg.replace(/</g,'&lt;').replace(/>/g,'&gt;')}</div>
          <div class="msg-time">You • ${d.time} • 📧 Emailed</div>`;
        chatEl.appendChild(div);
        scrollBottom();
      } else {
        showToast(d.error || 'Failed to send', 'error');
      }
      btn.disabled = false;
      btn.textContent = 'Send ➤';
    })
    .catch(() => {
      showToast('Network error', 'error');
      btn.disabled = false;
      btn.textContent = 'Send ➤';
    });
}
</script>

<?php include '../includes/footer.php'; ?>
