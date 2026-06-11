<?php
require_once __DIR__ . '/db.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../PHPMailer/src/Exception.php';
require_once __DIR__ . '/../PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../PHPMailer/src/SMTP.php';

// ⚠️ SIRF YAHAN APP PASSWORD DAALO (Gmail same hai)
define('MAIL_FROM',     'bigakshay803@gmail.com');
define('MAIL_PASSWORD', 'idju uuux glbm hxci'); // ← Naya App Password yahan
define('MAIL_NAME',     'ShieldHer Safety App');

function startSession() {
    if (session_status() === PHP_SESSION_NONE) session_start();
}
function isLoggedIn() { startSession(); return isset($_SESSION['user_id']); }
function requireLogin() { if (!isLoggedIn()) { header('Location: ' . APP_URL . '/login.php'); exit; } }
function requireAdmin() { startSession(); if (!isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) { header('Location: ' . APP_URL . '/index.php'); exit; } }

function generateOTP() { return str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT); }

function saveOTP($conn, $userId, $otp, $type = 'verify') {
    $expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));
    $hashed = password_hash($otp, PASSWORD_DEFAULT);
    $stmt   = $conn->prepare("UPDATE users SET otp=?, otp_expiry=?, otp_type=? WHERE id=?");
    if (!$stmt) return false;
    $stmt->bind_param("sssi", $hashed, $expiry, $type, $userId);
    return $stmt->execute();
}

function verifyOTP($conn, $userId, $inputOtp, $type = 'verify') {
    $stmt = $conn->prepare("SELECT otp, otp_expiry, otp_type FROM users WHERE id=?");
    if (!$stmt) return false;
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    if (!$result || $result['otp_type'] !== $type) return false;
    if (strtotime($result['otp_expiry']) < time()) return false;
    return password_verify($inputOtp, $result['otp']);
}

function sendMail($toEmail, $toName, $subject, $htmlBody) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = MAIL_FROM;
        $mail->Password   = MAIL_PASSWORD;
        $mail->SMTPSecure = 'tls';
        $mail->Port       = 587;
        $mail->CharSet    = 'UTF-8';
        $mail->setFrom(MAIL_FROM, MAIL_NAME);
        $mail->addAddress($toEmail, $toName);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $htmlBody;
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('ShieldHer Mail Error: ' . $mail->ErrorInfo);
        return false;
    }
}

function sendOTPEmail($toEmail, $toName, $otp, $type = 'verify') {
    $subject = $type === 'verify' ? 'ShieldHer – Verify Your Account' : 'ShieldHer – Reset Your Password';
    $action  = $type === 'verify' ? 'activate your ShieldHer account' : 'reset your password';
    $html = '<!DOCTYPE html><html><body style="margin:0;font-family:Arial,sans-serif;background:#0f0e1a">
<div style="max-width:520px;margin:40px auto;background:#1c1c26;border-radius:16px;overflow:hidden">
  <div style="background:linear-gradient(135deg,#e63946,#c1121f);padding:32px;text-align:center">
    <h1 style="color:#fff;margin:0;font-size:26px">🛡 ShieldHer</h1>
  </div>
  <div style="padding:40px">
    <h2 style="color:#f0eff8;margin-top:0">Hello, ' . htmlspecialchars($toName) . '! 👋</h2>
    <p style="color:#a8a7bc">Use OTP below to <strong style="color:#f0eff8">' . $action . '</strong>. Valid for <strong style="color:#e63946">10 minutes</strong>.</p>
    <div style="text-align:center;margin:32px 0">
      <div style="display:inline-block;background:#0a0a0f;border:2px dashed #e63946;border-radius:14px;padding:24px 40px">
        <span style="font-size:44px;font-weight:900;letter-spacing:14px;color:#e63946;font-family:monospace">' . $otp . '</span>
      </div>
    </div>
    <p style="color:#6b6a82;font-size:13px;text-align:center">Do not share this OTP. If you did not request this, ignore this email.</p>
  </div>
  <div style="background:#111118;padding:14px;text-align:center">
    <p style="margin:0;font-size:12px;color:#3a3a4a">&copy; ' . date('Y') . ' ShieldHer &bull; Stay Safe 💪</p>
  </div>
</div></body></html>';
    return sendMail($toEmail, $toName, $subject, $html);
}

function sendPanicEmail($toEmail, $toName, $fromName, $lat, $lng) {
    $mapLink  = ($lat && $lng) ? "https://maps.google.com/?q={$lat},{$lng}" : null;
    $subject  = "🚨 EMERGENCY ALERT from {$fromName} | ShieldHer";
    $locBlock = $mapLink ? '<a href="'.$mapLink.'" style="color:#e63946">'.$mapLink.'</a>' : '<span style="color:#6b6a82">Location not available</span>';
    $html = '<!DOCTYPE html><html><body style="margin:0;font-family:Arial,sans-serif;background:#0f0e1a">
<div style="max-width:520px;margin:40px auto;background:#1c1c26;border-radius:16px;overflow:hidden">
  <div style="background:linear-gradient(135deg,#e63946,#8b0000);padding:32px;text-align:center">
    <div style="font-size:56px">🚨</div>
    <h1 style="color:#fff;margin:10px 0 0">EMERGENCY ALERT</h1>
  </div>
  <div style="padding:40px">
    <p style="font-size:18px;color:#f0eff8"><strong>' . htmlspecialchars($fromName) . '</strong> triggered a panic alert and may be in danger!</p>
    <p style="color:#a8a7bc">Contact them immediately or alert local authorities.</p>
    <div style="background:#0a0a0f;border-left:4px solid #e63946;padding:16px 20px;border-radius:10px;margin:24px 0">
      <p style="margin:0 0 8px;font-weight:bold;color:#e63946">📍 Last Known Location</p>' . $locBlock . '
    </div>
    <div style="text-align:center;margin-top:24px">
      <a href="tel:112" style="background:#e63946;color:#fff;padding:14px 36px;border-radius:10px;text-decoration:none;font-weight:bold;font-size:16px;display:inline-block">🆘 Call Emergency: 112</a>
    </div>
  </div>
</div></body></html>';
    return sendMail($toEmail, $toName, $subject, $html);
}

function sanitize($str) { return htmlspecialchars(strip_tags(trim((string)$str)), ENT_QUOTES, 'UTF-8'); }
function jsonResponse($data, $code = 200) { http_response_code($code); header('Content-Type: application/json'); echo json_encode($data); exit; }
function redirect($url, $msg = '', $type = 'success') { if ($msg) { startSession(); $_SESSION['flash'] = ['msg' => $msg, 'type' => $type]; } header("Location: $url"); exit; }
function getFlash() { startSession(); if (isset($_SESSION['flash'])) { $f = $_SESSION['flash']; unset($_SESSION['flash']); return $f; } return null; }
function currentUser($conn) { startSession(); if (!isset($_SESSION['user_id'])) return null; $uid = (int)$_SESSION['user_id']; $stmt = $conn->prepare("SELECT * FROM users WHERE id=?"); if (!$stmt) return null; $stmt->bind_param("i", $uid); $stmt->execute(); return $stmt->get_result()->fetch_assoc(); }
