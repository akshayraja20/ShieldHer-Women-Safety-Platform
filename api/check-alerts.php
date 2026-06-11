<?php
// ══════════════════════════════════════════════════════
//  ShieldHer — Background Alert Checker
//  Yeh file timer aur trip expiry check karta hai
//  Aur contacts ko email + call bhejta hai
//  XAMPP pe: http://localhost/shieldHer/api/check-alerts.php
// ══════════════════════════════════════════════════════
 
require_once __DIR__ . '/../includes/functions.php';
 
// Silent run - no output needed
error_reporting(0);
 
$notified = 0;
 
// ── 1. Check expired Safety Timers ─────────────────────
$expiredTimers = $conn->query("
    SELECT st.*, u.name as user_name, u.email as user_email, u.id as user_id
    FROM safety_timers st
    JOIN users u ON u.id = st.user_id
    WHERE st.status = 'active'
    AND st.expires_at < NOW()
")->fetch_all(MYSQLI_ASSOC);
 
foreach ($expiredTimers as $timer) {
    // Mark as expired
    $conn->query("UPDATE safety_timers SET status='expired' WHERE id={$timer['id']}");
 
    // Get emergency contacts
    $uid = (int)$timer['user_id'];
    $contacts = $conn->query("SELECT * FROM emergency_contacts WHERE user_id=$uid")->fetch_all(MYSQLI_ASSOC);
 
    foreach ($contacts as $c) {
        // Send email
        if (!empty($c['email'])) {
            $subject = "⚠️ SAFETY TIMER ALERT — {$timer['user_name']} may need help!";
            $html = '<!DOCTYPE html><html><body style="margin:0;font-family:Arial,sans-serif;background:#0f0e1a">
<div style="max-width:520px;margin:40px auto;background:#1c1c26;border-radius:16px;overflow:hidden">
  <div style="background:linear-gradient(135deg,#ff9800,#e65100);padding:32px;text-align:center">
    <div style="font-size:56px">⏰</div>
    <h1 style="color:#fff;margin:10px 0 0">SAFETY TIMER EXPIRED</h1>
  </div>
  <div style="padding:40px">
    <p style="font-size:18px;color:#f0eff8"><strong>' . htmlspecialchars($timer['user_name']) . '</strong> set a safety timer that has now expired!</p>
    <p style="color:#a8a7bc">They were supposed to check in but did not respond. Please contact them immediately.</p>
    <div style="background:#0a0a0f;border-left:4px solid #ff9800;padding:16px 20px;border-radius:10px;margin:24px 0">
      <p style="margin:0;color:#ff9800;font-weight:bold">⏰ Timer expired at: ' . $timer['expires_at'] . '</p>
    </div>
    <div style="text-align:center;margin-top:24px">
      <a href="tel:112" style="background:#e63946;color:#fff;padding:14px 36px;border-radius:10px;text-decoration:none;font-weight:bold;font-size:16px;display:inline-block">🆘 Call Emergency: 112</a>
    </div>
  </div>
</div></body></html>';
            $headers = "MIME-Version: 1.0\r\nContent-Type: text/html;\r\nFrom: ShieldHer Alert <noreply@shieldher.com>\r\n";
            @mail($c['email'], $subject, $html, $headers);
        }
 
        // Make Twilio call
        if (!empty($c['phone'])) {
            $phone = preg_replace('/[^0-9+]/', '', $c['phone']);
            if (substr($phone, 0, 1) !== '+') {
                $phone = '+91' . ltrim($phone, '0');
            }
            makeTwilioCallAlert($phone, $timer['user_name'], 'timer');
        }
    }
    $notified++;
}
 
// ── 2. Check expired Trip Timers ───────────────────────
$expiredTrips = $conn->query("
    SELECT st.*, u.name as user_name, u.id as user_id
    FROM safety_timers st
    JOIN users u ON u.id = st.user_id
    WHERE st.status = 'active'
    AND st.expires_at < NOW()
    AND st.duration_minutes <= 300
")->fetch_all(MYSQLI_ASSOC);
 
// Note: trips are also stored as safety_timers with trip flag
// Check session-based trips - we'll use a trips table approach
// For now, timer expiry covers both timer and trip mode
 
// ── Twilio Call Function ────────────────────────────────
function makeTwilioCallAlert($toNumber, $userName, $type = 'timer') {
    if (!defined('TWILIO_SID') || TWILIO_SID === 'ACxxxxxxxxx') return false;
 
    $message = $type === 'timer'
        ? "Emergency Alert! {$userName}'s safety check-in timer has expired. They may be in danger. Please contact them immediately. This is an automated alert from ShieldHer Safety App."
        : "Trip Alert! {$userName}'s trip timer has expired. They have not arrived at their destination. Please contact them immediately.";
 
    $twiml = '<Response>
        <Say language="en-IN" voice="alice">' . htmlspecialchars($message) . '</Say>
        <Pause length="1"/>
        <Say language="en-IN" voice="alice">I repeat. Please contact ' . htmlspecialchars($userName) . ' immediately.</Say>
    </Response>';
 
    $url  = "https://api.twilio.com/2010-04-01/Accounts/" . TWILIO_SID . "/Calls.json";
    $data = http_build_query([
        'To'    => $toNumber,
        'From'  => TWILIO_FROM,
        'Twiml' => $twiml,
    ]);
 
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_USERPWD, TWILIO_SID . ":" . TWILIO_TOKEN);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
 
    return $httpCode === 201;
}
 
// Return JSON response
header('Content-Type: application/json');
echo json_encode([
    'success'  => true,
    'checked'  => date('Y-m-d H:i:s'),
    'notified' => $notified,
    'message'  => $notified > 0 ? "{$notified} timer(s) expired, alerts sent!" : "No expired timers found."
]);