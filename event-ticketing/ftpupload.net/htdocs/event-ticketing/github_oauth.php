<?php
session_start();
include 'config/config_github.php';

// Tạo state chống tấn công CSRF
$state = bin2hex(random_bytes(16));
$_SESSION['github_state'] = $state;

// Xây dựng URL ủy quyền của GitHub
$params = http_build_query([
    'client_id' => GITHUB_CLIENT_ID,
    'redirect_uri' => GITHUB_REDIRECT_URL,
    'scope' => GITHUB_SCOPES,
    'state' => $state
]);

$authUrl = GITHUB_AUTHORIZE_URL . '?' . $params;

// Chuyển hướng người dùng đến trang đăng nhập GitHub
header('Location: ' . $authUrl);
exit;
?>
