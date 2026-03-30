<?php
/**
 * ═══════════════════════════════════════════════════════════════════
 * CẤU HÌNH GOOGLE OAUTH 2.0
 * ═══════════════════════════════════════════════════════════════════
 * 
 * File này chứa thông tin cấu hình để đăng nhập bằng Google
 * 
 * 📚 HƯỚNG DẪN TẠO GOOGLE OAUTH 2.0 CLIENT:
 * 1. Truy cập: https://console.cloud.google.com/apis/credentials
 * 2. Tạo project mới (nếu chưa có)
 * 3. Click "CREATE CREDENTIALS" → "OAuth 2.0 Client ID"
 * 4. Chọn Application type: "Web application"
 * 5. Thêm "Authorized redirect URIs":
 *    https://your-domain.com/event-ticketing/oauth_callback.php
 * 6. Lấy Client ID và Client Secret
 * 
 * ⚠️ LƯU Ý: 
 * - Phải enable Google+ API hoặc Google People API
 * - Client Secret là thông tin nhạy cảm, không public
 */

// ─────────────────────────────────────────────────────────────────────
// THÔNG TIN ỨNG DỤNG GOOGLE
// ─────────────────────────────────────────────────────────────────────

// Client ID: Mã định danh công khai của ứng dụng
// ⚠️ Thay YOUR_GOOGLE_CLIENT_ID bằng Client ID thật từ Google Cloud Console
define('GOOGLE_CLIENT_ID', 'YOUR_GOOGLE_CLIENT_ID');

// Client Secret: Mã bí mật (KHÔNG ĐƯỢC CHIA SẺ CÔNG KHAI)
// ⚠️ Thay YOUR_GOOGLE_CLIENT_SECRET bằng Client Secret thật
define('GOOGLE_CLIENT_SECRET', 'YOUR_GOOGLE_CLIENT_SECRET');

// ─────────────────────────────────────────────────────────────────────
// URL CALLBACK (REDIRECT URI)
// ─────────────────────────────────────────────────────────────────────

// URL này phải KHỚP CHÍNH XÁC với "Authorized redirect URIs" trong Google Cloud Console
// Google sẽ redirect người dùng về URL này sau khi họ cho phép ứng dụng
define('GOOGLE_REDIRECT_URL', 'https://nguyenlong05052005.gamer.gd/event-ticketing/oauth_callback.php');

// ─────────────────────────────────────────────────────────────────────
// CÁC URL API CỦA GOOGLE
// ─────────────────────────────────────────────────────────────────────

// URL API để lấy thông tin người dùng (email, tên, avatar,...)
define('GOOGLE_USERINFO_URL', 'https://www.googleapis.com/oauth2/v2/userinfo');

// ─────────────────────────────────────────────────────────────────────
// QUYỀN TRUY CẬP (SCOPES)
// ─────────────────────────────────────────────────────────────────────

// 'email' = Lấy địa chỉ email
// 'profile' = Lấy thông tin profile (tên, ảnh đại diện,...)
// Có thể thêm scope khác nếu cần: 'openid', 'https://www.googleapis.com/auth/drive', v.v.
define('GOOGLE_SCOPES', 'email profile');

/**
 * LƯU TRÌNH OAUTH 2.0 FLOW (TƯƠNG TỰ GITHUB):
 * 
 * 1. Người dùng click "Đăng nhập bằng Google"
 *    → Chuyển đến google_oauth.php
 * 
 * 2. google_oauth.php tạo state và redirect đến Google Authorization URL
 *    → Người dùng chọn tài khoản Google và cho phép ứng dụng
 * 
 * 3. Google redirect về GOOGLE_REDIRECT_URL (oauth_callback.php) kèm code và state
 * 
 * 4. oauth_callback.php:
 *    - Kiểm tra state
 *    - Gọi API Google để đổi code lấy access token
 *    - Dùng token gọi GOOGLE_USERINFO_URL lấy thông tin người dùng
 * 
 * 5. Lưu thông tin vào database, tạo session, redirect về trang chủ
 *    → Đăng nhập thành công!
 */
?>
