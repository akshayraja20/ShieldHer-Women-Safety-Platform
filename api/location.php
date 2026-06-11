<?php
require_once __DIR__ . '/../includes/functions.php';
startSession();
if (!isLoggedIn()) jsonResponse(['error' => 'Unauthorized'], 401);

$input    = json_decode(file_get_contents('php://input'), true);
$lat      = (float)($input['lat'] ?? 0);
$lng      = (float)($input['lng'] ?? 0);
$accuracy = isset($input['accuracy']) ? (float)$input['accuracy'] : null;
$uid      = (int)$_SESSION['user_id'];

if (!$lat || !$lng) jsonResponse(['error' => 'Invalid coordinates'], 400);

// Delete old location, insert new (upsert workaround)
$conn->query("DELETE FROM user_locations WHERE user_id=$uid");
$stmt = $conn->prepare("INSERT INTO user_locations (user_id, latitude, longitude, accuracy) VALUES (?,?,?,?)");
if ($stmt) {
    $stmt->bind_param("iddd", $uid, $lat, $lng, $accuracy);
    $stmt->execute();
}

jsonResponse(['success' => true, 'lat' => $lat, 'lng' => $lng]);
