<?php
session_start();

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/Auth.php';

check_ip_ban();

$auth = new Auth();
$user = $auth->getCurrentUser();

$token = $_GET['token'] ?? null;
$error = $_GET['error'] ?? null;

if (!$token) {
    header('Location: /');
    exit;
}

$active_theme = get_active_theme();
$db_path = __DIR__ . '/db/main.db';
$db = new SQLite3($db_path);

$stmt = $db->prepare('SELECT p.*, u.personal_page_token as user_token FROM photos p LEFT JOIN users u ON p.user_id = u.id WHERE p.access_token = :token');
$stmt->bindValue(':token', $token, SQLITE3_TEXT);
$result = $stmt->execute();
$photo = $result->fetchArray(SQLITE3_ASSOC);

if (!$photo) {
    $error = 'photo_not_found';
}

$red_envelope_url = null;
if ($photo && $photo['user_id']) {
    $template_id = $photo['template_id'] ?? null;
    $mode = $photo['mode'] ?? '';
    
    // 检查是否应该显示红包
    $should_show_red_envelope = false;
    
    // 用户模板模式，从user_red_packets表中获取分配的红包
    if ($mode === 'user_template' && $template_id) {
        $stmt_user_red_packet = $db->prepare('SELECT qrcode_path FROM user_red_packets WHERE photo_id = :photo_id LIMIT 1');
        $stmt_user_red_packet->bindValue(':photo_id', $photo['id'], SQLITE3_INTEGER);
        $user_red_packet_result = $stmt_user_red_packet->execute();
        $user_red_packet = $user_red_packet_result->fetchArray(SQLITE3_ASSOC);
        
        if ($user_red_packet && !empty($user_red_packet['qrcode_path'])) {
            $should_show_red_envelope = true;
            $red_envelope_url = $user_red_packet['qrcode_path'];
        }
    }
}

$db->close();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>生成结果 - 合影系统</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 16px;
            padding: 40px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
        }
        h1 {
            text-align: center;
            color: #2d3748;
            margin-bottom: 30px;
        }
        .result-image {
            width: 100%;
            max-width: 600px;
            margin: 0 auto 30px;
            display: block;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
        .red-envelope {
            text-align: center;
            margin: 30px 0;
            padding: 20px;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            border-radius: 12px;
        }
        .red-envelope h2 {
            color: #e53e3e;
            margin-bottom: 15px;
        }
        .red-envelope img {
            max-width: 200px;
            margin: 0 auto;
            display: block;
        }
        .actions {
            text-align: center;
            margin-top: 30px;
        }
        .btn {
            display: inline-block;
            padding: 12px 24px;
            margin: 0 10px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
        }
        .btn-secondary {
            background: white;
            color: #667eea;
            border: 2px solid #667eea;
        }
        .btn-secondary:hover {
            background: #667eea;
            color: white;
        }
        .error {
            background: #fed7d7;
            color: #c53030;
            padding: 20px;
            border-radius: 12px;
            text-align: center;
            margin-bottom: 20px;
        }
        .error h2 {
            color: #c53030;
            margin-bottom: 10px;
        }
    </style>
</head>
<body>
    <div class="container">
        <?php if ($error): ?>
            <div class="error">
                <h2>出错了</h2>
                <p>
                    <?php
                    $error_messages = [
                        'photo_not_found' => '照片不存在或已被删除',
                        'network_error' => '网络错误，请重试',
                        'unknown_error' => '未知错误'
                    ];
                    echo $error_messages[$error] ?? '生成失败';
                    ?>
                </p>
            </div>
        <?php elseif ($photo): ?>
            <h1>合影生成成功！</h1>
            
            <img src="<?php echo htmlspecialchars($photo['generated_image_path']); ?>" alt="生成的照片" class="result-image">
            
            <?php if ($red_envelope_url): ?>
                <div class="red-envelope">
                    <h2>🎉 恭喜您获得红包！</h2>
                    <img src="<?php echo htmlspecialchars($red_envelope_url); ?>" alt="红包二维码">
                    <p style="margin-top: 15px; color: #4a5568;">扫描二维码领取您的红包</p>
                </div>
            <?php endif; ?>
            
            <div class="actions">
                <a href="/personal_album.php?token=<?php echo htmlspecialchars($photo['user_token']); ?>" class="btn btn-primary">查看我的相册</a>
                <a href="/personal_page.php?token=<?php echo htmlspecialchars($photo['user_token']); ?>" class="btn btn-secondary">返回个人主页</a>
            </div>
        <?php else: ?>
            <div class="error">
                <h2>出错了</h2>
                <p>照片不存在或已被删除</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
