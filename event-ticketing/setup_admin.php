<?php
// Script kiểm tra và tạo admin mới
include 'config/config.php';
mysqli_set_charset($conn, "utf8mb4");

// Thông tin admin mới
$admin_name = 'Admin EventHub';
$admin_email = 'admin@eventhub.com';
$admin_username = 'admin';
$admin_password = 'admin123';
$hashed_password = password_hash($admin_password, PASSWORD_DEFAULT);

echo "<h2>🔍 Kiểm tra tài khoản admin hiện có:</h2>";

// Kiểm tra và hiển thị admin hiện có
$existing_admins = $conn->query("SELECT id, name, email, username FROM users WHERE role = 'admin'")->fetch_all(MYSQLI_ASSOC);

if (count($existing_admins) > 0) {
    echo "<p>❌ Tìm thấy " . count($existing_admins) . " tài khoản admin:</p>";
    echo "<ul>";
    foreach ($existing_admins as $admin) {
        echo "<li>ID: {$admin['id']} - Tên: {$admin['name']} - Email: {$admin['email']} - Username: {$admin['username']}</li>";
    }
    echo "</ul>";
    
    echo "<h3>🗑️ Xóa tất cả admin cũ...</h3>";
    
    // Xóa tất cả admin cũ
    $delete_sql = "DELETE FROM users WHERE role = 'admin'";
    if ($conn->query($delete_sql)) {
        echo "<p>✅ Đã xóa " . count($existing_admins) . " tài khoản admin cũ!</p>";
    } else {
        echo "<p>❌ Lỗi khi xóa: " . $conn->error . "</p>";
        exit;
    }
} else {
    echo "<p>✅ Không có tài khoản admin nào trong hệ thống.</p>";
}

echo "<h3>👑 Tạo admin mới...</h3>";

// Kiểm tra email/username đã tồn tại chưa
$check_email = $conn->query("SELECT COUNT(*) as count FROM users WHERE email = '$admin_email'")->fetch_assoc();
$check_username = $conn->query("SELECT COUNT(*) as count FROM users WHERE username = '$admin_username'")->fetch_assoc();

if ($check_email['count'] > 0) {
    echo "<p>❌ Email $admin_email đã tồn tại!</p>";
    exit;
}

if ($check_username['count'] > 0) {
    echo "<p>❌ Username $admin_username đã tồn tại!</p>";
    exit;
}

// Tạo admin mới
$sql = "INSERT INTO users (name, email, username, password, role, created_at) VALUES (?, ?, ?, ?, 'admin', NOW())";
$stmt = $conn->prepare($sql);
$stmt->bind_param('ssss', $admin_name, $admin_email, $admin_username, $hashed_password);

if ($stmt->execute()) {
    echo "<p>✅ Đã tạo admin mới thành công!</p>";
    echo "<div style='background: #1b1b1b; padding: 20px; border-radius: 10px; margin: 20px 0;'>";
    echo "<h3>🔑 Thông tin đăng nhập Admin:</h3>";
    echo "<p><strong>📧 Email:</strong> $admin_email</p>";
    echo "<p><strong>👤 Username:</strong> $admin_username</p>";
    echo "<p><strong>🔑 Password:</strong> $admin_password</p>";
    echo "</div>";
    
    echo "<p><a href='admin/admin_login.php' style='background: #00cc99; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🔐 Đăng nhập Admin</a></p>";
} else {
    echo "<p>❌ Lỗi khi tạo admin: " . $conn->error . "</p>";
}

$stmt->close();
$conn->close();
?>
