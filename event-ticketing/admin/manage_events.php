<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit;
}
include '../config/config.php';
mysqli_set_charset($conn, "utf8mb4");

// Xử lý thông báo từ session
$message = '';
$message_type = '';

if (isset($_SESSION['success_message'])) {
    $message = $_SESSION['success_message'];
    $message_type = 'success';
    unset($_SESSION['success_message']);
}

if (isset($_SESSION['error_message'])) {
    $message = $_SESSION['error_message'];
    $message_type = 'error';
    unset($_SESSION['error_message']);
}

// Xử lý thêm sự kiện
if ($_POST && isset($_POST['add_event'])) {
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $location = mysqli_real_escape_string($conn, $_POST['location']);
    $event_date = $_POST['event_date'];
    $image_url = mysqli_real_escape_string($conn, $_POST['image_url']);
    
    $sql = "INSERT INTO events (title, description, location, event_date, image_url) VALUES ('$title', '$description', '$location', '$event_date', '$image_url')";
    if ($conn->query($sql)) {
        $message = 'Thêm sự kiện thành công! Vui lòng nhập giá vé thực tế bên dưới.';
        $message_type = 'success';
    } else {
        $message = 'Lỗi: ' . $conn->error;
        $message_type = 'error';
    }
}

// Xử lý cập nhật giá vé (chỉ 2 loại)
if ($_POST && isset($_POST['update_prices'])) {
    try {
        $event_id = intval($_POST['event_id']);
        $vip_price = intval($_POST['vip_price']);
        $standard_price = intval($_POST['standard_price']);
        
        // Kiểm tra giá trị hợp lệ
        if ($event_id <= 0) {
            throw new Exception('Event ID không hợp lệ');
        }
        
        $updated_count = 0;
        
        // Cập nhật hoặc tạo giá VIP (màu đỏ)
        if ($vip_price > 0) {
            $check_vip = $conn->query("SELECT COUNT(*) as count FROM ticket_types WHERE event_id = $event_id AND type_name = 'VIP'");
            if ($check_vip) {
                $count_result = $check_vip->fetch_assoc();
                if ($count_result['count'] > 0) {
                    $result = $conn->query("UPDATE ticket_types SET price = $vip_price WHERE event_id = $event_id AND type_name = 'VIP'");
                    if ($result) $updated_count++;
                } else {
                    $result = $conn->query("INSERT INTO ticket_types (event_id, type_name, price) VALUES ($event_id, 'VIP', $vip_price)");
                    if ($result) $updated_count++;
                }
            }
        }
        
        // Cập nhật hoặc tạo giá Standard (màu xanh)
        if ($standard_price > 0) {
            $check_standard = $conn->query("SELECT COUNT(*) as count FROM ticket_types WHERE event_id = $event_id AND type_name = 'Standard'");
            if ($check_standard) {
                $count_result = $check_standard->fetch_assoc();
                if ($count_result['count'] > 0) {
                    $result = $conn->query("UPDATE ticket_types SET price = $standard_price WHERE event_id = $event_id AND type_name = 'Standard'");
                    if ($result) $updated_count++;
                } else {
                    $result = $conn->query("INSERT INTO ticket_types (event_id, type_name, price) VALUES ($event_id, 'Standard', $standard_price)");
                    if ($result) $updated_count++;
                }
            }
        }
        
        if ($updated_count > 0) {
            $message = "Cập nhật $updated_count loại vé thành công!";
            $message_type = 'success';
        } else {
            $message = 'Vui lòng nhập giá vé hợp lệ (> 0)';
            $message_type = 'error';
        }
        
    } catch (Exception $e) {
        $message = 'Lỗi: ' . $e->getMessage();
        $message_type = 'error';
    }
}

