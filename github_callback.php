<?php
/**
 * ═══════════════════════════════════════════════════════════════════
 * GITHUB OAUTH - BƯỚC 2-5: XỬ LÝ CALLBACK VÀ LẤY THÔNG TIN USER
 * ═══════════════════════════════════════════════════════════════════
 * 
 * File này được GitHub gọi sau khi người dùng cho phép ứng dụng
 * Nhận code từ GitHub → Đổi lấy token → Lấy thông tin user → Lưu vào DB
 * 
 * 📚 OAUTH 2.0 FLOW - BƯỚC 2-5/5:
 * Khởi tạo → GitHub Authorize → [Callback] → [Exchange Token] → [Get User Info]
 * 
 * ⚠️ FILE NÀY PHỨC TẠP NHẤT TRONG TOÀN BỘ OAUTH FLOW!
 */

// ─────────────────────────────────────────────────────────────────────
// 1. KHỞI TẠO SESSION VÀ KẾT NỐI
// ─────────────────────────────────────────────────────────────────────

session_start();                              // Khởi động session
include 'config/config.php';                  // Kết nối database ($conn)
include 'config/config_github.php';           // Load config GitHub

// ─────────────────────────────────────────────────────────────────────
// 2. KIỂM TRA THAM SỐ TỪ GITHUB
// ─────────────────────────────────────────────────────────────────────

/**
 * GitHub sẽ redirect về với URL:
 * https://your-site.com/github_callback.php?code=abc123&state=xyz789
 * 
 * Cần kiểm tra 2 tham số:
 * - code:  Authorization code (dùng để đổi lấy access token)
 * - state: Chuỗi random đã tạo ở bước 1 (để chống CSRF)
 */

// Kiểm tra có nhận được CODE không
if (!isset($_GET['code'])) {
    http_response_code(400);                  // HTTP 400 Bad Request
    exit('Lỗi: Không nhận được authorization code từ GitHub.');
}

// Kiểm tra có nhận được STATE không
if (!isset($_GET['state'])) {
    http_response_code(400);
    exit('Lỗi: Không nhận được state từ GitHub.');
}

$receivedState = $_GET['state'];              // State GitHub gửi về

// ─────────────────────────────────────────────────────────────────────
// 3. XÁC THỰC STATE (CSRF Protection)
// ─────────────────────────────────────────────────────────────────────

/**
 * KIỂM TRA STATE TRONG DATABASE:
 * 
 * Tại sao lại tra database?
 * - Vì InfinityFree không lưu session giữa các request
 * - Nên ở bước 1 (github_oauth.php) đã lưu state vào database
 * 
 * Query này kiểm tra:
 * 1. State có tồn tại không?
 * 2. Provider có phải 'github' không?
 * 3. State còn hạn không? (< 10 phút)
 */
$stmt = $conn->prepare(
    "SELECT id FROM oauth_states 
     WHERE state = ? 
       AND provider = 'github' 
       AND created_at > DATE_SUB(NOW(), INTERVAL 10 MINUTE)"
);

if (!$stmt) {
    http_response_code(500);                  // HTTP 500 Internal Server Error
    exit('Lỗi: Không thể kiểm tra state. Database error.');
}

$stmt->bind_param('s', $receivedState);       // Bind tham số vào query
$stmt->execute();                              // Chạy query
$stmt->store_result();                         // Lưu kết quả

// Nếu không tìm thấy state → Có thể bị hack hoặc state đã hết hạn
if ($stmt->num_rows === 0) {
    $stmt->close();
    http_response_code(400);
    exit('Lỗi: State không hợp lệ hoặc đã hết hạn. Vui lòng thử đăng nhập lại.');
}

// ─────────────────────────────────────────────────────────────────────
// 4. XÓA STATE SAU KHI VERIFY (One-time use)
// ─────────────────────────────────────────────────────────────────────

/**
 * State chỉ được dùng 1 lần duy nhất
 * Sau khi verify xong, phải xóa ngay để tránh bị replay attack
 */
$stmt->bind_result($stateId);                 // Lấy ID của state
$stmt->fetch();                                // Đọc kết quả
$stmt->close();

// Xóa state khỏi database
$deleteStmt = $conn->prepare("DELETE FROM oauth_states WHERE id = ?");
if ($deleteStmt) {
    $deleteStmt->bind_param('i', $stateId);    // 'i' = integer type
    $deleteStmt->execute();
    $deleteStmt->close();
}

