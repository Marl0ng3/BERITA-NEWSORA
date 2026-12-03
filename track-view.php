<?php
require_once __DIR__ . '/includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    echo json_encode(array('error' => 'Metode permintaan tidak diizinkan.'));
    exit;
}

verify_csrf();

$token = isset($_POST['view_token']) && is_string($_POST['view_token']) ? $_POST['view_token'] : '';
if (!preg_match('/\A[a-f0-9]{64}\z/', $token)
    || !isset($_SESSION['pending_news_views'][$token])
    || !is_array($_SESSION['pending_news_views'][$token])) {
    http_response_code(400);
    echo json_encode(array('error' => 'Token kunjungan tidak valid.'));
    exit;
}

$visit = $_SESSION['pending_news_views'][$token];
if (!isset($visit['news_id'], $visit['started_at'])
    || !is_numeric($visit['news_id'])
    || !is_numeric($visit['started_at'])
    || microtime(true) - (float) $visit['started_at'] < 7) {
    http_response_code(409);
    echo json_encode(array('error' => 'Waktu membaca belum mencapai 7 detik.'));
    exit;
}

$views = record_news_view((int) $visit['news_id']);
unset($_SESSION['pending_news_views'][$token]);

if ($views < 1) {
    http_response_code(410);
    echo json_encode(array('error' => 'Berita tidak lagi tersedia.'));
    exit;
}

echo json_encode(array('tracked' => true, 'views' => $views));
