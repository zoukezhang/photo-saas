<?php
session_start();
require_once __DIR__ . '/../Auth.php';
require_once __DIR__ . '/../functions.php';

check_ip_ban();

$auth = new Auth();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $name = $_POST['name'] ?? '';
    $agree_terms = isset($_POST['agree_terms']) && $_POST['agree_terms'] === '1';

    if (!$agree_terms) {
        $error = 'must_agree_terms';
    } else {
        $result = $auth->register($email, $password, $name);

        if ($result['success']) {
            header('Location: /auth/login.php?registered=1');
            exit;
        } else {
            $error = $result['error'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>注册 - 合影系统</title>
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
            margin-bottom: 30px;
            font-size: 28px;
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
        .login-link {
            text-align: center;
            margin-top: 20px;
            color: #4a5568;
        }
        .login-link a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }
        .login-link a:hover {
            text-decoration: underline;
        }
        .terms-checkbox {
            margin-bottom: 20px;
        }
        .terms-checkbox label {
            display: flex;
            align-items: flex-start;
            font-weight: 400;
            font-size: 14px;
            line-height: 1.5;
        }
        .terms-checkbox input[type="checkbox"] {
            width: auto;
            margin-right: 8px;
            margin-top: 3px;
        }
        .terms-checkbox a {
            color: #667eea;
            text-decoration: none;
        }
        .terms-checkbox a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>创建账户</h1>
        
        <?php if (isset($error)): ?>
            <div class="error">
                <?php
                $error_messages = [
                    'invalid_email' => '请输入有效的邮箱地址',
                    'weak_password' => '密码长度至少为8个字符',
                    'email_exists' => '该邮箱已被注册',
                    'database_error' => '注册失败，请稍后重试',
                    'must_agree_terms' => '请阅读并同意服务条款和隐私政策'
                ];
                echo $error_messages[$error] ?? '注册失败';
                ?>
            </div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label for="email">邮箱地址</label>
                <input type="email" id="email" name="email" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
            </div>
            
            <div class="form-group">
                <label for="name">昵称（可选）</label>
                <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
            </div>
            
            <div class="form-group">
                <label for="password">密码</label>
                <input type="password" id="password" name="password" required>
            </div>
            
            <div class="terms-checkbox">
                <label>
                    <input type="checkbox" id="agree_terms" name="agree_terms" value="1" required>
                    <span>我已阅读并同意<a href="/terms.php" target="_blank">《服务条款》</a>和<a href="/privacy.php" target="_blank">《隐私政策》</a>，并承诺上传的照片不侵犯任何人的肖像权和著作权。</span>
                </label>
            </div>
            
            <button type="submit">注册</button>
        </form>
        
        <div class="login-link">
            已有账户？<a href="/auth/login.php">立即登录</a>
        </div>
    </div>
</body>
</html>
