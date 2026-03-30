<?php
session_start();
include 'config/config.php';
include 'config/config_google.php';

$state = bin2hex(random_bytes(8));
$_SESSION['oauth_state'] = $state;

$params = http_build_query([
    'client_id' => GOOGLE_CLIENT_ID,
    'redirect_uri' => GOOGLE_REDIRECT_URL,
    'response_type' => 'code',
    'scope' => 'openid email profile',
    'state' => $state,
    'access_type' => 'offline',
    'prompt' => 'select_account'
]);

$authUrl = 'https://accounts.google.com/o/oauth2/v2/auth?' . $params;

// Khi đã chắc client_id và redirect URI đúng, redirect:
header('Location: ' . $authUrl);
exit;