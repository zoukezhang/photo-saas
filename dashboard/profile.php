<?php
session_start();
require_once __DIR__ . '/../Auth.php';
require_once __DIR__ . '/../functions.php';

check_ip_ban();

$auth = new Auth();
$user = $auth->requireLogin();

$db_path = __DIR__ . '/../db/main.db';
$db = new SQLite3($db_path);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $name = trim($_POST['name'] ?? '');
        $avatar_url = trim($_POST['avatar_url'] ?? '');

        if (empty($name)) {
            $error = '昵称不能为空';
        } else {
            $result = $auth->updateProfile($user['id'], [
                'name' => $name,
                'avatar_url' => $avatar_url ?: null
            ]);

            if ($result['success']) {
                $_SESSION['user_name'] = $name;
                $_SESSION['user_avatar'] = $avatar_url;
                $success = '个人信息已更新';
            } else {
                $error = '更新失败：' . ($result['error'] ?? '未知错误');
            }
        }
    }

    if ($action === 'change_password') {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if ($new_password !== $confirm_password) {
            $error = '两次输入的密码不一致';
        } else {
            $result = $auth->changePassword($user['id'], $current_password, $new_password);

            if ($result['success']) {
                $success = '密码已修改，请重新登录';
            } else {
                $error_messages = [
                    'invalid_current_password' => '当前密码错误',
                    'weak_password' => '新密码长度至少为8个字符',
                    'database_error' => '修改失败，请稍后重试'
                ];
                $error = $error_messages[$result['error']] ?? '修改失败';
            }
        }
    }
}

$active_theme = get_active_theme();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>个人中心 - 合影系统</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background: #f7fafc;
            min-height: 100vh;
        }
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .header h1 {
            margin: 0;
            font-size: 24px;
        }
        .nav-links {
            display: flex;
            gap: 20px;
        }
        .nav-links a {
            color: white;
            text-decoration: none;
            font-weight: 500;
        }
        .nav-links a:hover {
            text-decoration: underline;
        }
        .container {
            max-width: 800px;
            margin: 40px auto;
            padding: 0 20px;
        }
        .card {
            background: white;
            border-radius: 12px;
            padding: 30px;
            margin-bottom: 20px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
        .card h2 {
            margin: 0 0 20px 0;
            color: #2d3748;
            font-size: 20px;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 10px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            color: #4a5568;
            font-weight: 500;
        }
        input {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 15px;
            transition: all 0.3s ease;
        }
        input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        button {
            padding: 12px 24px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
        }
        .error {
            background: #fed7d7;
            color: #c53030;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        .success {
            background: #c6f6d5;
            color: #22543d;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        .info-item {
            display: flex;
            padding: 12px 0;
            border-bottom: 1px solid #e2e8f0;
        }
        .info-item:last-child {
            border-bottom: none;
        }
        .info-label {
            width: 120px;
            color: #718096;
            font-weight: 500;
        }
        .info-value {
            color: #2d3748;
            flex: 1;
        }
        .avatar-preview {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            color: #667eea;
            margin-bottom: 15px;
            overflow: hidden;
        }
        .avatar-preview img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>个人中心</h1>
        <div class="nav-links">
            <a href="/dashboard/">我的主页</a>
            <a href="/auth/logout.php">退出</a>
        </div>
    </div>

    <div class="container">
        <?php if (isset($success)): ?>
            <div class="success"><?php echo $success; ?></div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="card">
            <h2>账户信息</h2>
            <div class="info-item">
                <div class="info-label">邮箱</div>
                <div class="info-value"><?php echo htmlspecialchars($user['email']); ?></div>
            </div>
            <div class="info-item">
                <div class="info-label">昵称</div>
                <div class="info-value"><?php echo htmlspecialchars($user['name']); ?></div>
            </div>
            <div class="info-item">
                <div class="info-label">注册时间</div>
                <div class="info-value"><?php echo date('Y-m-d H:i:s', strtotime($user['created_at'])); ?></div>
            </div>
            <div class="info-item">
                <div class="info-label">最后登录</div>
                <div class="info-value"><?php echo $user['last_login_at'] ? date('Y-m-d H:i:s', strtotime($user['last_login_at'])) : '首次登录'; ?></div>
            </div>
        </div>

        <div class="card">
            <h2>编辑资料</h2>
            <form method="POST">
                <input type="hidden" name="action" value="update_profile">
                
                <div style="display: flex; align-items: center; margin-bottom: 20px;">
                    <div class="avatar-preview">
                        <?php if ($user['avatar_url']): ?>
                            <img src="<?php echo htmlspecialchars($user['avatar_url']); ?>" alt="头像">
                        <?php else: ?>
                            <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                        <?php endif; ?>
                    </div>
                    <div style="flex: 1; margin-left: 20px;">
                        <div class="form-group">
                            <label for="avatar_url">头像URL</label>
                            <input type="url" id="avatar_url" name="avatar_url" value="<?php echo htmlspecialchars($user['avatar_url'] ?? ''); ?>" placeholder="https://example.com/avatar.jpg">
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="name">昵称</label>
                    <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                </div>
                
                <button type="submit">保存更改</button>
            </form>
        </div>

        <div class="card">
            <h2>修改密码</h2>
            <form method="POST">
                <input type="hidden" name="action" value="change_password">
                
                <div class="form-group">
                    <label for="current_password">当前密码</label>
                    <input type="password" id="current_password" name="current_password" required>
                </div>
                
                <div class="form-group">
                    <label for="new_password">新密码</label>
                    <input type="password" id="new_password" name="new_password" required>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">确认新密码</label>
                    <input type="password" id="confirm_password" name="confirm_password" required>
                </div>
                
                <button type="submit">修改密码</button>
            </form>
        </div>
    </div>
</body>
</html>
