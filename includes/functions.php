<?php
require_once dirname(__DIR__) . '/config/config.php';

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function app_url($path)
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect_to($path)
{
    header('Location: ' . app_url($path));
    exit;
}

function csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(openssl_random_pseudo_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field()
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf()
{
    $submitted = isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    if (!$submitted || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $submitted)) {
        http_response_code(400);
        exit('Permintaan tidak valid. Muat ulang halaman dan coba kembali.');
    }
}

function is_admin()
{
    return !empty($_SESSION['admin_id']);
}

function require_admin()
{
    if (!is_admin()) {
        redirect_to('admin/login.php');
    }
}

function current_user()
{
    if (empty($_SESSION['user_id'])) {
        return false;
    }
    return array(
        'id' => (int) $_SESSION['user_id'],
        'name' => isset($_SESSION['user_name']) ? $_SESSION['user_name'] : '',
        'email' => isset($_SESSION['user_email']) ? $_SESSION['user_email'] : ''
    );
}

function login_user($user)
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_email'] = $user['email'];
    unset($_SESSION['user_login_attempts'], $_SESSION['google_oauth']);
}

function require_user()
{
    if (!current_user()) {
        redirect_to('masuk.php');
    }
}

function slugify($text)
{
    $text = trim($text);
    if (function_exists('iconv')) {
        $converted = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
        if ($converted !== false) {
            $text = $converted;
        }
    }
    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim($text, '-');
}

function valid_http_url($url)
{
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        return false;
    }
    $scheme = strtolower(parse_url($url, PHP_URL_SCHEME));
    return $scheme === 'http' || $scheme === 'https';
}

function format_date($date)
{
    $timestamp = strtotime($date);
    if (!$timestamp) {
        return '';
    }
    $months = array(
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
        7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
    );
    return date('d', $timestamp) . ' ' . $months[(int) date('n', $timestamp)] . ' ' . date('Y, H:i', $timestamp) . ' WIB';
}

function excerpt($text, $length)
{
    $text = trim(preg_replace('/\s+/', ' ', strip_tags($text)));
    if (function_exists('mb_strlen') && mb_strlen($text, 'UTF-8') > $length) {
        return mb_substr($text, 0, $length, 'UTF-8') . '…';
    }
    return strlen($text) > $length ? substr($text, 0, $length) . '…' : $text;
}

function track_visitor()
{
    if (PHP_SAPI === 'cli' || !isset($_SERVER['REMOTE_ADDR'])) {
        return;
    }
    $visitorHash = hash('sha256', date('Y-m-d') . '|newsora|' . $_SERVER['REMOTE_ADDR']);
    $statement = db()->prepare('INSERT IGNORE INTO visitors (visitor_hash, visited_on) VALUES (?, CURDATE())');
    $statement->execute(array($visitorHash));
}

function start_news_view_tracking($newsId)
{
    if (PHP_SAPI === 'cli') {
        return 0;
    }

    $pendingViews = isset($_SESSION['pending_news_views']) && is_array($_SESSION['pending_news_views'])
        ? $_SESSION['pending_news_views']
        : array();
    $cutoff = microtime(true) - 3600;
    foreach ($pendingViews as $token => $visit) {
        if (!is_array($visit) || !isset($visit['started_at']) || (float) $visit['started_at'] < $cutoff) {
            unset($pendingViews[$token]);
        }
    }
    while (count($pendingViews) >= 20) {
        array_shift($pendingViews);
    }

    $strong = false;
    $randomBytes = openssl_random_pseudo_bytes(32, $strong);
    if ($randomBytes === false || !$strong) {
        throw new RuntimeException('Unable to generate a secure news-view token.');
    }

    $token = bin2hex($randomBytes);
    $pendingViews[$token] = array(
        'news_id' => (int) $newsId,
        'started_at' => microtime(true)
    );
    $_SESSION['pending_news_views'] = $pendingViews;

    return $token;
}

function record_news_view($newsId)
{
    if (PHP_SAPI === 'cli') {
        return 0;
    }

    $connection = db();
    $connection->beginTransaction();
    try {
        $update = $connection->prepare("UPDATE news SET views = views + 1 WHERE id = ? AND status = 'published'");
        $update->execute(array((int) $newsId));
        if ($update->rowCount() !== 1) {
            $connection->rollBack();
            return 0;
        }

        $statement = $connection->prepare('INSERT INTO news_view_stats (news_id, viewed_on, views)
            VALUES (?, ?, 1)
            ON DUPLICATE KEY UPDATE views = views + 1');
        $statement->execute(array((int) $newsId, date('Y-m-d')));
        track_visitor();

        $count = $connection->prepare('SELECT views FROM news WHERE id = ?');
        $count->execute(array((int) $newsId));
        $views = (int) $count->fetchColumn();

        $connection->commit();
        return $views;
    } catch (Exception $exception) {
        if ($connection->inTransaction()) {
            $connection->rollBack();
        }
        throw $exception;
    }
}

function categories()
{
    return db()->query('SELECT id, name, slug FROM categories ORDER BY sort_order, name')->fetchAll();
}

function image_url($news)
{
    if (!empty($news['image_path'])) {
        return app_url($news['image_path']);
    }
    if (!empty($news['image_url']) && valid_http_url($news['image_url'])) {
        return $news['image_url'];
    }
    return app_url('assets/images/news-placeholder.svg');
}

function news_by_id($id, $publishedOnly)
{
    $sql = 'SELECT n.*, c.name AS category_name, c.slug AS category_slug
        FROM news n JOIN categories c ON c.id = n.category_id WHERE n.id = ?';
    if ($publishedOnly) {
        $sql .= " AND n.status = 'published'";
    }
    $statement = db()->prepare($sql);
    $statement->execute(array((int) $id));
    return $statement->fetch();
}

function news_image_upload($field)
{
    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $file = $_FILES[$field];
    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException('Gambar gagal diunggah atau melebihi batas 5 MB.');
    }
    if (!is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('Berkas unggahan tidak valid.');
    }
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    $extensions = array('image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp');
    if (!isset($extensions[$mime]) || getimagesize($file['tmp_name']) === false) {
        throw new RuntimeException('Format gambar harus JPG, PNG, atau WEBP.');
    }
    $directory = dirname(__DIR__) . '/uploads';
    if (!is_dir($directory) && !mkdir($directory, 0755, true)) {
        throw new RuntimeException('Folder upload tidak dapat dibuat.');
    }
    $name = bin2hex(openssl_random_pseudo_bytes(16)) . '.' . $extensions[$mime];
    if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $name)) {
        throw new RuntimeException('Gambar tidak dapat disimpan.');
    }
    return 'uploads/' . $name;
}

function remove_uploaded_image($path)
{
    if (strpos($path, 'uploads/') === 0) {
        $file = dirname(__DIR__) . '/' . $path;
        if (is_file($file)) {
            unlink($file);
        }
    }
}
