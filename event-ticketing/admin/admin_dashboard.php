<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit;
}
include '../config/config.php';
mysqli_set_charset($conn, "utf8mb4");

// Tự động sửa encoding nếu cần (chạy ngầm)
auto_fix_database_encoding($conn);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
    <title>Admin Dashboard - EventHub</title>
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
            --success: #00ff66;
            --warning: #ffd166;
            --danger: #ff6b6b;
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

        .admin-header {
            background: rgba(26, 29, 34, 0.9);
            backdrop-filter: blur(20px);
            padding: 20px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            box-shadow: var(--shadow);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .admin-header h1 {
            font-size: 24px;
            font-weight: 700;
            background: var(--gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .admin-nav {
            display: flex;
            gap: 20px;
            align-items: center;
        }

        .admin-nav a {
            color: #fff;
            text-decoration: none;
            padding: 8px 16px;
            border-radius: 25px;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .admin-nav a:hover {
            background: var(--gradient-accent);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(255,107,107,0.4);
        }

        .container {
            max-width: 1200px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .welcome-section {
            background: var(--panel);
            backdrop-filter: blur(20px);
            border-radius: 25px;
            box-shadow: var(--shadow);
            border: 1px solid rgba(255,255,255,0.1);
            padding: 40px;
            text-align: center;
            margin-bottom: 30px;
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

        .welcome-title {
            font-size: 2.5rem;
            font-weight: 700;
            background: var(--gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 15px;
        }

        .welcome-subtitle {
            color: var(--muted);
            font-size: 1.2rem;
            margin-bottom: 20px;
        }

        .admin-badge {
            display: inline-block;
            background: var(--gradient);
            color: #fff;
            padding: 8px 20px;
            border-radius: 25px;
            font-size: 0.9rem;
            font-weight: 600;
            margin-bottom: 30px;
        }

        .actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-top: 30px;
        }

        .action-card {
            background: var(--panel);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            box-shadow: var(--shadow);
            border: 1px solid rgba(255,255,255,0.1);
            padding: 30px;
            text-align: center;
            transition: all 0.3s ease;
            text-decoration: none;
            color: #fff;
        }

        .action-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-hover);
            text-decoration: none;
            color: #fff;
        }

        .action-icon {
            font-size: 3rem;
            margin-bottom: 15px;
            display: block;
        }

        .action-title {
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 10px;
            color: #fff;
        }

        .action-description {
            color: var(--muted);
            font-size: 0.9rem;
            line-height: 1.5;
        }

        .logout-section {
  text-align: center;
            margin-top: 40px;
        }

        .logout-btn {
            background: var(--gradient-accent);
            color: #fff;
            padding: 12px 25px;
            border: none;
            border-radius: 15px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
            box-shadow: 0 8px 25px rgba(255,107,107,0.3);
            display: inline-block;
        }

        .logout-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 35px rgba(255,107,107,0.4);
  text-decoration: none;
            color: #fff;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .admin-header {
                flex-direction: column;
                gap: 15px;
                padding: 15px 20px;
            }
            
            .admin-nav {
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .welcome-title {
                font-size: 2rem;
            }
            
            .actions-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }
}
</style>
</head>
<body>
    <div class="admin-header">
        <h1>🎵 EventHub Admin</h1>
        <div class="admin-nav">
            <a href="manage_events.php">📅 Sự kiện</a>
            <a href="manage_seats.php">💺 Ghế</a>
            <a href="manage_bookings.php">🎫 Đặt vé</a>
            <a href="../index.php">🏠 Trang chủ</a>
            <a href="logout.php">🚪 Đăng xuất</a>
        </div>
    </div>

    <div class="container">
        <div class="welcome-section">
            <h1 class="welcome-title">👋 Xin chào, <?php echo $_SESSION['user']['name']; ?>!</h1>
            <div class="admin-badge">👑 ADMIN PANEL</div>
            <p class="welcome-subtitle">Bạn đang đăng nhập với quyền: <strong><?php echo $_SESSION['user']['role']; ?></strong></p>
            
            <div class="actions-grid">
                <a href="manage_events.php" class="action-card">
                    <span class="action-icon">📅</span>
                    <h3 class="action-title">Quản lý sự kiện</h3>
                    <p class="action-description">Thêm, sửa, xóa các sự kiện ca nhạc</p>
                </a>
                
                <a href="manage_seats.php" class="action-card">
                    <span class="action-icon">💺</span>
                    <h3 class="action-title">Quản lý ghế</h3>
                    <p class="action-description">Tạo và quản lý sơ đồ ghế cho sự kiện</p>
                </a>
                
            <a href="manage_bookings.php" class="action-card">
                <span class="action-icon">🎫</span>
                <h3 class="action-title">Quản lý đặt vé</h3>
                <p class="action-description">Xem và quản lý các đơn đặt vé của khách hàng</p>
            </a>
            
            <a href="../index.php" class="action-card">
                <span class="action-icon">🏠</span>
                <h3 class="action-title">Xem trang chủ</h3>
                <p class="action-description">Truy cập trang chủ để xem trải nghiệm người dùng</p>
            </a>
            </div>
        </div>
        
        <div class="logout-section">
            <a href="logout.php" class="logout-btn">🚪 Đăng xuất</a>
        </div>
    </div>
</body>
</html>
