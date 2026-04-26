<?php
require_once 'oauth.php';

redirect_if_logged_in();

if (!oauth_google_is_configured()) {
    header('Location: login.php');
    exit();
}

$openid = google_openid_configuration();
$config = oauth_config();
$state = oauth_random_token();
$nonce = oauth_random_token();

$_SESSION['oauth_google_state'] = $state;
$_SESSION['oauth_google_nonce'] = $nonce;

$params = [
    'client_id' => $config['client_id'],
    'redirect_uri' => oauth_google_redirect_uri(),
    'response_type' => 'code',
    'scope' => 'openid email profile',
    'state' => $state,
    'nonce' => $nonce,
    'prompt' => 'select_account',
];

header('Location: ' . $openid['authorization_endpoint'] . '?' . http_build_query($params));
exit();
