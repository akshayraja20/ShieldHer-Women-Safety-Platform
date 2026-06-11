<?php
require_once __DIR__ . '/../includes/functions.php';
startSession();
if (!isLoggedIn()) jsonResponse(['error' => 'Unauthorized'], 401);

$input = json_decode(file_get_contents('php://input'), true);
$lat   = isset($input['lat']) ? (float)$input['lat'] : null;
$lng   = isset($input['lng']) ? (float)$input['lng'] : null;
$uid   = (int)$_SESSION['user_id'];

// Save panic alert in DB
$stmt = $conn->prepare("INSERT INTO panic_alerts (user_id, latitude, longitude) VALUES (?, ?, ?)");
if ($stmt) { $stmt->bind_param("idd", $uid, $lat, $lng); $stmt->execute(); }

// Get user info
$user     = currentUser($conn);
$contacts = $conn->query("SELECT * FROM emergency_contacts WHERE user_id=$uid")->fetch_all(MYSQLI_ASSOC);

$emailSent = 0;
$callMade  = 0;

foreach ($contacts as $c) {
    // Email alert
    if (!empty($c['email'])) {
        sendPanicEmail($c['email'], $c['name'], $user['name'], $lat, $lng);
        $emailSent++;
    }

    // Call on contact's phone number
    if (!empty($c['phone'])) {
        // Clean number - remove spaces, dashes, brackets
        $phone = preg_replace('/[^0-9+]/', '', $c['phone']);

        // Add +91 if not already there
        if (substr($phone, 0, 1) !== '+') {
            $phone = '+91' . ltrim($phone, '0');
        }

        $called = makeTwilioCall($phone, $user['name']);
        if ($called) $callMade++;
    }
}

jsonResponse([
    'success'           => true,
    'contacts_notified' => $emailSent,
    'calls_made'        => $callMade,
    'message'           => "Alert sent! Emails: {$emailSent}, Calls: {$callMade}"
]);

function makeTwilioCall($toNumber, $userName) {
    $sid   = TWILIO_SID;
    $token = TWILIO_TOKEN;
    $from  = TWILIO_FROM;

    $twiml = '<Response>
        <Say language="en-IN" voice="alice">
            Emergency Alert! ' . htmlspecialchars($userName) . ' has pressed the panic button and may be in danger. Please contact them immediately. This is an automated alert from ShieldHer Safety App.
        </Say>
        <Pause length="1"/>
        <Say language="en-IN" voice="alice">
            I repeat. Emergency Alert. Please contact ' . htmlspecialchars($userName) . ' immediately.
        </Say>
    </Response>';

    $url  = "https://api.twilio.com/2010-04-01/Accounts/{$sid}/Calls.json";
    $data = http_build_query([
        'To'    => $toNumber,
        'From'  => $from,
        'Twiml' => $twiml,
    ]);

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_USERPWD, "{$sid}:{$token}");
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 201) {
        error_log('Twilio Call Error: ' . $response);
        return false;
    }
    return true;
}
