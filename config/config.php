<?php
date_default_timezone_set('Asia/Jakarta');

define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'newsora');
define('DB_USER', 'root');
define('DB_PASS', '');
define('APP_NAME', 'NEWSORA');
$googleClientId = getenv('NEWSORA_GOOGLE_CLIENT_ID');
$googleClientSecret = getenv('NEWSORA_GOOGLE_CLIENT_SECRET');
define('GOOGLE_CLIENT_ID', $googleClientId ? trim($googleClientId) : '');
define('GOOGLE_CLIENT_SECRET', $googleClientSecret ? trim($googleClientSecret) : '');

$projectRoot = realpath(dirname(__DIR__));
$documentRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
$relativeRoot = '';
if ($projectRoot && $documentRoot) {
    $projectPath = str_replace('\\', '/', $projectRoot);
    $documentPath = rtrim(str_replace('\\', '/', $documentRoot), '/');
    if (stripos($projectPath, $documentPath) === 0) {
        $relativeRoot = substr($projectPath, strlen($documentPath));
    }
}
define('BASE_URL', rtrim('/' . trim($relativeRoot, '/'), '/'));
$googleRedirectUri = getenv('NEWSORA_GOOGLE_REDIRECT_URI');
define(
    'GOOGLE_REDIRECT_URI',
    $googleRedirectUri
        ? trim($googleRedirectUri)
        : 'http://localhost' . BASE_URL . '/auth/google-callback.php'
);

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params(0, BASE_URL . '/', '', !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', true);
    session_start();
}

function db()
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, array(
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ));
    }
    return $pdo;
}