// Debug log
error_log("GitHub Callback: State verified successfully from database");

// ─────────────────────────────────────────────────────────────────────
// 5. LẤY AUTHORIZATION CODE
// ─────────────────────────────────────────────────────────────────────

/**
 * Authorization code từ GitHub
 * Code này sẽ được dùng để trao đổi lấy ACCESS TOKEN ở bước tiếp theo
 */
$code = $_GET['code'];

// ─────────────────────────────────────────────────────────────────────
// 6. TRAO ĐỔI CODE LẤY ACCESS TOKEN
// ─────────────────────────────────────────────────────────────────────

/**
 * CƠ CHẾ OAUTH 2.0:
 * 
 * Authorization Code (code) ≠ Access Token
 * - Code: chỉ dùng để đổi lấy token, không thể dùng gọi API
 * - Token: dùng để gọi API lấy thông tin user
 * 
 * Phải gửi POST request đến GitHub Token URL kèm:
 * - client_id + client_secret: Để GitHub xác thực ứng dụng
 * - code: Authorization code vừa nhận
 * - redirect_uri: Phải khớp với redirect_uri đã dùng ở bước 1
 */

// Khởi tạo cURL (thư viện gọi HTTP request)
$ch = curl_init(GITHUB_TOKEN_URL);            // https://github.com/login/oauth/access_token

// Cấu hình cURL
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);  // Trả về response thay vì echo ra
curl_setopt($ch, CURLOPT_POST, true);             // Dùng phương thức POST
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Accept: application/json']);  // Nhận response dạng JSON

// Dữ liệu POST (body request)
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
    'client_id' => GITHUB_CLIENT_ID,          // Client ID ứng dụng
    'client_secret' => GITHUB_CLIENT_SECRET,  // Client Secret (BÍ MẬT!)
    'code' => $code,                           // Authorization code từ GitHub
    'redirect_uri' => GITHUB_REDIRECT_URL,    // Phải khớp với lúc authorize
]));

// Bật chế độ xác minh SSL (bảo mật)
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);  // Xác minh chứng chỉ SSL
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);     // Xác minh hostname

// Thực thi request
$response = curl_exec($ch);                    // Gửi request và nhận response
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);  // Mã HTTP (200, 400, 500,...)
$curlError = curl_error($ch);                  // Lỗi cURL (nếu có)
curl_close($ch);                               // Đóng kết nối cURL

// ─────────────────────────────────────────────────────────────────────
// 7. KIỂM TRA LỖI VÀ XỬ LÝ RESPONSE
// ─────────────────────────────────────────────────────────────────────

/**
 * XỬ LÝ LỖI 3 CẤP:
 * 
 * 1. Lỗi cURL (lỗi kết nối mạng, SSL, timeout,...)
 * 2. Lỗi HTTP (GitHub trả về status code khác 200)
 * 3. Lỗi OAuth (GitHub trả về error trong JSON response)
 */

// CẤP 1: Kiểm tra lỗi cURL
if ($curlError) {
    error_log("GitHub OAuth cURL Error: " . $curlError);  // Ghi log
    exit('Lỗi: Không thể kết nối đến GitHub. Chi tiết: ' . htmlspecialchars($curlError));
}

// CẤP 2: Kiểm tra HTTP status code
if ($httpCode !== 200) {
    error_log("GitHub OAuth HTTP Error: Code " . $httpCode . ", Response: " . $response);
    exit('Lỗi: GitHub trả về mã lỗi ' . $httpCode . '. Vui lòng thử lại sau.');
}

// Parse JSON response thành mảng PHP
$tokenResp = json_decode($response, true);

// CẤP 3: Kiểm tra lỗi trong response JSON
if (isset($tokenResp['error'])) {
    $errorMsg = $tokenResp['error'] . ': ' . ($tokenResp['error_description'] ?? 'Không có mô tả');
    error_log("GitHub OAuth Token Error: " . $errorMsg);
    exit('Lỗi GitHub OAuth: ' . htmlspecialchars($errorMsg));
}

// Kiểm tra có access_token trong response không
if (empty($tokenResp['access_token'])) {
    error_log("GitHub OAuth: No access token in response. Response: " . $response);
    exit('Lỗi: Trao đổi code lấy token thất bại. Vui lòng kiểm tra cấu hình OAuth App của bạn trên GitHub.');
}

