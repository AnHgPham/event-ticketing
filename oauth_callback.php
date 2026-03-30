<?php
// Cấu hình session trước khi start (giống google_oauth.php)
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

// Debug: Log để kiểm tra
error_log("Google Callback: Received state = " . ($_GET['state'] ?? 'NULL') . ", Session state = " . ($_SESSION['oauth_state'] ?? 'NULL') . ", Session ID = " . session_id() . ", Cookie backup = " . ($_COOKIE['google_state_backup'] ?? 'NULL'));

if (!isset($_GET['code'])) {
    http_response_code(400);
    exit('Lỗi: Không nhận được authorization code từ Google.');
}

if (!isset($_GET['state'])) {
    http_response_code(400);
    exit('Lỗi: Không nhận được state từ Google.');
}

// Kiểm tra state từ session hoặc cookie backup
$savedState = $_SESSION['oauth_state'] ?? $_COOKIE['google_state_backup'] ?? null;

if (!$savedState) {
    http_response_code(400);
    exit('Lỗi: Session đã hết hạn hoặc không tồn tại. Vui lòng thử đăng nhập lại. (Session ID: ' . session_id() . ')');
}

if ($_GET['state'] !== $savedState) {
    http_response_code(400);
    exit('Lỗi: State không khớp. Có thể bị tấn công CSRF hoặc session hết hạn. Vui lòng thử lại.');
}

// Xóa cookie backup sau khi verify thành công
if (isset($_COOKIE['google_state_backup'])) {
    setcookie('google_state_backup', '', time() - 3600, '/event-ticketing/', '', false, true);
}

$code = $_GET['code'];

// Exchange code for tokens
$ch = curl_init('https://oauth2.googleapis.com/token');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
    'code' => $code,
    'client_id' => GOOGLE_CLIENT_ID,
    'client_secret' => GOOGLE_CLIENT_SECRET,
    'redirect_uri' => GOOGLE_REDIRECT_URL,
    'grant_type' => 'authorization_code'
]));
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);

$res = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

// Kiểm tra lỗi cURL
if ($curlError) {
    error_log("Google OAuth cURL Error: " . $curlError);
    exit('Lỗi: Không thể kết nối đến Google. Chi tiết: ' . htmlspecialchars($curlError));
}

// Kiểm tra HTTP status code
if ($httpCode !== 200) {
    error_log("Google OAuth HTTP Error: Code " . $httpCode . ", Response: " . $res);
    exit('Lỗi: Google trả về mã lỗi ' . $httpCode . '. Vui lòng thử lại sau.');
}

$tokenResp = json_decode($res, true);

// Kiểm tra lỗi trong response
if (isset($tokenResp['error'])) {
    $errorMsg = $tokenResp['error'] . ': ' . ($tokenResp['error_description'] ?? 'Không có mô tả');
    error_log("Google OAuth Token Error: " . $errorMsg);
    exit('Lỗi Google OAuth: ' . htmlspecialchars($errorMsg));
}

if (empty($tokenResp['access_token'])) {
    error_log("Google OAuth: No access token in response. Response: " . $res);
    exit('Lỗi: Trao đổi code lấy token thất bại. Vui lòng kiểm tra cấu hình OAuth của bạn trên Google Cloud Console.');
}

// Get user info
$ch = curl_init('https://www.googleapis.com/oauth2/v2/userinfo');
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $tokenResp['access_token']]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);

$userResponse = curl_exec($ch);
$userHttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$userCurlError = curl_error($ch);
curl_close($ch);

if ($userCurlError) {
    error_log("Google User Info cURL Error: " . $userCurlError);
    exit('Lỗi: Không thể lấy thông tin người dùng từ Google. Chi tiết: ' . htmlspecialchars($userCurlError));
}

if ($userHttpCode !== 200) {
    error_log("Google User Info HTTP Error: Code " . $userHttpCode . ", Response: " . $userResponse);
    exit('Lỗi: Không thể lấy thông tin người dùng từ Google (Mã lỗi: ' . $userHttpCode . ').');
}

$userinfo = json_decode($userResponse, true);

if (empty($userinfo['email'])) {
    error_log("Google User Info: No email in response. Response: " . $userResponse);
    exit('Lỗi: Không lấy được email từ tài khoản Google.');
}

// Upsert user in DB (simple example - use prepared statements)
$email = $userinfo['email'];
$name = $userinfo['name'] ?? '';
$picture = $userinfo['picture'] ?? '';

$stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
$stmt->bind_param('s', $email);
$stmt->execute();
$stmt->bind_result($user_id);
if ($stmt->fetch()) {
    $stmt->close();
    // update name/picture if needed
    $u = $conn->prepare("UPDATE users SET name = ? WHERE id = ?");
    $u->bind_param('si', $name, $user_id);
    $u->execute();
    $u->close();
} else {
    $stmt->close();
    $ins = $conn->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, NULL)");
    $ins->bind_param('ss', $name, $email);
    $ins->execute();
    $user_id = $ins->insert_id;
    $ins->close();
}

// Set session and redirect to site
$_SESSION['user_id'] = $user_id;
$_SESSION['user_name'] = $name;
$_SESSION['flash_message'] = 'Đăng nhập thành công bằng Google';
header('Location: index.php');
exit;