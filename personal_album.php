<?php
// 个人相册页面
// 显示用户通过个人主页生成的所有合影照片

require_once __DIR__ . '/functions.php';

check_ip_ban();

$token = $_GET['token'] ?? null;

if (!$token) {
    header('Location: /');
    exit;
}

// 连接数据库
$db_path = __DIR__ . '/db/main.db';
$db = new SQLite3($db_path);

// 查询用户信息
$user_stmt = $db->prepare('SELECT * FROM users WHERE personal_page_token = :token');
$user_stmt->bindValue(':token', $token, SQLITE3_TEXT);
$user_result = $user_stmt->execute();
$user = $user_result->fetchArray(SQLITE3_ASSOC);

if (!$user) {
    // 如果通过照片token访问，查询照片所属用户
    $photo_stmt = $db->prepare('SELECT * FROM photos WHERE access_token = :token');
    $photo_stmt->bindValue(':token', $token, SQLITE3_TEXT);
    $photo_result = $photo_stmt->execute();
    $photo = $photo_result->fetchArray(SQLITE3_ASSOC);
    
    if ($photo) {
        $user_stmt = $db->prepare('SELECT * FROM users WHERE id = :user_id');
        $user_stmt->bindValue(':user_id', $photo['user_id'], SQLITE3_INTEGER);
        $user_result = $user_stmt->execute();
        $user = $user_result->fetchArray(SQLITE3_ASSOC);
    }
}

if (!$user) {
    header('Location: /?error=invalid_token');
    exit;
}

// 查询用户的所有照片（排除AI拜年图，只显示合影照片）
$photos_stmt = $db->prepare('SELECT * FROM photos WHERE user_id = :user_id AND mode != :ai_greeting ORDER BY created_at DESC');
$photos_stmt->bindValue(':user_id', $user['id'], SQLITE3_INTEGER);
$photos_stmt->bindValue(':ai_greeting', 'ai_greeting', SQLITE3_TEXT);
$photos_result = $photos_stmt->execute();

$photos = [];
while ($photo = $photos_result->fetchArray(SQLITE3_ASSOC)) {
    $photos[] = $photo;
}

$db->close();

$personal_page_url = '/personal_page.php?token=' . urlencode($user['personal_page_token']);
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($user['name']); ?>的个人相册</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+SC:wght@400;700;900&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #d32f2f;
            --secondary: #ffc107;
            --gold: #ffd700;
            --dark: #333;
            --light: #f5f5f5;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Noto Sans SC', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 2rem;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            padding: 3rem;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
        }
        
        header {
            text-align: center;
            margin-bottom: 3rem;
        }
        
        .header-badge {
            background: linear-gradient(135deg, var(--primary), #b71c1c);
            color: white;
            padding: 0.5rem 1.5rem;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: bold;
            display: inline-block;
            margin-bottom: 1rem;
        }
        
        h1 {
            font-size: 2.5rem;
            font-weight: 900;
            color: var(--dark);
            margin-bottom: 1rem;
        }
        
        .subtitle {
            color: #666;
            font-size: 1.1rem;
            margin-bottom: 2rem;
        }
        
        .stats {
            display: flex;
            justify-content: center;
            gap: 3rem;
            margin-bottom: 3rem;
        }
        
        .stat-item {
            text-align: center;
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: 900;
            color: var(--primary);
            display: block;
        }
        
        .stat-label {
            color: #666;
            font-size: 0.9rem;
        }
        
        .photo-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }
        
        .photo-card {
            background: #f9f9f9;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            display: flex;
            flex-direction: column;
        }
        
        .photo-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15);
        }
        
        .photo-image {
            width: 100%;
            height: 250px;
            object-fit: cover;
        }
        
        .photo-info {
            padding: 1.5rem;
        }
        
        .photo-title {
            font-weight: bold;
            color: var(--dark);
            margin-bottom: 0.5rem;
        }
        
        .photo-date {
            color: #999;
            font-size: 0.8rem;
        }
        
        .actions {
            text-align: center;
            margin-top: 3rem;
        }
        
        .btn {
            display: inline-block;
            padding: 1rem 2rem;
            border-radius: 10px;
            text-decoration: none;
            font-weight: bold;
            transition: all 0.3s ease;
            margin: 0 1rem;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary), #b71c1c);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(211, 47, 47, 0.4);
        }
        
        .btn-secondary {
            background: white;
            color: var(--primary);
            border: 2px solid var(--primary);
        }
        
        .btn-secondary:hover {
            background: var(--primary);
            color: white;
            transform: translateY(-2px);
        }
        
        .empty-state {
            text-align: center;
            padding: 4rem;
            background: #f9f9f9;
            border-radius: 15px;
            margin: 2rem 0;
        }
        
        .empty-state .icon {
            font-size: 3rem;
            margin-bottom: 1rem;
        }
        
        .empty-state h3 {
            color: var(--dark);
            margin-bottom: 1rem;
        }
        
        .empty-state p {
            color: #666;
        }
        
        @media (max-width: 768px) {
            body {
                padding: 1rem;
            }
            
            .container {
                padding: 2rem;
            }
            
            h1 {
                font-size: 2rem;
            }
            
            .stats {
                flex-direction: column;
                gap: 1rem;
            }
            
            .photo-grid {
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
                gap: 1rem;
            }
            
            .actions {
                display: flex;
                flex-direction: column;
                gap: 1rem;
            }
            
            .btn {
                margin: 0;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <div class="header-badge">个人相册</div>
            <h1><?php echo htmlspecialchars($user['name']); ?>的合影作品集</h1>
            <p class="subtitle">记录每一个珍贵的合影瞬间</p>
            
            <div class="stats">
                <div class="stat-item">
                    <span class="stat-number"><?php echo count($photos); ?></span>
                    <span class="stat-label">张合影</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number"><?php echo $user['id']; ?></span>
                    <span class="stat-label">用户ID</span>
                </div>
            </div>
        </header>
        
        <?php if (empty($photos)): ?>
            <div class="empty-state">
                <div class="icon">📸</div>
                <h3>暂无合影作品</h3>
                <p>快去生成你的第一张合影吧！</p>
            </div>
        <?php else: ?>
            <div class="photo-grid">
                <?php foreach ($photos as $photo): ?>
                    <div class="photo-card">
                        <img src="<?php echo htmlspecialchars($photo['generated_image_path']); ?>" alt="合影" class="photo-image">
                        <div class="photo-info">
                            <div class="photo-title">
                                <?php echo htmlspecialchars($photo['title'] ?? '合影作品'); ?>
                            </div>
                            <div class="photo-date">
                                <?php echo date('Y-m-d H:i', strtotime($photo['created_at'])); ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <div class="actions">
            <a href="<?php echo $personal_page_url; ?>" class="btn btn-primary">
                <span>📸</span>
                <span>继续生成合影</span>
            </a>
            <a href="<?php echo $personal_page_url; ?>" class="btn btn-secondary">
                <span>🏠</span>
                <span>返回个人主页</span>
            </a>
        </div>
    </div>
</body>
</html>
