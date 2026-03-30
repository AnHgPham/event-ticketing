<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit;
}

include '../config/config.php';
mysqli_set_charset($conn, "utf8mb4");

$event_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($event_id <= 0) {
    $_SESSION['error_message'] = 'ID sự kiện không hợp lệ!';
    header("Location: manage_events.php");
    exit;
}

// Lấy thông tin sự kiện
$event = $conn->query("SELECT * FROM events WHERE id = $event_id")->fetch_assoc();

if (!$event) {
    $_SESSION['error_message'] = 'Không tìm thấy sự kiện!';
    header("Location: manage_events.php");
    exit;
}

// Xử lý cập nhật sự kiện
if ($_POST && isset($_POST['update_event'])) {
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $location = mysqli_real_escape_string($conn, $_POST['location']);
    $event_date = $_POST['event_date'];
    $image_url = mysqli_real_escape_string($conn, $_POST['image_url']);
    
    $sql = "UPDATE events SET title='$title', description='$description', location='$location', event_date='$event_date', image_url='$image_url' WHERE id=$event_id";
    
    if ($conn->query($sql)) {
        $_SESSION['success_message'] = 'Cập nhật sự kiện thành công!';
        header("Location: manage_events.php");
        exit;
    } else {
        $error_message = 'Lỗi: ' . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Chỉnh sửa sự kiện - EventHub Admin</title>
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

        .section {
            background: var(--panel);
            backdrop-filter: blur(20px);
            border-radius: 25px;
            box-shadow: var(--shadow);
            border: 1px solid rgba(255,255,255,0.1);
            padding: 30px;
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

        .section-title {
            font-size: 1.8rem;
            font-weight: 700;
            background: var(--gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #fff;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 15px 20px;
            border: 2px solid rgba(255,255,255,0.1);
            border-radius: 15px;
            background: rgba(255,255,255,0.1);
            color: #fff !important;
            font-size: 16px;
            font-weight: 500;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
        }

        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 20px rgba(255,107,107,0.3);
            background: rgba(255,255,255,0.15);
            color: #fff !important;
        }

        .form-group textarea {
            height: 120px;
            resize: vertical;
        }

        .form-group input::placeholder,
        .form-group textarea::placeholder {
            color: var(--muted);
        }

        .btn {
            background: var(--gradient-accent);
            color: #fff;
            padding: 15px 30px;
            border: none;
            border-radius: 15px;
            cursor: pointer;
            font-weight: 600;
            font-size: 16px;
            transition: all 0.3s ease;
            box-shadow: 0 8px 25px rgba(255,107,107,0.3);
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }

        .btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 35px rgba(255,107,107,0.4);
            text-decoration: none;
            color: #fff;
        }

        .btn-secondary {
            background: var(--gradient);
            box-shadow: 0 8px 25px rgba(102,126,234,0.3);
        }

        .btn-secondary:hover {
            box-shadow: 0 15px 35px rgba(102,126,234,0.4);
        }

        .error-message {
            background: rgba(255,107,107,0.1);
            color: var(--danger);
            padding: 15px 20px;
            border-radius: 15px;
            margin-bottom: 25px;
            border: 1px solid rgba(255,107,107,0.3);
            font-weight: 600;
        }

        .back-link {
            margin-bottom: 25px;
        }

        .back-link a {
            color: var(--accent);
            text-decoration: none;
            font-weight: 600;
            padding: 10px 20px;
            border-radius: 15px;
            background: rgba(255,107,107,0.1);
            border: 1px solid rgba(255,107,107,0.3);
            transition: all 0.3s ease;
            display: inline-block;
        }

        .back-link a:hover {
            background: rgba(255,107,107,0.2);
            transform: translateY(-2px);
            text-decoration: none;
            color: #fff;
        }

        .button-group {
            display: flex;
            gap: 15px;
            margin-top: 20px;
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
            
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .button-group {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="admin-header">
        <h1>🎵 EventHub Admin</h1>
        <div class="admin-nav">
            <a href="admin_dashboard.php">🏠 Dashboard</a>
            <a href="manage_events.php">📅 Sự kiện</a>
            <a href="manage_seats.php">💺 Ghế</a>
            <a href="../index.php">🌐 Trang chủ</a>
            <a href="logout.php">🚪 Đăng xuất</a>
        </div>
    </div>

    <div class="container">
        <div class="back-link">
            <a href="manage_events.php">← Quay lại Quản lý sự kiện</a>
        </div>
        
        <?php if (isset($error_message)): ?>
            <div class="error-message">❌ <?= $error_message ?></div>
        <?php endif; ?>
        
        <div class="section">
            <h2 class="section-title">✏️ Chỉnh sửa sự kiện</h2>
            <form method="POST">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Tên sự kiện</label>
                        <input type="text" name="title" value="<?= htmlspecialchars($event['title']) ?>" placeholder="Nhập tên sự kiện" required>
                    </div>
                    <div class="form-group">
                        <label>Địa điểm</label>
                        <input type="text" name="location" value="<?= htmlspecialchars($event['location']) ?>" placeholder="Nhập địa điểm tổ chức" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Mô tả</label>
                    <textarea name="description" placeholder="Mô tả chi tiết về sự kiện"><?= htmlspecialchars($event['description']) ?></textarea>
                </div>
                
                <div class="form-grid">
                    <div class="form-group">
                        <label>Ngày giờ</label>
                        <input type="datetime-local" name="event_date" value="<?= date('Y-m-d\TH:i', strtotime($event['event_date'])) ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Hình ảnh URL</label>
                        <input type="url" name="image_url" value="<?= htmlspecialchars($event['image_url']) ?>" placeholder="https://example.com/image.jpg">
                    </div>
                </div>
                
                <div class="button-group">
                    <button type="submit" name="update_event" class="btn">💾 Cập nhật sự kiện</button>
                    <a href="manage_events.php" class="btn btn-secondary">❌ Hủy</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
