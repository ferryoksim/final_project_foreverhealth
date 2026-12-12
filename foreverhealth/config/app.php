<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    session_start();
}

date_default_timezone_set('Asia/Jakarta');

define('APP_NAME', 'Forever Health');
define('APP_TAGLINE', 'Health & Wellbeing Tracker · SDGs 3');
define('ROOT_PATH', dirname(__DIR__));
define('UPLOAD_ARTICLES_DIR', ROOT_PATH . '/uploads/articles');
define('UPLOAD_PROFILES_DIR', ROOT_PATH . '/uploads/profiles');
define('MAX_UPLOAD_BYTES', 2 * 1024 * 1024); // 2 MB

// Hitung BASE_URL otomatis agar bekerja baik di htdocs/foreverhealth maupun virtual host root
$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$baseUrl = rtrim(dirname($scriptName), '/');
if ($baseUrl === '.' || $baseUrl === '\\') {
    $baseUrl = '';
}
define('BASE_URL', $baseUrl);
