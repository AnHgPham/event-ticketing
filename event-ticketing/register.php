<?php
session_start();
$flash = $_SESSION['flash_message'] ?? '';
unset($_SESSION['flash_message']);
$flash_is_success = $flash && stripos($flash, 'thành công') !== false;
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Đăng ký - EventHub</title>
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
          --bg: linear-gradient(135deg, #0f0f10 0%, #1a1d22 100%);
          --panel: rgba(26, 29, 34, 0.9);
          --muted: #aeb6c0;
          --accent: #ff6b6b;
          --primary: #667eea;
          --secondary: #764ba2;
          --gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
          --gradient-accent: linear-gradient(135deg, #ff6b6b 0%, #ff8e53 100%);
          --shadow: 0 20px 40px rgba(0,0,0,0.3);
          --shadow-hover: 0 30px 60px rgba(0,0,0,0.4);
        }
        
        * {
          box-sizing: border-box;
          margin: 0;
          padding: 0;
        }
        
        body {
          font-family: 'Poppins', sans-serif;
          background: var(--bg);
          color: #fff;
          min-height: 100vh;
          display: flex;
          align-items: center;
          justify-content: center;
          position: relative;
          overflow-x: hidden;
          padding: 20px;
        }
        
        body::before {
          content: '';
          position: fixed;
          top: 0;
          left: 0;
          width: 100%;
          height: 100%;
          background: radial-gradient(circle at 20% 50%, rgba(102, 126, 234, 0.1) 0%, transparent 50%),
                      radial-gradient(circle at 80% 20%, rgba(255, 107, 107, 0.1) 0%, transparent 50%),
                      radial-gradient(circle at 40% 80%, rgba(118, 75, 162, 0.1) 0%, transparent 50%);
          z-index: -1;
        }
        
        .modal {
          width: 100%;
          max-width: 500px;
          border-radius: 25px;
          overflow: hidden;
          box-shadow: var(--shadow);
          background: var(--panel);
          backdrop-filter: blur(20px);
          border: 1px solid rgba(255,255,255,0.1);
          animation: fadeInUp 0.8s ease-out;
        }
        
        @keyframes fadeInUp {
          from {
            opacity: 0;
            transform: translateY(30px);
          }
          to {
            opacity: 1;
            transform: translateY(0);
          }
        }
        
        .modal .head {
          background: var(--gradient);
          color: #fff;
          padding: 30px;
          display: flex;
          align-items: center;
          gap: 15px;
          position: relative;
          overflow: hidden;
        }
        
        .modal .head::before {
          content: '';
          position: absolute;
          top: -50%;
          left: -50%;
          width: 200%;
          height: 200%;
          background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
          animation: rotate 10s linear infinite;
        }
        
        @keyframes rotate {
          from { transform: rotate(0deg); }
          to { transform: rotate(360deg); }
        }
        
        .modal .head h2 {
          margin: 0;
          font-size: 24px;
          font-weight: 700;
          position: relative;
          z-index: 2;
        }
        
        .avatar {
          width: 60px;
          height: 60px;
          border-radius: 50%;
          background: rgba(255,255,255,0.2);
          display: flex;
          align-items: center;
          justify-content: center;
          font-weight: 700;
          color: #fff;
          font-size: 24px;
          position: relative;
          z-index: 2;
        }
        
        .modal .body {
          padding: 30px;
        }
        
        .input {
          width: 100%;
          padding: 15px 20px;
          border-radius: 15px;
          border: 2px solid rgba(255,255,255,0.1);
          margin-bottom: 15px;
          font-size: 16px;
          background: rgba(255,255,255,0.05);
          color: #fff;
          transition: all 0.3s ease;
          backdrop-filter: blur(10px);
        }
        
        .input:focus {
          outline: none;
          border-color: var(--accent);
          box-shadow: 0 0 20px rgba(255,107,107,0.3);
          background: rgba(255,255,255,0.1);
        }
        
        .input::placeholder {
          color: var(--muted);
        }
        
        .btn-primary {
          width: 100%;
          padding: 15px;
          border-radius: 15px;
          border: 0;
          background: var(--gradient-accent);
          color: #fff;
          font-weight: 600;
          cursor: pointer;
          font-size: 16px;
          transition: all 0.3s ease;
          box-shadow: 0 8px 25px rgba(255,107,107,0.3);
          margin: 20px 0;
        }
        
        .btn-primary:hover {
          transform: translateY(-3px);
          box-shadow: 0 15px 35px rgba(255,107,107,0.4);
        }
        
        .muted {
          color: var(--muted);
          font-size: 14px;
          text-align: center;
          margin-top: 20px;
        }
        
        .success-box {
          display: flex;
          align-items: center;
          gap: 15px;
          border-radius: 15px;
          padding: 20px;
          border: 1px solid rgba(0,255,102,0.3);
          background: rgba(0,255,102,0.1);
          color: #00ff66;
          margin-top: 20px;
          backdrop-filter: blur(10px);
        }
        
        .flash {
          padding: 15px;
          border-radius: 15px;
          margin-bottom: 20px;
          border: 1px solid rgba(255,107,107,0.3);
          background: rgba(255,107,107,0.1);
          color: #ff6b6b;
          backdrop-filter: blur(10px);
        }
        
        .link-green {
          color: var(--accent);
          text-decoration: none;
          font-weight: 600;
          transition: all 0.3s ease;
        }
        
        .link-green:hover {
          color: #fff;
          text-decoration: underline;
        }
        
        .small-hr {
          height: 1px;
          background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
          margin: 20px 0;
          border-radius: 1px;
        }
        
        .pw-toggle {
          position: relative;
        }
        
        .pw-toggle button {
          position: absolute;
          right: 15px;
          top: 50%;
          transform: translateY(-50%);
          background: none;
          border: 0;
          cursor: pointer;
          color: var(--muted);
          font-size: 18px;
          transition: color 0.3s ease;
        }
        
        .pw-toggle button:hover {
          color: var(--accent);
        }
        
        .oauth-buttons {
          display: flex;
          flex-direction: column;
          gap: 15px;
          margin-top: 20px;
        }
        
        .oauth-btn {
          display: flex;
          align-items: center;
          justify-content: center;
          width: 100%;
          padding: 15px;
          border-radius: 15px;
          cursor: pointer;
          font-weight: 600;
          text-decoration: none;
          text-align: center;
          transition: all 0.3s ease;
          border: 2px solid rgba(255,255,255,0.1);
          background: rgba(255,255,255,0.05);
          backdrop-filter: blur(10px);
          gap: 10px;
        }
        
        .github-btn {
          color: #fff;
        }
        
        .github-btn:hover {
          background: rgba(36, 41, 46, 0.8);
          border-color: #24292e;
          transform: translateY(-2px);
          box-shadow: 0 10px 25px rgba(36, 41, 46, 0.3);
        }
        
        .google-btn {
          color: #fff;
        }
        
        .google-btn:hover {
          background: rgba(219, 68, 55, 0.8);
          border-color: #db4437;
          transform: translateY(-2px);
          box-shadow: 0 10px 25px rgba(219, 68, 55, 0.3);
        }
        
        .divider {
          text-align: center;
          color: var(--muted);
          margin: 20px 0;
          position: relative;
          font-size: 14px;
        }
        
        .divider::before,
        .divider::after {
          content: '';
          position: absolute;
          top: 50%;
          width: 40%;
          height: 1px;
          background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
        }
        
        .divider::before {
          left: 0;
        }
        
        .divider::after {
          right: 0;
        }
        
        @media (max-width: 480px) {
          .modal {
            margin: 10px;
          }
          
          .modal .body {
            padding: 20px;
          }
          
          .modal .head {
            padding: 20px;
          }
        }
    </style>
</head>
<body>
    <div class="modal" role="dialog" aria-labelledby="regTitle">
        <div class="head">
            <div class="avatar">🎵</div>
            <h2 id="regTitle">Đăng ký tài khoản</h2>
        </div>

        <div class="body">
            <?php if ($flash): ?>
                <?php if ($flash_is_success): ?>
                    <div class="success-box">
                        <div style="font-size:18px">✅</div>
                        <div>
                            <div style="font-weight:600">Thành công!</div>
                            <div style="font-size:13px;color:#4b6b4a"><?= htmlspecialchars($flash) ?></div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="flash">
                        <?= htmlspecialchars($flash) ?>
                        <div style="margin-top:8px;">
                            <a class="link-green" href="login.php">Đăng nhập</a> hoặc sửa thông tin và thử lại
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <?php if (!$flash_is_success): ?>
            <form action="register_process.php" method="POST" id="registerForm">
                <input class="input" type="text" name="name" placeholder="Họ tên" required>
                <input class="input" type="email" name="email" placeholder="Email" required>
                <div class="pw-toggle">
                    <input id="password" class="input" type="password" name="password" placeholder="Mật khẩu" required>
                    <button type="button" onclick="togglePw()" aria-label="Hiện mật khẩu">👁️</button>
                </div>
                <input class="input" type="text" name="phone" placeholder="Số điện thoại (tùy chọn)">
                <button class="btn-primary" type="submit">Đăng ký</button>
            </form>
            
            <div class="divider">Hoặc đăng ký bằng</div>
            
            <div class="oauth-buttons">
                <a href="github_oauth.php" class="oauth-btn github-btn">
                    <svg style="width:16px;height:16px;display:inline-block;vertical-align:middle;margin-right:8px;" viewBox="0 0 16 16" fill="currentColor">
                        <path d="M8 0C3.58 0 0 3.58 0 8c0 3.54 2.29 6.53 5.47 7.59.4.07.55-.17.55-.38 0-.19-.01-.82-.01-1.49-2.01.37-2.53-.49-2.69-.94-.09-.23-.48-.94-.82-1.13-.28-.15-.68-.52-.01-.53.63-.01 1.08.58 1.23.82.72 1.21 1.87.87 2.33.66.07-.52.28-.87.51-1.07-1.78-.2-3.64-.89-3.64-3.95 0-.87.31-1.59.82-2.15-.08-.2-.36-1.02.08-2.12 0 0 .67-.21 2.2.82.64-.18 1.32-.27 2-.27.68 0 1.36.09 2 .27 1.53-1.04 2.2-.82 2.2-.82.44 1.1.16 1.92.08 2.12.51.56.82 1.27.82 2.15 0 3.07-1.87 3.75-3.65 3.95.29.25.54.73.54 1.48 0 1.07-.01 1.93-.01 2.2 0 .21.15.46.55.38A8.013 8.013 0 0016 8c0-4.42-3.58-8-8-8z"/>
                    </svg>
                    Đăng ký với GitHub
                </a>
                <a href="google_oauth.php" class="oauth-btn google-btn">
                    <svg style="width:16px;height:16px;display:inline-block;vertical-align:middle;margin-right:8px;" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                        <path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                        <path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
                        <path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
                    </svg>
                    Đăng ký với Google
                </a>
            </div>
            <?php endif; ?>

            <div class="small-hr"></div>

            <div class="muted">
                Đã có tài khoản? <a class="link-green" href="login.php">Đăng nhập</a>
            </div>

            <div class="muted" style="margin-top:16px;font-size:12px">
                Bằng việc tiếp tục, bạn đồng ý với <a href="#" style="color:var(--green)">Điều khoản sử dụng</a> và <a href="#" style="color:var(--green)">Chính sách bảo mật</a>.
            </div>
        </div>
    </div>

    <script>
        function togglePw(){
            const p = document.getElementById('password');
            p.type = p.type === 'password' ? 'text' : 'password';
        }

        // Nếu server redirect về [register.php](http://_vscodecontentref_/1) với flash "Đăng ký thành công.", form sẽ ẩn và hiển thị hộp success.
    </script>
</body>
</html>