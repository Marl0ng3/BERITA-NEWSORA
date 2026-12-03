<?php
require_once dirname(__DIR__) . '/includes/functions.php';

function google_oauth_fail($message)
{
    unset($_SESSION['google_oauth']);
    $_SESSION['auth_error'] = $message;
    redirect_to('masuk.php');
}

function google_oauth_random($length)
{
    $strong = false;
    $bytes = openssl_random_pseudo_bytes($length, $strong);
    if ($bytes === false || !$strong) {
        throw new RuntimeException('Secure random generation is unavailable.');
    }
    return $bytes;
}

function google_oauth_base64url($value)
{
    return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
}

function google_oauth_request($url, $postFields, $accessToken)
{
    $curl = curl_init($url);
    $options = array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_USERAGENT => 'NEWSORA Google Sign-In/1.0',
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_HTTPHEADER => array('Accept: application/json')
    );
    if ($postFields !== null) {
        $options[CURLOPT_POST] = true;
        $options[CURLOPT_POSTFIELDS] = http_build_query($postFields, '', '&');
        $options[CURLOPT_HTTPHEADER][] = 'Content-Type: application/x-www-form-urlencoded';
    }
    if ($accessToken !== null) {
        $options[CURLOPT_HTTPHEADER][] = 'Authorization: Bearer ' . $accessToken;
    }
    curl_setopt_array($curl, $options);
    $response = curl_exec($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $curlError = curl_error($curl);
    curl_close($curl);
    if ($response === false) {
        error_log('NEWSORA Google OAuth request failed: ' . $curlError);
        throw new RuntimeException('Google sign-in is temporarily unavailable.');
    }
    $data = json_decode($response, true);
    if ($status < 200 || $status >= 300 || !is_array($data)) {
        error_log('NEWSORA Google OAuth returned HTTP ' . $status . '.');
        throw new RuntimeException('Google could not verify this sign-in.');
    }
    return $data;
}
