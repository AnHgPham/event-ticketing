<?php
session_start();
include '../config/config.php';
mysqli_set_charset($conn, "utf8mb4");

// Kiểm tra nếu đã đăng nhập admin
if (isset($_SESSION['user']) && $_SESSION['user']['role'] === 'admin') {
    header("Location: admin_dashboard.php");
    exit;
}

$error_message = '';

// Xử lý đăng nhập admin
if ($_POST) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];
    
    // Tìm user với username hoặc email và role = admin
    $sql = "SELECT * FROM users WHERE (username = '$username' OR email = '$username') AND role = 'admin' LIMIT 1";
    $result = $conn->query($sql);
    
    if ($result && $result->num_rows > 0) {
        $user = $result->fetch_assoc();
        
        // Kiểm tra mật khẩu
        if (password_verify($password, $user['password'])) {
            // Đăng nhập thành công - set session theo format admin_dashboard.php mong đợi
            $_SESSION['user'] = [
                'id' => $user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'role' => $user['role']
            ];
            
            header("Location: admin_dashboard.php");
            exit;
        } else {
            $error_message = '❌ Mật khẩu không đúng!';
        }
    } else {
        $error_message = '❌ Không tìm thấy tài khoản admin!';
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Admin Login - EventHub</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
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

        .admin-login-container {
            background: var(--panel);
            backdrop-filter: blur(20px);
            padding: 40px;
            border-radius: 25px;
            box-shadow: var(--shadow);
            width: 100%;
            max-width: 450px;
            text-align: center;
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

        .admin-logo {
            font-size: 2.5rem;
            font-weight: 800;
            background: var(--gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 10px;
        }

        .admin-title {
            color: #fff;
            margin-bottom: 30px;
            font-weight: 600;
            font-size: 1.8rem;
        }

        .admin-subtitle {
            color: var(--muted);
            margin-bottom: 30px;
            font-size: 1rem;
        }

        .input-group {
            position: relative;
            margin-bottom: 20px;
        }

        input {
            width: 100%;
            padding: 15px 20px;
            margin: 10px 0;
            border: 2px solid rgba(255,255,255,0.1);
            border-radius: 15px;
            background: rgba(255,255,255,0.1);
            color: #fff !important;
            font-size: 16px;
            font-weight: 500;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
        }

        input:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 20px rgba(255,107,107,0.3);
            background: rgba(255,255,255,0.15);
            color: #fff !important;
        }

        input::placeholder {
            color: var(--muted);
        }

        .eye-icon {
            position: absolute;
            right: 20px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: var(--muted);
            font-size: 18px;
            transition: color 0.3s ease;
        }

        .eye-icon:hover {
            color: var(--accent);
        }

        button {
            width: 100%;
            padding: 15px;
            background: var(--gradient-accent);
            color: #fff;
            border: none;
            border-radius: 15px;
            cursor: pointer;
            font-weight: 600;
            font-size: 16px;
            transition: all 0.3s ease;
            box-shadow: 0 8px 25px rgba(255,107,107,0.3);
            margin: 20px 0;
        }

        button:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 35px rgba(255,107,107,0.4);
        }

        .error-message {
            color: var(--accent);
            background: rgba(255, 107, 107, 0.1);
            padding: 15px;
            border-radius: 10px;
            margin: 20px 0;
            border: 1px solid rgba(255, 107, 107, 0.3);
            font-weight: 600;
        }

        .back-link {
            margin-top: 25px;
            text-align: center;
            color: var(--muted);
            font-size: 14px;
        }

        .back-link a {
            color: var(--accent);
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .back-link a:hover {
            text-decoration: underline;
            color: #fff;
        }

        .admin-badge {
            display: inline-block;
            background: var(--gradient);
            color: #fff;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            margin-bottom: 20px;
        }

        /* Responsive */
        @media (max-width: 480px) {
            .admin-login-container {
                margin: 20px;
                padding: 30px 20px;
            }
            
            .admin-logo {
                font-size: 2rem;
            }
            
            .admin-title {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="admin-login-container">
        <div class="admin-logo">🎵 EventHub</div>
        <div class="admin-badge">👑 ADMIN PANEL</div>
        <h2 class="admin-title">Đăng nhập Admin</h2>
        <p class="admin-subtitle">Truy cập bảng điều khiển quản trị</p>
        
        <?php if ($error_message): ?>
            <div class="error-message">
                <?= $error_message ?>
            </div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="input-group">
                <input type="text" name="username" placeholder="Tên đăng nhập hoặc Email" required>
            </div>
            <div class="input-group">
                <input type="password" name="password" id="password" placeholder="Mật khẩu" required>
                <span class="eye-icon" onclick="togglePassword()">👁</span>
            </div>
            <button type="submit">🔑 Đăng nhập Admin</button>
        </form>
        
        <div class="back-link">
            <a href="../index.php">🏠 Về trang chủ</a> | 
            <a href="../login.php">👤 Đăng nhập thường</a>
        </div>
    </div>

    <script>
        function togglePassword() {
            const pw = document.getElementById("password");
            pw.type = pw.type === "password" ? "text" : "password";
        }
    </script>
</body>
</html>