/**
 * THÀNH CÔNG! 
 * Đã có access_token để gọi GitHub API
 * 
 * Response JSON từ GitHub sẽ có dạng:
 * {
 *   "access_token": "gho_abc123xyz...",
 *   "token_type": "bearer",
 *   "scope": "user:email"
 * }
 */
$accessToken = $tokenResp['access_token'];

// ─────────────────────────────────────────────────────────────────────
// 8. LẤY THÔNG TIN NGƯỜI DÙNG TỪ GITHUB
// ─────────────────────────────────────────────────────────────────────

/**
 * Dùng access_token để gọi GitHub API và lấy thông tin user
 * 
 * API Endpoint: https://api.github.com/user
 * Cần gửi kèm:
 * - Authorization header với access_token
 * - User-Agent header (GitHub bắt buộc)
 */

$ch = curl_init(GITHUB_USER_URL);             // https://api.github.com/user
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Authorization: Bearer ' . $accessToken,   // Gửi token để xác thực
    'User-Agent: EventHub-App'                 // GitHub yêu cầu User-Agent (tên app tùy ý)
]);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);  // Xác minh SSL
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);

// Thực thi request
$userResponse = curl_exec($ch);
$userHttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$userCurlError = curl_error($ch);
curl_close($ch);

// Kiểm tra lỗi
if ($userCurlError) {
    error_log("GitHub User Info cURL Error: " . $userCurlError);
    exit('Lỗi: Không thể lấy thông tin người dùng. Chi tiết: ' . htmlspecialchars($userCurlError));
}

if ($userHttpCode !== 200) {
    error_log("GitHub User Info HTTP Error: Code " . $userHttpCode . ", Response: " . $userResponse);
    exit('Lỗi: Không thể lấy thông tin người dùng từ GitHub (Mã lỗi: ' . $userHttpCode . ').');
}

// Parse JSON response
$userinfo = json_decode($userResponse, true);

/**
 * Response JSON có dạng:
 * {
 *   "id": 12345678,
 *   "login": "username",
 *   "name": "Full Name",
 *   "email": "user@example.com",  // Có thể null nếu email không public
 *   "avatar_url": "https://...",
 *   ...
 * }
 */

if (empty($userinfo['id'])) {
    error_log("GitHub User Info: No user ID in response. Response: " . $userResponse);
    exit('Lỗi: Không lấy được thông tin người dùng GitHub.');
}

// Lấy các trường cần thiết
$github_id = $userinfo['id'];                           // ID GitHub (duy nhất)
$name = $userinfo['name'] ?? $userinfo['login'];        // Tên đầy đủ hoặc username
$login = $userinfo['login'];                            // Username GitHub

// ─────────────────────────────────────────────────────────────────────
// 9. LẤY EMAIL (Nếu email không public)
// ─────────────────────────────────────────────────────────────────────

/**
 * VẤN ĐỀ:
 * - Một số user GitHub để email ở chế độ private
 * - Khi đó, API /user sẽ trả về email = null
 * 
 * GIẢI PHÁP:
 * - Gọi thêm API /user/emails để lấy danh sách email
 * - Chọn email primary (chính) và verified (đã xác minh)
 */

$email = $userinfo['email'];                    // Thử lấy email từ /user trước

// Nếu email null hoặc empty → Gọi API /user/emails
if (empty($email)) {
    $ch = curl_init(GITHUB_EMAIL_URL);          // https://api.github.com/user/emails
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $accessToken,
        'User-Agent: EventHub-App'
    ]);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
    
    $emailResponse = curl_exec($ch);
    $emailHttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $emailCurlError = curl_error($ch);
    curl_close($ch);

    /**
     * Response JSON có dạng (mảng):
     * [
     *   {
     *     "email": "user@example.com",
     *     "primary": true,
     *     "verified": true,
     *     "visibility": "private"
     *   },
     *   {
     *     "email": "other@example.com",
     *     "primary": false,
     *     "verified": true,
     *     "visibility": null
     *   }
     * ]
     */

    if (!$emailCurlError && $emailHttpCode === 200) {
        $emailsResp = json_decode($emailResponse, true);
        if (!empty($emailsResp) && is_array($emailsResp)) {
            // Duyệt qua các email, tìm email primary AND verified
            foreach ($emailsResp as $e) {
                if (isset($e['primary']) && isset($e['verified']) 
                    && $e['primary'] && $e['verified']) {
                    $email = $e['email'];
                    break;                       // Tìm được rồi, dừng vòng lặp
                }
            }
        }
    } else {
        error_log("GitHub Email API Error: Code " . $emailHttpCode . ", Error: " . $emailCurlError);
    }
}

