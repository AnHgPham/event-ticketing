<?php
/**
 * Xử lý đăng ký tài khoản (form POST từ register.php)
 *
 * Luồng:
 * - Nhận dữ liệu form, lọc/escape để an toàn
 * - Kiểm tra thiếu trường bắt buộc → redirect lại form
 * - Kiểm tra email đã tồn tại (prepared statement)
 * - Chèn user mới với password_hash()
 * - Gửi email chào mừng bằng PHPMailer
 * - Đặt flash và chuyển hướng về trang chủ/đăng ký
 */
session_start();
include 'config/config.php'; // Kết nối CSDL phải tạo $conn
include 'send_email.php'; // Thêm thư viện gửi email

// Lấy dữ liệu an toàn
$name  = mysqli_real_escape_string($conn, trim($_POST['name'] ?? ''));
$email = mysqli_real_escape_string($conn, trim($_POST['email'] ?? ''));
$raw_password = $_POST['password'] ?? '';
$phone = mysqli_real_escape_string($conn, trim($_POST['phone'] ?? ''));

// Kiểm tra cơ bản
if ($name === '' || $email === '' || $raw_password === '') {
    $_SESSION['flash_message'] = 'Vui lòng điền đầy đủ thông tin.';
    header('Location: register.php');
    exit;
}

$password = password_hash($raw_password, PASSWORD_DEFAULT);

// Kiểm tra email đã tồn tại chưa (prepared)
$check_stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
$check_stmt->bind_param('s', $email);
$check_stmt->execute();
$check_stmt->store_result();
if ($check_stmt->num_rows > 0) {
    $check_stmt->close();
    $_SESSION['flash_message'] = 'Email đã được sử dụng. Vui lòng chọn email khác.';
    header('Location: register.php');
    exit;
}
$check_stmt->close();

// Thêm người dùng mới (prepared)
$ins = $conn->prepare("INSERT INTO users (name, email, password, phone) VALUES (?, ?, ?, ?)");
$ins->bind_param('ssss', $name, $email, $password, $phone);
if ($ins->execute()) {
    $_SESSION['flash_message'] = 'Đăng ký thành công. Vui lòng kiểm tra email để nhận thư chào mừng.';

        // --- Gửi email chào mừng ---
        $welcome_email_details = [
            'name' => 'Chào mừng đến với EventHub',
            'location' => 'Chúng tôi rất vui khi bạn tham gia!',
            'date' => date('d/m/Y H:i'),
            'quantity' => 0,
            'total_price' => '0 ₫'
        ];
        // Sử dụng hàm gửi email chung, nhưng tùy chỉnh nội dung cho email chào mừng
        send_booking_confirmation_email($email, $name, $welcome_email_details, 'WELCOME');
    $ins->close();
    mysqli_close($conn);
    header('Location: index.php');
    exit;
} else {
    $_SESSION['flash_message'] = 'Đăng ký thất bại: ' . mysqli_error($conn);
    $ins->close();
    mysqli_close($conn);
    header('Location: register.php');
    exit;
}
?>