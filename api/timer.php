<?php
require_once __DIR__ . '/../includes/functions.php';
startSession();
if (!isLoggedIn()) jsonResponse(['error' => 'Unauthorized'], 401);

$uid   = (int)$_SESSION['user_id'];
$input = json_decode(file_get_contents('php://input'), true);

if (($input['action'] ?? '') === 'complete') {
    $conn->query("UPDATE safety_timers SET status='completed' WHERE user_id=$uid AND status='active'");
    jsonResponse(['success' => true, 'message' => 'You are marked as safe!']);
}

jsonResponse(['error' => 'Invalid action'], 400);
