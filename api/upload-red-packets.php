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

    if (!isset($_FILES['red_packets']) || empty($_FILES['red_packets']['name'][0])) {
        send_json_response(false, null, 'no_files_uploaded');
    }

    $files = $_FILES['red_packets'];
    $uploaded_count = 0;
    $failed_count = 0;
    $errors = [];

    $qiniuAuth = new QiniuAuth(QINIU_ACCESS_KEY, QINIU_SECRET_KEY);
    $token = $qiniuAuth->uploadToken(QINIU_BUCKET);
    $uploadMgr = new UploadManager();

    $db_path = __DIR__ . '/../db/main.db';
    $db = new SQLite3($db_path);

    $db->exec('BEGIN');

    try {
        for ($i = 0; $i < count($files['name']); $i++) {
            if ($files['error'][$i] !== UPLOAD_ERR_OK) {
                $failed_count++;
                $errors[] = $files['name'][$i] . ': 上传错误';
                continue;
            }

            $file_tmp = $files['tmp_name'][$i];
            $file_name = $files['name'][$i];

            $check = getimagesize($file_tmp);
            if ($check === false) {
                $failed_count++;
                $errors[] = $file_name . ': 不是有效的图片';
                continue;
            }

            $key = 'user-redpackets/' . $user['id'] . '/' . uniqid('redpacket_', true) . '-' . $file_name;
            list($ret, $err) = $uploadMgr->putFile($token, $key, $file_tmp);

            if ($err !== null) {
                $failed_count++;
                $errors[] = $file_name . ': 七牛云上传失败';
                continue;
            }

            $qrcode_path = QINIU_DOMAIN . '/' . $key;

            $stmt = $db->prepare('INSERT INTO user_red_packets (user_id, qrcode_path) VALUES (:user_id, :qrcode_path)');
            if ($stmt === false) {
                throw new Exception("Failed to prepare statement: " . $db->lastErrorMsg());
            }

            $stmt->bindValue(':user_id', $user['id'], SQLITE3_INTEGER);
            $stmt->bindValue(':qrcode_path', $qrcode_path, SQLITE3_TEXT);
            $result = $stmt->execute();

            if (!$result) {
                $failed_count++;
                $errors[] = $file_name . ': 数据库保存失败';
                continue;
            }

            $uploaded_count++;
        }

        $db->exec('COMMIT');

        send_json_response(true, [
            'uploaded_count' => $uploaded_count,
            'failed_count' => $failed_count,
            'errors' => $errors
        ]);

    } catch (Exception $e) {
        $db->exec('ROLLBACK');
        throw $e;
    }

} catch (Exception $e) {
    send_json_response(false, null, $e->getMessage());
}
?>
