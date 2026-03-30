<?php
session_start();
include 'config/config.php'; // Kết nối CSDL phải tạo $conn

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
    // Gửi email chào mừng
    if (file_exists('send_email.php')) {
        require_once 'send_email.php';
        send_email($email, $name, [], 'WELCOME');
    }
    
    $_SESSION['flash_message'] = 'Đăng ký thành công. Vui lòng kiểm tra email để xác nhận.';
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