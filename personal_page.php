<?php
// 用户个人合影主页
// 私密访问，无需登录

require_once __DIR__ . '/functions.php';

check_ip_ban();

$prompts = require __DIR__ . '/config/prompts.php';

$token = $_GET['token'] ?? null;

if (!$token) {
    header('Location: /');
    exit;
}

// 获取用户信息和模板
$db_path = __DIR__ . '/db/main.db';
$db = new SQLite3($db_path);

$stmt = $db->prepare('SELECT * FROM users WHERE personal_page_token = :token');
$stmt->bindValue(':token', $token, SQLITE3_TEXT);
$result = $stmt->execute();
$user = $result->fetchArray(SQLITE3_ASSOC);

if (!$user) {
    die('个人主页不存在');
}

// 获取用户的公开模板
$templates_result = $db->query('SELECT * FROM photo_templates WHERE user_id = ' . $user['id'] . ' AND is_public = 1 ORDER BY created_at DESC');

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
    <title><?php echo htmlspecialchars($user['name']); ?>的合影主页</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+SC:wght@300;400;500;700;900&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-red: #8b0000;
            --gold: #f3cf9a;
            --bright-red: #ff2d2d;
            --orange-gold: #ffaa00;
            --white-soft: rgba(255, 255, 255, 0.9);
        }

        * {
            box-sizing: border-box;
            -webkit-tap-highlight-color: transparent;
        }

        body {
            margin: 0;
            padding: 0;
            font-family: 'Noto Sans SC', sans-serif;
            background: linear-gradient(135deg, #8b0000 0%, #b22222 50%, #8b0000 100%);
            color: var(--gold);
            min-height: 100vh;
            overflow-x: hidden;
        }

        .bg-decoration {
            position: fixed;
            inset: 0;
            z-index: -1;
            overflow: hidden;
            background: radial-gradient(circle at center, #a00000 0%, #600000 100%);
        }

        .container {
            position: relative;
            max-width: 1200px;
            margin: 0 auto;
            padding: 3rem 1rem;
        }

        /* 头部样式 */
        .header {
            text-align: center;
            margin-bottom: 3rem;
        }

        .year-badge {
            display: inline-block;
            padding: 0.5rem 2rem;
            border: 2px solid var(--gold);
            border-radius: 50px;
            background: rgba(243, 207, 154, 0.1);
            font-size: 1rem;
            letter-spacing: 2px;
            margin-bottom: 2rem;
            font-weight: bold;
        }

        h1 {
            font-size: 3.5rem;
            margin: 0 0 1.5rem;
            font-weight: 900;
            text-shadow: 0 4px 10px rgba(0,0,0,0.5);
            color: var(--gold);
        }

        .subtitle {
            opacity: 0.9;
            font-size: 1.2rem;
            margin-bottom: 3rem;
            line-height: 1.6;
        }

        /* 模式切换器 */
        .mode-switcher {
            display: flex;
            justify-content: center;
            gap: 1rem;
            margin: 0 auto 4rem;
            width: fit-content;
        }

        .mode-btn {
            padding: 1rem 2.5rem;
            border: 3px solid var(--gold);
            border-radius: 50px;
            background: rgba(243, 207, 154, 0.2);
            color: var(--gold);
            font-weight: bold;
            font-size: 1.1rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .mode-btn:hover {
            background: var(--gold);
            color: var(--primary-red);
            transform: translateY(-3px);
        }

        .mode-btn.active {
            background: var(--gold);
            color: var(--primary-red);
            box-shadow: 0 4px 15px rgba(243, 207, 154, 0.4);
        }

        /* 主内容区 */
        .main-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4rem;
            align-items: start;
            margin-bottom: 3rem;
        }

        @media (max-width: 768px) {
            .main-content {
                grid-template-columns: 1fr;
                gap: 2rem;
            }
        }

        /* 预览区域 */
        .preview-section {
            background: rgba(0,0,0,0.3);
            padding: 2rem;
            border-radius: 30px;
            border: 3px solid #5c0000;
            text-align: center;
        }

        .preview-badge {
            display: inline-block;
            padding: 0.3rem 1rem;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: bold;
            margin-bottom: 2rem;
        }

        .preview-image {
            width: 100%;
            max-width: 400px;
            height: 400px;
            object-fit: contain;
            border: 8px solid #5c0000;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
            margin-bottom: 1rem;
        }

        .preview-placeholder {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: 400px;
            background: rgba(0,0,0,0.3);
            border: 3px dashed #5c0000;
            border-radius: 15px;
            text-align: center;
            padding: 2rem;
        }

        .placeholder-icon {
            font-size: 4rem;
            margin-bottom: 1rem;
        }

        .preview-hint {
            font-size: 0.9rem;
            opacity: 0.8;
            margin-top: 1rem;
        }

        /* 上传区域 */
        .upload-section {
            background: rgba(0,0,0,0.3);
            padding: 2.5rem;
            border-radius: 30px;
            border: 3px solid #5c0000;
        }

        .step-title {
            font-size: 1.1rem;
            font-weight: bold;
            margin-bottom: 1.5rem;
            color: var(--gold);
        }

        .step-content {
            margin-bottom: 2.5rem;
        }

        .photo-upload-btn {
            width: 100%;
            padding: 1.5rem;
            background: linear-gradient(135deg, #f3cf9a 0%, #ffd700 100%);
            color: var(--primary-red);
            border: 3px solid #5c0000;
            border-radius: 20px;
            font-weight: bold;
            font-size: 1.2rem;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .photo-upload-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(243, 207, 154, 0.4);
        }

        .style-selector {
            margin-bottom: 2rem;
        }

        .style-option {
            display: block;
            width: 100%;
            padding: 1.5rem;
            background: linear-gradient(135deg, #5c0000 0%, #8b0000 100%);
            border: 3px solid var(--gold);
            border-radius: 20px;
            color: var(--gold);
            font-weight: bold;
            font-size: 1.1rem;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-bottom: 1rem;
            text-align: left;
        }

        .style-option:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(243, 207, 154, 0.3);
        }

        .style-option.selected {
            background: linear-gradient(135deg, #f3cf9a 0%, #ffd700 100%);
            color: var(--primary-red);
            box-shadow: 0 4px 15px rgba(243, 207, 154, 0.4);
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1.5rem;
            background: rgba(255, 255, 255, 0.1);
            border: 2px solid #5c0000;
            border-radius: 15px;
            margin-bottom: 2.5rem;
        }

        .checkbox-group input[type="checkbox"] {
            width: 20px;
            height: 20px;
            accent-color: var(--gold);
        }

        .checkbox-group label {
            font-size: 1rem;
            font-weight: bold;
            cursor: pointer;
        }

        .generate-btn {
            width: 100%;
            padding: 1.8rem;
            background: linear-gradient(135deg, #ff6347 0%, #ff4500 100%);
            border: 3px solid #5c0000;
            border-radius: 50px;
            color: white;
            font-size: 1.3rem;
            font-weight: 900;
            cursor: pointer;
            box-shadow: 0 10px 25px rgba(255, 99, 71, 0.4);
            transition: all 0.3s ease;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 1rem;
        }

        .generate-btn:hover:not(:disabled) {
            transform: translateY(-3px);
            box-shadow: 0 15px 30px rgba(255, 99, 71, 0.6);
        }

        .generate-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        /* 活动说明 */
        .activity-info {
            text-align: center;
            margin-top: 4rem;
            padding: 2rem;
            background: rgba(0,0,0,0.3);
            border-radius: 20px;
            border: 2px solid #5c0000;
        }

        .activity-info p {
            margin: 0;
            font-size: 0.9rem;
            opacity: 0.8;
            line-height: 1.6;
        }

        .legal-notice {
            background: rgba(255, 243, 205, 0.2);
            border: 2px solid #ffc107;
            border-radius: 15px;
            padding: 1.5rem;
            margin-top: 1.5rem;
            font-size: 0.85rem;
        }

        .legal-notice p {
            margin: 0 0 0.8rem 0;
            color: #f3cf9a;
            font-weight: bold;
        }

        .legal-notice ul {
            margin: 0;
            padding-left: 1.5rem;
            color: #f3cf9a;
        }

        .legal-notice li {
            margin-bottom: 0.5rem;
            line-height: 1.5;
        }

        /* 加载动画 */
        #loading-overlay {
            position: fixed;
            inset: 0;
            background: rgba(139, 0, 0, 0.95);
            z-index: 1000;
            display: flex;
            align-items: center;
            justify-content: center;
            backdrop-filter: blur(20px);
        }

        .loader-content {
            text-align: center;
        }

        .loading-spinner {
            width: 150px;
            height: 150px;
            border: 4px solid rgba(243, 207, 154, 0.3);
            border-top: 4px solid var(--gold);
            border-radius: 50%;
            animation: spin 2s linear infinite;
            margin: 0 auto 3rem;
        }

        .loading-text {
            font-size: 1.5rem;
            font-weight: bold;
            color: var(--gold);
            margin-bottom: 1rem;
        }

        .loading-subtext {
            font-size: 1.1rem;
            opacity: 0.8;
            color: var(--gold);
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* 模板选择区域 */
        .template-section {
            margin: 4rem 0;
        }

        .template-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 2rem;
            margin: 3rem 0;
        }

        .template-card {
            background: rgba(0,0,0,0.3);
            padding: 2rem;
            border: 3px solid #5c0000;
            border-radius: 20px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-align: center;
        }

        .template-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(243, 207, 154, 0.3);
            border-color: var(--gold);
        }

        .template-card.selected {
            border-color: var(--gold);
            box-shadow: 0 0 0 4px rgba(243, 207, 154, 0.5);
            background: rgba(243, 207, 154, 0.1);
        }

        .template-image {
            width: 100%;
            height: 200px;
            object-fit: contain;
            border-radius: 15px;
            margin-bottom: 1.5rem;
            border: 2px solid #5c0000;
        }

        .template-title {
            font-weight: bold;
            font-size: 1.1rem;
            margin-bottom: 0.5rem;
            color: var(--gold);
        }

        .template-desc {
            font-size: 0.9rem;
            opacity: 0.8;
            line-height: 1.4;
        }

        .empty-templates {
            text-align: center;
            padding: 4rem;
            background: rgba(0,0,0,0.3);
            border: 3px dashed #5c0000;
            border-radius: 20px;
            margin: 3rem 0;
        }

        .empty-templates h3 {
            font-size: 1.5rem;
            font-weight: bold;
            margin-bottom: 1rem;
            color: var(--gold);
        }

        .empty-templates p {
            font-size: 1.1rem;
            opacity: 0.8;
        }
    </style>
</head>
<body>
    <div class="bg-decoration"></div>

    <div class="container">
        <!-- 头部 -->
        <div class="header">
            <div class="year-badge">2026 · 丙午马年贺岁</div>
            <h1><?php echo htmlspecialchars($user['name']); ?>的合影</h1>
            <p class="subtitle">上传您的照片，与<?php echo htmlspecialchars($user['name']); ?>同框，留下美好回忆</p>
        </div>

        <!-- 模式切换器 -->
        <div class="mode-switcher">
            <div class="mode-btn active" onclick="switchMode('photo', event)">和我合影</div>
            <div class="mode-btn" onclick="switchMode('ai', event)">节日图</div>
        </div>

        <!-- 主内容区 -->
        <div class="main-content">
            <!-- 预览区域 -->
            <div class="preview-section">
                <div class="preview-badge">2026 PREVIEW</div>
                <div id="preview-container">
                    <?php if (!empty($templates)): ?>
                        <img src="<?php echo htmlspecialchars($templates[0]['photo_url']); ?>" alt="预览图" class="preview-image">
                    <?php else: ?>
                        <div class="preview-placeholder">
                            <div class="placeholder-icon">📷</div>
                            <p>暂无可用模板</p>
                            <p style="font-size: 0.9rem; opacity: 0.8;">请在后台添加合影模板</p>
                        </div>
                    <?php endif; ?>
                </div>
                <p class="preview-hint">点击选择照片开始合影</p>
            </div>

            <!-- 上传区域 -->
            <div class="upload-section">
                <form id="uploadForm" action="/upload_saas.php" method="post" enctype="multipart/form-data">
                    <input type="hidden" name="mode" id="form-mode" value="user_template">
                    <input type="hidden" name="template_id" id="form-template-id" value="">
                    <input type="hidden" name="festival" id="form-festival" value="">
                    <input type="hidden" name="festival_style" id="form-festival-style" value="">
                    <input type="hidden" name="submit" value="1">
                    <input type="hidden" name="personal_page" value="1">
                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                    <input type="hidden" name="personal_page_token" value="<?php echo $token; ?>">
                    
                    <!-- 第一步：上传照片 -->
                    <div class="step-content">
                        <div class="step-title">第一步：上传本人照片</div>
                        <input type="file" name="user-photo" id="user-photo" accept="image/*" required style="display: none;" onchange="handleFile(this)">
                        <div class="photo-upload-btn" onclick="document.getElementById('user-photo').click()">
                            <span>点击选择照片</span>
                            <span>📸</span>
                        </div>
                    </div>

                    <!-- 第二步：选择模板 -->
                    <div class="step-content" id="template-step" style="display: none;">
                        <div class="step-title">第二步：选择合影模板</div>
                        <div class="style-selector">
                            <?php if (empty($templates)): ?>
                                <div class="style-option">
                                    暂无可用模板
                                </div>
                            <?php else: ?>
                                <?php foreach ($templates as $template): ?>
                                    <div class="style-option" data-template="<?php echo $template['id']; ?>" data-image="<?php echo htmlspecialchars($template['photo_url']); ?>" onclick="selectTemplate(<?php echo $template['id']; ?>, this)">
                                        <?php echo htmlspecialchars($template['title']); ?>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- 第三步：选择合影风格 -->
                    <div class="step-content" id="photo-style-content" style="display: none;">
                        <div class="step-title">第三步：选择合影风格</div>
                        <input type="hidden" name="photo_style" id="form-photo-style" value="classic">
                        <input type="hidden" name="photo_festival" id="form-photo-festival" value="spring_festival">
                        <div style="margin-bottom: 1rem;">
                            <label style="color: var(--gold); font-weight: bold; display: block; margin-bottom: 0.5rem;">选择节日</label>
                            <select id="photo-festival-select" class="custom-select" style="
                                width: 100%;
                                padding: 1.2rem;
                                background: rgba(0,0,0,0.4);
                                border: 3px solid var(--gold);
                                border-radius: 20px;
                                color: var(--gold);
                                font-size: 1rem;
                                font-weight: bold;
                                cursor: pointer;
                                transition: all 0.3s ease;
                                margin-bottom: 1rem;
                            " onchange="updatePhotoStyles()">
                                <?php foreach ($prompts['festivals'] as $festivalKey => $festival): ?>
                                    <option value="<?php echo $festivalKey; ?>"<?php if ($festivalKey == 'spring_festival') echo ' selected'; ?>>
                                        <?php echo $festival['icon'] . ' ' . $festival['name']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label style="color: var(--gold); font-weight: bold; display: block; margin-bottom: 0.5rem;">选择风格</label>
                            <select id="photo-style-select" class="custom-select" style="
                                width: 100%;
                                padding: 1.2rem;
                                background: rgba(0,0,0,0.4);
                                border: 3px solid var(--gold);
                                border-radius: 20px;
                                color: var(--gold);
                                font-size: 1rem;
                                font-weight: bold;
                                cursor: pointer;
                                transition: all 0.3s ease;
                                margin-bottom: 1rem;
                            ">
                            </select>
                        </div>
                    </div>

                    <!-- 节日图选择区域 -->
                    <div class="step-content" id="festival-step" style="display: none;">
                        <div class="step-title">第二步：选择节日和风格</div>
                        <input type="hidden" name="festival_style" id="form-festival-style" value="">
                        <div style="margin-bottom: 1rem;">
                            <label style="color: var(--gold); font-weight: bold; display: block; margin-bottom: 0.5rem;">选择节日</label>
                            <select id="festival-select" class="custom-select" style="
                                width: 100%;
                                padding: 1.2rem;
                                background: rgba(0,0,0,0.4);
                                border: 3px solid var(--gold);
                                border-radius: 20px;
                                color: var(--gold);
                                font-size: 1rem;
                                font-weight: bold;
                                cursor: pointer;
                                transition: all 0.3s ease;
                                margin-bottom: 1rem;
                            " onchange="updateFestivalStyles()">
                                <option value="">请选择节日</option>
                                <?php foreach ($prompts['festivals'] as $festivalKey => $festival): ?>
                                    <option value="<?php echo $festivalKey; ?>">
                                        <?php echo $festival['icon'] . ' ' . $festival['name']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label style="color: var(--gold); font-weight: bold; display: block; margin-bottom: 0.5rem;">选择风格</label>
                            <select id="style-select" class="custom-select" style="
                                width: 100%;
                                padding: 1.2rem;
                                background: rgba(0,0,0,0.4);
                                border: 3px solid var(--gold);
                                border-radius: 20px;
                                color: var(--gold);
                                font-size: 1rem;
                                font-weight: bold;
                                cursor: pointer;
                                transition: all 0.3s ease;
                                margin-bottom: 1rem;
                            " disabled>
                                <option value="">请先选择节日</option>
                            </select>
                        </div>
                    </div>

                    <!-- 公开选项 -->
                    <div class="checkbox-group" id="public-option" style="display: none;">
                        <input type="checkbox" id="public-photo" name="is_public" checked>
                        <label for="public-photo">在"精彩合影"展厅公开我的照片</label>
                    </div>

                    <!-- 法律声明 -->
                    <div class="legal-notice" style="display: none;">
                        <p><strong>⚠️ 法律声明：</strong></p>
                        <ul>
                            <li>您上传的照片必须不侵犯任何人的肖像权和著作权</li>
                            <li>照片中如包含他人，必须事先获得其明确同意</li>
                            <li>AI生成的照片仅供娱乐和纪念用途，不得用于商业用途或虚假宣传</li>
                            <li>因上传照片产生的法律责任由用户自行承担</li>
                        </ul>
                    </div>

                    <!-- 生成按钮 -->
                    <button type="submit" class="generate-btn" id="uploadBtn" style="display: none;">
                        <span>🎁</span>
                        <span>生成合影</span>
                    </button>
                </form>
            </div>
        </div>

        <!-- 活动说明 -->
        <div class="activity-info">
            <p>* 合影生成成功后可直接下载保存</p>
            <p>* 此为个人专属合影主页，感谢您的参与</p>
        </div>

        <!-- 精彩合影展厅 -->
        <div class="showcase-section" id="showcase-section" style="margin: 4rem 0;">
            <h2 style="text-align: center; font-size: 2rem; font-weight: 900; margin-bottom: 3rem; color: var(--gold);">
                📸 精彩合影展厅
            </h2>
            <div id="showcase-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 2rem;">
                <div style="grid-column: 1 / -1; text-align: center; padding: 4rem; background: rgba(0,0,0,0.3); border: 3px dashed #5c0000; border-radius: 20px;">
                    <p style="font-size: 1.2rem; font-weight: bold;">加载中...</p>
                    <p style="opacity: 0.8;">正在获取精彩合影</p>
                </div>
            </div>
        </div>

        <!-- 创建模板提示 -->
        <div class="template-cta-section" style="margin: 4rem 0; padding: 3rem; background: rgba(255, 243, 205, 0.15); border: 3px solid var(--gold); border-radius: 20px; text-align: center;">
            <h3 style="font-size: 2rem; font-weight: 900; margin-bottom: 1rem; color: var(--gold);">🎨 想要创建自己的合影模板吗？</h3>
            <p style="font-size: 1.1rem; color: var(--gold); opacity: 0.9; margin-bottom: 2rem;">上传您的照片，创建专属的合影模板，让更多人使用您的模板合影！</p>
            <a href="/dashboard/templates.php" style="display: inline-block; padding: 1rem 3rem; background: var(--gold); color: var(--primary-red); text-decoration: none; border-radius: 50px; font-weight: 700; font-size: 1.1rem; transition: all 0.3s ease; box-shadow: 0 4px 15px rgba(243, 207, 154, 0.3);">立即创建模板</a>
        </div>
    </div>

    <!-- 加载覆盖层 -->
    <div id="loading-overlay" style="display: none;">
        <div class="loader-content">
            <div class="loading-spinner"></div>
            <div class="loading-text">正在生成合影</div>
            <div class="loading-subtext">请稍候，精彩即将呈现...</div>
        </div>
    </div>

    <script>
        let selectedTemplateId = null;
        let currentMode = 'photo';

        const festivals = <?php echo json_encode($prompts['festivals']); ?>;

        function updatePhotoStyles() {
            const festivalSelect = document.getElementById('photo-festival-select');
            const styleSelect = document.getElementById('photo-style-select');
            const selectedFestival = festivalSelect.value;

            styleSelect.innerHTML = '';

            if (selectedFestival && festivals[selectedFestival]) {
                const festival = festivals[selectedFestival];
                const currentMode = document.getElementById('form-mode').value;
                const styles = currentMode === 'festival' ? festival.festival_styles : festival.photo_styles;
                
                for (const [styleKey, styleData] of Object.entries(styles)) {
                    const option = document.createElement('option');
                    option.value = styleKey;
                    option.textContent = styleData.label;
                    styleSelect.appendChild(option);
                }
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

        const aiStyles = [
            { label: "马到成功", value: "我身穿饰有精致龙纹的红色新中式服装，站在挂满大红灯笼和中国结的古色古香的庭院里，背景是飞舞的雪花和远处绽放的烟花。我手中展开一幅写着‘马到成功’的书法春联，脸上洋溢着自信的微笑。电影级光效，伦勃朗光照亮面部，画面充满故事感，8K画质，超高清写实。一定不要出现三只手。" },
            { label: "庙会闹春", value: "我站在张灯结彩、人声鼎沸的古镇庙会上，背景是正在进行中的舞龙舞狮表演和琳琅满目的小吃摊。我手里拿着一个巨大的红包，周围是飞舞的五彩纸屑。动态抓拍，黄金分割构图，画面充满动感和喜庆氛围，专业人像摄影，细节丰富。" },
            { label: "阖家守岁", value: "我在自家窗明几净的客厅里，窗外是璀璨的城市夜景和不断升空的烟花。我和家人围坐在摆满丰盛年夜饭和热气腾腾饺子的圆桌旁，一起举杯庆祝。柔和的室内灯光营造出温暖温馨的氛围，景深效果突出其乐融融的家庭场面，生活气息浓厚，高清写实。" },
            { label: "雪夜流光", value: "我身穿时尚的滑雪服，在被烟花照亮的夜间滑雪场上驰骋，身后拖曳出金色的光轨，远处是庆祝的人群。构图富有动感和视觉冲击力，红红火火的节日氛围与冰雪运动结合，电影感照片，8K画质。" },
            { label: "星河祈愿", value: "我穿着厚厚的冬衣，在结冰的湖面上放飞一盏巨大的孔明灯，灯上用毛笔写着‘新年大吉’。背景是宁静的冬夜和满天繁星，孔明灯的光芒温暖地照亮我的脸庞，画面唯美安静，光影效果出色，高清写实。" },
            { label: "鸿运当头", value: "我在一个挂满各式红包的巨型许愿树下，手中拿着一个精致的红包，面带微笑。背景是梦幻的红色光斑和虚化的灯笼，突出人物和喜庆的氛围，专业人像摄影风格，焦外柔和，高清细节。" },
            { label: "红梅映雪", value: "我身着华丽的传统汉服，站在一株盛开的红梅树下，手持一把绘有山水画的古典团扇。背景是古建筑的飞檐翘角和飘落的雪花，画面充满诗意和东方美学，构图精美，高清人像。" },
            { label: "新春摇滚", value: "我作为一名乐队主唱，身穿红色皮衣，在春节音乐节的舞台上激情开唱。背景是闪烁的舞台灯光、飞舞的红色纸屑和热情的观众海洋，现场感十足，高清写实照片，气氛燃爆。" },
            { label: "恭喜发财", value: "我在金碧辉煌的宫殿里扮演财神，身穿华丽的财神袍，手捧一个巨大的金元宝，周围是堆积如山的红包和铜钱，背景墙上是一个大大的‘福’字。喜气洋洋，商业级精修人像质感，8K画质。" },
            { label: "家庭迎春", value: "我在阳光明媚的下午，和家人一起在自家的中式庭院里挂灯笼、贴春联，背景是准备好的丰盛烧烤食材和嬉戏的宠物，其乐融融。画面充满了生活气息和温暖的阳光感，高清写实。" },
            { label: "云端祝福", value: "我身穿帅气的飞行员制服，驾驶舱外是壮丽的云海和初升的太阳，我在机舱内贴上一个小小的‘福’字窗花，对着镜头敬礼。传递正能量，电影《壮志凌云》质感，高清写实。" },
            { label: "国潮创想", value: "我作为一名国潮设计师，在自己的工作室里，背景是各种设计手稿、潮流玩具和霓虹灯管。我正在为一个巨大的‘马’字涂鸦增添最后的色彩，展现年轻活力和创造力，街头艺术风格，高清写实。" },
            { label: "萌宠贺岁", value: "我在温暖的室内，与一只可爱的宠物马（或猫/狗）互动，为它戴上小小的红色围巾和虎头帽。我们面前摆着一碗汤圆，画面温馨治愈，宠物摄影风格，毛发细节清晰，氛围甜美。" },
            { label: "金色庆典", value: "我身穿优雅的红色晚礼服，在一个盛大的新年慈善晚宴上，作为指挥家引导交响乐团演奏《春节序曲》。背景是华丽的水晶灯和盛装的观众，画面高贵典雅，充满艺术感，电影级画质。" },
            { label: "山巅祈福", value: "我作为一名探险家，在日出时分的山巅，背景是翻腾的云海。我展开一面写着‘马到成功’的巨大红色旗帜，日出的金光洒满全身，画面壮丽，富有史诗感，国家地理杂志封面级别。" },
            { label: "闲情弈趣", value: "我在古色古香的茶馆里，作为一名棋手，面前的棋盘上是用棋子摆出的‘春’字。窗外是细雨蒙蒙的江南水乡，桌上放着一盏热茶和一碟红包封面的点心，氛围宁静致远，充满中式美学，高清写实。" },
            { label: "国粹亮相", value: "我身穿传统戏服，化着精致的妆容，在古老的戏台背景前，做一个经典的京剧亮相动作。背景是复杂的刺绣幕布和两盏大红宫灯，光影对比强烈，凸显国粹艺术的魅力和张力，专业级人像摄影。" }
        ];

        function switchMode(mode, event) {
            currentMode = mode;
            
            // 更新模式按钮状态
            document.querySelectorAll('.mode-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            if (event) {
                event.target.classList.add('active');
            }

            // 根据模式调整表单
            if (mode === 'photo') {
                document.getElementById('form-mode').value = 'user_template';
                // 显示模板选择（template-step）
                const templateStep = document.getElementById('template-step');
                if (templateStep) templateStep.style.display = 'block';
                // 显示合影风格选择（photo-style-content）
                const photoStyleContent = document.getElementById('photo-style-content');
                if (photoStyleContent) photoStyleContent.style.display = 'block';
                // 隐藏节日图选择（festival-step）
                const festivalStep = document.getElementById('festival-step');
                if (festivalStep) festivalStep.style.display = 'none';
                // 显示公开选项
                const publicOption = document.getElementById('public-option');
                if (publicOption) publicOption.style.display = 'block';
                // 显示法律声明
                const legalNotice = document.querySelector('.legal-notice');
                if (legalNotice) legalNotice.style.display = 'block';
                // 显示生成按钮
                const uploadBtn = document.getElementById('uploadBtn');
                if (uploadBtn) uploadBtn.style.display = 'block';
                // 显示精彩合影展厅
                const showcaseSection = document.getElementById('showcase-section');
                if (showcaseSection) showcaseSection.style.display = 'block';
                // 恢复预览图片
                const previewContainer = document.getElementById('preview-container');
                if (previewContainer) {
                    // 检查预览图片是否存在
                    let previewImage = previewContainer.querySelector('.preview-image');
                    if (!previewImage) {
                        // 如果不存在，创建预览图片元素
                        previewImage = document.createElement('img');
                        previewImage.className = 'preview-image';
                        previewImage.style.width = '100%';
                        previewImage.style.height = '100%';
                        previewImage.style.objectFit = 'contain';
                        previewImage.style.borderRadius = '20px';
                        previewImage.style.border = '3px solid var(--gold)';
                        previewContainer.innerHTML = '';
                        previewContainer.appendChild(previewImage);
                    }
                    // 更新预览图片
                    if (selectedTemplateId) {
                        const templateElement = document.querySelector(`.style-option[data-template="${selectedTemplateId}"]`);
                        if (templateElement && templateElement.dataset.image) {
                            previewImage.src = templateElement.dataset.image;
                        }
                    } else {
                        // 如果没有选择模板，尝试自动选择第一个模板
                        const firstTemplate = document.querySelector('.style-option[data-template]');
                        if (firstTemplate && firstTemplate.dataset.image) {
                            previewImage.src = firstTemplate.dataset.image;
                        }
                    }
                }
            } else if (mode === 'ai') {
                document.getElementById('form-mode').value = 'festival';
                // 隐藏模板选择（template-step）
                const templateStep = document.getElementById('template-step');
                if (templateStep) templateStep.style.display = 'none';
                // 隐藏合影风格选择（photo-style-content）
                const photoStyleContent = document.getElementById('photo-style-content');
                if (photoStyleContent) photoStyleContent.style.display = 'none';
                // 显示节日图选择（festival-step）
                const festivalStep = document.getElementById('festival-step');
                if (festivalStep) festivalStep.style.display = 'block';
                // 隐藏公开选项
                const publicOption = document.getElementById('public-option');
                if (publicOption) publicOption.style.display = 'none';
                // 显示法律声明
                const legalNotice = document.querySelector('.legal-notice');
                if (legalNotice) legalNotice.style.display = 'block';
                // 显示生成按钮
                const uploadBtn = document.getElementById('uploadBtn');
                if (uploadBtn) uploadBtn.style.display = 'block';
                // 隐藏精彩合影展厅
                const showcaseSection = document.getElementById('showcase-section');
                if (showcaseSection) showcaseSection.style.display = 'none';
                // 更新预览图片为节日图提示
                const previewContainer = document.getElementById('preview-container');
                if (previewContainer) {
                    previewContainer.innerHTML = `
                        <div class="preview-placeholder">
                            <div class="placeholder-icon">🎉</div>
                            <p>节日图模式</p>
                            <p style="font-size: 0.9rem; opacity: 0.8;">上传照片，一键生成专属节日风格海报</p>
                        </div>
                    `;
                }
            }
        }

        // 更新节日风格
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

        function selectTemplate(templateId, element) {
            selectedTemplateId = templateId;
            document.getElementById('form-template-id').value = templateId;
            
            console.log('selectTemplate called with:', templateId, element);
            console.log('Element data-image:', element ? element.dataset.image : 'no element');
            
            // 更新样式选项状态
            document.querySelectorAll('.style-option').forEach(option => {
                option.classList.remove('selected');
            });
            if (element) {
                element.classList.add('selected');
                // 从样式选项更新预览图片
                if (element.classList.contains('style-option') && element.dataset.image) {
                    console.log('Updating preview from style option:', element.dataset.image);
                    const previewImage = document.querySelector('.preview-image');
                    console.log('Preview image element:', previewImage);
                    if (previewImage) {
                        previewImage.src = element.dataset.image;
                        console.log('Preview image updated:', previewImage.src);
                    }
                }
            }
            
            // 更新模板卡片状态
            document.querySelectorAll('.template-card').forEach(card => {
                card.classList.remove('selected');
            });
            const card = document.querySelector(`.template-card[data-template="${templateId}"]`);
            console.log('Template card:', card);
            if (card) {
                card.classList.add('selected');
                // 从模板卡片更新预览图片
                const templateImage = card.querySelector('.template-image');
                console.log('Template image:', templateImage);
                if (templateImage && !element.classList.contains('style-option')) {
                    const previewImage = document.querySelector('.preview-image');
                    console.log('Preview image element:', previewImage);
                    if (previewImage) {
                        previewImage.src = templateImage.src;
                        console.log('Preview image updated:', previewImage.src);
                    }
                }
            }
        }

        document.getElementById('uploadForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            if (currentMode === 'photo' && !selectedTemplateId) {
                alert('请先选择一个合影模板');
                return;
            }

            if (currentMode === 'ai') {
                const festivalSelect = document.getElementById('festival-select');
                const styleSelect = document.getElementById('style-select');
                
                if (festivalSelect && !festivalSelect.value) {
                    alert('请选择节日');
                    return;
                }
                
                if (styleSelect && !styleSelect.value) {
                    alert('请选择风格');
                    return;
                }
                
                document.getElementById('form-festival').value = festivalSelect.value;
                document.getElementById('form-festival-style').value = styleSelect.value;
            } else if (currentMode === 'photo') {
                const photoFestivalSelect = document.getElementById('photo-festival-select');
                const photoStyleSelect = document.getElementById('photo-style-select');
                
                if (photoFestivalSelect && !photoFestivalSelect.value) {
                    alert('请选择节日');
                    return;
                }
                
                if (photoStyleSelect && !photoStyleSelect.value) {
                    alert('请选择风格');
                    return;
                }
                
                document.getElementById('form-photo-festival').value = photoFestivalSelect.value;
                document.getElementById('form-photo-style').value = photoStyleSelect.value;
            }

            const fileInput = document.getElementById('user-photo');
            if (!fileInput.files || fileInput.files.length === 0) {
                alert('请选择一张照片');
                return;
            }

            const formData = new FormData(this);
            const uploadBtn = document.getElementById('uploadBtn');
            
            uploadBtn.disabled = true;
            uploadBtn.innerHTML = '<span>⏳</span><span>生成中...</span>';
            
            document.getElementById('loading-overlay').style.display = 'flex';

            try {
                const response = await fetch('/upload_saas.php', {
                    method: 'POST',
                    body: formData
                });
                
                console.log('Response status:', response.status);
                console.log('Response headers:', response.headers);
                
                const result = await response.json();
                console.log('Response result:', result);
                
                if (result.success) {
                    window.location.href = result.redirect_url;
                } else {
                    console.error('生成失败:', result);
                    alert('生成失败：' + (result.error || '未知错误'));
                    uploadBtn.disabled = false;
                    uploadBtn.innerHTML = '<span>🎁</span><span>生成合影</span>';
                    document.getElementById('loading-overlay').style.display = 'none';
                }
            } catch (error) {
                console.error('上传失败:', error);
                alert('生成失败，请重试');
                uploadBtn.disabled = false;
                uploadBtn.innerHTML = '<span>🎁</span><span>生成合影</span>';
                document.getElementById('loading-overlay').style.display = 'none';
            }
        });

        // 初始化：如果只有一个模板，自动选择
        document.addEventListener('DOMContentLoaded', function() {
            <?php if (count($templates) === 1): ?>
                const firstTemplate = document.querySelector('.style-option[data-template]');
                if (firstTemplate) {
                    const templateId = firstTemplate.getAttribute('data-template');
                    selectTemplate(templateId, firstTemplate);
                }
            <?php endif; ?>
            
            // 初始化风格选择器
            updatePhotoStyles();
            
            // 初始化默认模式（和我合影）的步骤显示
            const templateStep = document.getElementById('template-step');
            if (templateStep) templateStep.style.display = 'block';
            const photoStyleContent = document.getElementById('photo-style-content');
            if (photoStyleContent) photoStyleContent.style.display = 'block';
            const publicOption = document.getElementById('public-option');
            if (publicOption) publicOption.style.display = 'block';
            const legalNotice = document.querySelector('.legal-notice');
            if (legalNotice) legalNotice.style.display = 'block';
            const uploadBtn = document.getElementById('uploadBtn');
            if (uploadBtn) uploadBtn.style.display = 'block';
            const showcaseSection = document.getElementById('showcase-section');
            if (showcaseSection) showcaseSection.style.display = 'block';
            
            // 加载精彩合影展厅
            loadShowcasePhotos(<?php echo $user['id']; ?>);
        });

        // 加载精彩合影展厅照片
        async function loadShowcasePhotos(userId) {
            try {
                const response = await fetch(`/get_user_photos.php?user_id=${userId}`);
                const result = await response.json();
                
                if (result.success && result.photos) {
                    displayShowcasePhotos(result.photos);
                } else {
                    displayEmptyShowcase();
                }
            } catch (error) {
                console.error('加载精彩合影失败:', error);
                displayEmptyShowcase();
            }
        }

        // 处理文件选择
        function handleFile(input) {
            if (input.files && input.files[0]) {
                // 检查文件大小（限制为10MB）
                const maxSize = 10 * 1024 * 1024; // 10MB
                if (input.files[0].size > maxSize) {
                    alert('文件大小超过限制！请选择小于10MB的图片。');
                    input.value = ''; // 清空文件选择
                    return;
                }
                
                const reader = new FileReader();
                reader.onload = function(e) {
                    const previewContainer = document.getElementById('preview-container');
                    const mode = document.getElementById('form-mode').value;
                    
                    // 根据当前模式显示预览
                    if (mode === 'user_template') {
                        // 和我合影模式：显示模板图片和用户照片
                        const currentTemplate = document.querySelector('.style-option.selected');
                        let templateImageSrc = '';
                        
                        if (currentTemplate && currentTemplate.dataset.image) {
                            templateImageSrc = currentTemplate.dataset.image;
                        } else if (selectedTemplateId) {
                            const templateElement = document.querySelector(`.style-option[data-template="${selectedTemplateId}"]`);
                            if (templateElement && templateElement.dataset.image) {
                                templateImageSrc = templateElement.dataset.image;
                            }
                        } else if (document.querySelector('.preview-image')) {
                            templateImageSrc = document.querySelector('.preview-image').src;
                        }
                        
                        previewContainer.innerHTML = `
                            <div style="position: relative; display: inline-block;">
                                ${templateImageSrc ? `<img src="${templateImageSrc}" alt="模板" class="preview-image">` : ''}
                                <div style="position: absolute; bottom: 1rem; right: 1rem; width: 45%; border: 3px solid var(--gold); border-radius: 10px; overflow: hidden;">
                                    <img src="${e.target.result}" alt="用户照片" style="width: 100%; height: 135px; object-fit: contain;">
                                </div>
                            </div>
                        `;
                    } else if (mode === 'ai_greeting') {
                        // AI拜年图模式：只显示用户照片
                        previewContainer.innerHTML = `
                            <div style="text-align: center;">
                                <img src="${e.target.result}" alt="用户照片" class="preview-image" style="height: 400px; object-fit: contain;">
                                <p class="preview-hint">照片已选择，选择风格后生成</p>
                            </div>
                        `;
                    } else if (mode === 'festival') {
                        // 节日图模式：只显示用户照片
                        previewContainer.innerHTML = `
                            <div style="text-align: center;">
                                <img src="${e.target.result}" alt="用户照片" class="preview-image" style="height: 400px; object-fit: contain;">
                                <p class="preview-hint">照片已选择，选择节日和风格后生成</p>
                            </div>
                        `;
                    }
                };
                reader.readAsDataURL(input.files[0]);
            }
        }

        // 显示精彩合影
        function displayShowcasePhotos(photos) {
            const grid = document.getElementById('showcase-grid');
            grid.innerHTML = '';
            
            if (photos.length === 0) {
                displayEmptyShowcase();
                return;
            }
            
            photos.forEach(photo => {
                const photoCard = document.createElement('div');
                photoCard.style.cssText = `
                    background: rgba(0,0,0,0.3);
                    padding: 1.5rem;
                    border: 3px solid #5c0000;
                    border-radius: 20px;
                    text-align: center;
                    transition: all 0.3s ease;
                    cursor: pointer;
                `;
                
                photoCard.onmouseover = function() {
                    this.style.transform = 'translateY(-5px)';
                    this.style.boxShadow = '0 8px 20px rgba(243, 207, 154, 0.3)';
                    this.style.borderColor = 'var(--gold)';
                };
                
                photoCard.onmouseout = function() {
                    this.style.transform = 'none';
                    this.style.boxShadow = 'none';
                    this.style.borderColor = '#5c0000';
                };
                
                photoCard.innerHTML = `
                    <img src="${photo.url}" alt="合影" style="
                        width: 100%;
                        height: 200px; width: 200px;
                        object-fit: contain;
                        border-radius: 15px;
                        margin-bottom: 1rem;
                        border: 2px solid #5c0000;
                        background: rgba(0,0,0,0.1);
                    ">
                    <div style="font-weight: bold; margin-bottom: 0.5rem;">${photo.title || '精彩合影'}</div>
                    <div style="font-size: 0.9rem; opacity: 0.8;">by ${photo.user_name || '匿名用户'}</div>
                    <div style="font-size: 0.8rem; opacity: 0.6; margin-top: 0.5rem;">${formatDate(photo.created_at)}</div>
                `;
                
                grid.appendChild(photoCard);
            });
        }

        // 显示空展厅
        function displayEmptyShowcase() {
            const grid = document.getElementById('showcase-grid');
            grid.innerHTML = `
                <div style="grid-column: 1 / -1; text-align: center; padding: 4rem; background: rgba(0,0,0,0.3); border: 3px dashed #5c0000; border-radius: 20px;">
                    <p style="font-size: 1.2rem; font-weight: bold;">🎉 还没有精彩合影</p>
                    <p style="opacity: 0.8; margin: 1rem 0;">成为第一个上传合影的人吧！</p>
                    <p style="opacity: 0.6;">勾选"在精彩合影展厅公开我的照片"选项，您的合影就会出现在这里</p>
                </div>
            `;
        }

        // 格式化日期
        function formatDate(dateString) {
            if (!dateString) return '';
            const date = new Date(dateString);
            return `${date.getFullYear()}-${(date.getMonth() + 1).toString().padStart(2, '0')}-${date.getDate().toString().padStart(2, '0')}`;
        }
    </script>
</body>
</html>