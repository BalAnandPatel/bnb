<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/include/db.php';

$sponsor_code = trim($_GET['sponsor_id'] ?? '');

if ($sponsor_code === '') {
    echo json_encode(['status'=>'not_found']);
    exit;
}

$sql = "SELECT id, user_code, name FROM users WHERE user_code = ? LIMIT 1";
$stmt = $conn->prepare($sql);

if (!$stmt) {
    echo json_encode(['status'=>'error','msg'=>'prepare failed']);
    exit;
}

$stmt->bind_param("s", $sponsor_code);
$stmt->execute();
$stmt->bind_result($id, $user_code, $name);

if ($stmt->fetch()) {
    echo json_encode([
        'status' => 'success',
        'id' => $id,
        'user_code' => $user_code,
        'name' => $name
    ]);
} else {
    echo json_encode(['status'=>'not_found']);
}

$stmt->close();
