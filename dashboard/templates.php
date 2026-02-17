<?php
session_start();
require_once __DIR__ . '/../Auth.php';
require_once __DIR__ . '/../functions.php';

check_ip_ban();

$auth = new Auth();
$user = $auth->requireLogin();

$db_path = __DIR__ . '/../db/main.db';
$db = new SQLite3($db_path);

$active_theme = get_active_theme();

$templates_result = $db->query('SELECT t.*, u.name as user_name, u.avatar_url as user_avatar, COUNT(p.id) as photo_count FROM photo_templates t JOIN users u ON t.user_id = u.id LEFT JOIN photos p ON t.id = p.template_id WHERE t.is_public = 1 GROUP BY t.id ORDER BY t.created_at DESC');

$templates = [];
if ($templates_result) {
    while ($template = $templates_result->fetchArray(SQLITE3_ASSOC)) {
        $templates[] = $template;
    }
}

$my_templates_result = $db->query('SELECT t.*, COUNT(p.id) as photo_count FROM photo_templates t LEFT JOIN photos p ON t.id = p.template_id WHERE t.user_id = ' . $user['id'] . ' GROUP BY t.id ORDER BY t.created_at DESC');

$my_templates = [];
if ($my_templates_result) {
    while ($template = $my_templates_result->fetchArray(SQLITE3_ASSOC)) {
        $my_templates[] = $template;
    }
}

