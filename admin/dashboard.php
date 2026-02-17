<?php
ini_set('upload_max_filesize', '64M');
ini_set('post_max_size', '64M');

session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../functions.php';
require_once __DIR__ . '/../Auth.php';

check_ip_ban();

$db_path = __DIR__ . '/../db/main.db';
$db = new SQLite3($db_path);

$page = $_GET['page'] ?? 'dashboard';
$message = '';
$messageType = 'success';

if (isset($_GET['message'])) {
    $message = htmlspecialchars($_GET['message']);
    $messageType = $_GET['type'] ?? 'success';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'ban_user') {
        $user_id = (int)$_POST['user_id'];
        $reason = trim($_POST['reason'] ?? '');
        
        $stmt = $db->prepare('UPDATE users SET is_active = 0 WHERE id = :id');
        $stmt->bindValue(':id', $user_id, SQLITE3_INTEGER);
        $stmt->execute();
        
        $message = '用户已成功封禁';
        header("Location: dashboard.php?page=users&message=" . urlencode($message) . "&type=success");
        exit;
    }
    
    if ($action === 'unban_user') {
        $user_id = (int)$_POST['user_id'];
        
        $stmt = $db->prepare('UPDATE users SET is_active = 1 WHERE id = :id');
        $stmt->bindValue(':id', $user_id, SQLITE3_INTEGER);
        $stmt->execute();
        
        $message = '用户已成功解封';
        header("Location: dashboard.php?page=users&message=" . urlencode($message) . "&type=success");
        exit;
    }
    
    if ($action === 'delete_photo') {
        $photo_id = (int)$_POST['photo_id'];
        
        $stmt = $db->prepare('DELETE FROM photos WHERE id = :id');
        $stmt->bindValue(':id', $photo_id, SQLITE3_INTEGER);
        $stmt->execute();
        
        $message = '照片已成功删除';
        header("Location: dashboard.php?page=photos&message=" . urlencode($message) . "&type=success");
        exit;
    }
    
    if ($action === 'delete_template') {
        $template_id = (int)$_POST['template_id'];
        
        $stmt = $db->prepare('DELETE FROM photo_templates WHERE id = :id');
        $stmt->bindValue(':id', $template_id, SQLITE3_INTEGER);
        $stmt->execute();
        
        $message = '模板已成功删除';
        header("Location: dashboard.php?page=templates&message=" . urlencode($message) . "&type=success");
        exit;
    }
    
    if ($action === 'update_settings') {
        $settings = [
            'site_name' => trim($_POST['site_name'] ?? '合影系统'),
            'site_description' => trim($_POST['site_description'] ?? ''),
            'max_participations' => (int)($_POST['max_participations'] ?? 1),
            'enable_registration' => isset($_POST['enable_registration']) ? '1' : '0',
            'enable_template_creation' => isset($_POST['enable_template_creation']) ? '1' : '0',
        ];
        
        foreach ($settings as $key => $value) {
            $stmt = $db->prepare("INSERT OR REPLACE INTO settings (key, value) VALUES (:key, :value)");
            $stmt->bindValue(':key', $key, SQLITE3_TEXT);
            $stmt->bindValue(':value', $value, SQLITE3_TEXT);
            $stmt->execute();
        }
        
        $message = '设置已成功更新';
        header("Location: dashboard.php?page=settings&message=" . urlencode($message) . "&type=success");
        exit;
    }
    
    if ($action === 'ban_ip') {
        $ip = trim($_POST['ip_address'] ?? '');
        $reason = trim($_POST['ban_reason'] ?? '');
        
        if (!empty($ip)) {
            if (ban_ip($ip, $reason, 'admin')) {
                $message = "IP {$ip} 已成功封禁";
            } else {
                $message = '封禁IP失败';
                $messageType = 'error';
            }
        }
        
        header("Location: dashboard.php?page=security&message=" . urlencode($message) . "&type={$messageType}");
        exit;
    }
    
    if ($action === 'unban_ip') {
        $ban_id = (int)$_POST['ban_id'];
        
        if (unban_ip($ban_id)) {
            $message = 'IP已成功解封';
        } else {
            $message = '解封IP失败';
            $messageType = 'error';
        }
        
        header("Location: dashboard.php?page=security&message=" . urlencode($message) . "&type={$messageType}");
        exit;
    }
}

if (isset($_GET['action'])) {
    if ($_GET['action'] === 'toggle_photo' && isset($_GET['id'])) {
        $new_status = (int)$_GET['status'];
        $stmt = $db->prepare('UPDATE photos SET is_public = :status WHERE id = :id');
        $stmt->bindValue(':status', $new_status, SQLITE3_INTEGER);
        $stmt->bindValue(':id', (int)$_GET['id'], SQLITE3_INTEGER);
        $stmt->execute();
        
        $message = '照片状态已更新';
        header("Location: dashboard.php?page=photos&message=" . urlencode($message) . "&type=success");
        exit;
    }
    
    if ($_GET['action'] === 'toggle_template' && isset($_GET['id'])) {
        $new_status = (int)$_GET['status'];
        $stmt = $db->prepare('UPDATE photo_templates SET is_public = :status WHERE id = :id');
        $stmt->bindValue(':status', $new_status, SQLITE3_INTEGER);
        $stmt->bindValue(':id', (int)$_GET['id'], SQLITE3_INTEGER);
        $stmt->execute();
        
        $message = '模板状态已更新';
        header("Location: dashboard.php?page=templates&message=" . urlencode($message) . "&type=success");
        exit;
    }
}

