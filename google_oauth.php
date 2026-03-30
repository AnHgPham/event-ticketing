<?php
// Cấu hình session trước khi start
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0); // Set 1 nếu dùng HTTPS
ini_set('session.cookie_samesite', 'Lax');
ini_set('session.cookie_path', '/event-ticketing/');
ini_set('session.gc_maxlifetime', 3600); // 1 giờ
session_name('EVENT_TICKET_SESSION');

// Tạo session directory nếu chưa tồn tại
$sessionPath = __DIR__ . '/sessions';
if (!is_dir($sessionPath)) {
    @mkdir($sessionPath, 0700, true);
}
if (is_writable($sessionPath)) {
    session_save_path($sessionPath);
}

session_start();
include 'config/config.php';
include 'config/config_google.php';

$state = bin2hex(random_bytes(16));
$_SESSION['oauth_state'] = $state;

// Lưu state vào cookie backup (phòng trường hợp session fail)
setcookie('google_state_backup', $state, time() + 600, '/event-ticketing/', '', false, true);

// Debug: Log state để kiểm tra
error_log("Google OAuth: Set state = " . $state . ", Session ID = " . session_id() . ", Session save path = " . session_save_path());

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