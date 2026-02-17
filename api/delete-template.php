<?php
session_start();

require_once __DIR__ . '/../functions.php';
require_once __DIR__ . '/../Auth.php';

check_ip_ban();

$auth = new Auth();
$user = $auth->requireLogin();

header('Content-Type: application/json');

try {
    $template_id = $_GET['id'] ?? $_POST['id'] ?? 0;

    if (!$template_id) {
        echo json_encode(['success' => false, 'error' => 'invalid_template_id']);
        exit;
    }

    $db_path = __DIR__ . '/../db/main.db';
    $db = new SQLite3($db_path);

    $stmt = $db->prepare('SELECT user_id, photo_url FROM photo_templates WHERE id = :id');
    $stmt->bindValue(':id', $template_id, SQLITE3_INTEGER);
    $result = $stmt->execute();
    $template = $result->fetchArray(SQLITE3_ASSOC);

    if (!$template || $template['user_id'] != $user['id']) {
        echo json_encode(['success' => false, 'error' => 'not_owner']);
        exit;
    }

    $db->exec('BEGIN');

    try {
        $stmt = $db->prepare('DELETE FROM photo_templates WHERE id = :id');
        $stmt->bindValue(':id', $template_id, SQLITE3_INTEGER);
        $stmt->execute();

        $db->exec('COMMIT');

        echo json_encode(['success' => true]);

    } catch (Exception $e) {
        $db->exec('ROLLBACK');
        throw $e;
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
