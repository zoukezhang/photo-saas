<?php
session_start();
require_once __DIR__ . '/../Auth.php';
require_once __DIR__ . '/../functions.php';

check_ip_ban();

$auth = new Auth();
$user = $auth->requireLogin();

$db_path = __DIR__ . '/../db/main.db';
$db = new SQLite3($db_path);

$red_packets_result = $db->query('SELECT * FROM user_red_packets WHERE user_id = ' . $user['id'] . ' ORDER BY created_at DESC');

$red_packets = [];
if ($red_packets_result) {
    while ($red_packet = $red_packets_result->fetchArray(SQLITE3_ASSOC)) {
        $red_packets[] = $red_packet;
    }
}

$db->close();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>红包库管理</title>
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
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .header {
            background: white;
            padding: 30px;
            border-radius: 20px;
            margin-bottom: 30px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
        }
        
        .header h1 {
            color: #2d3748;
            font-size: 28px;
            margin-bottom: 10px;
        }
        
        .header p {
            color: #718096;
            font-size: 14px;
        }
        
        .upload-section {
            background: white;
            padding: 30px;
            border-radius: 20px;
            margin-bottom: 30px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
        }
        
        .upload-section h2 {
            color: #2d3748;
            font-size: 20px;
            margin-bottom: 20px;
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
        
        .form-group .hint {
            font-size: 12px;
            color: #718096;
            margin-top: 5px;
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
        
        .btn-danger {
            background: #e53e3e;
            color: white;
            padding: 8px 16px;
            font-size: 12px;
        }
        
        .btn-danger:hover {
            background: #c53030;
        }
        
        .red-packets-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 20px;
        }
        
        .red-packet-card {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
        }
        
        .red-packet-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15);
        }
        
        .red-packet-image {
            width: 100%;
            aspect-ratio: 1 / 1;
            object-fit: cover;
            display: block;
        }
        
        .red-packet-info {
            padding: 15px;
        }
        
        .red-packet-status {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 8px;
        }
        
        .red-packet-status.available {
            background: #c6f6d5;
            color: #22543d;
        }
        
        .red-packet-status.used {
            background: #fed7d7;
            color: #742a2a;
        }
        
        .red-packet-date {
            font-size: 12px;
            color: #718096;
            margin-bottom: 10px;
        }
        
        .red-packet-actions {
            display: flex;
            gap: 8px;
        }
        
        .empty-state {
            background: white;
            padding: 60px;
            border-radius: 20px;
            text-align: center;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
        }
        
        .empty-state h3 {
            color: #2d3748;
            font-size: 24px;
            margin-bottom: 10px;
        }
        
        .empty-state p {
            color: #718096;
            font-size: 14px;
        }
        
        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: white;
            text-decoration: none;
            font-weight: 600;
        }
        
        .back-link:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="/dashboard/templates.php" class="back-link">← 返回模板管理</a>
        
        <div class="header">
            <h1>🧧 我的红包库</h1>
            <p>批量上传您的红包二维码，为您的模板提供红包功能</p>
        </div>
        
        <div class="upload-section">
            <h2>批量上传红包二维码</h2>
            <form id="uploadForm">
                <div class="form-group">
                    <label for="red-packets">选择红包二维码（可多选）</label>
                    <input type="file" id="red-packets" name="red_packets[]" accept="image/*" multiple required>
                    <p class="hint">支持一次上传多个图片，建议上传正方形二维码图片</p>
                </div>
                <button type="submit" class="btn btn-primary">上传红包二维码</button>
            </form>
        </div>
        
        <div class="header">
            <h2>红包列表</h2>
            <p>已上传 <?php echo count($red_packets); ?> 个红包二维码</p>
        </div>
        
        <?php if (empty($red_packets)): ?>
            <div class="empty-state">
                <h3>还没有上传红包</h3>
                <p>上传您的红包二维码，让用户在合影成功后可以领取红包</p>
            </div>
        <?php else: ?>
            <div class="red-packets-grid">
                <?php foreach ($red_packets as $red_packet): ?>
                    <div class="red-packet-card">
                        <img src="<?php echo htmlspecialchars($red_packet['qrcode_path']); ?>" alt="红包二维码" class="red-packet-image">
                        <div class="red-packet-info">
                            <span class="red-packet-status <?php echo $red_packet['is_used'] ? 'used' : 'available'; ?>">
                                <?php echo $red_packet['is_used'] ? '已使用' : '可用'; ?>
                            </span>
                            <div class="red-packet-date">
                                上传于 <?php echo date('Y-m-d H:i', strtotime($red_packet['created_at'])); ?>
                            </div>
                            <div class="red-packet-actions">
                                <?php if (!$red_packet['is_used']): ?>
                                    <button onclick="deleteRedPacket(<?php echo $red_packet['id']; ?>)" class="btn btn-danger">删除</button>
                                <?php else: ?>
                                    <span style="color: #a0aec0; font-size: 12px;">已分配给照片 #<?php echo $red_packet['photo_id']; ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    
    <script>
        document.getElementById('uploadForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const fileInput = document.getElementById('red-packets');
            
            if (fileInput.files.length === 0) {
                alert('请选择至少一个红包二维码！');
                return;
            }
            
            try {
                const response = await fetch('/api/upload-red-packets.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    alert('成功上传 ' + result.uploaded_count + ' 个红包二维码！');
                    window.location.reload();
                } else {
                    alert('上传失败：' + result.error);
                }
            } catch (error) {
                console.error('上传失败:', error);
                alert('上传失败，请重试');
            }
        });
        
        function deleteRedPacket(id) {
            if (confirm('确定要删除这个红包二维码吗？')) {
                fetch('/api/delete-red-packet.php?id=' + id)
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
    </script>
</body>
</html>
