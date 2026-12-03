<?php
require_once __DIR__ . '/includes/functions.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Metode tidak diizinkan.');
}
verify_csrf();
unset($_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['user_email'], $_SESSION['google_oauth']);
session_regenerate_id(true);
$_SESSION['auth_notice'] = 'Anda telah keluar dari akun NEWSORA.';
redirect_to('masuk.php');
