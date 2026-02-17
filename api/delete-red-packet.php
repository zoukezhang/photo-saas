<?php
ob_start();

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
    require_once __DIR__ . '/../functions.php';
    require_once __DIR__ . '/../Auth.php';

    check_ip_ban();

    $auth = new Auth();
    $user = $auth->requireLogin();

    $red_packet_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

    if ($red_packet_id <= 0) {
        send_json_response(false, null, 'invalid_red_packet_id');
    }

    $db_path = __DIR__ . '/../db/main.db';
    $db = new SQLite3($db_path);

    $stmt = $db->prepare('SELECT * FROM user_red_packets WHERE id = :id AND user_id = :user_id');
    $stmt->bindValue(':id', $red_packet_id, SQLITE3_INTEGER);
    $stmt->bindValue(':user_id', $user['id'], SQLITE3_INTEGER);
    $result = $stmt->execute();
    $red_packet = $result->fetchArray(SQLITE3_ASSOC);

    if (!$red_packet) {
        send_json_response(false, null, 'red_packet_not_found');
    }

    if ($red_packet['is_used']) {
        send_json_response(false, null, 'red_packet_already_used');
    }

    $stmt_delete = $db->prepare('DELETE FROM user_red_packets WHERE id = :id');
    $stmt_delete->bindValue(':id', $red_packet_id, SQLITE3_INTEGER);
    $result_delete = $stmt_delete->execute();

    if (!$result_delete) {
        send_json_response(false, null, 'delete_failed');
    }

    $db->close();

    send_json_response(true);

} catch (Exception $e) {
    send_json_response(false, null, $e->getMessage());
}
?>
