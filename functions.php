<?php
// functions.php

/**
 * 自动检查并升级数据库
 */
function auto_upgrade_database() {
    $db_path = __DIR__ . '/db/main.db';
    if (!file_exists($db_path)) {
        return;
    }

    try {
        $db = new SQLite3($db_path);
        
        // 函数：获取表的所有列
        function get_table_columns($db, $tableName) {
            $columns = [];
            $result = $db->query("PRAGMA table_info($tableName)");
            if ($result) {
                while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
                    $columns[] = $row['name'];
                }
            }
            return $columns;
        }

        // 函数：检查表是否存在
        function table_exists($db, $tableName) {
            $result = $db->querySingle("SELECT name FROM sqlite_master WHERE type='table' AND name='$tableName'");
            return $result !== false;
        }

        // --- 升级 photos 表 ---
        if (table_exists($db, 'photos')) {
            $photos_columns = get_table_columns($db, 'photos');
            
            // 添加缺失的字段
            if (!in_array('access_token', $photos_columns)) {
                @$db->exec("ALTER TABLE photos ADD COLUMN access_token TEXT");
            }
            if (!in_array('device_id', $photos_columns)) {
                @$db->exec("ALTER TABLE photos ADD COLUMN device_id TEXT");
            }
            if (!in_array('mode', $photos_columns)) {
                @$db->exec("ALTER TABLE photos ADD COLUMN mode TEXT DEFAULT 'chief_photo'");
            }
            if (!in_array('prompt', $photos_columns)) {
                @$db->exec("ALTER TABLE photos ADD COLUMN prompt TEXT");
            }
        }

        // --- 升级 users 表 ---
        if (table_exists($db, 'users')) {
            $users_columns = get_table_columns($db, 'users');
            
            if (!in_array('ip_address', $users_columns)) {
                @$db->exec("ALTER TABLE users ADD COLUMN ip_address TEXT");
            }
        }

        // --- 创建 banned_ips 表（如果不存在） ---
        if (!table_exists($db, 'banned_ips')) {
            @$db->exec("CREATE TABLE banned_ips (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                ip_address TEXT NOT NULL UNIQUE,
                reason TEXT,
                banned_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                banned_by TEXT
            )");
        }

        $db->close();
    } catch (Exception $e) {
        // 静默处理错误，不影响应用正常运行
        error_log("Database auto-upgrade error: " . $e->getMessage());
    }
}

// 自动运行数据库升级
auto_upgrade_database();

/**
 * 获取当前激活的主题名称
 *
 * @return string Active theme name.
 */
function get_active_theme() {
    $active_theme = 'default'; // 默认主题

    // 使用绝对路径以确保在任何地方调用都正确
    $db_path = __DIR__ . '/db/main.db';

    // 如果数据库文件不存在，直接返回默认主题
    if (!file_exists($db_path)) {
        return $active_theme;
    }

    try {
        $db = new SQLite3($db_path);

        // 检查 settings 表是否存在，增加健壮性
        $table_check = $db->querySingle("SELECT name FROM sqlite_master WHERE type='table' AND name='settings'");
        if ($table_check) {
            $result = $db->query("SELECT value FROM settings WHERE key = 'active_theme'");
            if ($result) {
                $row = $result->fetchArray(SQLITE3_ASSOC);
                if ($row && !empty($row['value'])) {
                    // 对主题名称进行过滤，防止目录遍历攻击
                    $theme_name = basename($row['value']);
                    $active_theme = $theme_name;
                }
            }
        }
        $db->close();
    } catch (Exception $e) {
        // 如果数据库连接或查询出错，安全地返回默认主题
        return 'default';
    }

    return $active_theme;
}

/**
 * 根据ID或access_token获取结果页面所需的数据
 *
 * @param mixed $identifier ID或access_token
 * @return array|null
 */