$db->close();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>合影模板管理</title>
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
            color: #2d3748;
        }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        
        .header h1 {
            margin: 0;
            font-size: 24px;
            font-weight: 700;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .user-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.2);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            font-weight: 600;
        }
        
        .user-details {
            color: white;
        }
        
        .user-details .name {
            font-weight: 600;
            font-size: 14px;
        }
        
        .user-details .email {
            font-size: 12px;
            opacity: 0.8;
        }
        
        .nav-links {
            display: flex;
            gap: 20px;
        }
        
        .nav-links a {
            color: white;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .nav-links a:hover {
            text-decoration: underline;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 20px;
        }
        
        .section {
            margin-bottom: 40px;
        }
        
        .section h2 {
            margin-bottom: 20px;
            color: white;
            font-size: 20px;
            font-weight: 600;
        }
        
        .upload-form {
            background: white;
            padding: 30px;
            border-radius: 16px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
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
        
        .form-group input[type="text"],
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 14px;
            font-family: inherit;
        }
        
        .form-group input[type="file"] {
            width: 100%;
            padding: 12px;
            border: 2px dashed #e2e8f0;
            border-radius: 8px;
            background: #f7fafc;
        }
        
        .form-group input[type="checkbox"] {
            margin-right: 8px;
        }
        
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            font-family: inherit;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
        }
        
        .templates-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
        }
        
        .template-card {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
        }
        
        .template-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15);
        }
        
        .template-image {
            width: 100%;
            aspect-ratio: 1 / 1;
            object-fit: cover;
            display: block;
        }
        
        .template-info {
            padding: 15px;
        }
        
        .template-title {
            font-weight: 600;
            margin-bottom: 8px;
            color: #2d3748;
            font-size: 16px;
        }
        
        .template-desc {
            font-size: 13px;
            color: #718096;
            margin-bottom: 10px;
            line-height: 1.4;
        }
        
        .template-user {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 10px;
        }
        
        .template-user-avatar {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background: #667eea;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 600;
        }
        
        .template-user-name {
            font-size: 12px;
            color: #718096;
        }
        
        .template-stats {
            display: flex;
            justify-content: space-between;
            font-size: 12px;
            color: #718096;
        }
        
        .template-actions {
            padding: 15px;
            border-top: 1px solid #e2e8f0;
            display: flex;
            gap: 10px;
        }
        
        .template-actions button {
            flex: 1;
            padding: 8px 12px;
            border: none;
            border-radius: 6px;
            font-size: 12px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-family: inherit;
        }
        
        .btn-use {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-use:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
        }
        
        .btn-toggle {
            background: #f7fafc;
            color: #4a5568;
        }
        
        .btn-toggle:hover {
            background: #e2e8f0;
        }
        
        .btn-delete {
            background: #fed7d7;
            color: #c53030;
        }
        
        .btn-delete:hover {
            background: #feb2b2;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #718096;
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
        
        .empty-state h3 {
            margin-bottom: 10px;
            color: #4a5568;
            font-size: 18px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>合影模板管理</h1>
        <div class="user-info">
            <div class="user-avatar">
                <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
            </div>
            <div class="user-details">
                <div class="name"><?php echo htmlspecialchars($user['name']); ?></div>
                <div class="email"><?php echo htmlspecialchars($user['email']); ?></div>
            </div>
        </div>
        <div class="nav-links">
            <a href="/dashboard/">个人中心</a>
            <a href="/dashboard/red-packets.php">红包库</a>
            <a href="/auth/logout.php">退出</a>
        </div>
    </div>

    <div class="container">
        <div class="section">
            <h2>上传合影模板</h2>
            <div class="upload-form">
                <form id="uploadTemplateForm" method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="template-title">模板标题</label>
                        <input type="text" id="template-title" name="title" placeholder="例如：和我的照片合影" required>
                    </div>
                    <div class="form-group">
                        <label for="template-desc">模板描述</label>
                        <textarea id="template-desc" name="description" rows="3" placeholder="描述这个合影模板的用途..."></textarea>
                    </div>
                    <div class="form-group">
                        <label for="template-photo">上传照片</label>
                        <input type="file" id="template-photo" name="photo" accept="image/*" required>
                    </div>
                    <div class="form-group">
                        <label>
                            <input type="checkbox" id="template-public" name="is_public" checked>
                            公开此模板（其他用户可以选择和此模板合影）
                        </label>
                    </div>
                    <div class="form-group">
                        <label>
                            <input type="checkbox" id="template-redpacket" name="enable_red_packet">
                            启用红包功能（用户合影成功后可领取红包）
                        </label>
                        <p style="font-size: 12px; color: #718096; margin-top: 5px;">
                            需要先在<a href="/dashboard/red-packets.php" style="color: #667eea;">红包库</a>中上传红包二维码
                        </p>
                    </div>
                    <button type="submit" class="btn btn-primary">上传模板</button>
                </form>
            </div>
        </div>

        <div class="section">
            <h2>我的模板</h2>
            <?php if (empty($my_templates)): ?>
                <div class="empty-state">
                    <h3>还没有上传模板</h3>
                    <p>上传您的照片作为合影模板，让其他用户可以和您合影！</p>
                </div>
            <?php else: ?>
                <div class="templates-grid">
                    <?php foreach ($my_templates as $template): ?>
                        <div class="template-card">
                            <img src="<?php echo htmlspecialchars($template['photo_url']); ?>" alt="<?php echo htmlspecialchars($template['title']); ?>" class="template-image">
                            <div class="template-info">
                                <div class="template-title"><?php echo htmlspecialchars($template['title']); ?></div>
                                <div class="template-desc"><?php echo htmlspecialchars($template['description']); ?></div>
                                <div class="template-stats">
                                    <span><?php echo $template['photo_count']; ?> 次合影</span>
                                    <span><?php echo $template['is_public'] ? '公开' : '私密'; ?></span>
                                    <?php if (!empty($template['enable_red_packet']) && $template['enable_red_packet']): ?>
                                        <span style="color: #e53e3e;">🧧 红包</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="template-actions">
                                <button onclick="toggleTemplate(<?php echo $template['id']; ?>)" class="btn-toggle">
                                    <?php echo $template['is_public'] ? '设为私密' : '设为公开'; ?>
                                </button>
                                <button onclick="deleteTemplate(<?php echo $template['id']; ?>)" class="btn-delete">删除</button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="section">
            <h2>公开模板</h2>
            <?php if (empty($templates)): ?>
                <div class="empty-state">
                    <h3>还没有公开模板</h3>
                    <p>成为第一个上传模板的用户吧！</p>
                </div>
            <?php else: ?>
                <div class="templates-grid">
                    <?php foreach ($templates as $template): ?>
                        <div class="template-card">
                            <img src="<?php echo htmlspecialchars($template['photo_url']); ?>" alt="<?php echo htmlspecialchars($template['title']); ?>" class="template-image">
                            <div class="template-info">
                                <div class="template-title"><?php echo htmlspecialchars($template['title']); ?></div>
                                <div class="template-desc"><?php echo htmlspecialchars($template['description']); ?></div>
                                <div class="template-user">
                                    <div class="template-user-avatar">
                                        <?php echo strtoupper(substr($template['user_name'], 0, 1)); ?>
                                    </div>
                                    <div class="template-user-name"><?php echo htmlspecialchars($template['user_name']); ?></div>
                                </div>
                                <div class="template-stats">
                                    <span><?php echo $template['photo_count']; ?> 次合影</span>
                                    <span><?php echo date('Y-m-d', strtotime($template['created_at'])); ?></span>
                                </div>
                            </div>
                            <div class="template-actions">
                                <button onclick="useTemplate(<?php echo $template['id']; ?>)" class="btn-use">使用此模板合影</button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        document.getElementById('uploadTemplateForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            
            // 如果启用了红包功能，检查用户是否有红包库
            const enableRedPacket = document.getElementById('template-redpacket').checked;
            
            if (enableRedPacket) {
                // 这里可以添加检查用户红包库的逻辑，但为了简化，我们假设用户已经上传了红包
                // 实际使用时会从红包库中分配
            }
            
            try {
                const response = await fetch('/api/upload-template.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    alert('模板上传成功！');
                    window.location.reload();
                } else {
                    alert('上传失败：' + result.error);
                }
            } catch (error) {
                console.error('上传失败:', error);
                alert('上传失败，请重试');
            }
        });
        
        function toggleTemplate(templateId) {
            if (confirm('确定要切换此模板的可见性吗？')) {
                fetch('/api/toggle-template-visibility.php?id=' + templateId)
                    .then(response => response.json())
                    .then(result => {
                        if (result.success) {
                            window.location.reload();
                        } else {
                            alert('操作失败：' + result.error);
                        }
                    })
                    .catch(error => {
                        console.error('操作失败:', error);
                        alert('操作失败，请重试');
                    });
            }
        }
        
        function deleteTemplate(templateId) {
            if (confirm('确定要删除此模板吗？此操作不可恢复！')) {
                fetch('/api/delete-template.php?id=' + templateId)
                    .then(response => response.json())
                    .then(result => {
                        if (result.success) {
                            window.location.reload();
                        } else {
                            alert('删除失败：' + result.error);
                        }
                    })
                    .catch(error => {
                        console.error('删除失败:', error);
                        alert('删除失败，请重试');
                    });
            }
        }
        
        function useTemplate(templateId) {
            window.location.href = '/index_saas.php?template_id=' + templateId;
        }
    </script>
</body>
</html>