<?php
$db_path = __DIR__ . '/db/main.db';
$db = new SQLite3($db_path);

if (!$db) {
    die("Error: Unable to open database.");
}

echo "开始数据库迁移...\n";

try {
    $db->exec('BEGIN');
    
    echo "添加 festival 字段...\n";
    $db->exec("ALTER TABLE photos ADD COLUMN festival TEXT");
    
    echo "添加 festival_style 字段...\n";
    $db->exec("ALTER TABLE photos ADD COLUMN festival_style TEXT");
    
    echo "添加 template_id 字段...\n";
    $db->exec("ALTER TABLE photos ADD COLUMN template_id INTEGER");
    
    echo "更新 mode 字段默认值...\n";
    $db->exec("UPDATE photos SET mode = 'user_template' WHERE mode = 'chief_photo'");
    
    $db->exec('COMMIT');
    
    echo "✅ 数据库迁移成功完成！\n";
} catch (Exception $e) {
    $db->exec('ROLLBACK');
    echo "❌ 数据库迁移失败: " . $e->getMessage() . "\n";
    exit(1);
}

$db->close();
