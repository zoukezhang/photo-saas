<?php

defined('ABSPATH') || define('ABSPATH', dirname(__FILE__) . '/');

$env_file = ABSPATH . '.env';

if (file_exists($env_file)) {
    $lines = file($env_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        if (strpos($line, '=') === false) continue;
        list($name, $value) = explode('=', $line, 2);
        $name = trim($name);
        $value = trim($value);
        if (!array_key_exists($name, $_ENV)) {
            $_ENV[$name] = $value;
        }
        if (!array_key_exists($name, $_SERVER)) {
            $_SERVER[$name] = $value;
        }
    }
}

function get_env($key, $default = null) {
    $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key) ?? $default;
    if ($value === false || $value === null) {
        return $default;
    }
    if ($value === 'true') return true;
    if ($value === 'false') return false;
    return $value;
}

define('QINIU_ACCESS_KEY', get_env('QINIU_ACCESS_KEY', ''));
define('QINIU_SECRET_KEY', get_env('QINIU_SECRET_KEY', ''));
define('QINIU_BUCKET', get_env('QINIU_BUCKET', ''));
define('QINIU_DOMAIN', get_env('QINIU_DOMAIN', ''));

define('DOUBAO_API_KEY', get_env('DOUBAO_API_KEY', ''));
define('DOUBAO_API_URL', get_env('DOUBAO_API_URL', 'https://ark.cn-beijing.volces.com/api/v3/images/generations'));
define('DOUBAO_MODEL', get_env('DOUBAO_MODEL', 'doubao-seedream-4-5-251128'));

define('ADMIN_PASSWORD', get_env('ADMIN_PASSWORD', ''));

define('DEBUG_MODE', get_env('DEBUG_MODE', false));

if (DEBUG_MODE) {
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    ini_set('display_startup_errors', 0);
    error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED);
}

if (empty(QINIU_ACCESS_KEY) || empty(QINIU_SECRET_KEY)) {
    error_log('Warning: Qiniu credentials are not configured properly.');
}

if (empty(DOUBAO_API_KEY)) {
    error_log('Warning: Doubao API key is not configured properly.');
}

if (empty(ADMIN_PASSWORD)) {
    error_log('Error: ADMIN_PASSWORD is not configured.');
}

if (defined('ADMIN_PASSWORD') && ADMIN_PASSWORD === 'admin888') {
    error_log('Security Warning: Using default admin password "admin888". Please change ADMIN_PASSWORD in .env file for security.');
}
