<?php
session_start();
if (isset($_SESSION['user']) && $_SESSION['user']['role'] === 'admin') {
    header("Location: admin_dashboard.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <link rel="stylesheet" href="admin_style.css">

<meta charset="UTF-8">
<title>Đăng nhập quản trị</title>
<style>
body {
  font-family: Arial, sans-serif;
  background: #0f0f0f;
  color: #fff;
  display: flex;
  align-items: center;
  justify-content: center;
  height: 100vh;
}
form {
  background: #1b1b1b;
  padding: 30px;
  border-radius: 12px;
  width: 320px;
  box-shadow: 0 0 15px #000;
}
h2 {
  text-align: center;
  color: #00ffae;
}
input {
  width: 100%;
  padding: 10px;
  margin: 10px 0;
  border: none;
  border-radius: 5px;
}
button {
  width: 100%;
  padding: 10px;
  background: #00cc99;
  border: none;
  border-radius: 5px;
  color: #fff;
  font-weight: bold;
  cursor: pointer;
}
button:hover {
  background: #00e6ac;
}
.toggle-password {
  position: absolute;
  right: 15px;
  top: 12px;
  cursor: pointer;
  color: #ccc;
}
.password-wrapper {
  position: relative;
}
</style>
</head>
<body>
<form method="POST" action="../login_process.php">
  <h2>Admin Login</h2>
  <input type="text" name="username" placeholder="Tên đăng nhập hoặc Email" required>
  
  <div class="password-wrapper">
    <input type="password" id="password" name="password" placeholder="Mật khẩu" required>
    <span class="toggle-password" onclick="togglePassword()">👁️</span>
  </div>

  <button type="submit">Đăng nhập</button>
</form>

<script>
function togglePassword() {
  const passwordField = document.getElementById("password");
  passwordField.type = passwordField.type === "password" ? "text" : "password";
}
</script>
</body>
</html>
