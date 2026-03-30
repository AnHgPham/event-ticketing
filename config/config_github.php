<?php
/**
 * ═══════════════════════════════════════════════════════════════════
 * CẤU HÌNH GITHUB OAUTH 2.0
 * ═══════════════════════════════════════════════════════════════════
 * 
 * File này chứa thông tin cấu hình để đăng nhập bằng GitHub
 * 
 * 📚 HƯỚNG DẪN TẠO GITHUB OAUTH APP:
 * 1. Truy cập: https://github.com/settings/developers
 * 2. Click "OAuth Apps" → "New OAuth App"
 * 3. Điền thông tin:
 *    - Application name: Event Ticketing System
 *    - Homepage URL: https://your-domain.com/event-ticketing/
 *    - Authorization callback URL: https://your-domain.com/event-ticketing/github_callback.php
 * 4. Lấy Client ID và Client Secret
 * 
 * ⚠️ LƯU Ý: Client Secret chỉ hiển thị 1 lần, hãy sao chép ngay!
 */

// ─────────────────────────────────────────────────────────────────────
// THÔNG TIN ỨNG DỤNG GITHUB
// ─────────────────────────────────────────────────────────────────────

// Client ID: Mã định danh công khai của ứng dụng
define('GITHUB_CLIENT_ID', 'Ov23liydSbngjwy7RzB6');

// Client Secret: Mã bí mật (KHÔNG ĐƯỢC CHIA SẺ CÔNG KHAI)
define('GITHUB_CLIENT_SECRET', '62437bc34bdd157eba07d23f86bb8e76eef4e612');

// ─────────────────────────────────────────────────────────────────────
// URL CALLBACK (REDIRECT URI)
// ─────────────────────────────────────────────────────────────────────

// URL này phải KHỚP CHÍNH XÁC với "Authorization callback URL" trong GitHub OAuth App
// GitHub sẽ redirect người dùng về URL này sau khi họ cho phép ứng dụng
define('GITHUB_REDIRECT_URL', 'https://nguyenlong05052005.gamer.gd/event-ticketing/github_callback.php');

// ─────────────────────────────────────────────────────────────────────
// CÁC URL API CỦA GITHUB
// ─────────────────────────────────────────────────────────────────────

// URL để người dùng authorize (cho phép) ứng dụng truy cập tài khoản GitHub của họ
define('GITHUB_AUTHORIZE_URL', 'https://github.com/login/oauth/authorize');

// URL để trao đổi authorization code lấy access token
define('GITHUB_TOKEN_URL', 'https://github.com/login/oauth/access_token');

// URL API để lấy thông tin người dùng (tên, username, avatar,...)
define('GITHUB_USER_URL', 'https://api.github.com/user');

// URL API để lấy danh sách email của người dùng
define('GITHUB_EMAIL_URL', 'https://api.github.com/user/emails');

// ─────────────────────────────────────────────────────────────────────
// QUYỀN TRUY CẬP (SCOPES)
// ─────────────────────────────────────────────────────────────────────

// 'user:email' = Cho phép đọc địa chỉ email của người dùng
// Có thể thêm scope khác nếu cần, ví dụ: 'read:user', 'repo', v.v.
define('GITHUB_SCOPES', 'user:email');

/**
 * LƯU TRÌNH OAUTH 2.0 FLOW:
 * 
 * 1. Người dùng click "Đăng nhập bằng GitHub"
 *    → Chuyển đến github_oauth.php
 * 
 * 2. github_oauth.php tạo state (chống CSRF) và redirect đến GITHUB_AUTHORIZE_URL
 *    → Người dùng thấy trang GitHub yêu cầu cho phép ứng dụng
 * 
 * 3. Người dùng click "Authorize"
 *    → GitHub redirect về GITHUB_REDIRECT_URL kèm code và state
 * 
 * 4. github_callback.php nhận code, kiểm tra state, gọi GITHUB_TOKEN_URL để đổi code lấy token
 *    → Dùng token gọi GITHUB_USER_URL và GITHUB_EMAIL_URL lấy thông tin người dùng
 * 
 * 5. Lưu thông tin vào database, tạo session, redirect về trang chủ
 *    → Người dùng đã đăng nhập thành công!
 */
?>
