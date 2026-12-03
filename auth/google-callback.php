<?php
require_once __DIR__ . '/google_oauth.php';
$oauth = isset($_SESSION['google_oauth']) ? $_SESSION['google_oauth'] : false;
$state = isset($_GET['state']) && is_string($_GET['state']) ? $_GET['state'] : '';
if (!$oauth || empty($oauth['state']) || empty($oauth['verifier']) ||
    empty($oauth['started_at']) || $oauth['started_at'] < time() - 600 ||
    !$state || !hash_equals($oauth['state'], $state)) {
    google_oauth_fail('Permintaan login Google tidak valid atau sudah kedaluwarsa. Silakan coba kembali.');
}
if (isset($_GET['error'])) {
    google_oauth_fail('Login Google dibatalkan. Anda dapat mencoba kembali kapan saja.');
}
$code = isset($_GET['code']) && is_string($_GET['code']) ? $_GET['code'] : '';
if (!$code || strlen($code) > 2048) {
    google_oauth_fail('Google tidak mengirimkan kode login yang valid. Silakan coba kembali.');
}
unset($_SESSION['google_oauth']);
if (GOOGLE_CLIENT_ID === '' || GOOGLE_CLIENT_SECRET === '') {
    google_oauth_fail('Konfigurasi login Google belum tersedia.');
}
try {
    $tokens = google_oauth_request('https://oauth2.googleapis.com/token', array(
        'code' => $code,
        'client_id' => GOOGLE_CLIENT_ID,
        'client_secret' => GOOGLE_CLIENT_SECRET,
        'redirect_uri' => GOOGLE_REDIRECT_URI,
        'grant_type' => 'authorization_code',
        'code_verifier' => $oauth['verifier']
    ), null);
    if (empty($tokens['access_token']) || !is_string($tokens['access_token']) ||
        empty($tokens['token_type']) || !is_string($tokens['token_type']) ||
        strtolower($tokens['token_type']) !== 'bearer') {
        throw new RuntimeException('Google did not return a valid sign-in token.');
    }
    $profile = google_oauth_request('https://openidconnect.googleapis.com/v1/userinfo', null, $tokens['access_token']);
    $email = isset($profile['email']) && is_string($profile['email']) ?
        strtolower(trim($profile['email'])) : '';
    $subject = isset($profile['sub']) && is_string($profile['sub']) ? trim($profile['sub']) : '';
    $emailVerified = isset($profile['email_verified']) ? $profile['email_verified'] :
        (isset($profile['verified_email']) ? $profile['verified_email'] : false);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $subject === '' ||
        !is_scalar($emailVerified) ||
        !filter_var($emailVerified, FILTER_VALIDATE_BOOLEAN)) {
        throw new RuntimeException('Google profile verification was incomplete.');
    }
    $name = isset($profile['name']) && is_string($profile['name']) ? trim($profile['name']) : '';
    if ($name === '') {
        $name = strstr($email, '@', true);
    }
    $name = function_exists('mb_substr') ? mb_substr($name, 0, 100, 'UTF-8') : substr($name, 0, 100);

    db()->beginTransaction();
    $lookup = db()->prepare('SELECT id, name, email, google_sub FROM users WHERE google_sub = ? LIMIT 1');
    $lookup->execute(array($subject));
    $user = $lookup->fetch();
    if (!$user) {
        $lookup = db()->prepare('SELECT id, name, email, google_sub FROM users WHERE email = ? LIMIT 1');
        $lookup->execute(array($email));
        $user = $lookup->fetch();
        if ($user && !empty($user['google_sub']) && $user['google_sub'] !== $subject) {
            db()->rollBack();
            throw new RuntimeException('This email is already linked to another Google account.');
        }
        if ($user) {
            db()->prepare('UPDATE users SET google_sub = ? WHERE id = ? AND google_sub IS NULL')
                ->execute(array($subject, $user['id']));
            $lookup = db()->prepare('SELECT id, name, email, google_sub FROM users WHERE id = ? LIMIT 1');
            $lookup->execute(array($user['id']));
            $user = $lookup->fetch();
        } else {
            db()->prepare('INSERT INTO users (name, email, google_sub) VALUES (?, ?, ?)')
                ->execute(array($name, $email, $subject));
            $user = array('id' => db()->lastInsertId(), 'name' => $name, 'email' => $email);
        }
    }
    db()->commit();
    login_user($user);
    redirect_to('akun.php');
} catch (Exception $exception) {
    if (db()->inTransaction()) {
        db()->rollBack();
    }
    error_log('NEWSORA Google OAuth sign-in failed: ' . $exception->getMessage());
    $_SESSION['auth_error'] = 'Akun Google tidak dapat diverifikasi. Silakan coba kembali atau masuk dengan email.';
    redirect_to('masuk.php');
}
