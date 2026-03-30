<?php
/**
 * Xử lý đăng nhập (form POST từ login.php)
 *
 * Luồng:
 * - Lấy username/email và mật khẩu từ form
 * - Truy vấn bảng users theo username OR email
 * - So khớp mật khẩu (MD5 theo mã nguồn cũ; nên nâng cấp sang password_hash)
 * - Lưu session và chuyển hướng vào trang admin
 * - In thông báo lỗi nếu thất bại
 */
// Bật hiển thị lỗi để debug
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

// 🔹 Kết nối database
require_once __DIR__ . '/config/config.php';

// Kiểm tra kết nối
if (!$conn) {
    die("❌ Kết nối CSDL thất bại: " . mysqli_connect_error());
}
mysqli_set_charset($conn, "utf8mb4");

// Lấy dữ liệu từ form
$username = trim($_POST['username'] ?? '');
$password = trim($_POST['password'] ?? '');

// 🔹 Hiển thị debug
echo "<pre>DEBUG:
Username nhập: $username
Password nhập: $password
</pre>";

// Kiểm tra form rỗng
if (empty($username) || empty($password)) {
    die("<p style='color:red'>Thiếu thông tin đăng nhập!</p>");
}

// 🔹 Câu lệnh SQL
$sql = "SELECT * FROM users WHERE username='$username' OR email='$username' LIMIT 1";
$result = mysqli_query($conn, $sql);

// Debug SQL
echo "<pre>Câu SQL chạy: $sql</pre>";

if (!$result) {
    die("Lỗi truy vấn: " . mysqli_error($conn));
}

if (mysqli_num_rows($result) == 1) {
    $user = mysqli_fetch_assoc($result);

    // Debug thông tin user
    echo "<pre>Thông tin user:
";
    print_r($user);
    echo "</pre>";

    // Kiểm tra mật khẩu (MD5)
    if ($user['password'] === md5($password)) {
        $_SESSION['user'] = $user;
        echo "<h2 style='color:lime;'>✅ Đăng nhập thành công!</h2>";
        echo "<meta http-equiv='refresh' content='2;url=admin/admin_dashboard.php'>";
        exit;
    } else {
        echo "<p style='color:red'>❌ Sai mật khẩu!</p>";
        echo "<a href='login.php'>← Quay lại</a>";
        exit;
    }
} else {
    echo "<p style='color:red'>⚠️ Tài khoản không tồn tại!</p>";
    echo "<a href='login.php'>← Quay lại</a>";
    exit;
}
?>
