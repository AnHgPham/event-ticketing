# 🎫 HỆ THỐNG ĐẶT VÉ SỰ KIỆN (Event Ticketing System)

> Hệ thống quản lý và đặt vé sự kiện trực tuyến được xây dựng bằng PHP thuần

## 📚 MỤC LỤC

- [Giới thiệu](#giới-thiệu)
- [Tính năng](#tính-năng)
- [Công nghệ sử dụng](#công-nghệ-sử-dụng)
- [Cấu trúc thư mục](#cấu-trúc-thư-mục)
- [Cài đặt](#cài-đặt)
- [Cấu hình](#cấu-hình)
- [Hướng dẫn sử dụng](#hướng-dẫn-sử-dụng)
- [Database Schema](#database-schema)
- [OAuth 2.0 Flow](#oauth-20-flow)
- [Troubleshooting](#troubleshooting)

---

## 🎯 GIỚI THIỆU

**Event Ticketing System** là một hệ thống đặt vé sự kiện trực tuyến đầy đủ chức năng, được thiết kế cho người mới học PHP. 

Project này bao gồm:
- ✅ Đăng ký/Đăng nhập (thông thường + OAuth GitHub)
- ✅ Quản lý sự kiện
- ✅ Đặt vé với chọn ghế ngồi
- ✅ Thanh toán và xác nhận đơn hàng
- ✅ Gửi email tự động
- ✅ Quản lý booking của người dùng

---

## ✨ TÍNH NĂNG

### Dành cho Người dùng (User)
1. **Xác thực**
   - Đăng ký tài khoản mới
   - Đăng nhập bằng email/password
   - Đăng nhập bằng GitHub OAuth 2.0
   - Đăng nhập bằng Google OAuth 2.0 (sẵn sàng cấu hình)

2. **Quản lý sự kiện**
   - Xem danh sách sự kiện
   - Xem chi tiết sự kiện
   - Lọc và tìm kiếm sự kiện

3. **Đặt vé**
   - Chọn ghế ngồi tương tác
   - Xem giá vé theo loại ghế
   - Thanh toán và xác nhận
   - Nhận email xác nhận

4. **Quản lý booking**
   - Xem danh sách vé đã đặt
   - Hủy vé (nếu còn trong thời hạn)
   - Đổi vé

### Dành cho Admin
- Quản lý sự kiện (CRUD)
- Quản lý người dùng
- Quản lý booking
- Xem thống kê

---

## 🛠️ CÔNG NGHỆ SỬ DỤNG

- **Backend**: PHP 7.4+ (thuần, không dùng framework)
- **Database**: MySQL 5.7+ / MariaDB 10.3+
- **Frontend**: HTML5, CSS3, JavaScript (vanilla)
- **Email**: PHPMailer 6.x
- **OAuth**: GitHub OAuth 2.0, Google OAuth 2.0
- **Hosting**: InfinityFree (free hosting, hỗ trợ tối ưu)

---

## 📁 CẤU TRÚC THƯ MỤC

```
event-ticketing/
│
├── config/                      # Cấu hình hệ thống
│   ├── config.php              # Kết nối database
│   ├── config_github.php       # Cấu hình GitHub OAuth
│   └── config_google.php       # Cấu hình Google OAuth
│
├── libs/                        # Thư viện bên thứ 3
│   ├── PHPMailer/              # Thư viện gửi email
│   └── google-api-php-client/  # Google API client
│
├── admin/                       # Trang quản trị admin
│   ├── admin_dashboard.php
│   ├── manage_events.php
│   └── manage_bookings.php
│
├── ────────────────────────────── AUTHENTICATION ──────────────────────────────
│
├── register.php                 # Form đăng ký
├── register_process.php         # Xử lý đăng ký
├── login.php                    # Form đăng nhập
├── login_process.php            # Xử lý đăng nhập
├── logout.php                   # Đăng xuất
│
├── github_oauth.php             # Bước 1: Khởi tạo GitHub OAuth
├── github_callback.php          # Bước 2-5: Xử lý callback GitHub OAuth
├── google_oauth.php             # Khởi tạo Google OAuth
├── oauth_callback.php           # Xử lý callback Google OAuth
│
├── ────────────────────────────── TRANG CHÍNH ──────────────────────────────
│
├── index.php                    # Trang chủ - Danh sách sự kiện
├── event.php                    # Chi tiết sự kiện
│
├── ────────────────────────────── ĐẶT VÉ & THANH TOÁN ──────────────────────────────
│
├── booking.php                  # Chọn ghế và số lượng vé
├── booking_process.php          # Xử lý đặt vé
├── fetch_seats.php              # API lấy trạng thái ghế
├── payment.php                  # Trang thanh toán
│
├── ────────────────────────────── QUẢN LÝ BOOKING ──────────────────────────────
│
├── mybookings.php               # Danh sách vé của tôi
├── cancelbooking.php            # Hủy vé
├── exchange_ticket.php          # Đổi vé
│
├── ────────────────────────────── TIỆN ÍCH ──────────────────────────────
│
├── send_email.php               # Hàm gửi email
│
├── ────────────────────────────── DATABASE ──────────────────────────────
│
├── create_oauth_states_table.sql  # Tạo bảng lưu OAuth state
│
└── .gitignore                   # Git ignore file
```

---

## 🚀 CÀI ĐẶT

### Bước 1: Yêu cầu hệ thống

- PHP 7.4 trở lên
- MySQL 5.7 hoặc MariaDB 10.3 trở lên
- Web server: Apache/Nginx (có mod_rewrite)
- Extension PHP cần thiết:
  - `mysqli`
  - `curl`
  - `json`
  - `openssl`

### Bước 2: Clone/Download project

```bash
# Nếu dùng Git
git clone https://github.com/your-username/event-ticketing.git

# Hoặc download ZIP và giải nén
```

### Bước 3: Tạo database

1. Tạo database mới:
```sql
CREATE DATABASE event_ticketing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

2. Import schema (hoặc tạo bảng thủ công):
```sql
-- Bảng users
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255),  -- NULL nếu đăng nhập OAuth
    phone VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Bảng events
CREATE TABLE events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    event_date DATETIME NOT NULL,
    location VARCHAR(255),
    image_url VARCHAR(500),
    price DECIMAL(10,2),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Bảng bookings
CREATE TABLE bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    event_id INT NOT NULL,
    quantity INT NOT NULL,
    total_price DECIMAL(10,2) NOT NULL,
    status ENUM('pending', 'confirmed', 'cancelled') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (event_id) REFERENCES events(id)
);

-- Bảng oauth_states (cho InfinityFree hosting)
CREATE TABLE oauth_states (
    id INT AUTO_INCREMENT PRIMARY KEY,
    state VARCHAR(64) NOT NULL UNIQUE,
    provider VARCHAR(20) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_state (state),
    INDEX idx_created (created_at)
);
```

### Bước 4: Cấu hình database

Sửa file `config/config.php`:

```php
$host = 'localhost';                  // Địa chỉ MySQL server
$dbname = 'event_ticketing';          // Tên database
$username = 'root';                   // Username MySQL
$password = '';                       // Password MySQL
```

---

## ⚙️ CẤU HÌNH

### Cấu hình GitHub OAuth (Tùy chọn)

1. Truy cập: https://github.com/settings/developers
2. Click **"OAuth Apps"** → **"New OAuth App"**
3. Điền thông tin:
   - **Application name**: Event Ticketing
   - **Homepage URL**: `https://your-domain.com/event-ticketing/`
   - **Authorization callback URL**: `https://your-domain.com/event-ticketing/github_callback.php`
4. Lấy **Client ID** và **Client Secret**
5. Cập nhật vào `config/config_github.php`:

```php
define('GITHUB_CLIENT_ID', 'your_client_id');
define('GITHUB_CLIENT_SECRET', 'your_client_secret');
define('GITHUB_REDIRECT_URL', 'https://your-domain.com/event-ticketing/github_callback.php');
```

### Cấu hình Google OAuth (Tùy chọn)

1. Truy cập: https://console.cloud.google.com/apis/credentials
2. Tạo **OAuth 2.0 Client ID**
3. Thêm **Authorized redirect URIs**: `https://your-domain.com/event-ticketing/oauth_callback.php`
4. Lấy **Client ID** và **Client Secret**
5. Cập nhật vào `config/config_google.php`

---

## 📖 HƯỚNG DẪN SỬ DỤNG

### Cho người mới học PHP

Project này được thiết kế với **CHÚ THÍCH TIẾNG VIỆT CHI TIẾT** trong mọi file PHP, giúp bạn:

1. **Hiểu luồng hoạt động** của từng tính năng
2. **Học cách viết code PHP** chuẩn và bảo mật
3. **Hiểu OAuth 2.0 Flow** từ đầu đến cuối
4. **Học cách làm việc với database** (prepared statements)
5. **Học cách xử lý lỗi** hiệu quả

### Các file quan trọng cần đọc (theo thứ tự)

1. **`config/config.php`** - Kết nối database
2. **`register.php` + `register_process.php`** - Đăng ký user
3. **`login.php` + `login_process.php`** - Đăng nhập
4. **`github_oauth.php`** - Khởi tạo OAuth
5. **`github_callback.php`** - Xử lý OAuth callback (FILE QUAN TRỌNG NHẤT!)
6. **`booking.php` + `booking_process.php`** - Đặt vé

---

## 🗄️ DATABASE SCHEMA

### Bảng `users`
Lưu thông tin người dùng

| Cột | Kiểu | Mô tả |
|-----|------|-------|
| id | INT | Primary key |
| name | VARCHAR(255) | Tên người dùng |
| email | VARCHAR(255) | Email (UNIQUE) |
| password | VARCHAR(255) | Mật khẩu hash (NULL nếu OAuth) |
| phone | VARCHAR(20) | Số điện thoại |
| created_at | TIMESTAMP | Thời gian tạo |

### Bảng `events`
Lưu thông tin sự kiện

| Cột | Kiểu | Mô tả |
|-----|------|-------|
| id | INT | Primary key |
| title | VARCHAR(255) | Tên sự kiện |
| description | TEXT | Mô tả chi tiết |
| event_date | DATETIME | Ngày giờ diễn ra |
| location | VARCHAR(255) | Địa điểm |
| image_url | VARCHAR(500) | Link ảnh |
| price | DECIMAL(10,2) | Giá vé |

### Bảng `bookings`
Lưu thông tin đặt vé

| Cột | Kiểu | Mô tả |
|-----|------|-------|
| id | INT | Primary key |
| user_id | INT | Foreign key → users.id |
| event_id | INT | Foreign key → events.id |
| quantity | INT | Số lượng vé |
| total_price | DECIMAL(10,2) | Tổng tiền |
| status | ENUM | 'pending', 'confirmed', 'cancelled' |
| created_at | TIMESTAMP | Thời gian đặt |

### Bảng `oauth_states`
Lưu state cho OAuth (giải pháp cho InfinityFree)

| Cột | Kiểu | Mô tả |
|-----|------|-------|
| id | INT | Primary key |
| state | VARCHAR(64) | Chuỗi random (UNIQUE) |
| provider | VARCHAR(20) | 'github' hoặc 'google' |
| created_at | TIMESTAMP | Thời gian tạo |

---

## 🔐 OAUTH 2.0 FLOW

### GitHub OAuth - 5 Bước

```
┌─────────┐                                  ┌────────┐
│  User   │                                  │ GitHub │
└────┬────┘                                  └───┬────┘
     │                                            │
     │ 1. Click "Đăng nhập bằng GitHub"         │
     ├──────────────────────────────────►       │
     │    (github_oauth.php)                     │
     │                                            │
     │ 2. Redirect đến GitHub Authorize          │
     ├──────────────────────────────────────────►│
     │    ?client_id=xxx&state=yyy               │
     │                                            │
     │ 3. User cho phép ứng dụng                 │
     │◄───────────────────────────────────────────┤
     │                                            │
     │ 4. GitHub redirect về callback            │
     ├◄──────────────────────────────────────────┤
     │    ?code=abc&state=yyy                    │
     │    (github_callback.php)                   │
     │                                            │
     │ 5. Exchange code → token                  │
     ├──────────────────────────────────────────►│
     │    POST /oauth/access_token               │
     │◄──────────────────────────────────────────┤
     │    {access_token: "..."}                  │
     │                                            │
     │ 6. Get user info với token                │
     ├──────────────────────────────────────────►│
     │    GET /user + Authorization header       │
     │◄──────────────────────────────────────────┤
     │    {id, login, email, ...}                │
     │                                            │
     │ 7. Lưu vào DB, tạo session                │
     ├──────────────────────────────────►       │
     │                                            │
     │ 8. Redirect về trang chủ                  │
     │    → Đăng nhập thành công! 🎉            │
     │                                            │
```

---

## 🐛 TROUBLESHOOTING

### Lỗi: "Trao đổi code lấy token thất bại"

**Nguyên nhân:**
- Client ID hoặc Client Secret sai
- Redirect URL không khớp với GitHub settings

**Giải pháp:**
1. Kiểm tra lại Client ID và Secret
2. Đảm bảo Redirect URL trong code KHỚP CHÍNH XÁC với GitHub OAuth App settings

### Lỗi: "State không hợp lệ hoặc đã hết hạn"

**Nguyên nhân:**
- Session không hoạt động trên hosting (InfinityFree)
- State đã quá 10 phút

**Giải pháp:**
1. Đã được xử lý bằng cách lưu state vào DATABASE
2. Chạy SQL: 
```sql
CREATE TABLE oauth_states (...);
```

### Lỗi: "Không kết nối được database"

**Giải pháp:**
1. Kiểm tra `config/config.php`
2. Đảm bảo MySQL server đang chạy
3. Kiểm tra username/password đúng

---

## 📞 LIÊN HỆ & HỖ TRỢ

- **Author**: [Your Name]
- **Email**: [your-email@example.com]
- **GitHub**: [https://github.com/your-username](https://github.com/your-username)

---

## 📝 LICENSE

MIT License - Tự do sử dụng cho mục đích học tập

---

## 🙏 LỜI CẢM ƠN

Cảm ơn bạn đã sử dụng project này để học PHP! 

Nếu gặp khó khăn, hãy đọc kỹ **CHÚ THÍCH TRONG CODE** - mọi thứ đều được giải thích chi tiết!

**Chúc bạn học tập thật tốt! 🚀**

