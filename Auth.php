<?php

require_once __DIR__ . '/functions.php';

class Auth {
    private $db;
    private $session_timeout = 86400;

    public function __construct() {
        $db_path = __DIR__ . '/db/main.db';
        $this->db = new SQLite3($db_path);
        $this->db->busyTimeout(5000);
    }

    public function register($email, $password, $name = '') {
        $email = trim(strtolower($email));
        $name = trim($name);

        if (!$this->validateEmail($email)) {
            return ['success' => false, 'error' => 'invalid_email'];
        }

        if (!$this->validatePassword($password)) {
            return ['success' => false, 'error' => 'weak_password'];
        }

        $stmt = $this->db->prepare('SELECT id FROM users WHERE email = :email');
        $stmt->bindValue(':email', $email, SQLITE3_TEXT);
        $result = $stmt->execute();
        
        if ($result->fetchArray()) {
            return ['success' => false, 'error' => 'email_exists'];
        }

        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        $device_id = $this->generateDeviceId();
        $ip_address = get_client_ip();

        $stmt = $this->db->prepare('INSERT INTO users (email, password_hash, name, device_id, ip_address) VALUES (:email, :password_hash, :name, :device_id, :ip_address)');
        $stmt->bindValue(':email', $email, SQLITE3_TEXT);
        $stmt->bindValue(':password_hash', $password_hash, SQLITE3_TEXT);
        $stmt->bindValue(':name', $name ?: explode('@', $email)[0], SQLITE3_TEXT);
        $stmt->bindValue(':device_id', $device_id, SQLITE3_TEXT);
        $stmt->bindValue(':ip_address', $ip_address, SQLITE3_TEXT);
        
        if ($stmt->execute()) {
            $user_id = $this->db->lastInsertRowID();
            return ['success' => true, 'user_id' => $user_id];
        }

        return ['success' => false, 'error' => 'database_error'];
    }

    public function login($email, $password) {
        $email = trim(strtolower($email));

        $stmt = $this->db->prepare('SELECT id, email, password_hash, name, avatar_url, is_active FROM users WHERE email = :email');
        $stmt->bindValue(':email', $email, SQLITE3_TEXT);
        $result = $stmt->execute();
        $user = $result->fetchArray(SQLITE3_ASSOC);

        if (!$user) {
            return ['success' => false, 'error' => 'user_not_found'];
        }

        if (!$user['is_active']) {
            return ['success' => false, 'error' => 'account_inactive'];
        }

        if (!password_verify($password, $user['password_hash'])) {
            return ['success' => false, 'error' => 'invalid_password'];
        }

        $session_token = bin2hex(random_bytes(32));
        $expires_at = date('Y-m-d H:i:s', time() + $this->session_timeout);
        $ip_address = get_client_ip();
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';

        $stmt = $this->db->prepare('INSERT INTO user_sessions (user_id, session_token, ip_address, user_agent, expires_at) VALUES (:user_id, :session_token, :ip_address, :user_agent, :expires_at)');
        $stmt->bindValue(':user_id', $user['id'], SQLITE3_INTEGER);
        $stmt->bindValue(':session_token', $session_token, SQLITE3_TEXT);
        $stmt->bindValue(':ip_address', $ip_address, SQLITE3_TEXT);
        $stmt->bindValue(':user_agent', $user_agent, SQLITE3_TEXT);
        $stmt->bindValue(':expires_at', $expires_at, SQLITE3_TEXT);
        $stmt->execute();

        $update_stmt = $this->db->prepare('UPDATE users SET last_login_at = CURRENT_TIMESTAMP WHERE id = :id');
        $update_stmt->bindValue(':id', $user['id'], SQLITE3_INTEGER);
        $update_stmt->execute();

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['session_token'] = $session_token;
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_avatar'] = $user['avatar_url'];

        return ['success' => true, 'user' => [
            'id' => $user['id'],
            'email' => $user['email'],
            'name' => $user['name'],
            'avatar_url' => $user['avatar_url']
        ]];
    }

    public function logout() {
        if (isset($_SESSION['session_token'])) {
            $stmt = $this->db->prepare('DELETE FROM user_sessions WHERE session_token = :token');
            $stmt->bindValue(':token', $_SESSION['session_token'], SQLITE3_TEXT);
            $stmt->execute();
        }

        session_destroy();
        return ['success' => true];
    }

    public function getCurrentUser() {
        if (!isset($_SESSION['user_id']) || !isset($_SESSION['session_token'])) {
            return null;
        }

        $stmt = $this->db->prepare('SELECT u.*, s.expires_at FROM users u INNER JOIN user_sessions s ON u.id = s.user_id WHERE u.id = :user_id AND s.session_token = :session_token AND s.expires_at > CURRENT_TIMESTAMP');
        $stmt->bindValue(':user_id', $_SESSION['user_id'], SQLITE3_INTEGER);
        $stmt->bindValue(':session_token', $_SESSION['session_token'], SQLITE3_TEXT);
        $result = $stmt->execute();
        $user = $result->fetchArray(SQLITE3_ASSOC);

        if (!$user) {
            $this->logout();
            return null;
        }

        return $user;
    }

