<?php
require_once 'oauth.php';

redirect_if_logged_in();

if (!oauth_google_is_configured()) {
    header('Location: login.php');
    exit();
}

$error = $_GET['error'] ?? '';
if ($error !== '') {
    $_SESSION['cart_msg'] = 'Google login was cancelled or denied.';
    header('Location: login.php');
    exit();
}

$state = $_GET['state'] ?? '';
$code = $_GET['code'] ?? '';
$expected_state = $_SESSION['oauth_google_state'] ?? '';
$expected_nonce = $_SESSION['oauth_google_nonce'] ?? '';

unset($_SESSION['oauth_google_state'], $_SESSION['oauth_google_nonce']);

if ($state === '' || $code === '' || $expected_state === '' || !hash_equals($expected_state, $state)) {
    $_SESSION['cart_msg'] = 'Invalid Google OAuth state.';
    header('Location: login.php');
    exit();
}

try {
    $openid = google_openid_configuration();
    $config = oauth_config();
    $tokens = oauth_http_post_form($openid['token_endpoint'], [
        'code' => $code,
        'client_id' => $config['client_id'],
        'client_secret' => $config['client_secret'],
        'redirect_uri' => oauth_google_redirect_uri(),
        'grant_type' => 'authorization_code',
    ]);

    $id_token = $tokens['id_token'] ?? '';
    if ($id_token === '') {
        throw new RuntimeException('Google did not return an ID token.');
    }

    $claims = verify_google_id_token($id_token, $expected_nonce);
    $conn = db();
    $user_id = oauth_login_or_register_google_user($conn, $claims);

    session_regenerate_id(true);
    $_SESSION['user_id'] = $user_id;
    $_SESSION['username'] = $claims['name'] ?? $claims['email'] ?? 'Google User';

    header('Location: profile.php');
    exit();
} catch (Throwable $e) {
    $_SESSION['cart_msg'] = 'Google login failed. Check your OAuth config and callback URL.';
    header('Location: login.php');
    exit();
}
