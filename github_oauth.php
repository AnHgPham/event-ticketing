<?php
/**
 * ═══════════════════════════════════════════════════════════════════
 * GITHUB OAUTH - BƯỚC 1: KHỞI TẠO ĐĂNG NHẬP
 * ═══════════════════════════════════════════════════════════════════
 * 
 * File này được gọi khi người dùng click nút "Đăng nhập bằng GitHub"
 * Nhiệm vụ: Tạo state và chuyển hướng người dùng đến GitHub để authorize
 * 
 * 📚 OAUTH 2.0 FLOW - BƯỚC 1/5:
 * Khởi tạo → [GitHub Authorize] → Callback → Exchange Token → Get User Info
 */

// ─────────────────────────────────────────────────────────────────────
// 1. KHỞI TẠO SESSION VÀ KẾT NỐI
// ─────────────────────────────────────────────────────────────────────

session_start();                              // Khởi động session PHP
include 'config/config.php';                  // Kết nối database ($conn)
include 'config/config_github.php';           // Load các constant: CLIENT_ID, CLIENT_SECRET, v.v.

// ─────────────────────────────────────────────────────────────────────
// 2. TẠO STATE (CSRF Protection)
// ─────────────────────────────────────────────────────────────────────

/**
 * STATE là gì?
 * - Chuỗi ngẫu nhiên dùng để chống tấn công CSRF (Cross-Site Request Forgery)
 * - Khi GitHub redirect về, chúng ta sẽ kiểm tra state có khớp không
 * - Nếu không khớp = có thể bị hack
 * 
 * random_bytes(16) = tạo 16 bytes ngẫu nhiên
 * bin2hex() = chuyển sang dạng hexadecimal (32 ký tự)
 */
$state = bin2hex(random_bytes(16));

// ─────────────────────────────────────────────────────────────────────
// 3. CLEANUP CÁC STATE CŨ (Dọn dẹp database)
// ─────────────────────────────────────────────────────────────────────

/**
 * Xóa các state đã hết hạn (> 10 phút)
 * Tại sao? Để database không bị phình to vì state cũ
 */
$cleanup = $conn->prepare("DELETE FROM oauth_states WHERE created_at < DATE_SUB(NOW(), INTERVAL 10 MINUTE)");
if ($cleanup) {
    $cleanup->execute();
    $cleanup->close();
}

// ─────────────────────────────────────────────────────────────────────
// 4. LƯU STATE VÀO DATABASE
// ─────────────────────────────────────────────────────────────────────

/**
 * GIẢI PHÁP CHO INFINITYFREE HOSTING:
 * 
 * Vấn đề: InfinityFree không lưu session giữa các request
 * Giải pháp: Lưu state vào DATABASE thay vì session
 * 
 * Khi GitHub redirect về, github_callback.php sẽ:
 * 1. Nhận state từ URL parameter
 * 2. Tra cứu trong database xem state có tồn tại không
 * 3. Nếu có → OK, tiếp tục
 * 4. Nếu không → Từ chối (có thể bị hack)
 */
$stmt = $conn->prepare("INSERT INTO oauth_states (state, provider) VALUES (?, 'github')");
if ($stmt) {
    $stmt->bind_param('s', $state);           // 's' = string type
    $stmt->execute();                          // Chạy query
    $stmt->close();
}

// ─────────────────────────────────────────────────────────────────────
// 5. GHI LOG ĐỂ DEBUG
// ─────────────────────────────────────────────────────────────────────

// Log này sẽ xuất hiện trong error_log của server (để developer debug)
error_log("GitHub OAuth: Set state = " . $state . " (saved to database)");

// ─────────────────────────────────────────────────────────────────────
// 6. XÂY DỰNG URL AUTHORIZE CỦA GITHUB
// ─────────────────────────────────────────────────────────────────────

/**
 * Tạo mảng các tham số cần gửi đến GitHub:
 * 
 * - client_id:     Mã định danh ứng dụng (public, không bí mật)
 * - redirect_uri:  URL GitHub sẽ redirect về sau khi user cho phép
 * - scope:         Quyền truy cập cần xin (ví dụ: đọc email)
 * - state:         Chuỗi random để chống CSRF
 */
$params = http_build_query([
    'client_id' => GITHUB_CLIENT_ID,          // Từ config_github.php
    'redirect_uri' => GITHUB_REDIRECT_URL,    // URL callback
    'scope' => GITHUB_SCOPES,                 // 'user:email'
    'state' => $state                         // State vừa tạo
]);

/**
 * Ghép URL đầy đủ:
 * https://github.com/login/oauth/authorize?client_id=xxx&redirect_uri=yyy&scope=zzz&state=abc123
 */
$authUrl = GITHUB_AUTHORIZE_URL . '?' . $params;

// ─────────────────────────────────────────────────────────────────────
// 7. REDIRECT NGƯỜI DÙNG ĐẾN GITHUB
// ─────────────────────────────────────────────────────────────────────

/**
 * header('Location: ...') = Chuyển hướng trình duyệt đến URL khác
 * exit = Dừng script ngay lập tức (quan trọng sau mỗi redirect!)
 * 
 * Người dùng sẽ thấy trang GitHub yêu cầu:
 * "Event Ticketing muốn truy cập email của bạn. Bạn có đồng ý không?"
 * 
 * - Nếu user click "Authorize" → GitHub redirect về GITHUB_REDIRECT_URL kèm code
 * - Nếu user click "Cancel" → GitHub redirect về với error
 */
header('Location: ' . $authUrl);
exit;

/**
 * ═══════════════════════════════════════════════════════════════════
 * KẾT THÚC BƯỚC 1
 * ═══════════════════════════════════════════════════════════════════
 * 
 * TIẾP THEO: github_callback.php sẽ xử lý response từ GitHub
 */
?>