    public function requireLogin() {
        $user = $this->getCurrentUser();
        if (!$user) {
            header('Location: /auth/login.php');
            exit;
        }
        return $user;
    }

    public function createPasswordResetToken($email) {
        $email = trim(strtolower($email));

        $stmt = $this->db->prepare('SELECT id FROM users WHERE email = :email');
        $stmt->bindValue(':email', $email, SQLITE3_TEXT);
        $result = $stmt->execute();
        $user = $result->fetchArray(SQLITE3_ASSOC);

        if (!$user) {
            return ['success' => false, 'error' => 'user_not_found'];
        }

        $token = bin2hex(random_bytes(32));
        $expires_at = date('Y-m-d H:i:s', time() + 3600);

        $stmt = $this->db->prepare('INSERT INTO password_resets (user_id, token, expires_at) VALUES (:user_id, :token, :expires_at)');
        $stmt->bindValue(':user_id', $user['id'], SQLITE3_INTEGER);
        $stmt->bindValue(':token', $token, SQLITE3_TEXT);
        $stmt->bindValue(':expires_at', $expires_at, SQLITE3_TEXT);
        $stmt->execute();

        return ['success' => true, 'token' => $token];
    }

    public function resetPassword($token, $new_password) {
        if (!$this->validatePassword($new_password)) {
            return ['success' => false, 'error' => 'weak_password'];
        }

        $stmt = $this->db->prepare('SELECT pr.user_id, pr.used FROM password_resets pr WHERE pr.token = :token AND pr.expires_at > CURRENT_TIMESTAMP');
        $stmt->bindValue(':token', $token, SQLITE3_TEXT);
        $result = $stmt->execute();
        $reset = $result->fetchArray(SQLITE3_ASSOC);

        if (!$reset) {
            return ['success' => false, 'error' => 'invalid_token'];
        }

        if ($reset['used']) {
            return ['success' => false, 'error' => 'token_used'];
        }

        $password_hash = password_hash($new_password, PASSWORD_DEFAULT);

        $this->db->exec('BEGIN');
        try {
            $stmt = $this->db->prepare('UPDATE users SET password_hash = :password_hash WHERE id = :user_id');
            $stmt->bindValue(':password_hash', $password_hash, SQLITE3_TEXT);
            $stmt->bindValue(':user_id', $reset['user_id'], SQLITE3_INTEGER);
            $stmt->execute();

            $stmt = $this->db->prepare('UPDATE password_resets SET used = 1 WHERE token = :token');
            $stmt->bindValue(':token', $token, SQLITE3_TEXT);
            $stmt->execute();

            $this->db->exec('COMMIT');
            return ['success' => true];
        } catch (Exception $e) {
            $this->db->exec('ROLLBACK');
            return ['success' => false, 'error' => 'database_error'];
        }
    }

    public function updateProfile($user_id, $data) {
        $allowed_fields = ['name', 'avatar_url'];
        $updates = [];
        $params = [];

        foreach ($allowed_fields as $field) {
            if (isset($data[$field])) {
                $updates[] = "$field = :$field";
                $params[":$field"] = $data[$field];
            }
        }

        if (empty($updates)) {
            return ['success' => false, 'error' => 'no_valid_fields'];
        }

        $params[':user_id'] = $user_id;
        $sql = 'UPDATE users SET ' . implode(', ', $updates) . ', updated_at = CURRENT_TIMESTAMP WHERE id = :user_id';

        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, SQLITE3_TEXT);
        }

        if ($stmt->execute()) {
            return ['success' => true];
        }

        return ['success' => false, 'error' => 'database_error'];
    }

    public function changePassword($user_id, $current_password, $new_password) {
        $stmt = $this->db->prepare('SELECT password_hash FROM users WHERE id = :user_id');
        $stmt->bindValue(':user_id', $user_id, SQLITE3_INTEGER);
        $result = $stmt->execute();
        $user = $result->fetchArray(SQLITE3_ASSOC);

        if (!$user) {
            return ['success' => false, 'error' => 'user_not_found'];
        }

        if (!password_verify($current_password, $user['password_hash'])) {
            return ['success' => false, 'error' => 'invalid_current_password'];
        }

        if (!$this->validatePassword($new_password)) {
            return ['success' => false, 'error' => 'weak_password'];
        }

        $password_hash = password_hash($new_password, PASSWORD_DEFAULT);

        $stmt = $this->db->prepare('UPDATE users SET password_hash = :password_hash, updated_at = CURRENT_TIMESTAMP WHERE id = :user_id');
        $stmt->bindValue(':password_hash', $password_hash, SQLITE3_TEXT);
        $stmt->bindValue(':user_id', $user_id, SQLITE3_INTEGER);

        if ($stmt->execute()) {
            return ['success' => true];
        }

        return ['success' => false, 'error' => 'database_error'];
    }

    private function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    private function validatePassword($password) {
        return strlen($password) >= 8;
    }

    private function generateDeviceId() {
        return hash('sha256', ($_SERVER['HTTP_USER_AGENT'] ?? 'unknown') . time() . random_bytes(16));
    }

    public function __destruct() {
        if ($this->db) {
            $this->db->close();
        }
    }
}
?>
