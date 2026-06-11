<?php
require_once __DIR__ . '/includes/functions.php';
startSession();
if (isLoggedIn()) { redirect(APP_URL . '/index.php'); }

$errors = [];
$step = $_SESSION['reset_step'] ?? 'email';

// Step 1 – Enter email
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'send_otp') {
    $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
    if (!$email) {
        $errors[] = 'Enter a valid email address.';
    } else {
        $stmt = $conn->prepare("SELECT id, name FROM users WHERE email=? AND is_verified=1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        if (!$user) {
            $errors[] = 'No verified account found with that email.';
        } else {
            $otp = generateOTP();
            saveOTP($conn, $user['id'], $otp, 'reset');
            sendOTPEmail($email, $user['name'], $otp, 'reset');
            $_SESSION['reset_uid']   = $user['id'];
            $_SESSION['reset_email'] = $email;
            $_SESSION['reset_step']  = 'otp';
            $step = 'otp';
        }
    }
}

// Step 2 – Verify OTP
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'verify_otp') {
    $uid = $_SESSION['reset_uid'] ?? 0;
    $otp = trim($_POST['otp_combined'] ?? '');
    if (!$uid) { redirect(APP_URL . '/forgot-password.php', 'Session expired. Try again.', 'error'); }
    if (verifyOTP($conn, $uid, $otp, 'reset')) {
        $_SESSION['reset_step']     = 'newpass';
        $_SESSION['reset_verified'] = true;
        $step = 'newpass';
    } else {
        $errors[] = 'Invalid or expired OTP. Please try again.';
        $step = 'otp';
    }
}

// Step 3 – Set new password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'set_password') {
    if (!($_SESSION['reset_verified'] ?? false)) {
        redirect(APP_URL . '/forgot-password.php', 'Not authorized.', 'error');
    }
    $uid  = $_SESSION['reset_uid'] ?? 0;
    $pass = $_POST['password'] ?? '';
    $conf = $_POST['confirm_password'] ?? '';
    if (strlen($pass) < 8)              $errors[] = 'Password must be at least 8 characters.';
    if ($pass !== $conf)                $errors[] = 'Passwords do not match.';
    if (!preg_match('/[A-Z]/', $pass))  $errors[] = 'Needs at least one uppercase letter.';
    if (!preg_match('/[0-9]/', $pass))  $errors[] = 'Needs at least one number.';
    if (empty($errors)) {
        $hashed = password_hash($pass, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password=?, otp=NULL, otp_expiry=NULL WHERE id=?");
        $stmt->bind_param("si", $hashed, $uid);
        $stmt->execute();
        unset($_SESSION['reset_step'], $_SESSION['reset_uid'],
              $_SESSION['reset_email'], $_SESSION['reset_verified']);
        redirect(APP_URL . '/login.php', '✅ Password reset! You can now login.', 'success');
    } else {
        $step = 'newpass';
    }
}
?>
<?php include 'includes/header.php'; ?>
<script>window.APP_URL = '<?= APP_URL ?>';</script>

<div class="page-wrap" style="min-height:calc(100vh - var(--nav-h));display:flex;align-items:center">
  <div class="form-card" style="width:100%">
    <div class="card anim-scale-in" style="border-top:3px solid var(--red)">

      <?php if ($step === 'email'): ?>
        <div class="text-center" style="margin-bottom:28px">
          <div style="font-size:52px">🔄</div>
          <h2 style="margin-top:10px">Forgot Password</h2>
          <p>Enter your email — we'll send a reset OTP</p>
        </div>
        <?php foreach ($errors as $e): ?>
          <div class="alert alert-danger"><?= $e ?></div>
        <?php endforeach; ?>
        <form method="POST">
          <input type="hidden" name="action" value="send_otp">
          <div class="form-group">
            <label>Email Address</label>
            <input type="email" name="email" placeholder="priya@example.com" required autofocus>
          </div>
          <button type="submit" class="btn btn-primary btn-full" style="padding:14px">
            Send Reset OTP →
          </button>
          <p class="text-center mt-4" style="font-size:14px;color:var(--text3)">
            <a href="<?= APP_URL ?>/login.php">← Back to Login</a>
          </p>
        </form>

      <?php elseif ($step === 'otp'): ?>
        <div class="text-center" style="margin-bottom:28px">
          <div style="font-size:52px">📧</div>
          <h2 style="margin-top:10px">Enter OTP</h2>
          <p>Sent to <strong><?= sanitize($_SESSION['reset_email'] ?? '') ?></strong></p>
        </div>
        <?php foreach ($errors as $e): ?>
          <div class="alert alert-danger"><?= $e ?></div>
        <?php endforeach; ?>
        <form method="POST" id="otpForm">
          <input type="hidden" name="action" value="verify_otp">
          <input type="hidden" name="otp_combined" id="otp_combined">
          <div class="otp-inputs">
            <?php for ($i = 0; $i < 6; $i++): ?>
              <input type="text" maxlength="1" inputmode="numeric" pattern="[0-9]">
            <?php endfor; ?>
          </div>
          <button type="submit" class="btn btn-primary btn-full mt-4" style="padding:14px">
            Verify OTP →
          </button>
        </form>
        <p class="text-center mt-4" style="font-size:12px;color:var(--text3)">
          OTP valid for 10 minutes
        </p>

      <?php elseif ($step === 'newpass'): ?>
        <div class="text-center" style="margin-bottom:28px">
          <div style="font-size:52px">🔐</div>
          <h2 style="margin-top:10px">New Password</h2>
          <p>Set a strong new password for your account</p>
        </div>
        <?php foreach ($errors as $e): ?>
          <div class="alert alert-danger"><?= $e ?></div>
        <?php endforeach; ?>
        <form method="POST">
          <input type="hidden" name="action" value="set_password">
          <div class="form-group">
            <label>New Password</label>
            <input type="password" name="password" id="password" placeholder="Min 8 chars, 1 uppercase, 1 number" required>
            <div class="pw-strength-bar" style="margin-top:6px"><div class="pw-strength-fill" id="pwStrengthFill"></div></div>
            <div class="form-help" id="pwStrengthLabel"></div>
          </div>
          <div class="form-group">
            <label>Confirm Password</label>
            <input type="password" name="confirm_password" placeholder="Repeat new password" required>
          </div>
          <button type="submit" class="btn btn-primary btn-full" style="padding:14px">
            Reset Password ✓
          </button>
        </form>
      <?php endif; ?>

    </div>
  </div>
</div>

<?php include 'includes/footer.php'; ?>
