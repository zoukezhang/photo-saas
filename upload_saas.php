<?php
ob_start();
use Qiniu\Auth as QiniuAuth;
use Qiniu\Storage\UploadManager;

session_start();

ini_set('display_errors', 1);
error_reporting(E_ALL);
ini_set('max_execution_time', 300);
ini_set('upload_max_filesize', '20M');
ini_set('post_max_size', '20M');
ini_set('max_input_time', '300');

function handle_fatal_error() {
    $error = error_get_last();
    if ($error !== null && in_array($error['type'], [E_ERROR, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR, E_PARSE])) {
        $buffer = ob_get_clean();
        send_json_error(
            'fatal_error', 
            [
                'message' => $error['message'],
                'file' => $error['file'],
                'line' => $error['line']
            ],
            $buffer
        );
    }
}
register_shutdown_function('handle_fatal_error');

function send_json_error($error_code, $details = null, $debug_output = null) {
    if (ob_get_length()) {
        ob_end_clean();
    }
    header('Content-Type: application/json');
    $response = ['success' => false, 'error' => $error_code];
    if ($details) {
        $response['details'] = $details;
    }
    if ($debug_output) {
        $response['debug_output'] = $debug_output;
    }
    echo json_encode($response);
    exit;
}

try {
    require 'vendor/autoload.php';
    require 'config.php';
    require 'functions.php';
    require 'Auth.php';
    $prompts = require 'config/prompts.php';
    
    check_ip_ban();

    // 连接数据库
    $db_path = __DIR__ . '/db/main.db';
    $db = new SQLite3($db_path);

    $auth = new Auth();
    $user = $auth->getCurrentUser();

    // 检查是否从个人主页访问
    $from_personal_page = isset($_POST['personal_page']) || isset($_GET['personal_page']);
    
    // 如果是从个人主页访问，获取用户ID
    $personal_page_user_id = isset($_POST['user_id']) ? (int)$_POST['user_id'] : null;
    
    // 如果是从个人主页访问且提供了用户ID，直接使用该用户
    if ($from_personal_page && $personal_page_user_id) {
        $stmt = $db->prepare('SELECT * FROM users WHERE id = :id');
        $stmt->bindValue(':id', $personal_page_user_id, SQLITE3_INTEGER);
        $result = $stmt->execute();
        $user = $result->fetchArray(SQLITE3_ASSOC);
    }
    
    // 如果不是从个人主页访问且用户未登录，则要求登录
    if (!$user && !$from_personal_page) {
        send_json_error('not_logged_in');
    }
    
    // 如果是从个人主页访问且用户未登录，创建临时用户
    if (!$user && $from_personal_page) {
        $device_id = 'temp_' . bin2hex(random_bytes(8));
        $user = [
            'id' => null,
            'device_id' => $device_id,
            'email' => null
        ];
    }

    if (!isset($_POST["submit"]) || !isset($_FILES['user-photo'])) {
        send_json_error('invalid_request');
    }

    $mode = $_POST['mode'] ?? 'user_template';
    $template_id = $_POST['template_id'] ?? '';

    $file = $_FILES['user-photo'];

    if (empty($_FILES['user-photo']) || $_FILES['user-photo']['error'] !== UPLOAD_ERR_OK) {
        send_json_error('file_upload_error', ['php_error_code' => $_FILES['user-photo']['error'] ?? 'file_array_empty']);
    }
    $check = getimagesize($file["tmp_name"]);
    if($check === false) {
        send_json_error('not_an_image');
    }

    $qiniuAuth = new QiniuAuth(QINIU_ACCESS_KEY, QINIU_SECRET_KEY);
    $token = $qiniuAuth->uploadToken(QINIU_BUCKET);
    $uploadMgr = new UploadManager();
    
    $key = 'uploads/' . uniqid('user_', true) . '-' . $file['name'];
    list($ret, $err) = $uploadMgr->putFile($token, $key, $file['tmp_name']);

    if ($err !== null) {
        send_json_error('qiniu_upload_failed');
    }
    $user_photo_url = QINIU_DOMAIN . '/' . $key;

    $template_photo_url = '';
    if ($mode === 'user_template' && $template_id) {
        $stmt = $db->prepare('SELECT photo_url FROM photo_templates WHERE id = :id AND is_public = 1');
        $stmt->bindValue(':id', $template_id, SQLITE3_INTEGER);
        $result = $stmt->execute();
        $template = $result->fetchArray(SQLITE3_ASSOC);
        
        if ($template) {
            $template_photo_url = $template['photo_url'];
        } else {
            send_json_error('template_not_found');
        }
    } elseif ($mode !== 'festival' && $mode !== 'user_template') {
        send_json_error('invalid_mode');
    }

    if ($mode === 'festival') {
        $festival = $_POST['festival'] ?? '';
        $festival_style = $_POST['festival_style'] ?? '';
        
        if (!$festival || !$festival_style) {
            send_json_error('invalid_festival');
        }
        
        if (!isset($prompts['festivals'][$festival]) || !isset($prompts['festivals'][$festival]['festival_styles'][$festival_style])) {
            send_json_error('invalid_festival');
        }
        
        $user_prompt = $prompts['festivals'][$festival]['festival_styles'][$festival_style]['prompt'];

        $post_data = json_encode([
            'model' => DOUBAO_MODEL,
            'prompt' => $user_prompt,
            'image' => [$user_photo_url],
            'response_format' => 'url',
            'size' => '2048x2048',
            'stream' => false,
            'watermark' => true,
            'enhancement' => [
                'face_fusion' => true
            ]
        ]);

        $ch = curl_init(DOUBAO_API_URL);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $post_data);
        curl_setopt($ch, CURLOPT_TIMEOUT, 60);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . DOUBAO_API_KEY
        ]);

        $response = curl_exec($ch);
        $result_data = json_decode($response, true);

        if (!$result_data || !isset($result_data['data'][0]['url'])) {
            send_json_error('ai_generation_failed');
        }
        $generated_image_url = $result_data['data'][0]['url'];

        $generated_image_content = file_get_contents($generated_image_url);
        $final_key = 'done/' . uniqid('final_festival_', true) . '.jpg';
        list($ret_final, $err_final) = $uploadMgr->put($token, $final_key, $generated_image_content);

        if ($err_final !== null) {
            send_json_error('qiniu_final_upload_failed');
        }
        $final_image_url = QINIU_DOMAIN . '/' . $final_key;

        try {
            $db->exec('BEGIN');
            $access_token = bin2hex(random_bytes(16));
            
            $stmt_photo = $db->prepare('INSERT INTO photos (user_id, device_id, original_image_path, generated_image_path, is_public, mode, prompt, access_token, festival, festival_style) VALUES (:user_id, :device_id, :orig_path, :gen_path, 0, :mode, :prompt, :access_token, :festival, :festival_style)');
            if ($stmt_photo === false) {
                throw new Exception("Failed to prepare photo statement: " . $db->lastErrorMsg());
            }
            
            if ($user['id'] !== null) {
                $stmt_photo->bindValue(':user_id', $user['id'], SQLITE3_INTEGER);
            } else {
                $stmt_photo->bindValue(':user_id', null, SQLITE3_NULL);
            }
            
            $stmt_photo->bindValue(':device_id', $user['device_id'], SQLITE3_TEXT);
            $stmt_photo->bindValue(':orig_path', $user_photo_url, SQLITE3_TEXT);
            $stmt_photo->bindValue(':gen_path', $final_image_url, SQLITE3_TEXT);
            $stmt_photo->bindValue(':mode', $mode, SQLITE3_TEXT);
            $stmt_photo->bindValue(':prompt', $user_prompt, SQLITE3_TEXT);
            $stmt_photo->bindValue(':access_token', $access_token, SQLITE3_TEXT);
            $stmt_photo->bindValue(':festival', $festival, SQLITE3_TEXT);
            $stmt_photo->bindValue(':festival_style', $festival_style, SQLITE3_TEXT);
            $stmt_photo->execute();
            $photo_id = $db->lastInsertRowID();

            $db->exec('COMMIT');
        } catch (Exception $e) {
            $db->exec('ROLLBACK');
            error_log("Festival DB Error: " . $e->getMessage());
            send_json_error('database_error', ['details' => $e->getMessage()]);
        }

        if (ob_get_length()) {
            ob_end_clean();
        }
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'redirect_url' => 'result_saas.php?token=' . $access_token]);
        exit;

    } else if ($mode === 'user_template') {
        $photo_festival = $_POST['photo_festival'] ?? 'spring_festival';
        $photo_style = $_POST['photo_style'] ?? 'classic';
        
        $debug_info = [
            'mode' => $mode,
            'photo_festival' => $photo_festival,
            'photo_style' => $photo_style,
            'festivals_keys' => array_keys($prompts['festivals']),
            'photo_festival_exists' => isset($prompts['festivals'][$photo_festival]),
            'photo_styles_exists' => isset($prompts['festivals'][$photo_festival]['photo_styles']),
            'template_id' => $template_id,
            'template_photo_url' => $template_photo_url
        ];
        
        if (!isset($prompts['festivals'][$photo_festival])) {
            send_json_error('invalid_photo_style', array_merge($debug_info, ['error_reason' => 'photo_festival_not_found']));
        }
        
        if (!isset($prompts['festivals'][$photo_festival]['photo_styles'])) {
            send_json_error('invalid_photo_style', array_merge($debug_info, ['error_reason' => 'photo_styles_not_found']));
        }
        
        if (!isset($prompts['festivals'][$photo_festival]['photo_styles'][$photo_style])) {
            send_json_error('invalid_photo_style', array_merge($debug_info, [
                'error_reason' => 'photo_style_not_found',
                'available_styles' => array_keys($prompts['festivals'][$photo_festival]['photo_styles'])
            ]));
        }
        
        $user_prompt = $prompts['festivals'][$photo_festival]['photo_styles'][$photo_style]['prompt'];

        // 准备图片数组：包含用户照片和模板照片
        $images = [$user_photo_url];
        if ($template_photo_url) {
            $images[] = $template_photo_url;
        }

        $post_data = json_encode([
            'model' => DOUBAO_MODEL,
            'prompt' => $user_prompt,
            'image' => $images,
            'response_format' => 'url',
            'size' => '2048x2048',
            'stream' => false,
            'watermark' => true,
            'enhancement' => [
                'face_fusion' => true
            ]
        ]);

        $ch = curl_init(DOUBAO_API_URL);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $post_data);
        curl_setopt($ch, CURLOPT_TIMEOUT, 60);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . DOUBAO_API_KEY
        ]);

        $response = curl_exec($ch);
        $result_data = json_decode($response, true);

        if (!$result_data || !isset($result_data['data'][0]['url'])) {
            send_json_error('ai_generation_failed');
        }
        $generated_image_url = $result_data['data'][0]['url'];

        $generated_image_content = file_get_contents($generated_image_url);
        $final_key = 'done/' . uniqid('final_chief_', true) . '.jpg';
        list($ret_final, $err_final) = $uploadMgr->put($token, $final_key, $generated_image_content);

        if ($err_final !== null) {
            send_json_error('qiniu_final_upload_failed');
        }
        $final_image_url = QINIU_DOMAIN . '/' . $final_key;

        $is_public = isset($_POST['is_public']) ? 1 : 0;

        $red_envelope = null;

        try {
            $db->exec('BEGIN');

            // 用户模板模式：从模板创建者的红包库中分配红包
            if ($mode === 'user_template' && $template_id && $user['id'] !== null) {
                // 检查模板是否启用了红包功能
                $stmt_template = $db->prepare('SELECT user_id, enable_red_packet FROM photo_templates WHERE id = :id');
                $stmt_template->bindValue(':id', $template_id, SQLITE3_INTEGER);
                $template_result = $stmt_template->execute();
                $template = $template_result->fetchArray(SQLITE3_ASSOC);
                
                if ($template && isset($template['enable_red_packet']) && $template['enable_red_packet']) {
                    $template_user_id = $template['user_id'];
                    
                    // 从模板创建者的红包库中随机选择一个未使用的红包
                    $stmt_user_red_packet = $db->prepare('SELECT id, qrcode_path FROM user_red_packets WHERE user_id = :template_user_id AND is_used = 0 ORDER BY RANDOM() LIMIT 1');
                    $stmt_user_red_packet->bindValue(':template_user_id', $template_user_id, SQLITE3_INTEGER);
                    $user_red_packet = ($stmt_user_red_packet->execute())->fetchArray(SQLITE3_ASSOC);
                    
                    if ($user_red_packet) {
                        // 更新红包使用状态
                        $stmt_update_red_packet = $db->prepare('UPDATE user_red_packets SET is_used = 1, template_id = :template_id, photo_id = :photo_id, used_at = CURRENT_TIMESTAMP WHERE id = :id');
                        $stmt_update_red_packet->bindValue(':template_id', $template_id, SQLITE3_INTEGER);
                        $stmt_update_red_packet->bindValue(':photo_id', null, SQLITE3_NULL);
                        $stmt_update_red_packet->bindValue(':id', $user_red_packet['id'], SQLITE3_INTEGER);
                        $stmt_update_red_packet->execute();
                        
                        $red_envelope = $user_red_packet;
                    }
                }
            }

            $access_token = bin2hex(random_bytes(16));
            
            $stmt_photo = $db->prepare('INSERT INTO photos (user_id, device_id, original_image_path, generated_image_path, is_public, mode, prompt, access_token, template_id) VALUES (:user_id, :device_id, :orig_path, :gen_path, :is_public, :mode, :prompt, :access_token, :template_id)');
            if ($stmt_photo === false) {
                throw new Exception("Failed to prepare photo statement: " . $db->lastErrorMsg());
            }
            
            // 处理NULL user_id
            if ($user['id'] !== null) {
                $stmt_photo->bindValue(':user_id', $user['id'], SQLITE3_INTEGER);
            } else {
                $stmt_photo->bindValue(':user_id', null, SQLITE3_NULL);
            }
            
            $stmt_photo->bindValue(':device_id', $user['device_id'], SQLITE3_TEXT);
            $stmt_photo->bindValue(':orig_path', $user_photo_url, SQLITE3_TEXT);
            $stmt_photo->bindValue(':gen_path', $final_image_url, SQLITE3_TEXT);
            $stmt_photo->bindValue(':is_public', $is_public, SQLITE3_INTEGER);
            $stmt_photo->bindValue(':mode', $mode, SQLITE3_TEXT);
            $stmt_photo->bindValue(':prompt', $user_prompt, SQLITE3_TEXT);
            $stmt_photo->bindValue(':access_token', $access_token, SQLITE3_TEXT);
            $stmt_photo->bindValue(':template_id', $template_id ? $template_id : null, SQLITE3_INTEGER);
            $stmt_photo->execute();
            $photo_id = $db->lastInsertRowID();

            // 如果分配了用户红包，更新photo_id
            if ($red_envelope && isset($red_envelope['id'])) {
                $stmt_update_photo_id = $db->prepare('UPDATE user_red_packets SET photo_id = :photo_id WHERE id = :id');
                $stmt_update_photo_id->bindValue(':photo_id', $photo_id, SQLITE3_INTEGER);
                $stmt_update_photo_id->bindValue(':id', $red_envelope['id'], SQLITE3_INTEGER);
                $stmt_update_photo_id->execute();
            }

            $db->exec('COMMIT');
        } catch (Exception $e) {
            $db->exec('ROLLBACK');
            error_log("Database transaction failed: " . $e->getMessage());
            send_json_error('database_error', ['details' => $e->getMessage()]);
        }

        $_SESSION['final_image_url'] = $final_image_url;
        $_SESSION['red_envelope_url'] = $red_envelope ? $red_envelope['qrcode_path'] : null;
        $_SESSION['mode'] = $mode;

        if (ob_get_length()) {
            ob_end_clean();
        }
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'redirect_url' => 'result_saas.php?token=' . $access_token]);
        exit;
    }

    $db->close();

} catch (Throwable $e) {
    $buffer = ob_get_clean();
    send_json_error('script_exception', ['message' => $e->getMessage(), 'file' => $e->getFile(), 'line' => $e->getLine()], $buffer);
}
?>
