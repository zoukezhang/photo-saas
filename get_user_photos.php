<?php
require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
    
    if ($user_id <= 0) {
        echo json_encode([
            'success' => false,
            'error' => '无效的用户ID'
        ]);
        exit;
    }
    
    $db_path = __DIR__ . '/db/main.db';
    $db = new SQLite3($db_path);
    
    $stmt = $db->prepare('
        SELECT 
            p.id,
            p.original_image_path,
            p.generated_image_path,
            p.is_public,
            p.mode,
            p.festival,
            p.festival_style,
            p.template_id,
            p.created_at,
            u.name as user_name
        FROM photos p
        LEFT JOIN users u ON p.user_id = u.id
        WHERE p.user_id = :user_id
        ORDER BY p.created_at DESC
        LIMIT 20
    ');
    
    $stmt->bindValue(':user_id', $user_id, SQLITE3_INTEGER);
    $result = $stmt->execute();
    
    $photos = [];
    while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
        $title = '精彩合影';
        if ($row['festival'] && $row['festival_style']) {
            $title = $row['festival'] . ' - ' . $row['festival_style'];
        } elseif ($row['festival']) {
            $title = $row['festival'];
        }
        
        $photos[] = [
            'id' => $row['id'],
            'url' => $row['generated_image_path'],
            'title' => $title,
            'user_name' => $row['user_name'] ?: '匿名用户',
            'created_at' => $row['created_at']
        ];
    }
    
    echo json_encode([
        'success' => true,
        'photos' => $photos
    ], JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => '获取照片失败: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
