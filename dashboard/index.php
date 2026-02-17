<?php
session_start();
require_once __DIR__ . '/../Auth.php';
require_once __DIR__ . '/../functions.php';

check_ip_ban();

$auth = new Auth();

$prompts = require __DIR__ . '/../config/prompts.php';

// 检查是否从个人主页访问
$from_personal_page = isset($_GET['personal_page']) && $_GET['personal_page'] === '1';

// 如果不是从个人主页访问，则要求登录
if (!$from_personal_page) {
    $user = $auth->requireLogin();
} else {
    $user = $auth->getCurrentUser();
}

$db_path = __DIR__ . '/../db/main.db';
$db = new SQLite3($db_path);

$active_theme = get_active_theme();

// 处理从个人主页或主页传来的模板ID
$selected_template_id = $_GET['template_id'] ?? null;

// 只有登录用户才显示照片统计
$total_photos = 0;
$public_photos = 0;
$private_photos = 0;
if ($user && isset($user['id'])) {
    $photos_stmt = $db->prepare('SELECT * FROM photos WHERE user_id = :user_id AND mode != :mode ORDER BY created_at DESC');
    $photos_stmt->bindValue(':user_id', $user['id'], SQLITE3_INTEGER);
    $photos_stmt->bindValue(':mode', 'ai_greeting', SQLITE3_TEXT);
    $photos_result = $photos_stmt->execute();

    $photos = [];
    while ($photo = $photos_result->fetchArray(SQLITE3_ASSOC)) {
        $photos[] = $photo;
    }

    $total_photos = $db->querySingle("SELECT COUNT(*) FROM photos WHERE user_id = " . $user['id'] . " AND mode != 'ai_greeting'");
    $public_photos = $db->querySingle("SELECT COUNT(*) FROM photos WHERE user_id = " . $user['id'] . " AND is_public = 1 AND mode != 'ai_greeting'");
    $private_photos = $db->querySingle("SELECT COUNT(*) FROM photos WHERE user_id = " . $user['id'] . " AND is_public = 0 AND mode != 'ai_greeting'");
} else {
    $photos = [];
}

