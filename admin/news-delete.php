<?php
require_once dirname(__DIR__) . '/includes/functions.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Metode tidak diizinkan.');
}
verify_csrf();
$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
$story = news_by_id($id, false);
if ($story) {
    $delete = db()->prepare('DELETE FROM news WHERE id = ?');
    $delete->execute(array($id));
    if ($story['image_path']) {
        remove_uploaded_image($story['image_path']);
    }
    $_SESSION['admin_notice'] = 'Berita berhasil dihapus.';
}
redirect_to('admin/news.php');
