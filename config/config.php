<?php
/**
 * ═══════════════════════════════════════════════════════════════════
 * FILE CẤU HÌNH KẾT NỐI CSDL (Database Configuration)
 * ═══════════════════════════════════════════════════════════════════
 * 
 * File này chứa thông tin kết nối đến cơ sở dữ liệu MySQL
 * Được sử dụng bởi tất cả các file PHP trong project
 * 
 * 📌 CHÚ Ý: Đây là thông tin nhạy cảm, không nên public lên GitHub
 */

// ─────────────────────────────────────────────────────────────────────
// THÔNG TIN HOSTING VÀ DATABASE
// ─────────────────────────────────────────────────────────────────────

$host = 'sql312.infinityfree.com';           // Địa chỉ server MySQL (của InfinityFree)
$dbname = 'if0_39870126_event_ticketing';    // Tên database
$username = 'if0_39870126';                   // Username database
$password = 'Longpromt123';                   // Mật khẩu database

// ─────────────────────────────────────────────────────────────────────
// TẠO KẾT NỐI ĐẾN DATABASE
// ─────────────────────────────────────────────────────────────────────

// Hàm mysqli_connect() tạo kết nối đến MySQL
// Tham số: (host, username, password, database_name)
$conn = mysqli_connect($host, $username, $password, $dbname);

// ─────────────────────────────────────────────────────────────────────
// KIỂM TRA KẾT NỐI
// ─────────────────────────────────────────────────────────────────────

// Nếu kết nối thất bại, dừng chương trình và hiển thị lỗi
if (!$conn) {
    die("❌ Kết nối thất bại: " . mysqli_connect_error());
}

// ─────────────────────────────────────────────────────────────────────
// CÀI ĐẶT CHARSET
// ─────────────────────────────────────────────────────────────────────

// Set charset là utf8mb4 để hỗ trợ tiếng Việt và emoji đầy đủ
mysqli_set_charset($conn, "utf8mb4");

/**
 * Sau khi include file này, biến $conn sẽ có sẵn để sử dụng
 * 
 * Ví dụ sử dụng:
 * 
 *     include 'config/config.php';
 *     $result = mysqli_query($conn, "SELECT * FROM users");
 */
?>
