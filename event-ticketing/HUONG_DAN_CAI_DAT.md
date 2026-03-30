# Hướng Dẫn Cài Đặt - GitHub OAuth & Email Notification

## 🔧 Cập Nhật Database

### Bước 1: Chạy Migration SQL
Mở phpMyAdmin và chạy file `database_migration.sql` để thêm các cột cần thiết vào database.

```sql
-- Thêm cột github_id vào bảng users
ALTER TABLE users ADD COLUMN github_id VARCHAR(100) DEFAULT NULL;
CREATE INDEX idx_github_id ON users(github_id);
ALTER TABLE users MODIFY COLUMN password VARCHAR(255) NULL;
```

---

## 🐙 Cấu Hình GitHub OAuth

### Bước 2: Tạo GitHub OAuth App

1. Đăng nhập vào GitHub
2. Truy cập: https://github.com/settings/developers
3. Click **"New OAuth App"**
4. Điền thông tin:
   - **Application name**: EventHub Ticketing
   - **Homepage URL**: `http://localhost/event-ticketing/` (hoặc domain của bạn)
   - **Authorization callback URL**: `http://localhost/event-ticketing/github_callback.php`
5. Click **"Register application"**
6. Lưu lại **Client ID** và **Client Secret**

### Bước 3: Cập nhật thông tin OAuth vào code

Mở file `github_oauth.php` và cập nhật:

```php
define('GITHUB_CLIENT_ID', 'your_github_client_id_here'); // Thay bằng Client ID
define('GITHUB_REDIRECT_URI', 'http://localhost/event-ticketing/github_callback.php'); // Cập nhật URL
```

Mở file `github_callback.php` và cập nhật:

```php
define('GITHUB_CLIENT_ID', 'your_github_client_id_here'); // Thay bằng Client ID
define('GITHUB_CLIENT_SECRET', 'your_github_client_secret_here'); // Thay bằng Client Secret
define('GITHUB_REDIRECT_URI', 'http://localhost/event-ticketing/github_callback.php'); // Cập nhật URL
```

**Lưu ý**: Nếu deploy lên server thực, thay `http://localhost/event-ticketing/` bằng domain thật của bạn.

---

## 📧 Cấu Hình Email Notification (PHPMailer)

### Bước 4: Tạo App Password cho Gmail

1. Đăng nhập Gmail của bạn
2. Truy cập: https://myaccount.google.com/security
3. Bật **"2-Step Verification"** (nếu chưa bật)
4. Sau đó vào **"App passwords"**
5. Tạo App Password mới:
   - **Select app**: Mail
   - **Select device**: Other (đặt tên: EventHub)
6. Copy mật khẩu 16 ký tự được tạo ra

### Bước 5: Cập nhật thông tin SMTP vào code

Mở file `send_email.php` và cập nhật:

```php
$smtp_username = 'your_email@gmail.com'; // Thay bằng email Gmail của bạn
$smtp_password = 'your_app_password'; // Thay bằng App Password 16 ký tự
$from_email = 'your_email@gmail.com';
$from_name = 'EventHub Booking System';
```

**Lưu ý bảo mật**: 
- Không commit thông tin nhạy cảm lên GitHub
- Nên lưu thông tin này vào file `.env` hoặc config riêng

---

## ✅ Kiểm Tra Hoạt Động

### Test GitHub OAuth:
1. Mở trình duyệt: `http://localhost/event-ticketing/login.php`
2. Click nút **"Đăng nhập với GitHub"**
3. Cho phép ứng dụng truy cập GitHub của bạn
4. Kiểm tra xem đã đăng nhập thành công chưa

### Test Email Notification:
1. Đăng nhập vào hệ thống
2. Đặt vé cho một sự kiện
3. Kiểm tra email (cả hộp thư đến và spam)
4. Xác nhận email xác nhận đặt vé đã được gửi đến

---

## 🐛 Xử Lý Lỗi Thường Gặp

### Lỗi GitHub OAuth:
- **"Invalid OAuth state"**: Xóa session và thử lại
- **"redirect_uri_mismatch"**: Kiểm tra lại GITHUB_REDIRECT_URI phải khớp với GitHub App settings

### Lỗi Email:
- **"SMTP connect() failed"**: Kiểm tra App Password Gmail
- **"Could not instantiate mail function"**: Kiểm tra extension php_openssl đã bật chưa
- Email vào spam: Thêm domain vào whitelist hoặc dùng dịch vụ SMTP chuyên nghiệp (SendGrid, Mailgun...)

### Lỗi Database:
- **"Unknown column 'github_id'"**: Chưa chạy migration SQL
- **"Duplicate entry"**: Email đã tồn tại, kiểm tra xử lý upsert trong callback

---

## 📝 Các File Đã Tạo/Sửa

### Files mới:
- ✅ `github_oauth.php` - Khởi tạo GitHub OAuth flow
- ✅ `github_callback.php` - Xử lý callback từ GitHub
- ✅ `send_email.php` - Hàm gửi email với PHPMailer
- ✅ `database_migration.sql` - Script cập nhật database
- ✅ `HUONG_DAN_CAI_DAT.md` - File hướng dẫn này

### Files đã cập nhật:
- ✅ `login.php` - Thêm nút đăng nhập GitHub & Google
- ✅ `register.php` - Thêm nút đăng ký qua GitHub & Google
- ✅ `booking_process.php` - Tích hợp gửi email sau khi đặt vé thành công

---

## 🚀 Deployment lên Production

Khi deploy lên server thực:

1. Cập nhật tất cả URL từ `localhost` sang domain thật
2. Cập nhật lại Callback URL trong GitHub App settings
3. Bảo mật thông tin nhạy cảm (Client Secret, SMTP Password)
4. Kiểm tra SSL certificate (HTTPS) cho OAuth
5. Test kỹ lưỡng trước khi cho user sử dụng

---

## 📞 Hỗ Trợ

Nếu gặp vấn đề, vui lòng kiểm tra:
- PHP version >= 7.4
- Extension: php_curl, php_openssl, php_mysqli
- Firewall cho phép SMTP port 465/587

Chúc bạn triển khai thành công! 🎉

