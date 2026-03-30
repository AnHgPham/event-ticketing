<?php
/**
 * Trang đăng ký tài khoản:
 * - Hiển thị form đăng ký (tên, email, mật khẩu, số điện thoại)
 * - Hiển thị flash message khi đăng ký thành công/thất bại
 * - Gửi form đến register_process.php để xử lý
 */
session_start();
$flash = $_SESSION['flash_message'] ?? '';
unset($_SESSION['flash_message']);
$flash_is_success = $flash && stripos($flash, 'thành công') !== false;
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Đăng ký - MusicBox</title>
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <style>
        :root{--green:#66c26a;--bg:#f5f7fb;--card:#ffffff;--muted:#7b878f}
        *{box-sizing:border-box}
        body{font-family:Arial,Helvetica,sans-serif;background:var(--bg);margin:0;padding:40px;display:flex;align-items:center;justify-content:center;height:100vh}
        .modal{width:420px;border-radius:12px;overflow:hidden;box-shadow:0 20px 50px rgba(9,30,66,.12);background:var(--card)}
        .modal .head{background:var(--green);color:#fff;padding:26px 24px;display:flex;align-items:center;gap:12px}
        .modal .head h2{margin:0;font-size:20px}
        .avatar{width:56px;height:56px;border-radius:50%;background:#fff20a;display:flex;align-items:center;justify-content:center;font-weight:700;color:#3a3a3a}
        .modal .body{padding:22px}
        .input{width:100%;padding:12px 14px;border-radius:8px;border:1px solid #e6e9ee;margin-bottom:12px;font-size:14px}
        .btn-primary{width:100%;padding:12px;border-radius:10px;border:0;background:#2b7adf;color:#fff;font-weight:600;cursor:pointer}
        .muted{color:var(--muted);font-size:13px;text-align:center;margin-top:14px}
        .success-box{display:flex;align-items:center;gap:12px;border-radius:8px;padding:10px;border:1px solid #e9f7ee;background:#f0fff5;color:#1f8a3e;margin-top:12px}
        .flash {padding:12px;border-radius:8px;margin-bottom:12px;border:1px solid #f5c6cb;background:#f8d7da;color:#721c24}
        .link-green{color:var(--green);text-decoration:none;font-weight:600}
        .small-hr{height:1px;background:#eef1f6;margin:16px 0;border-radius:1px}
        .pw-toggle{position:relative}
        .pw-toggle button{position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:0;cursor:pointer;color:#9aa6b2}
        @media(max-width:480px){.modal{width:95%;padding:0}}
    </style>
</head>
<body>
    <div class="modal" role="dialog" aria-labelledby="regTitle">
        <div class="head">
            <div class="avatar">👍</div>
            <h2 id="regTitle">Tạo tài khoản</h2>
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