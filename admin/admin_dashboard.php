<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <link rel="stylesheet" href="admin_style.css">

<meta charset="UTF-8">
<title>Bảng điều khiển quản trị</title>
<style>
body {
  background: #0b0b0b;
  color: #00ffb3;
  font-family: Arial, sans-serif;
  text-align: center;
  padding-top: 100px;
}
a {
  color: #00ffff;
  text-decoration: none;
}
a:hover {
  text-decoration: underline;
}
</style>
</head>
<body>
  <h1>👋 Xin chào, <?php echo $_SESSION['user']['name']; ?>!</h1>
  <p>Bạn đang đăng nhập với quyền: <strong><?php echo $_SESSION['user']['role']; ?></strong></p>
  <p><a href="manage_events.php">📅 Quản lý sự kiện</a> | <a href="manage_seats.php">💺 Quản lý ghế</a></p>
  <p><a href="logout.php">🚪 Đăng xuất</a></p>
</body>
</html>
