<?php
session_start();

// Tạo state ngẫu nhiên để bảo mật
$state = bin2hex(random_bytes(16));
$_SESSION['oauth_state'] = $state;

// Thông tin GitHub OAuth App
// Bạn cần tạo GitHub OAuth App tại: https://github.com/settings/developers
// Sau đó thay thế CLIENT_ID và REDIRECT_URI bên dưới
define('GITHUB_CLIENT_ID', 'Ov23liydSbngjwy7RzB6'); // Thay bằng Client ID của bạn
define('GITHUB_REDIRECT_URI', 'https://nguyenlong05052005.gamer.gd/event-ticketing/github_callback.php'); // Thay bằng URL callback của bạn

$params = http_build_query([
    'client_id' => GITHUB_CLIENT_ID,
    'redirect_uri' => GITHUB_REDIRECT_URI,
    'scope' => 'user:email',
    'state' => $state,
    'allow_signup' => 'true'
]);

$authUrl = 'https://github.com/login/oauth/authorize?' . $params;

// Redirect đến GitHub để đăng nhập
header('Location: ' . $authUrl);
exit;
?>