$total_users = $db->querySingle('SELECT COUNT(id) FROM users');
$total_photos = $db->querySingle('SELECT COUNT(id) FROM photos');
$total_templates = $db->querySingle('SELECT COUNT(id) FROM photo_templates');
$total_visits = $db->querySingle("SELECT COUNT(id) FROM visits");
$unique_visitors = $db->querySingle("SELECT COUNT(DISTINCT ip_address) FROM visits");

$total_user_qrs = $db->querySingle('SELECT COUNT(id) FROM user_red_packets');
$used_user_qrs = $db->querySingle('SELECT COUNT(id) FROM user_red_packets WHERE is_used = 1');
$remaining_user_qrs = $total_user_qrs - $used_user_qrs;

$public_photos = $db->querySingle('SELECT COUNT(id) FROM photos WHERE is_public = 1');
$public_templates = $db->querySingle('SELECT COUNT(id) FROM photo_templates WHERE is_public = 1');

$banned_ips = get_banned_ips();

$site_name = $db->querySingle("SELECT value FROM settings WHERE key = 'site_name'") ?? '合影系统';
$site_description = $db->querySingle("SELECT value FROM settings WHERE key = 'site_description'") ?? '';
$max_participations = $db->querySingle("SELECT value FROM settings WHERE key = 'max_participations'") ?? '1';
$enable_registration = $db->querySingle("SELECT value FROM settings WHERE key = 'enable_registration'") ?? '1';
$enable_template_creation = $db->querySingle("SELECT value FROM settings WHERE key = 'enable_template_creation'") ?? '1';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>后台管理系统 - <?php echo htmlspecialchars($site_name); ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background: #f5f7fa;
            min-height: 100vh;
            display: flex;
        }

        .sidebar {
            width: 260px;
            background: linear-gradient(180deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 24px 0;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            box-shadow: 4px 0 20px rgba(0, 0, 0, 0.1);
        }

        .sidebar-header {
            padding: 0 24px 24px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            margin-bottom: 24px;
        }

        .sidebar-header h1 {
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 4px;
        }

        .sidebar-header p {
            font-size: 12px;
            opacity: 0.8;
        }

        .nav-menu {
            list-style: none;
            padding: 0 12px;
        }

        .nav-item {
            margin-bottom: 4px;
        }

        .nav-link {
            display: flex;
            align-items: center;
            padding: 12px 16px;
            color: rgba(255, 255, 255, 0.9);
            text-decoration: none;
            border-radius: 8px;
            transition: all 0.3s ease;
            font-size: 14px;
            font-weight: 500;
        }

        .nav-link:hover {
            background: rgba(255, 255, 255, 0.1);
            color: white;
        }

        .nav-link.active {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            font-weight: 600;
        }

        .nav-icon {
            margin-right: 12px;
            font-size: 18px;
        }

        .main-content {
            flex: 1;
            margin-left: 260px;
            padding: 32px;
            max-width: 1400px;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 32px;
        }

        .page-title {
            font-size: 28px;
            font-weight: 700;
            color: #2d3748;
        }

        .message-box {
            background: white;
            border-radius: 12px;
            padding: 16px 24px;
            margin-bottom: 24px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
            border-left: 4px solid #48bb78;
            animation: slideIn 0.3s ease;
        }

        .message-box.error {
            border-left-color: #f56565;
            background: #fff5f5;
        }

        .message-box p {
            font-size: 14px;
            color: #2d3748;
            font-weight: 500;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 32px;
        }

        .stat-card {
            background: white;
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.1);
        }

        .stat-header {
            display: flex;
            align-items: center;
            margin-bottom: 16px;
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin-right: 16px;
        }

        .stat-icon.blue {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .stat-icon.green {
            background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
            color: white;
        }

        .stat-icon.orange {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
        }

        .stat-icon.purple {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            color: white;
        }

        .stat-title {
            font-size: 14px;
            color: #718096;
            font-weight: 500;
        }

        .stat-value {
            font-size: 32px;
            font-weight: 700;
            color: #2d3748;
            margin-bottom: 8px;
        }

        .stat-change {
            font-size: 12px;
            color: #48bb78;
            font-weight: 500;
        }

        .stat-change.negative {
            color: #f56565;
        }

        .card {
            background: white;
            border-radius: 16px;
            padding: 28px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
            margin-bottom: 24px;
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
        }

        .card-title {
            font-size: 18px;
            font-weight: 700;
            color: #2d3748;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
        }

        .table th,
        .table td {
            padding: 16px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }

        .table th {
            font-size: 12px;
            font-weight: 600;
            color: #718096;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .table td {
            font-size: 14px;
            color: #2d3748;
        }

        .table tr:hover {
            background: #f7fafc;
        }

        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .badge.success {
            background: #c6f6d5;
            color: #22543d;
        }

        .badge.warning {
            background: #feebc8;
            color: #744210;
        }

        .badge.danger {
            background: #fed7d7;
            color: #742a2a;
        }

        .btn {
            display: inline-block;
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            text-align: center;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        }

        .btn-success {
            background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
            color: white;
        }

        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(67, 233, 123, 0.4);
        }

        .btn-danger {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
        }

        .btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(245, 87, 108, 0.4);
        }

        .btn-sm {
            padding: 6px 12px;
            font-size: 12px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            font-weight: 600;
            color: #4a5568;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .form-input,
        .form-select,
        .form-textarea {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s ease;
            background: #f7fafc;
        }

        .form-input:focus,
        .form-select:focus,
        .form-textarea:focus {
            outline: none;
            border-color: #667eea;
            background: white;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .form-textarea {
            min-height: 100px;
            resize: vertical;
        }

        .form-checkbox {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .form-checkbox input {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }

        .form-checkbox label {
            font-size: 14px;
            color: #4a5568;
            cursor: pointer;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #718096;
        }

        .empty-state-icon {
            font-size: 48px;
            margin-bottom: 16px;
        }

        .empty-state-text {
            font-size: 16px;
            font-weight: 500;
        }

        @media (max-width: 1024px) {
            .sidebar {
                width: 200px;
            }

            .main-content {
                margin-left: 200px;
                padding: 24px;
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                position: relative;
                height: auto;
            }

            .main-content {
                margin-left: 0;
                padding: 16px;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <aside class="sidebar">
        <div class="sidebar-header">
            <h1>🎊 后台管理</h1>
            <p><?php echo htmlspecialchars($site_name); ?></p>
        </div>
        <ul class="nav-menu">
            <li class="nav-item">
                <a href="?page=dashboard" class="nav-link <?php echo $page === 'dashboard' ? 'active' : ''; ?>">
                    <span class="nav-icon">📊</span>
                    数据概览
                </a>
            </li>
            <li class="nav-item">
                <a href="?page=users" class="nav-link <?php echo $page === 'users' ? 'active' : ''; ?>">
                    <span class="nav-icon">👥</span>
                    用户管理
                </a>
            </li>
            <li class="nav-item">
                <a href="?page=templates" class="nav-link <?php echo $page === 'templates' ? 'active' : ''; ?>">
                    <span class="nav-icon">🎨</span>
                    模板管理
                </a>
            </li>
            <li class="nav-item">
                <a href="?page=photos" class="nav-link <?php echo $page === 'photos' ? 'active' : ''; ?>">
                    <span class="nav-icon">📸</span>
                    照片管理
                </a>
            </li>
            <li class="nav-item">
                <a href="?page=hongbao" class="nav-link <?php echo $page === 'hongbao' ? 'active' : ''; ?>">
                    <span class="nav-icon">🧧</span>
                    红包管理
                </a>
            </li>
            <li class="nav-item">
                <a href="?page=security" class="nav-link <?php echo $page === 'security' ? 'active' : ''; ?>">
                    <span class="nav-icon">🔒</span>
                    安全管理
                </a>
            </li>
            <li class="nav-item">
                <a href="?page=settings" class="nav-link <?php echo $page === 'settings' ? 'active' : ''; ?>">
                    <span class="nav-icon">⚙️</span>
                    系统设置
                </a>
            </li>
        </ul>
    </aside>

    <main class="main-content">
        <div class="page-header">
            <h1 class="page-title">
                <?php
                $titles = [
                    'dashboard' => '📊 数据概览',
                    'users' => '👥 用户管理',
                    'templates' => '🎨 模板管理',
                    'photos' => '📸 照片管理',
                    'hongbao' => '🧧 红包管理',
                    'security' => '🔒 安全管理',
                    'settings' => '⚙️ 系统设置'
                ];
                echo $titles[$page] ?? '📊 数据概览';
                ?>
            </h1>
            <a href="logout.php" class="btn btn-danger">退出登录</a>
        </div>

        <?php if ($message): ?>
            <div class="message-box <?php echo $messageType; ?>">
                <p><?php echo $message; ?></p>
            </div>
        <?php endif; ?>

        <?php
        if ($page === 'dashboard') {
            include 'dashboard_content.php';
        } elseif ($page === 'users') {
            include 'users_content.php';
        } elseif ($page === 'templates') {
            include 'templates_content.php';
        } elseif ($page === 'photos') {
            include 'photos_content.php';
        } elseif ($page === 'hongbao') {
            include 'hongbao_content.php';
        } elseif ($page === 'security') {
            include 'security_content.php';
        } elseif ($page === 'settings') {
            include 'settings_content.php';
        }
        ?>
    </main>
</body>
</html>
