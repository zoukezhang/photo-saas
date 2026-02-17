<?php
session_start();

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/Auth.php';

check_ip_ban();

$auth = new Auth();
$user = $auth->getCurrentUser();

$active_theme = get_active_theme();

$template_id = $_GET['template_id'] ?? null;
$from_personal_page = $_GET['personal_page'] ?? null;

if ($from_personal_page && $template_id) {
    header('Location: /dashboard/index.php?template_id=' . $template_id . '&personal_page=1');
    exit;
}

$db_path = __DIR__ . '/db/main.db';
$db = new SQLite3($db_path);

$photos_result = $db->query('SELECT generated_image_path FROM photos WHERE is_public = 1 ORDER BY created_at DESC LIMIT 20');

$photos = [];
while ($photo = $photos_result->fetchArray(SQLITE3_ASSOC)) {
    $photos[] = $photo;
}

$templates_result = $db->query('SELECT t.*, u.name as user_name FROM photo_templates t JOIN users u ON t.user_id = u.id WHERE t.is_public = 1 ORDER BY t.created_at DESC LIMIT 20');

$templates = [];
if ($templates_result) {
    while ($template = $templates_result->fetchArray(SQLITE3_ASSOC)) {
        $templates[] = $template;
    }
}

$db->close();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>合影系统</title>
    <style>
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 40px;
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
        .hero-section {
            text-align: center;
            padding: 30px 20px;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
        }
        .hero-section h1 {
            color: #2d3748;
            margin-bottom: 10px;
            font-size: 32px;
        }
        .hero-section p {
            color: #4a5568;
            font-size: 16px;
            margin-bottom: 20px;
        }
        .cta-buttons {
            margin-top: 10px;
        }
        .cta-buttons a {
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
        .gallery-section {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }
        .gallery-section h2 {
            text-align: center;
            color: #2d3748;
            margin-bottom: 20px;
        }
        .photo-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 15px;
        }
        .photo-card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
        }
        .photo-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
        }
        .photo-card img {
            width: 100%;
            height: 250px;
            object-fit: cover;
        }
        .template-cta {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 12px;
            padding: 40px;
            text-align: center;
            color: white;
        }
        .template-cta h3 {
            margin: 0 0 15px 0;
            font-size: 28px;
            color: white;
        }
        .template-cta p {
            margin: 0 0 25px 0;
            font-size: 16px;
            color: rgba(255, 255, 255, 0.9);
        }
        .template-cta .btn-primary {
            display: inline-block;
            padding: 14px 32px;
            background: white;
            color: #667eea;
            text-decoration: none;
            border-radius: 10px;
            font-weight: 600;
            font-size: 16px;
            transition: all 0.3s ease;
        }
        .template-cta .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.2);
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>合影系统</h1>
        <div class="nav-links">
            <?php if ($user): ?>
                <a href="/dashboard/">我的主页</a>
                <a href="/dashboard/profile.php">个人中心</a>
                <a href="/auth/logout.php">退出</a>
            <?php else: ?>
                <a href="/auth/login.php">登录</a>
                <a href="/auth/register.php">注册</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="hero-section">
        <h1>AI生成节日图 & 和朋友合影</h1>
        <p>上传照片，生成专属的节日合影，还有机会获得红包！</p>
        <div class="cta-buttons">
            <?php if ($user): ?>
                <a href="/dashboard/" class="btn-primary">开始生成</a>
                <a href="/dashboard/templates.php" class="btn-secondary">管理合影模板</a>
            <?php else: ?>
                <a href="/auth/register.php" class="btn-primary">注册账号</a>
                <a href="/auth/login.php" class="btn-secondary">登录</a>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!empty($templates)): ?>
    <div class="gallery-section">
        <h2>热门合影模板</h2>
        <div class="photo-grid">
            <?php
            foreach ($templates as $template) {
                echo '<div class="photo-card">
                    <img src="' . htmlspecialchars($template['photo_url']) . '" alt="' . htmlspecialchars($template['title']) . '">
                    <div style="padding: 15px;">
                        <h3 style="margin: 0 0 8px 0; font-size: 16px; color: #2d3748;">' . htmlspecialchars($template['title']) . '</h3>
                        <p style="margin: 0 0 10px 0; font-size: 13px; color: #718096;">by ' . htmlspecialchars($template['user_name']) . '</p>';
                if ($user) {
                    echo '<button onclick="useTemplate(' . $template['id'] . ')" class="btn-primary" style="width: 100%; padding: 8px; border: none; border-radius: 6px; cursor: pointer; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; font-weight: 600;">使用此模板合影</button>';
                } else {
                    echo '<a href="/auth/login.php" class="btn-primary" style="display: block; text-align: center; padding: 8px; text-decoration: none; border-radius: 6px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; font-weight: 600;">登录后使用</a>';
                }
                echo '</div></div>';
            }
            ?>
        </div>
    </div>
    <?php endif; ?>

    <div class="gallery-section">
        <h2>精彩合影</h2>
        <div class="photo-grid">
            <?php
            foreach ($photos as $photo) {
                echo '<div class="photo-card"><img src="' . htmlspecialchars($photo['generated_image_path']) . '" alt="合影"></div>';
            }
            ?>
        </div>
    </div>

    <div class="gallery-section">
        <div class="template-cta">
            <h3>🎨 想要创建自己的合影模板吗？</h3>
            <p>上传您的照片，创建专属的合影模板，让更多人使用您的模板合影！</p>
            <?php if ($user): ?>
                <a href="/dashboard/templates.php" class="btn-primary">立即创建模板</a>
            <?php else: ?>
                <a href="/auth/register.php" class="btn-primary">注册后创建模板</a>
            <?php endif; ?>
        </div>
    </div>

    <footer style="background: #2d3748; color: white; padding: 30px 20px; text-align: center; margin-top: 40px;">
        <div style="max-width: 1200px; margin: 0 auto;">
            <p style="margin-bottom: 15px; opacity: 0.8;">&copy; 2026 合影系统. All rights reserved.</p>
            <div style="display: flex; justify-content: center; gap: 30px;">
                <a href="/terms.php" style="color: white; text-decoration: none; opacity: 0.8; transition: opacity 0.3s;">服务条款</a>
                <a href="/privacy.php" style="color: white; text-decoration: none; opacity: 0.8; transition: opacity 0.3s;">隐私政策</a>
            </div>
        </div>
    </footer>

    <script>
        function useTemplate(templateId) {
            localStorage.setItem('selectedTemplateId', templateId);
            window.location.href = '/dashboard/';
        }
    </script>
</body>
</html>
