<!DOCTYPE html>
<!--
  Trang đăng nhập người dùng:
  - Form POST đến login_process.php
  - Có nút đăng nhập bằng GitHub (OAuth)
  - Nút 👁 để bật/tắt hiển thị mật khẩu
-->
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>Đăng nhập</title>
<style>
body {
  font-family: Arial, sans-serif;
  background: #0f0f0f;
  color: #fff;
  display: flex;
  align-items: center;
  justify-content: center;
  height: 100vh;
  margin: 0;
}
form {
  background: #1c1c1c;
  padding: 30px;
  border-radius: 12px;
  box-shadow: 0 0 20px #000;
  width: 320px;
  text-align: center;
}
h2 {
  color: #00ffa3;
  margin-bottom: 20px;
}
.input-group {
  position: relative;
}
input {
  width: 100%;
  padding: 10px;
  margin: 10px 0;
  border: none;
  border-radius: 6px;
}
.eye-icon {
  position: absolute;
  right: 12px;
  top: 20px;
  cursor: pointer;
  color: #888;
}
button {
  width: 100%;
  padding: 10px;
  background: #0b6b5b;
  color: #fff;
  border: none;
  border-radius: 6px;
  cursor: pointer;
  font-weight: bold;
}
.oauth-button {
  width: 100%;
  padding: 10px;
  margin: 10px 0;
  border: none;
  border-radius: 6px;
  cursor: pointer;
  font-weight: bold;
  text-decoration: none;
  display: inline-block;
  line-height: 1.5; /* Để căn giữa văn bản */
}
.github-button {
  background: #333;
  color: #fff;
  border: 1px solid #333;
}
.github-button:hover {
  background: #555;
}
button:hover {
  background: #13a083;
}
p.error {
  color: #ff6b6b;
}
</style>
</head>
<body>
<form method="POST" action="login_process.php">
  <h2>Đăng nhập</h2>
  <input type="text" name="username" placeholder="Tên đăng nhập hoặc Email" required>
  <div class="input-group">
    <input type="password" name="password" id="password" placeholder="Mật khẩu" required>
    <span class="eye-icon" onclick="togglePassword()">👁</span>
  </div>
  <button type="submit">Đăng nhập</button>
  <a href="github_oauth.php" class="oauth-button github-button">
    <img src="https://github.githubassets.com/images/modules/logos_page/GitHub-Mark.png" style="width: 18px; height: 18px; vertical-align: middle; margin-right: 8px;">
    Đăng nhập bằng GitHub
  </a>
</form>

<script>
function togglePassword() {
  const pw = document.getElementById("password");
  pw.type = pw.type === "password" ? "text" : "password";
}
</script>
</body>
</html>
