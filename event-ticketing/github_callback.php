<?php
session_start();
include 'config/config.php';

// Kiểm tra state để bảo mật
if (!isset($_GET['code']) || !isset($_GET['state']) || $_GET['state'] !== ($_SESSION['oauth_state'] ?? '')) {
    http_response_code(400);
    exit('Invalid OAuth state or missing code.');
}

$code = $_GET['code'];

// Thông tin GitHub OAuth App (phải giống với github_oauth.php)
define('GITHUB_CLIENT_ID', 'Ov23liydSbngjwy7RzB6');
define('GITHUB_CLIENT_SECRET', '62437bc34bdd157eba07d23f86bb8e76eef4e612');
define('GITHUB_REDIRECT_URI', 'https://nguyenlong05052005.gamer.gd/event-ticketing/github_callback.php');

// Bước 1: Đổi code lấy access token với cải thiện cho InfinityFree
$tokenUrl = 'https://github.com/login/oauth/access_token';
$tokenParams = [
    'client_id' => GITHUB_CLIENT_ID,
    'client_secret' => GITHUB_CLIENT_SECRET,
    'code' => $code,
    'redirect_uri' => GITHUB_REDIRECT_URI
];

// Sử dụng file_get_contents thay vì cURL cho InfinityFree
$context = stream_context_create([
    'http' => [
        'method' => 'POST',
        'header' => [
            'Content-Type: application/x-www-form-urlencoded',
            'Accept: application/json',
            'User-Agent: EventTicketing-App'
        ],
        'content' => http_build_query($tokenParams),
        'timeout' => 30
    ]
]);

$response = @file_get_contents($tokenUrl, false, $context);

// Fallback với cURL nếu file_get_contents thất bại
if ($response === false) {
    $ch = curl_init($tokenUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($tokenParams));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Accept: application/json',
        'User-Agent: EventTicketing-App'
    ]);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    
    if ($response === false) {
        error_log("cURL Error: " . $curlError);
        exit('Connection error. Please try again later.');
    }
}

// Debug response
error_log("GitHub Token Response: " . $response);

$tokenData = json_decode($response, true);

if (empty($tokenData['access_token'])) {
    error_log("Token data: " . print_r($tokenData, true));
    exit('Failed to get access token from GitHub. Response: ' . htmlspecialchars($response));
}

$accessToken = $tokenData['access_token'];

// Bước 2: Lấy thông tin người dùng từ GitHub
$userUrl = 'https://api.github.com/user';
$userContext = stream_context_create([
    'http' => [
        'method' => 'GET',
        'header' => [
            'Authorization: Bearer ' . $accessToken,
            'User-Agent: EventTicketing-App',
            'Accept: application/json'
        ],
        'timeout' => 30
    ]
]);

$userResponse = @file_get_contents($userUrl, false, $userContext);

// Fallback với cURL
if ($userResponse === false) {
    $ch = curl_init($userUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $accessToken,
        'User-Agent: EventTicketing-App',
        'Accept: application/json'
    ]);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    $userResponse = curl_exec($ch);
    curl_close($ch);
}

$userData = json_decode($userResponse, true);

if (empty($userData['id'])) {
    error_log("User data: " . print_r($userData, true));
    exit('Failed to get user info from GitHub.');
}

// Lấy email từ GitHub
$emailUrl = 'https://api.github.com/user/emails';
$emailContext = stream_context_create([
    'http' => [
        'method' => 'GET',
        'header' => [
            'Authorization: Bearer ' . $accessToken,
            'User-Agent: EventTicketing-App',
            'Accept: application/json'
        ],
        'timeout' => 30
    ]
]);

$emailResponse = @file_get_contents($emailUrl, false, $emailContext);

// Fallback với cURL
if ($emailResponse === false) {
    $ch = curl_init($emailUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $accessToken,
        'User-Agent: EventTicketing-App',
        'Accept: application/json'
    ]);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    $emailResponse = curl_exec($ch);
    curl_close($ch);
}

$emails = json_decode($emailResponse, true);

// Lấy email chính (primary)
$primaryEmail = $userData['email'] ?? null;
if (!$primaryEmail && is_array($emails)) {
    foreach ($emails as $emailData) {
        if ($emailData['primary'] && $emailData['verified']) {
            $primaryEmail = $emailData['email'];
            break;
        }
    }
}

if (!$primaryEmail) {
    exit('Could not retrieve email from GitHub. Please make sure your email is public or verified.');
}

// Thông tin người dùng
$name = $userData['name'] ?? $userData['login'];
$email = $primaryEmail;
$github_id = $userData['id'];
$avatar = $userData['avatar_url'] ?? '';

// Kiểm tra xem user đã tồn tại chưa (theo email hoặc github_id)
$stmt = $conn->prepare("SELECT id, name FROM users WHERE email = ? OR github_id = ?");
$stmt->bind_param('ss', $email, $github_id);
$stmt->execute();
$stmt->bind_result($user_id, $existing_name);

if ($stmt->fetch()) {
    // User đã tồn tại - cập nhật thông tin
    $stmt->close();
    $updateStmt = $conn->prepare("UPDATE users SET name = ?, github_id = ? WHERE id = ?");
    $updateStmt->bind_param('ssi', $name, $github_id, $user_id);
    $updateStmt->execute();
    $updateStmt->close();
} else {
    // User mới - tạo tài khoản
    $stmt->close();
    $insertStmt = $conn->prepare("INSERT INTO users (name, email, password, github_id) VALUES (?, ?, NULL, ?)");
    $insertStmt->bind_param('sss', $name, $email, $github_id);
    $insertStmt->execute();
    $user_id = $insertStmt->insert_id;
    $insertStmt->close();
    
    // Gửi email chào mừng (nếu có file send_email.php)
    if (file_exists('send_email.php')) {
        require_once 'send_email.php';
        send_email($email, $name, [], 'WELCOME');
    }
}

// Lưu session
$_SESSION['user_id'] = $user_id;
$_SESSION['user_name'] = $name;
$_SESSION['user_email'] = $email;
$_SESSION['flash_message'] = '✅ Đăng nhập thành công bằng GitHub!';

// Redirect về trang chủ
header('Location: index.php');
exit;
?>