// Lấy danh sách sự kiện
$events = $conn->query("SELECT * FROM events ORDER BY event_date DESC")->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
    <title>Quản lý sự kiện - EventHub Admin</title>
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

        .btn-danger {
            background: linear-gradient(135deg, #ff4757 0%, #ff6b6b 100%);
            box-shadow: 0 8px 25px rgba(255,71,87,0.3);
        }

        .btn-danger:hover {
            box-shadow: 0 15px 35px rgba(255,71,87,0.4);
        }

        .events-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 25px;
        }

        .event-card {
            background: rgba(255,255,255,0.05);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 25px;
            border: 1px solid rgba(255,255,255,0.1);
            transition: all 0.3s ease;
            position: relative;
    overflow: hidden;
}

        .event-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-hover);
            border-color: rgba(255,255,255,0.2);
        }

        .event-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: var(--gradient);
        }

        .event-title {
            font-size: 1.3rem;
            font-weight: 700;
            color: #fff;
            margin-bottom: 15px;
            line-height: 1.3;
        }

        .event-meta {
            display: flex;
            flex-direction: column;
            gap: 8px;
            margin-bottom: 20px;
        }

        .event-meta-item {
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--muted);
            font-size: 0.9rem;
        }

        .event-meta-item strong {
            color: #fff;
            font-weight: 600;
        }

        .event-description {
            color: var(--muted);
            line-height: 1.5;
            margin-bottom: 20px;
            font-size: 0.9rem;
        }

        .event-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .event-actions a {
            padding: 8px 16px;
            border-radius: 10px;
            font-size: 0.85rem;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .event-actions .btn-edit {
            background: var(--gradient);
            color: #fff;
        }

        .event-actions .btn-delete {
            background: linear-gradient(135deg, #ff4757 0%, #ff6b6b 100%);
            color: #fff;
        }

        .event-actions a:hover {
            transform: translateY(-2px);
            text-decoration: none;
            color: #fff;
        }

        /* CSS cho phần giá vé */
        .ticket-prices {
            margin: 15px 0;
            padding: 15px;
            background: rgba(255,255,255,0.05);
            border-radius: 10px;
            border: 1px solid rgba(255,255,255,0.1);
        }

        .ticket-prices h4 {
            margin: 0 0 10px 0;
            color: var(--accent);
            font-size: 14px;
        }

        .price-list {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .price-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 5px 10px;
            background: rgba(255,255,255,0.05);
            border-radius: 5px;
        }

        .price-type {
            font-weight: 600;
            color: #fff;
        }

        .price-type.vip-price {
            color: #ff6b6b;
        }

        .price-type.standard-price {
            color: #4fa3ff;
        }

        .price-value {
            color: var(--accent);
            font-weight: 700;
        }

        .price-form input {
            font-size: 12px;
        }

        .price-form input::placeholder {
            color: rgba(255,255,255,0.5);
        }

        .btn-update-price {
            background: var(--gradient);
            color: #fff;
            padding: 5px 10px;
            border: none;
            border-radius: 5px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-update-price:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 15px rgba(102,126,234,0.3);
        }

        .message {
            padding: 15px 20px;
            border-radius: 15px;
            margin-bottom: 25px;
            font-weight: 600;
        }

        .message.success {
            background: rgba(0,255,102,0.1);
            color: var(--success);
            border: 1px solid rgba(0,255,102,0.3);
        }

        .message.error {
            background: rgba(255,107,107,0.1);
            color: var(--danger);
            border: 1px solid rgba(255,107,107,0.3);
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
            
            .events-grid {
                grid-template-columns: 1fr;
            }
            
            .event-actions {
                justify-content: center;
            }
}
</style>
</head>
<body>
    <div class="admin-header">
        <h1>🎵 EventHub Admin</h1>
        <div class="admin-nav">
            <a href="admin_dashboard.php">🏠 Dashboard</a>
            <a href="manage_seats.php">💺 Ghế</a>
            <a href="../index.php">🌐 Trang chủ</a>
            <a href="logout.php">🚪 Đăng xuất</a>
        </div>
    </div>

    <div class="container">
        <div class="back-link">
            <a href="admin_dashboard.php">← Quay lại Dashboard</a>
        </div>
        
        <?php if ($message): ?>
            <div class="message <?= $message_type ?>">
                <?= $message_type === 'success' ? '✅' : '❌' ?> <?= $message ?>
            </div>
        <?php endif; ?>
        
        <div class="section">
            <h2 class="section-title">➕ Thêm sự kiện mới</h2>
            <form method="POST">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Tên sự kiện</label>
                        <input type="text" name="title" placeholder="Nhập tên sự kiện" required>
                    </div>
                    <div class="form-group">
                        <label>Địa điểm</label>
                        <input type="text" name="location" placeholder="Nhập địa điểm tổ chức" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Mô tả</label>
                    <textarea name="description" placeholder="Mô tả chi tiết về sự kiện"></textarea>
                </div>
                
                <div class="form-grid">
                    <div class="form-group">
                        <label>Ngày giờ</label>
                        <input type="datetime-local" name="event_date" required>
                    </div>
                    <div class="form-group">
                        <label>Hình ảnh URL</label>
                        <input type="url" name="image_url" placeholder="https://example.com/image.jpg">
                    </div>
                </div>
                
                <button type="submit" name="add_event" class="btn">🎉 Thêm sự kiện</button>
            </form>
        </div>
        
        <div class="section">
            <h2 class="section-title">📅 Danh sách sự kiện</h2>
            <div class="events-grid">
                <?php foreach ($events as $event): ?>
                <div class="event-card">
                    <h3 class="event-title"><?= htmlspecialchars($event['title']) ?></h3>
                    
                    <div class="event-meta">
                        <div class="event-meta-item">
                            <span>📍</span>
                            <strong>Địa điểm:</strong> <?= htmlspecialchars($event['location']) ?>
                        </div>
                        <div class="event-meta-item">
                            <span>📅</span>
                            <strong>Ngày:</strong> <?= date('d/m/Y H:i', strtotime($event['event_date'])) ?>
                        </div>
                    </div>
                    
                    <div class="event-description">
                        <?= htmlspecialchars(mb_substr($event['description'], 0, 120)) ?>...
                    </div>
                    
                    <!-- Phần giá vé -->
                    <div class="ticket-prices">
                        <h4>💰 Giá vé:</h4>
                        <?php
                        // Lấy giá vé unique và chỉ hiển thị 1 giá cho mỗi loại
                        $ticket_prices = $conn->query("SELECT type_name, MIN(price) as min_price FROM ticket_types WHERE event_id = {$event['id']} GROUP BY type_name ORDER BY min_price ASC");
                        if ($ticket_prices && mysqli_num_rows($ticket_prices) > 0):
                        ?>
                            <div class="price-list">
                                <?php while ($price = mysqli_fetch_assoc($ticket_prices)): ?>
                                    <div class="price-item">
                                        <?php 
                                        $color_icon = $price['type_name'] === 'VIP' ? '🔴' : '🔵';
                                        $color_class = $price['type_name'] === 'VIP' ? 'vip-price' : 'standard-price';
                                        ?>
                                        <span class="price-type <?= $color_class ?>"><?= $color_icon ?> <?= $price['type_name'] ?></span>
                                        <span class="price-value"><?= number_format($price['min_price'], 0, ',', '.') ?>₫</span>
                                    </div>
<?php endwhile; ?>
                            </div>
                        <?php else: ?>
                            <p style="color: var(--warning); font-size: 0.9rem;">Chưa có giá vé</p>
                        <?php endif; ?>
                        
                        <!-- Form cập nhật giá vé (chỉ 2 loại) -->
                        <div class="price-form">
                            <form method="POST" style="display: flex; gap: 10px; align-items: center; margin-top: 10px;" onsubmit="return validatePrices()">
                                <input type="hidden" name="event_id" value="<?= $event['id'] ?>">
                                <div style="display: flex; align-items: center; gap: 5px;">
                                    <span style="color: #ff6b6b; font-weight: bold;">🔴 VIP:</span>
                                    <input type="number" name="vip_price" id="vip_price_<?= $event['id'] ?>" placeholder="Giá VIP" min="0" max="9999999" style="width: 100px; padding: 5px; border-radius: 5px; border: 1px solid rgba(255,255,255,0.2); background: rgba(255,255,255,0.1); color: #fff;">
                                </div>
                                <div style="display: flex; align-items: center; gap: 5px;">
                                    <span style="color: #4fa3ff; font-weight: bold;">🔵 Standard:</span>
                                    <input type="number" name="standard_price" id="standard_price_<?= $event['id'] ?>" placeholder="Giá Standard" min="0" max="9999999" style="width: 100px; padding: 5px; border-radius: 5px; border: 1px solid rgba(255,255,255,0.2); background: rgba(255,255,255,0.1); color: #fff;">
                                </div>
                                <button type="submit" name="update_prices" class="btn-update-price">💰 Cập nhật</button>
                            </form>
                        </div>
                    </div>
                    
                    <div class="event-actions">
                        <a href="edit_event.php?id=<?= $event['id'] ?>" class="btn-edit">✏️ Sửa</a>
                        <a href="delete_event.php?id=<?= $event['id'] ?>" class="btn-delete" onclick="return confirm('Bạn có chắc muốn xóa sự kiện này?')">🗑️ Xóa</a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</body>
</html>

<script>
function validatePrices() {
    const vipPrice = document.querySelector('input[name="vip_price"]').value;
    const standardPrice = document.querySelector('input[name="standard_price"]').value;
    
    if (!vipPrice && !standardPrice) {
        alert('Vui lòng nhập ít nhất một giá vé!');
        return false;
    }
    
    if (vipPrice && (vipPrice < 0 || vipPrice > 9999999)) {
        alert('Giá VIP phải từ 0 đến 9,999,999!');
        return false;
    }
    
    if (standardPrice && (standardPrice < 0 || standardPrice > 9999999)) {
        alert('Giá Standard phải từ 0 đến 9,999,999!');
        return false;
    }
    
    return true;
}
</script>