// 获取个人主页URL
$personal_page_url = '';
if (isset($user['personal_page_token'])) {
    $personal_page_url = 'http://' . $_SERVER['HTTP_HOST'] . '/personal_page.php?token=' . $user['personal_page_token'];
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
    <title><?php echo htmlspecialchars($user['name']); ?>的主页 - 合影系统</title>
    <style>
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
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            color: #667eea;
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
        .stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            max-width: 1200px;
            margin: 20px auto;
            padding: 0 20px;
        }
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 15px;
            text-align: center;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
        .stat-card h3 {
            margin: 0 0 8px 0;
            color: #667eea;
            font-size: 32px;
        }
        .stat-card p {
            margin: 0;
            color: #4a5568;
            font-size: 14px;
        }
        .gallery-section {
            max-width: 1200px;
            margin: 0 auto 40px;
            padding: 0 20px;
        }
        .gallery-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        .gallery-header h2 {
            margin: 0;
            color: #2d3748;
        }
        .filter-buttons {
            display: flex;
            gap: 10px;
        }
        .filter-btn {
            padding: 8px 16px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            background: white;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        .filter-btn:hover,
        .filter-btn.active {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }
        .photo-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
        }
        .photo-card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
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
        .photo-info {
            padding: 15px;
        }
        .photo-info h4 {
            margin: 0 0 8px 0;
            color: #2d3748;
            font-size: 14px;
        }
        .photo-info p {
            margin: 0;
            color: #718096;
            font-size: 12px;
        }
        .photo-actions {
            display: flex;
            gap: 10px;
            margin-top: 10px;
        }
        .photo-actions button {
            flex: 1;
            padding: 6px 12px;
            border: none;
            border-radius: 6px;
            font-size: 12px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .btn-public {
            background: #48bb78;
            color: white;
        }
        .btn-private {
            background: #ed8936;
            color: white;
        }
        .btn-delete {
            background: #f56565;
            color: white;
        }
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #718096;
        }
        .empty-state h3 {
            margin-bottom: 10px;
            color: #4a5568;
        }
        .upload-section {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 20px;
            margin-bottom: 30px;
        }
        .mode-selector,
        .template-selector,
        .festival-selector {
            grid-column: 1;
        }
        .upload-form {
            grid-column: 2;
            grid-row: 1 / span 2;
        }
        .template-selector {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
        .template-selector h3 {
            margin: 0 0 20px 0;
            color: #2d3748;
        }
        .template-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        .template-option {
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            overflow: hidden;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
        }
        .template-option:hover {
            border-color: #667eea;
            transform: translateY(-2px);
        }
        .template-option.selected {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.2);
        }
        .template-option img {
            width: 100%;
            aspect-ratio: 1 / 1;
            object-fit: cover;
            background: white;
        }
        .template-info {
            padding: 10px;
        }
        .template-info h4 {
            margin: 0 0 5px 0;
            font-size: 14px;
            color: #2d3748;
        }
        .template-info p {
            margin: 0;
            font-size: 12px;
            color: #718096;
        }
        .manage-templates-link {
            display: inline-block;
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }
        .manage-templates-link:hover {
            text-decoration: underline;
        }
        .legal-notice {
            background: #fff3cd;
            border: 1px solid #ffc107;
            border-radius: 8px;
            padding: 15px;
            margin-top: 20px;
            font-size: 13px;
        }
        .legal-notice p {
            margin: 0 0 10px 0;
            color: #856404;
        }
        .legal-notice ul {
            margin: 0;
            padding-left: 20px;
            color: #856404;
        }
        .legal-notice li {
            margin-bottom: 5px;
        }
        .upload-form {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
        .upload-form h3 {
            margin: 0 0 20px 0;
            color: #2d3748;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #4a5568;
        }
        .form-group input[type="file"] {
            width: 100%;
            padding: 12px;
            border: 2px dashed #e2e8f0;
            border-radius: 8px;
            background: #f7fafc;
        }
        .btn-primary {
            width: 100%;
            padding: 12px 24px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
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
            width: auto;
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
        .mode-selector {
            margin-bottom: 20px;
        }
        .mode-selector h3 {
            margin: 0 0 15px 0;
            font-size: 18px;
            color: #2d3748;
        }
        .mode-buttons {
            display: flex;
            gap: 15px;
        }
        .mode-btn {
            flex: 1;
            padding: 15px;
            border: 2px solid #e2e8f0;
            background: white;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
        }
        .mode-btn:hover {
            border-color: #667eea;
            background: #f7fafc;
        }
        .mode-btn.active {
            border-color: #667eea;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .mode-icon {
            font-size: 32px;
        }
        .mode-name {
            font-weight: 600;
            font-size: 14px;
        }
        .festival-selector {
            margin-bottom: 20px;
        }
        .festival-selector h3 {
            margin: 0 0 15px 0;
            font-size: 18px;
            color: #2d3748;
        }
        .festival-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        .festival-grid select {
            width: 100%;
            padding: 12px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s ease;
            outline: none;
        }
        .festival-grid select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        .festival-grid select:disabled {
            background: #f7fafc;
            cursor: not-allowed;
        }
        .style-selector {
            margin-top: 20px;
        }
        .style-selector h3 {
            margin: 0 0 15px 0;
            font-size: 18px;
            color: #2d3748;
        }
        .style-selector select {
            width: 100%;
            padding: 12px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s ease;
            outline: none;
        }
        .style-selector select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>我的主页</h1>
        <div class="user-info">
            <?php if ($user && isset($user['name'])): ?>
                <div class="user-avatar">
                    <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                </div>
                <div>
                    <div style="font-weight: 600;"><?php echo htmlspecialchars($user['name']); ?></div>
                    <div style="font-size: 12px; opacity: 0.8;"><?php echo htmlspecialchars($user['email']); ?></div>
                </div>
            <?php else: ?>
                <div>
                    <div style="font-weight: 600;">访客模式</div>
                    <div style="font-size: 12px; opacity: 0.8;">无需登录</div>
                </div>
            <?php endif; ?>
        </div>
        <div class="nav-links">
            <?php if ($user && isset($user['name'])): ?>
                <a href="/dashboard/">个人中心</a>
                <a href="/auth/logout.php">退出</a>
            <?php else: ?>
                <a href="/auth/login.php">登录</a>
                <a href="/auth/register.php">注册</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="stats">
        <div class="stat-card">
            <h3><?php echo $total_photos; ?></h3>
            <p>总照片数</p>
        </div>
        <div class="stat-card">
            <h3><?php echo $public_photos; ?></h3>
            <p>公开照片</p>
        </div>
        <div class="stat-card">
            <h3><?php echo $private_photos; ?></h3>
            <p>私密照片</p>
        </div>
    </div>

    <div class="gallery-section" style="margin-top: 30px;">
        <h2>个人合影主页</h2>
        <div style="background: white; border-radius: 12px; padding: 30px; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);">
            <p style="margin-bottom: 15px; color: #4a5568;">您的私密合影主页URL，只有您知道这个地址：</p>
            <div style="display: flex; gap: 10px; margin-bottom: 15px;">
                <input type="text" value="<?php echo htmlspecialchars($personal_page_url); ?>" readonly style="flex: 1; padding: 12px; border: 2px solid #e2e8f0; border-radius: 8px; font-size: 14px; background: #f7fafc;">
                <button onclick="copyPersonalPageUrl()" style="padding: 12px 24px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s ease;">复制URL</button>
            </div>
            <p style="font-size: 12px; color: #718096; line-height: 1.4;">
                <strong>使用说明：</strong><br>
                • 分享此URL给朋友，他们无需登录即可和您合影<br>
                • 只有您上传的<strong>公开</strong>模板会在个人主页显示<br>
                • 此URL是私密的，请不要公开分享给陌生人
            </p>
        </div>
    </div>

    <div class="gallery-section">
        <h2>生成合影</h2>
        <div class="upload-section">
            <div class="mode-selector">
                <h3>选择生成模式</h3>
                <div class="mode-buttons">
                    <button type="button" class="mode-btn active" data-mode="user_template" onclick="selectMode('user_template')">
                        <span class="mode-icon">📸</span>
                        <span class="mode-name">合影模板</span>
                    </button>
                    <button type="button" class="mode-btn" data-mode="festival" onclick="selectMode('festival')">
                        <span class="mode-icon">🎉</span>
                        <span class="mode-name">节日图</span>
                    </button>
                </div>
            </div>

            <div id="template-section" class="template-selector">
                <h3>选择合影模板</h3>
                <div class="template-grid">
                    <?php if (empty($templates)): ?>
                        <div class="empty-templates">
                            <p>还没有公开的合影模板</p>
                            <a href="/dashboard/templates.php" style="color: #667eea; text-decoration: none; font-weight: 600;">创建第一个模板</a>
                        </div>
                    <?php else: ?>
                        <?php foreach ($templates as $template): ?>
                            <div class="template-option <?php echo $selected_template_id == $template['id'] ? 'selected' : ''; ?>" 
                                 data-template="<?php echo $template['id']; ?>" 
                                 onclick="selectTemplate(<?php echo $template['id']; ?>)">
                                <img src="<?php echo htmlspecialchars($template['photo_url']); ?>" alt="<?php echo htmlspecialchars($template['title']); ?>">
                                <div class="template-info">
                                    <h4><?php echo htmlspecialchars($template['title']); ?></h4>
                                    <p>by <?php echo htmlspecialchars($template['user_name']); ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <div class="style-selector">
                    <h3>选择合影风格</h3>
                    <div class="form-group">
                        <label for="photo-festival-select">选择节日</label>
                        <select id="photo-festival-select" name="photo_festival" onchange="updatePhotoStyles()">
                            <?php foreach ($prompts['festivals'] as $festivalKey => $festival): ?>
                                <option value="<?php echo $festivalKey; ?>"<?php if ($festivalKey == 'spring_festival') echo ' selected'; ?>>
                                    <?php echo $festival['icon'] . ' ' . $festival['name']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="photo-style-select">选择风格</label>
                        <select id="photo-style-select" name="photo_style">
                        </select>
                    </div>
                </div>
                <a href="/dashboard/templates.php" class="manage-templates-link">管理我的模板</a>
            </div>

            <div id="festival-section" class="festival-selector" style="display: none;">
                <h3>选择节日和风格</h3>
                <div class="festival-grid">
                    <div class="form-group">
                        <label for="festival-select">选择节日</label>
                        <select id="festival-select" name="festival" onchange="updateFestivalStyles()">
                            <option value="">请选择节日</option>
                            <?php foreach ($prompts['festivals'] as $festivalKey => $festival): ?>
                                <option value="<?php echo $festivalKey; ?>">
                                    <?php echo $festival['icon'] . ' ' . $festival['name']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="style-select">选择风格</label>
                        <select id="style-select" name="style" disabled>
                            <option value="">请先选择节日</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="upload-form">
                <h3>上传您的照片</h3>
                <?php if (empty($templates)): ?>
                    <div class="no-templates-notice">
                        <p>⚠️ 请先选择一个合影模板</p>
                        <a href="/dashboard/templates.php" style="display: inline-block; margin-top: 10px; padding: 10px 20px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; text-decoration: none; border-radius: 8px; font-weight: 600;">创建模板</a>
                    </div>
                <?php else: ?>
                    <form id="uploadForm" action="/upload_saas.php" method="post" enctype="multipart/form-data">
                    <input type="hidden" name="mode" id="form-mode" value="user_template">
                    <input type="hidden" name="template_id" id="form-template-id" value="">
                    <input type="hidden" name="festival" id="form-festival" value="">
                    <input type="hidden" name="festival_style" id="form-festival-style" value="">
                    <input type="hidden" name="photo_festival" id="form-photo-festival" value="">
                    <input type="hidden" name="photo_style" id="form-photo-style" value="">
                    <input type="hidden" name="submit" value="1">
                    <input type="hidden" name="personal_page" id="personal-page-flag" value="0">
                    
                    <div class="form-group">
                        <label for="user-photo">选择照片</label>
                        <input type="file" name="user-photo" id="user-photo" accept="image/*" required>
                    </div>
                    
                    <div class="form-group">
                        <label>
                            <input type="checkbox" name="is_public" id="is_public" value="1" checked>
                            在"精彩合影"中公开我的照片
                        </label>
                    </div>
                    
                    <div class="legal-notice">
                        <p><strong>⚠️ 法律声明：</strong></p>
                        <ul>
                            <li>您上传的照片必须不侵犯任何人的肖像权和著作权</li>
                            <li>照片中如包含他人，必须事先获得其明确同意</li>
                            <li>AI生成的照片仅供娱乐和纪念用途，不得用于商业用途或虚假宣传</li>
                            <li>因上传照片产生的法律责任由用户自行承担</li>
                        </ul>
                    </div>
                    
                    <button type="submit" class="btn-primary">生成合影</button>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="gallery-section">
        <div class="gallery-header">
            <h2>我的相册</h2>
            <div class="filter-buttons">
                <button class="filter-btn active" data-filter="all">全部</button>
                <button class="filter-btn" data-filter="public">公开</button>
                <button class="filter-btn" data-filter="private">私密</button>
            </div>
        </div>

        <div class="photo-grid" id="photo-grid">
            <?php
            $has_photos = false;
            foreach ($photos as $photo) {
                $has_photos = true;
                $visibility_class = $photo['is_public'] ? 'public' : 'private';
                ?>
                <div class="photo-card" data-visibility="<?php echo $visibility_class; ?>">
                    <img src="<?php echo htmlspecialchars($photo['generated_image_path']); ?>" alt="生成的照片">
                    <div class="photo-info">
                        <h4>合影</h4>
                        <p><?php echo date('Y-m-d H:i', strtotime($photo['created_at'])); ?></p>
                        <div class="photo-actions">
                            <button class="<?php echo $photo['is_public'] ? 'btn-private' : 'btn-public'; ?>" 
                                    onclick="toggleVisibility(<?php echo $photo['id']; ?>, <?php echo $photo['is_public'] ? '0' : '1'; ?>)">
                                <?php echo $photo['is_public'] ? '设为私密' : '设为公开'; ?>
                            </button>
                            <button class="btn-delete" onclick="deletePhoto(<?php echo $photo['id']; ?>)">删除</button>
                        </div>
                    </div>
                </div>
                <?php
            }
            ?>
        </div>

        <?php if (!$has_photos): ?>
            <div class="empty-state">
                <h3>还没有照片</h3>
                <p>快去生成您的第一张照片吧！</p>
                <a href="/" style="display: inline-block; margin-top: 20px; padding: 12px 24px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; text-decoration: none; border-radius: 10px; font-weight: 600;">开始生成</a>
            </div>
        <?php endif; ?>
    </div>

    <div class="gallery-section">
        <div class="template-cta">
            <h3>🎨 想要创建自己的合影模板吗？</h3>
            <p>上传您的照片，创建专属的合影模板，让更多人使用您的模板合影！</p>
            <a href="/dashboard/templates.php" class="btn-primary">立即创建模板</a>
        </div>
    </div>

    <script>
        const festivals = <?php echo json_encode($prompts['festivals']); ?>;

        function selectMode(mode) {
            const modeButtons = document.querySelectorAll('.mode-btn');
            modeButtons.forEach(btn => btn.classList.remove('active'));
            document.querySelector(`[data-mode="${mode}"]`).classList.add('active');

            const templateSection = document.getElementById('template-section');
            const festivalSection = document.getElementById('festival-section');
            const formMode = document.getElementById('form-mode');

            if (mode === 'user_template') {
                templateSection.style.display = 'block';
                festivalSection.style.display = 'none';
                formMode.value = 'user_template';
            } else if (mode === 'festival') {
                templateSection.style.display = 'none';
                festivalSection.style.display = 'block';
                formMode.value = 'festival';
            }
        }

        function updateFestivalStyles() {
            const festivalSelect = document.getElementById('festival-select');
            const styleSelect = document.getElementById('style-select');
            const selectedFestival = festivalSelect.value;

            styleSelect.innerHTML = '<option value="">请选择风格</option>';

            if (selectedFestival && festivals[selectedFestival]) {
                styleSelect.disabled = false;
                const festival = festivals[selectedFestival];
                for (const [styleKey, styleData] of Object.entries(festival.festival_styles)) {
                    const option = document.createElement('option');
                    option.value = styleKey;
                    option.textContent = styleData.label;
                    styleSelect.appendChild(option);
                }
            } else {
                styleSelect.disabled = true;
            }
        }

        function updatePhotoStyles() {
            const festivalSelect = document.getElementById('photo-festival-select');
            const styleSelect = document.getElementById('photo-style-select');
            const selectedFestival = festivalSelect.value;

            console.log('updatePhotoStyles called, selectedFestival:', selectedFestival);
            console.log('festivals:', festivals);
            console.log('festivals[selectedFestival]:', festivals[selectedFestival]);

            styleSelect.innerHTML = '';

            if (selectedFestival && festivals[selectedFestival]) {
                const festival = festivals[selectedFestival];
                console.log('festival.photo_styles:', festival.photo_styles);
                for (const [styleKey, styleData] of Object.entries(festival.photo_styles)) {
                    const option = document.createElement('option');
                    option.value = styleKey;
                    option.textContent = styleData.label;
                    styleSelect.appendChild(option);
                }
            }
        }

        const filterButtons = document.querySelectorAll('.filter-btn');
        const photoCards = document.querySelectorAll('.photo-card');

        filterButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                filterButtons.forEach(b => b.classList.remove('active'));
                btn.classList.add('active');

                const filter = btn.dataset.filter;

                photoCards.forEach(card => {
                    if (filter === 'all') {
                        card.style.display = 'block';
                    } else {
                        card.style.display = card.dataset.visibility === filter ? 'block' : 'none';
                    }
                });
            });
        });

        document.getElementById('uploadForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const mode = document.getElementById('form-mode').value;
            if (mode === 'festival') {
                const festival = document.getElementById('festival-select').value;
                const style = document.getElementById('style-select').value;
                
                if (!festival) {
                    alert('请选择节日');
                    return;
                }
                
                if (!style) {
                    alert('请选择风格');
                    return;
                }
                
                document.getElementById('form-festival').value = festival;
                document.getElementById('form-festival-style').value = style;
            } else if (mode === 'user_template') {
                const photoFestival = document.getElementById('photo-festival-select').value;
                const photoStyle = document.getElementById('photo-style-select').value;
                
                if (!photoFestival) {
                    alert('请选择节日');
                    return;
                }
                
                if (!photoStyle) {
                    alert('请选择风格');
                    return;
                }
                
                document.getElementById('form-photo-festival').value = photoFestival;
                document.getElementById('form-photo-style').value = photoStyle;
            }
            
            // 显示加载状态
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span>⏳</span><span>生成中...</span>';
            
            // 创建FormData并发送请求
            const formData = new FormData(this);
            
            // 添加调试信息
            console.log('Form submission details:');
            console.log('mode:', mode);
            console.log('template_id:', document.getElementById('form-template-id').value);
            console.log('photo_festival:', document.getElementById('form-photo-festival').value);
            console.log('photo_style:', document.getElementById('form-photo-style').value);
            
            fetch('/upload_saas.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // 重定向到结果页面
                    window.location.href = data.redirect_url;
                } else {
                    // 显示错误信息
                    alert('生成失败：' + (data.error || '未知错误') + '\n\n' + JSON.stringify(data.details || {}));
                    // 恢复按钮状态
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalText;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('网络错误，请重试');
                // 恢复按钮状态
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            });
        });

        function toggleVisibility(photoId, newVisibility) {
            if (confirm('确定要更改照片的可见性吗？')) {
                fetch('/api/toggle-photo-visibility.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        photo_id: photoId,
                        is_public: newVisibility
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('操作失败：' + (data.error || '未知错误'));
                    }
                })
                .catch(error => {
                    alert('网络错误：' + error);
                });
            }
        }

        function deletePhoto(photoId) {
            if (confirm('确定要删除这张照片吗？此操作不可恢复。')) {
                fetch('/api/delete-photo.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        photo_id: photoId
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('删除失败：' + (data.error || '未知错误'));
                    }
                })
                .catch(error => {
                    alert('网络错误：' + error);
                });
            }
        }

    function copyPersonalPageUrl() {
        const input = document.querySelector('input[value*="personal_page.php"]');
        if (input) {
            input.select();
            document.execCommand('copy');
            alert('个人主页URL已复制到剪贴板！');
        }
    }

    // 处理从个人主页或主页传来的模板ID
    document.addEventListener('DOMContentLoaded', function() {
        // 检查URL参数
        const urlParams = new URLSearchParams(window.location.search);
        const templateId = urlParams.get('template_id');
        const fromPersonalPage = urlParams.get('personal_page');
        
        // 检查localStorage
        const storedTemplateId = localStorage.getItem('selectedTemplateId');
        
        // 使用URL参数优先，否则使用localStorage
        const finalTemplateId = templateId || storedTemplateId;
        
        if (finalTemplateId) {
            selectTemplate(finalTemplateId);
            // 清除localStorage
            localStorage.removeItem('selectedTemplateId');
        }
        
        // 设置personal_page标志
        if (fromPersonalPage) {
            document.getElementById('personal-page-flag').value = '1';
        }
        
        // 初始化照片风格选择
        updatePhotoStyles();
    });

    function selectTemplate(templateId) {
        document.querySelectorAll('.template-option').forEach(option => {
            option.classList.remove('selected');
        });
        
        let selectedOption = document.querySelector(`[data-template="${templateId}"]`);
        if (!selectedOption) {
            selectedOption = document.querySelector(`[data-template="${parseInt(templateId)}"]`);
        }
        if (!selectedOption) {
            selectedOption = document.querySelector(`[data-template*="${templateId}"]`);
        }
        
        if (selectedOption) {
            selectedOption.classList.add('selected');
        }
        
        const formMode = document.getElementById('form-mode');
        const formTemplateId = document.getElementById('form-template-id');
        
        formMode.value = 'user_template';
        formTemplateId.value = templateId;
    }
</script>

<footer style="background: #2d3748; color: white; padding: 30px 20px; text-align: center; margin-top: 40px;">
    <div style="max-width: 1200px; margin: 0 auto;">
        <p style="margin-bottom: 15px; opacity: 0.8;">&copy; 2026 合影系统. All rights reserved.</p>
        <div style="display: flex; justify-content: center; gap: 30px;">
            <a href="/terms.php" style="color: white; text-decoration: none; opacity: 0.8; transition: opacity 0.3s;">服务条款</a>
            <a href="/privacy.php" style="color: white; text-decoration: none; opacity: 0.8; transition: opacity 0.3s;">隐私政策</a>
        </div>
    </div>
</footer>
</body>
</html>
