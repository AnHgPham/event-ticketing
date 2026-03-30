<?php
session_start();
require_once __DIR__ . '/config/config.php';

// Kiểm tra kết nối
if (!$conn) {
    $_SESSION['error_message'] = 'Kết nối database thất bại!';
    header("Location: login.php");
    exit;
}
mysqli_set_charset($conn, "utf8mb4");

// Lấy dữ liệu từ form
$username = trim($_POST['username'] ?? '');
$password = trim($_POST['password'] ?? '');

// Kiểm tra form rỗng
if (empty($username) || empty($password)) {
    $_SESSION['error_message'] = 'Vui lòng nhập đầy đủ thông tin!';
    header("Location: login.php");
    exit;
}

// Câu lệnh SQL với prepared statement để bảo mật
$sql = "SELECT * FROM users WHERE username=? OR email=? LIMIT 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param('ss', $username, $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 1) {
    $user = $result->fetch_assoc();

    // Kiểm tra mật khẩu (password_verify cho bcrypt)
    if (password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user'] = $user;
        $_SESSION['success_message'] = 'Đăng nhập thành công!';
        
        // Redirect với animation đẹp
        ?>
        <!DOCTYPE html>
        <html lang="vi">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Đăng nhập thành công - EventHub</title>
            <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
            <style>
                :root {
                    --bg: linear-gradient(135deg, #0f0f10 0%, #1a1d22 100%);
                    --success: #00ff66;
                    --gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                }
                
                * {
                    margin: 0;
                    padding: 0;
                    box-sizing: border-box;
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
                    overflow: hidden;
                }
                
                body::before {
                    content: '';
                    position: fixed;
                    top: 0;
                    left: 0;
                    width: 100%;
                    height: 100%;
                    background: radial-gradient(circle at 20% 50%, rgba(102, 126, 234, 0.1) 0%, transparent 50%),
                                radial-gradient(circle at 80% 20%, rgba(0, 255, 102, 0.1) 0%, transparent 50%);
                    z-index: -1;
                }
                
                .success-container {
                    text-align: center;
                    background: rgba(26, 29, 34, 0.9);
                    backdrop-filter: blur(20px);
                    padding: 40px;
                    border-radius: 25px;
                    box-shadow: 0 20px 40px rgba(0,0,0,0.3);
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
                
                .success-icon {
                    font-size: 4rem;
                    margin-bottom: 20px;
                    animation: bounce 1s ease-in-out;
                }
                
                @keyframes bounce {
                    0%, 20%, 50%, 80%, 100% {
                        transform: translateY(0);
                    }
                    40% {
                        transform: translateY(-20px);
                    }
                    60% {
                        transform: translateY(-10px);
                    }
                }
                
                .success-title {
                    font-size: 2rem;
                    font-weight: 700;
                    background: var(--gradient);
                    -webkit-background-clip: text;
                    -webkit-text-fill-color: transparent;
                    background-clip: text;
                    margin-bottom: 15px;
                }
                
                .success-message {
                    color: var(--success);
                    font-size: 1.1rem;
                    margin-bottom: 20px;
                }
                
                .redirect-info {
                    color: #aeb6c0;
                    font-size: 0.9rem;
                }
                
                .loading-bar {
                    width: 200px;
                    height: 4px;
                    background: rgba(255,255,255,0.1);
                    border-radius: 2px;
                    margin: 20px auto;
                    overflow: hidden;
                }
                
                .loading-progress {
                    height: 100%;
                    background: var(--gradient);
                    border-radius: 2px;
                    animation: loading 2s ease-in-out;
                }
                
                @keyframes loading {
                    from {
                        width: 0%;
                    }
                    to {
                        width: 100%;
                    }
                }
            </style>
        </head>
        <body>
            <div class="success-container">
                <div class="success-icon">✅</div>
                <h1 class="success-title">Đăng nhập thành công!</h1>
                <p class="success-message">Chào mừng bạn quay trở lại, <?= htmlspecialchars($user['name']) ?>!</p>
                <div class="loading-bar">
                    <div class="loading-progress"></div>
                </div>
                <p class="redirect-info">Đang chuyển hướng đến trang chủ...</p>
            </div>
            
            <script>
                setTimeout(function() {
                    window.location.href = 'index.php';
                }, 2000);
            </script>
        </body>
        </html>
        <?php
        exit;
    } else {
        $_SESSION['error_message'] = 'Mật khẩu không đúng!';
        header("Location: login.php");
        exit;
    }
} else {
    $_SESSION['error_message'] = 'Tài khoản không tồn tại!';
    header("Location: login.php");
    exit;
}

$stmt->close();
$conn->close();
?>
