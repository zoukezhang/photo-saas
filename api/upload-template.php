<?php
ob_start();
use Qiniu\Auth as QiniuAuth;
use Qiniu\Storage\UploadManager;

session_start();

ini_set('display_errors', 1);
error_reporting(E_ALL);

function send_json_response($success, $data = null, $error = null) {
    if (ob_get_length()) {
        ob_end_clean();
    }
    header('Content-Type: application/json');
    $response = ['success' => $success];
    if ($data) {
        $response['data'] = $data;
    }
    if ($error) {
        $response['error'] = $error;
    }
    echo json_encode($response);
    exit;
}

try {
    require_once __DIR__ . '/../vendor/autoload.php';
    require_once __DIR__ . '/../config.php';
    require_once __DIR__ . '/../functions.php';
    require_once __DIR__ . '/../Auth.php';

    check_ip_ban();

    $auth = new Auth();
    $user = $auth->requireLogin();

    if (!isset($_FILES['photo']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
        send_json_response(false, null, 'file_upload_error');
    }

    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $is_public = isset($_POST['is_public']) ? 1 : 0;
    $enable_red_packet = isset($_POST['enable_red_packet']) ? 1 : 0;

    if (empty($title)) {
        send_json_response(false, null, 'title_required');
    }

    $file = $_FILES['photo'];
    $check = getimagesize($file["tmp_name"]);
    if ($check === false) {
        send_json_response(false, null, 'not_an_image');
    }

    $qiniuAuth = new QiniuAuth(QINIU_ACCESS_KEY, QINIU_SECRET_KEY);
    $token = $qiniuAuth->uploadToken(QINIU_BUCKET);
    $uploadMgr = new UploadManager();

    $key = 'templates/' . uniqid('template_', true) . '-' . $file['name'];
    list($ret, $err) = $uploadMgr->putFile($token, $key, $file['tmp_name']);

    if ($err !== null) {
        send_json_response(false, null, 'qiniu_upload_failed');
    }

    $photo_url = QINIU_DOMAIN . '/' . $key;

    $db_path = __DIR__ . '/../db/main.db';
    $db = new SQLite3($db_path);

    $db->exec('BEGIN');

    try {
        $stmt = $db->prepare('INSERT INTO photo_templates (user_id, title, description, photo_url, is_public, enable_red_packet) VALUES (:user_id, :title, :description, :photo_url, :is_public, :enable_red_packet)');
        if ($stmt === false) {
            throw new Exception("Failed to prepare statement: " . $db->lastErrorMsg());
        }

        $stmt->bindValue(':user_id', $user['id'], SQLITE3_INTEGER);
        $stmt->bindValue(':title', $title, SQLITE3_TEXT);
        $stmt->bindValue(':description', $description, SQLITE3_TEXT);
        $stmt->bindValue(':photo_url', $photo_url, SQLITE3_TEXT);
        $stmt->bindValue(':is_public', $is_public, SQLITE3_INTEGER);
        $stmt->bindValue(':enable_red_packet', $enable_red_packet, SQLITE3_INTEGER);

        $result = $stmt->execute();

        if (!$result) {
            throw new Exception("Failed to insert template: " . $db->lastErrorMsg());
        }

        $template_id = $db->lastInsertRowID();

        $db->exec('COMMIT');

        send_json_response(true, [
            'template_id' => $template_id,
            'photo_url' => $photo_url
        ]);

    } catch (Exception $e) {
        $db->exec('ROLLBACK');
        throw $e;
    }

} catch (Exception $e) {
    send_json_response(false, null, $e->getMessage());
}
?>
