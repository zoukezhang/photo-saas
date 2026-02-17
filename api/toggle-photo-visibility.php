<?php
session_start();
require_once __DIR__ . '/../Auth.php';
require_once __DIR__ . '/../functions.php';

check_ip_ban();

$auth = new Auth();
$user = $auth->requireLogin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'invalid_method']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$photo_id = $input['photo_id'] ?? null;
$is_public = $input['is_public'] ?? null;

if (!$photo_id || $is_public === null) {
    echo json_encode(['success' => false, 'error' => 'missing_parameters']);
    exit;
}

$db_path = __DIR__ . '/../db/main.db';
$db = new SQLite3($db_path);

$stmt = $db->prepare('SELECT id FROM photos WHERE id = :photo_id AND user_id = :user_id');
$stmt->bindValue(':photo_id', $photo_id, SQLITE3_INTEGER);
$stmt->bindValue(':user_id', $user['id'], SQLITE3_INTEGER);
$result = $stmt->execute();
$photo = $result->fetchArray(SQLITE3_ASSOC);

if (!$photo) {
    $db->close();
    echo json_encode(['success' => false, 'error' => 'photo_not_found']);
    exit;
}

$stmt = $db->prepare('UPDATE photos SET is_public = :is_public WHERE id = :photo_id AND user_id = :user_id');
$stmt->bindValue(':is_public', $is_public, SQLITE3_INTEGER);
$stmt->bindValue(':photo_id', $photo_id, SQLITE3_INTEGER);
$stmt->bindValue(':user_id', $user['id'], SQLITE3_INTEGER);

if ($stmt->execute()) {
    $db->close();
    echo json_encode(['success' => true]);
} else {
    $db->close();
    echo json_encode(['success' => false, 'error' => 'database_error']);
}
?>