function get_result_data($identifier) {
    $db_path = __DIR__ . '/db/main.db';
    if (!file_exists($db_path)) {
        return null;
    }

    try {
        $db = new SQLite3($db_path);
        
        $result = null;
        $user_id = null;
        if (is_numeric($identifier)) {
            // 兼容旧的ID查询
            $result = $db->query("SELECT generated_image_path, mode, user_id FROM photos WHERE id = " . intval($identifier));
        } else {
            // 使用access_token查询
            $stmt = $db->prepare("SELECT generated_image_path, mode, user_id FROM photos WHERE access_token = :token");
            $stmt->bindValue(':token', $identifier, SQLITE3_TEXT);
            $result = $stmt->execute();
        }
        
        if ($result) {
            $data = $result->fetchArray(SQLITE3_ASSOC);
            
            if ($data) {
                $response = array(
                    'final_url' => $data['generated_image_path'],
                    'mode' => $data['mode']
                );
                
                // 从数据库中获取用户红包信息
                if (isset($data['user_id']) && $data['user_id'] && $data['mode'] === 'user_template' && $data['template_id']) {
                    $stmt_user_red_packet = $db->prepare("SELECT qrcode_path FROM user_red_packets WHERE photo_id = :photo_id LIMIT 1");
                    $stmt_user_red_packet->bindValue(':photo_id', $data['id'], SQLITE3_INTEGER);
                    $user_red_packet_result = $stmt_user_red_packet->execute();
                    
                    if ($user_red_packet_result) {
                        $user_red_packet = $user_red_packet_result->fetchArray(SQLITE3_ASSOC);
                        if ($user_red_packet && isset($user_red_packet['qrcode_path']) && $user_red_packet['qrcode_path'] && !empty($user_red_packet['qrcode_path'])) {
                            $response['red_envelope_url'] = $user_red_packet['qrcode_path'];
                        }
                    }
                }
                
                $db->close();
                return $response;
            }
        }
        
        $db->close();
    } catch (Exception $e) {
        // Log error if needed
    }

    return null;
}

/**
 * 获取主题的基础URL路径
 *
 * @param string $active_theme
 * @return string
 */
function get_theme_base_url($active_theme) {
    return "themes/{$active_theme}";
}

/**
 * 加载主题的模板文件
 *
 * @param string $active_theme
 * @param string $template_name (e.g., 'index.php', 'result.php')
 */
function load_theme_template($active_theme, $template_name, $data = []) {
    // 为模板解压数据数组为独立变量
    if (!empty($data)) {
        extract($data);
    }

    $template_path = __DIR__ . "/themes/{$active_theme}/{$template_name}";

    if (file_exists($template_path)) {
        require $template_path;
    } else {
        // 如果当前主题缺少模板，尝试回退到默认主题的模板
        $fallback_template_path = __DIR__ . "/themes/default/{$template_name}";
        if (file_exists($fallback_template_path)) {
            // 回退时，确保模板内部使用的 $active_theme 变量是 'default'，以便正确加载资源
            $active_theme = 'default';
            require $fallback_template_path;
        } else {
            // 如果连默认模板都没有，显示错误
            die("Error: Critical template '{$template_name}' not found in theme '{$active_theme}' or in default theme.");
        }
    }
}

/**
 * 获取客户端IP地址
 *
 * @return string
 */
function get_client_ip() {
    $ip = '';
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
    } else {
        $ip = $_SERVER['REMOTE_ADDR'];
    }
    return $ip;
}

/**
 * 检查IP是否被封禁
 *
 * @param string $ip
 * @return bool
 */
