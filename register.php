<?php
require_once __DIR__ . '/includes/functions.php';
startSession();
if (isLoggedIn()) { redirect(APP_URL . '/index.php'); }

$errors = [];
$step = $_SESSION['reg_step'] ?? 'form';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'register') {
    $name     = sanitize($_POST['name'] ?? '');
    $email    = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if (!$name || strlen($name) < 2)       $errors[] = 'Name must be at least 2 characters.';
    if (!$email)                            $errors[] = 'Enter a valid email address.';
    if (strlen($password) < 8)             $errors[] = 'Password must be at least 8 characters.';
    if ($password !== $confirm)            $errors[] = 'Passwords do not match.';
    if (!preg_match('/[A-Z]/', $password)) $errors[] = 'Password needs at least one uppercase letter.';
    if (!preg_match('/[0-9]/', $password)) $errors[] = 'Password needs at least one number.';

    if (empty($errors)) {
        $stmt = $conn->prepare("SELECT id FROM users WHERE email=?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $errors[] = 'Email already registered. <a href="' . APP_URL . '/login.php">Login instead</a>';
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (name, email, password) VALUES (?,?,?)");
            $stmt->bind_param("sss", $name, $email, $hashed);
            $stmt->execute();
            $userId = $conn->insert_id;
            $otp = generateOTP();
            saveOTP($conn, $userId, $otp, 'verify');
            sendOTPEmail($email, $name, $otp, 'verify');
            $_SESSION['reg_user_id'] = $userId;
            $_SESSION['reg_email']   = $email;
            $_SESSION['reg_name']    = $name;
            $_SESSION['reg_step']    = 'otp';
            $step = 'otp';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'verify_otp') {
    $userId = $_SESSION['reg_user_id'] ?? 0;
    $otp    = trim($_POST['otp_combined'] ?? '');
    if (!$userId) { redirect(APP_URL . '/register.php', 'Session expired.', 'error'); }
    if (verifyOTP($conn, $userId, $otp, 'verify')) {
        $conn->query("UPDATE users SET is_verified=1, otp=NULL, otp_expiry=NULL WHERE id=$userId");
        unset($_SESSION['reg_step'], $_SESSION['reg_user_id'], $_SESSION['reg_email'], $_SESSION['reg_name']);
        redirect(APP_URL . '/login.php', '✅ Account verified! Welcome to ShieldHer. Login now.', 'success');
    } else {
        $errors[] = 'Invalid or expired OTP. Please try again.';
        $step = 'otp';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'resend_otp') {
    $userId = $_SESSION['reg_user_id'] ?? 0;
    $email  = $_SESSION['reg_email'] ?? '';
    $name   = $_SESSION['reg_name'] ?? '';
    if ($userId && $email) {
        $otp = generateOTP();
        saveOTP($conn, $userId, $otp, 'verify');
        sendOTPEmail($email, $name, $otp, 'verify');
        redirect(APP_URL . '/register.php', 'OTP resent to your email.', 'info');
    }
}
?>
<?php include 'includes/header.php'; ?>
<script>window.APP_URL = '<?= APP_URL ?>';</script>

<div class="page-wrap" style="min-height:calc(100vh - var(--nav-h));display:flex;align-items:center">
  <div class="form-card" style="width:100%">

    <?php if ($step === 'form'): ?>
    <div class="card anim-scale-in" style="border-top:3px solid var(--red)">
      <div class="text-center" style="margin-bottom:28px">
        <div style="font-size:48px;filter:drop-shadow(0 0 12px var(--red))">🛡</div>
        <h2 style="margin-top:8px">Join ShieldHer</h2>
        <p>Create your free account and stay protected</p>
      </div>

      <?php foreach ($errors as $e): ?>
        <div class="alert alert-danger"><?= $e ?></div>
      <?php endforeach; ?>

      <form method="POST">
        <input type="hidden" name="action" value="register">
        <div class="form-group">
          <label>Full Name</label>
          <input type="text" name="name" placeholder="Priya Sharma" value="<?= sanitize($_POST['name'] ?? '') ?>" required autofocus>
        </div>
        <div class="form-group">
          <label>Email Address</label>
          <input type="email" name="email" placeholder="priya@example.com" value="<?= sanitize($_POST['email'] ?? '') ?>" required>
        </div>
        <div class="form-group">
          <label>Password</label>
          <input type="password" name="password" id="password" placeholder="Min 8 chars, 1 uppercase, 1 number" required>
          <div class="pw-strength-bar" style="margin-top:6px"><div class="pw-strength-fill" id="pwStrengthFill"></div></div>
          <div class="form-help" id="pwStrengthLabel"></div>
        </div>
        <div class="form-group">
          <label>Confirm Password</label>
          <input type="password" name="confirm_password" placeholder="Re-enter password" required>
        </div>
        <button type="submit" class="btn btn-primary btn-full" style="margin-top:4px">
          Create Account & Send OTP →
        </button>
        <p class="text-center mt-4" style="font-size:14px;color:var(--text3)">
          Already have an account? <a href="<?= APP_URL ?>/login.php">Login</a>
        </p>
      </form>
    </div>

    <?php else: ?>
    <div class="card anim-scale-in text-center" style="border-top:3px solid var(--red)">
      <div style="font-size:52px;margin-bottom:8px">📧</div>
      <h2>Verify Your Email</h2>
      <p style="margin-bottom:4px">Enter the 6-digit OTP sent to</p>
      <p><strong><?= sanitize($_SESSION['reg_email'] ?? '') ?></strong></p>

      <?php foreach ($errors as $e): ?>
        <div class="alert alert-danger" style="text-align:left"><?= $e ?></div>
      <?php endforeach; ?>

      <form method="POST" id="otpForm">
        <input type="hidden" name="action" value="verify_otp">
        <input type="hidden" name="otp_combined" id="otp_combined">
        <div class="otp-inputs">
          <?php for ($i = 0; $i < 6; $i++): ?>
            <input type="text" maxlength="1" inputmode="numeric" pattern="[0-9]">
          <?php endfor; ?>
        </div>
        <button type="submit" class="btn btn-primary btn-full mt-4">Verify & Activate Account</button>
      </form>

      <form method="POST" style="margin-top:16px">
        <input type="hidden" name="action" value="resend_otp">
        <button type="submit" class="btn btn-ghost btn-sm">📨 Resend OTP</button>
      </form>
      <p style="font-size:12px;color:var(--text3);margin-top:12px">OTP valid for 10 minutes</p>
    </div>
    <?php endif; ?>

  </div>
</div>

<?php include 'includes/footer.php'; ?>
