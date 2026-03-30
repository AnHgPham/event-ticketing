<?php
session_start();
include 'config/config.php'; // Kết nối CSDL
include 'config/config_github.php'; // Cấu hình GitHub

// 1. Kiểm tra state và code
if (!isset($_GET['code']) || !isset($_GET['state']) || $_GET['state'] !== ($_SESSION['github_state'] ?? '')) {
    http_response_code(400);
    exit('Lỗi: Invalid OAuth state hoặc code.');
}
unset($_SESSION['github_state']);

$code = $_GET['code'];

// 2. Trao đổi code lấy Access Token
$ch = curl_init(GITHUB_TOKEN_URL);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Accept: application/json']);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
    'client_id' => GITHUB_CLIENT_ID,
    'client_secret' => GITHUB_CLIENT_SECRET,
    'code' => $code,
    'redirect_uri' => GITHUB_REDIRECT_URL,
]));
$tokenResp = json_decode(curl_exec($ch), true);
curl_close($ch);

if (empty($tokenResp['access_token'])) {
    exit('Lỗi: Trao đổi code lấy token thất bại.');
}

$accessToken = $tokenResp['access_token'];

// 3. Lấy thông tin người dùng (user info)
$ch = curl_init(GITHUB_USER_URL);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Authorization: Bearer ' . $accessToken,
    'User-Agent: EventHub-App' // GitHub yêu cầu User-Agent
]);
$userinfo = json_decode(curl_exec($ch), true);
curl_close($ch);

if (empty($userinfo['id'])) {
    exit('Lỗi: Không lấy được thông tin người dùng GitHub.');
}

$github_id = $userinfo['id'];
$name = $userinfo['name'] ?? $userinfo['login'];
$login = $userinfo['login'];

// 4. Lấy email (cần request riêng nếu email không public)
$email = $userinfo['email'];
if (empty($email)) {
    $ch = curl_init(GITHUB_EMAIL_URL);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $accessToken,
        'User-Agent: EventHub-App'
    ]);
    $emailsResp = json_decode(curl_exec($ch), true);
    curl_close($ch);

    if (!empty($emailsResp)) {
        // Tìm email chính (primary) và đã xác minh (verified)
        foreach ($emailsResp as $e) {
            if ($e['primary'] && $e['verified']) {
                $email = $e['email'];
                break;
            }
        }
    }
}

if (empty($email)) {
    exit('Lỗi: Không lấy được email đã xác minh từ GitHub.');
}


// 5. Upsert người dùng vào CSDL (Đăng nhập hoặc Đăng ký)
// Kiểm tra xem email đã tồn tại chưa
$stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
$stmt->bind_param('s', $email);
$stmt->execute();
$stmt->bind_result($user_id);

if ($stmt->fetch()) {
    // Đã tồn tại -> Đăng nhập
    $stmt->close();
    // Cập nhật tên nếu cần
    $u = $conn->prepare("UPDATE users SET name = ? WHERE id = ?");
    $u->bind_param('si', $name, $user_id);
    $u->execute();
    $u->close();
} else {
    // Chưa tồn tại -> Đăng ký mới
    $stmt->close();
    $ins = $conn->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, NULL)");
    $ins->bind_param('ss', $name, $email);
    $ins->execute();
    $user_id = $ins->insert_id;
    $ins->close();
}

// 6. Thiết lập Session và chuyển hướng
$_SESSION['user_id'] = $user_id;
$_SESSION['user_name'] = $name;
$_SESSION['flash_message'] = 'Đăng nhập thành công bằng GitHub!';
header('Location: index.php');
exit;
?>
