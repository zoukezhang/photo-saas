<?php
session_start();
require_once __DIR__ . '/../Auth.php';
require_once __DIR__ . '/../functions.php';

check_ip_ban();

$auth = new Auth();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';

    $result = $auth->createPasswordResetToken($email);

    if ($result['success']) {
        $token = $result['token'];
        $reset_url = "http://" . $_SERVER['HTTP_HOST'] . "/auth/reset-password.php?token=" . $token;
        
        $message = "密码重置链接已生成（实际应用中应通过邮件发送）：<br><br>";
        $message .= "<a href='$reset_url' target='_blank'>$reset_url</a>";
        
        $success = true;
    } else {
        $error = $result['error'];
    }
}

if (isset($_GET['token'])) {
    $token = $_GET['token'];
    $reset_mode = true;
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>忘记密码 - 合影系统</title>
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
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .container {
            background: white;
            border-radius: 16px;
            padding: 40px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            max-width: 400px;
            width: 100%;
        }
        h1 {
            text-align: center;
            color: #2d3748;
            margin-bottom: 20px;
            font-size: 28px;
        }
        p {
            color: #4a5568;
            margin-bottom: 20px;
            line-height: 1.6;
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
            border-radius: 10px;
            font-size: 15px;
            transition: all 0.3s ease;
        }
        input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        button {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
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
            word-break: break-all;
        }
        .back-link {
            text-align: center;
            margin-top: 20px;
        }
        .back-link a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="container">
        <?php if (isset($reset_mode)): ?>
            <h1>重置密码</h1>
            <p>请输入您的新密码</p>
            
            <?php if (isset($error)): ?>
                <div class="error">
                    <?php
                    $error_messages = [
                        'invalid_token' => '重置链接无效或已过期',
                        'token_used' => '该重置链接已被使用',
                        'weak_password' => '密码长度至少为8个字符',
                        'database_error' => '重置失败，请稍后重试'
                    ];
                    echo $error_messages[$error] ?? '重置失败';
                    ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="/auth/reset-password.php">
                <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                
                <div class="form-group">
                    <label for="new_password">新密码</label>
                    <input type="password" id="new_password" name="new_password" required>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">确认密码</label>
                    <input type="password" id="confirm_password" name="confirm_password" required>
                </div>
                
                <button type="submit">重置密码</button>
            </form>
        <?php else: ?>
            <h1>忘记密码</h1>
            <p>请输入您的邮箱地址，我们将发送密码重置链接给您</p>
            
            <?php if (isset($success)): ?>
                <div class="success">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
                <div class="error">
                    <?php
                    $error_messages = [
                        'user_not_found' => '该邮箱未注册'
                    ];
                    echo $error_messages[$error] ?? '发送失败';
                    ?>
                </div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="form-group">
                    <label for="email">邮箱地址</label>
                    <input type="email" id="email" name="email" required>
                </div>
                
                <button type="submit">发送重置链接</button>
            </form>
        <?php endif; ?>
        
        <div class="back-link">
            <a href="/auth/login.php">返回登录</a>
        </div>
    </div>
</body>
</html>