// Nếu vẫn không có email → Không cho đăng nhập (email là bắt buộc)
if (empty($email)) {
    exit('Lỗi: Không lấy được email đã xác minh từ GitHub. Vui lòng đảm bảo tài khoản GitHub của bạn có email verified.');
}


// ─────────────────────────────────────────────────────────────────────
// 10. UPSERT NGƯỜI DÙNG VÀO DATABASE
// ─────────────────────────────────────────────────────────────────────

/**
 * UPSERT = UPDATE hoặc INSERT
 * 
 * Logic:
 * - Nếu email đã tồn tại trong DB → ĐĂNG NHẬP (update tên nếu đổi)
 * - Nếu email chưa có → ĐĂNG KÝ MỚI (insert user mới)
 * 
 * Tại sao dùng email làm điều kiện?
 * - Email là duy nhất, mỗi user chỉ có 1 email
 * - GitHub ID có thể đổi (hiếm, nhưng có thể)
 */

// Kiểm tra email đã tồn tại trong database chưa
$stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
$stmt->bind_param('s', $email);               // Bind email vào query
$stmt->execute();                              // Chạy query SELECT
$stmt->bind_result($user_id);                  // Bind kết quả vào biến $user_id

if ($stmt->fetch()) {
    // ───────────────────────────────────────────────────────────────
    // TRƯỜNG HỢP 1: Email đã tồn tại → ĐĂNG NHẬP
    // ───────────────────────────────────────────────────────────────
    
    $stmt->close();
    
    // Cập nhật tên (có thể user đổi tên trên GitHub)
    $u = $conn->prepare("UPDATE users SET name = ? WHERE id = ?");
    $u->bind_param('si', $name, $user_id);    // 's' = string, 'i' = integer
    $u->execute();
    $u->close();
    
    // $user_id đã có từ SELECT ở trên
    
} else {
    // ───────────────────────────────────────────────────────────────
    // TRƯỜNG HỢP 2: Email chưa tồn tại → ĐĂNG KÝ MỚI
    // ───────────────────────────────────────────────────────────────
    
    $stmt->close();
    
    // Thêm user mới vào database
    // password = NULL vì đăng nhập bằng GitHub, không cần mật khẩu
    $ins = $conn->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, NULL)");
    $ins->bind_param('ss', $name, $email);    // 'ss' = 2 string
    $ins->execute();
    $user_id = $ins->insert_id;                // Lấy ID của bản ghi vừa insert
    $ins->close();
}

// ─────────────────────────────────────────────────────────────────────
// 11. THIẾT LẬP SESSION VÀ HOÀN TẤT ĐĂNG NHẬP
// ─────────────────────────────────────────────────────────────────────

/**
 * Lưu thông tin user vào SESSION
 * Session sẽ được dùng trong các trang khác để:
 * - Kiểm tra user đã đăng nhập chưa
 * - Hiển thị tên user
 * - Kiểm tra quyền truy cập
 */

$_SESSION['user_id'] = $user_id;              // ID user trong database
$_SESSION['user_name'] = $name;               // Tên hiển thị
$_SESSION['flash_message'] = 'Đăng nhập thành công bằng GitHub!';  // Thông báo thành công

// ─────────────────────────────────────────────────────────────────────
// 12. REDIRECT VỀ TRANG CHỦ
// ─────────────────────────────────────────────────────────────────────

/**
 * Chuyển hướng về trang chủ
 * User sẽ thấy thông báo "Đăng nhập thành công bằng GitHub!"
 */
header('Location: index.php');
exit;

/**
 * ═══════════════════════════════════════════════════════════════════
 * HOÀN TẤT OAUTH 2.0 FLOW!
 * ═══════════════════════════════════════════════════════════════════
 * 
 * Tổng kết 5 bước:
 * 1. github_oauth.php: Tạo state, redirect đến GitHub
 * 2. [GitHub]: User authorize ứng dụng
 * 3. github_callback.php: Nhận code, verify state
 * 4. github_callback.php: Đổi code lấy token
 * 5. github_callback.php: Dùng token lấy user info, lưu DB, tạo session
 * 
 * → User đã đăng nhập thành công! 🎉
 */
?>
