<?php
$db_path = __DIR__ . '/db/main.db';
$db = new SQLite3($db_path);

if (!$db) {
    die("Error: Unable to open database.");
}

$db->exec('BEGIN');

try {
    $db->exec("CREATE TABLE IF NOT EXISTS users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        device_id TEXT,
        email TEXT UNIQUE,
        password_hash TEXT,
        name TEXT,
        avatar_url TEXT,
        is_active BOOLEAN DEFAULT 1,
        email_verified BOOLEAN DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        last_login_at DATETIME,
        ip_address TEXT
    )");

    $db->exec("CREATE TABLE IF NOT EXISTS user_sessions (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL,
        session_token TEXT UNIQUE NOT NULL,
        ip_address TEXT,
        user_agent TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        expires_at DATETIME NOT NULL,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )");

    $db->exec("CREATE TABLE IF NOT EXISTS password_resets (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL,
        token TEXT UNIQUE NOT NULL,
        expires_at DATETIME NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        used BOOLEAN DEFAULT 0,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )");

    $db->exec("CREATE TABLE IF NOT EXISTS photos (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER,
        device_id TEXT,
        original_image_path TEXT,
        generated_image_path TEXT,
        is_public BOOLEAN DEFAULT 1,
        mode TEXT DEFAULT 'user_template',
        prompt TEXT,
        access_token TEXT UNIQUE,
        festival TEXT,
        festival_style TEXT,
        template_id INTEGER,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )");

    $db->exec("CREATE TABLE IF NOT EXISTS red_envelopes (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        qrcode_path TEXT UNIQUE NOT NULL,
        is_used BOOLEAN DEFAULT 0,
        user_id INTEGER,
        is_hidden BOOLEAN DEFAULT 0,
        used_at DATETIME,
        FOREIGN KEY (user_id) REFERENCES users(id)
    )");

    $db->exec("CREATE TABLE IF NOT EXISTS visits (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        ip_address TEXT,
        user_agent TEXT,
        visit_time DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    $db->exec("CREATE TABLE IF NOT EXISTS settings (
        key TEXT PRIMARY KEY,
        value TEXT
    )");

    $db->exec("CREATE TABLE IF NOT EXISTS banned_ips (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        ip_address TEXT NOT NULL UNIQUE,
        reason TEXT,
        banned_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        banned_by TEXT
    )");

    $db->exec("CREATE INDEX IF NOT EXISTS idx_users_email ON users(email)");
    $db->exec("CREATE INDEX IF NOT EXISTS idx_users_device_id ON users(device_id)");
    $db->exec("CREATE INDEX IF NOT EXISTS idx_sessions_token ON user_sessions(session_token)");
    $db->exec("CREATE INDEX IF NOT EXISTS idx_sessions_user_id ON user_sessions(user_id)");
    $db->exec("CREATE INDEX IF NOT EXISTS idx_password_resets_token ON password_resets(token)");
    $db->exec("CREATE INDEX IF NOT EXISTS idx_photos_user_id ON photos(user_id)");
    $db->exec("CREATE INDEX IF NOT EXISTS idx_photos_access_token ON photos(access_token)");

    $db->exec('COMMIT');

    echo "SaaS database schema created successfully!\n";
    echo "Tables created:\n";
    echo "- users (extended with email, password, name, etc.)\n";
    echo "- user_sessions (session management)\n";
    echo "- password_resets (password reset functionality)\n";
    echo "- photos (with user isolation)\n";
    echo "- red_envelopes (with user tracking)\n";
    echo "- visits (visit tracking)\n";
    echo "- settings (system settings)\n";
    echo "- banned_ips (IP ban management)\n";

} catch (Exception $e) {
    $db->exec('ROLLBACK');
    die("Error creating database schema: " . $e->getMessage());
}

$db->close();
?>
