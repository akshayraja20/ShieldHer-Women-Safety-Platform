<?php
require_once __DIR__ . '/includes/functions.php';
startSession();
if (isLoggedIn()) { redirect(APP_URL . '/index.php'); }

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
    $password = $_POST['password'] ?? '';

    if (!$email || !$password) {
        $errors[] = 'Please fill in all fields.';
    } else {
        $stmt = $conn->prepare("SELECT * FROM users WHERE email=?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if (!$user || !password_verify($password, $user['password'])) {
            $errors[] = 'Invalid email or password.';
        } elseif (!$user['is_verified']) {
            $_SESSION['reg_user_id'] = $user['id'];
            $_SESSION['reg_email']   = $user['email'];
            $_SESSION['reg_name']    = $user['name'];
            $_SESSION['reg_step']    = 'otp';
            $otp = generateOTP();
            saveOTP($conn, $user['id'], $otp, 'verify');
            sendOTPEmail($user['email'], $user['name'], $otp, 'verify');
            redirect(APP_URL . '/register.php', 'Please verify your email first. OTP has been resent.', 'info');
        } else {
            $_SESSION['user_id']    = $user['id'];
            $_SESSION['user_name']  = $user['name'];
            $_SESSION['user_photo'] = $user['profile_photo'];
            $_SESSION['is_admin']   = (bool)$user['is_admin'];
            redirect(APP_URL . '/index.php', 'Welcome back, ' . $user['name'] . '! 👋', 'success');
        }
    }
}
?>
<?php include 'includes/header.php'; ?>
<script>window.APP_URL = '<?= APP_URL ?>';</script>

<div class="page-wrap" style="min-height:calc(100vh - var(--nav-h));display:flex;align-items:center">
  <div class="form-card" style="width:100%">
    <div class="card anim-scale-in" style="border-top:3px solid var(--red)">

      <div class="text-center" style="margin-bottom:32px">
        <div style="font-size:52px;filter:drop-shadow(0 0 14px var(--red))">🛡</div>
        <h2 style="margin-top:10px">Welcome Back</h2>
        <p>Login to your ShieldHer account</p>
      </div>

      <?php foreach ($errors as $e): ?>
        <div class="alert alert-danger"><?= $e ?></div>
      <?php endforeach; ?>

      <form method="POST">
        <div class="form-group">
          <label>Email Address</label>
          <input type="email" name="email"
            placeholder="priya@example.com"
            value="<?= sanitize($_POST['email'] ?? '') ?>"
            required autofocus>
        </div>
        <div class="form-group">
          <label>Password</label>
          <input type="password" name="password" placeholder="Your password" required>
        </div>

        <div style="text-align:right; margin:-10px 0 20px">
          <a href="<?= APP_URL ?>/forgot-password.php" style="font-size:13px;color:var(--text3)">
            Forgot password?
          </a>
        </div>

        <button type="submit" class="btn btn-primary btn-full" style="padding:14px">
          Login to ShieldHer →
        </button>

        <p class="text-center mt-4" style="font-size:14px;color:var(--text3)">
          New here? <a href="<?= APP_URL ?>/register.php">Create free account</a>
        </p>
      </form>

      <hr class="divider">

      <!-- Emergency quick call even on login page -->
      <div class="text-center">
        <p style="font-size:12px;color:var(--text3);margin-bottom:10px">Emergency? Call directly:</p>
        <div class="sos-strip" style="justify-content:center">
          <a href="tel:112" class="sos-pill sos-emergency">🆘 112</a>
          <a href="tel:1091" class="sos-pill sos-women">👩 1091</a>
          <a href="tel:100" class="sos-pill sos-police">🚔 100</a>
        </div>
      </div>

    </div>
  </div>
</div>

<?php include 'includes/footer.php'; ?>