function is_ip_banned($ip) {
    $db_path = __DIR__ . '/db/main.db';
    if (!file_exists($db_path)) {
        return false;
    }

    try {
        $db = new SQLite3($db_path);
        
        $db->exec("CREATE TABLE IF NOT EXISTS banned_ips (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            ip_address TEXT NOT NULL UNIQUE,
            reason TEXT,
            banned_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            banned_by TEXT
        )");

        $stmt = $db->prepare("SELECT id FROM banned_ips WHERE ip_address = :ip");
        $stmt->bindValue(':ip', $ip, SQLITE3_TEXT);
        $result = $stmt->execute();
        
        $is_banned = $result->fetchArray(SQLITE3_ASSOC) !== false;
        
        $db->close();
        return $is_banned;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * 封禁IP
 *
 * @param string $ip
 * @param string $reason
 * @param string $banned_by
 * @return bool
 */
function ban_ip($ip, $reason = '', $banned_by = 'admin') {
    $db_path = __DIR__ . '/db/main.db';
    if (!file_exists($db_path)) {
        return false;
    }

    try {
        $db = new SQLite3($db_path);
        
        $db->exec("CREATE TABLE IF NOT EXISTS banned_ips (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            ip_address TEXT NOT NULL UNIQUE,
            reason TEXT,
            banned_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            banned_by TEXT
        )");

        $stmt = $db->prepare("INSERT OR REPLACE INTO banned_ips (ip_address, reason, banned_by) VALUES (:ip, :reason, :banned_by)");
        $stmt->bindValue(':ip', $ip, SQLITE3_TEXT);
        $stmt->bindValue(':reason', $reason, SQLITE3_TEXT);
        $stmt->bindValue(':banned_by', $banned_by, SQLITE3_TEXT);
        $result = $stmt->execute();
        
        $db->close();
        return $result !== false;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * 解封IP
 *
 * @param int $id
 * @return bool
 */
function unban_ip($id) {
    $db_path = __DIR__ . '/db/main.db';
    if (!file_exists($db_path)) {
        return false;
    }

    try {
        $db = new SQLite3($db_path);
        
        $stmt = $db->prepare("DELETE FROM banned_ips WHERE id = :id");
        $stmt->bindValue(':id', $id, SQLITE3_INTEGER);
        $result = $stmt->execute();
        
        $db->close();
        return $result !== false;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * 获取所有封禁IP列表
 *
 * @return array
 */
function get_banned_ips() {
    $db_path = __DIR__ . '/db/main.db';
    if (!file_exists($db_path)) {
        return [];
    }

    try {
        $db = new SQLite3($db_path);
        
        $db->exec("CREATE TABLE IF NOT EXISTS banned_ips (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            ip_address TEXT NOT NULL UNIQUE,
            reason TEXT,
            banned_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            banned_by TEXT
        )");

        $result = $db->query("SELECT * FROM banned_ips ORDER BY banned_at DESC");
        $banned_ips = [];
        
        while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
            $banned_ips[] = $row;
        }
        
        $db->close();
        return $banned_ips;
    } catch (Exception $e) {
        return [];
    }
}

/**
 * 检查并阻止被封禁的IP访问
 */
function check_ip_ban() {
    $ip = get_client_ip();
    if (is_ip_banned($ip)) {
        http_response_code(403);
        echo '<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>访问被禁止</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            padding: 20px;
        }
        .container {
            background: white;
            border-radius: 16px;
            padding: 40px;
            text-align: center;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            max-width: 500px;
        }
        h1 {
            color: #e53e3e;
            font-size: 32px;
            margin-bottom: 20px;
        }
        p {
            color: #4a5568;
            font-size: 16px;
            line-height: 1.6;
            margin-bottom: 20px;
        }
        .ip-display {
            background: #f7fafc;
            padding: 12px 20px;
            border-radius: 8px;
            font-family: monospace;
            color: #2d3748;
            display: inline-block;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🚫 访问被禁止</h1>
        <p>抱歉，您的IP地址已被封禁，无法访问此网站。</p>
        <p>您的IP地址：</p>
        <div class="ip-display">' . htmlspecialchars($ip) . '</div>
        <p style="margin-top: 20px; font-size: 14px; color: #718096;">如有疑问，请联系网站管理员。</p>
    </div>
</body>
</html>';
        exit;
    }
}
