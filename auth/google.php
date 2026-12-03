<?php
require_once __DIR__ . '/google_oauth.php';
if (current_user()) {
    redirect_to('akun.php');
}
if (GOOGLE_CLIENT_ID === '' || GOOGLE_CLIENT_SECRET === '') {
    $_SESSION['auth_error'] = 'Login Google belum aktif. Anda tetap bisa masuk atau mendaftar dengan email.';
    redirect_to('masuk.php');
}
try {
    $state = bin2hex(google_oauth_random(32));
    $verifier = google_oauth_base64url(google_oauth_random(32));
} catch (RuntimeException $exception) {
    error_log('NEWSORA Google OAuth could not generate a secure request state.');
    $_SESSION['auth_error'] = 'Login Google tidak dapat dimulai saat ini. Silakan coba kembali.';
    redirect_to('masuk.php');
}
$_SESSION['google_oauth'] = array(
    'state' => $state,
    'verifier' => $verifier,
    'started_at' => time()
);
$parameters = array(
    'client_id' => GOOGLE_CLIENT_ID,
    'redirect_uri' => GOOGLE_REDIRECT_URI,
    'response_type' => 'code',
    'scope' => 'openid email profile',
    'state' => $state,
    'code_challenge' => google_oauth_base64url(hash('sha256', $verifier, true)),
    'code_challenge_method' => 'S256',
    'prompt' => 'select_account'
);
header('Location: https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($parameters, '', '&'));
exit;
