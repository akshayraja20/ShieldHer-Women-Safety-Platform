<?php
// ══════════════════════════════════════
// ShieldHer - Database Configuration
// Copy this file to db.php and fill
// your own credentials
// ══════════════════════════════════════

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'shieldher_db');
define('APP_NAME', 'ShieldHer');
define('APP_URL',  'http://localhost/shieldHer');

// Gmail App Password
define('MAIL_FROM',     'your_email@gmail.com');
define('MAIL_PASSWORD', 'your_16_digit_app_password');

// Twilio Credentials
define('TWILIO_SID',   'ACxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx');
define('TWILIO_TOKEN', 'xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx');
define('TWILIO_FROM',  '+1xxxxxxxxxx');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    die('Database connection failed: ' . $conn->connect_error);
}
$conn->set_charset("utf8mb4");