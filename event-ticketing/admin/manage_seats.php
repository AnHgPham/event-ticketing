<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit;
}
include '../config/config.php';
mysqli_set_charset($conn, "utf8mb4");

// Xử lý tạo ghế demo
if (isset($_POST['create_demo_seats'])) {
    $event_id = intval($_POST['event_id']);
    
    // Kiểm tra xem sự kiện đã có ghế chưa
    $existing_seats = $conn->query("SELECT COUNT(*) as count FROM seats WHERE event_id = $event_id")->fetch_assoc();
    
    if ($existing_seats['count'] == 0) {
        // Tạo ghế VIP (3 hàng đầu)
        $vip_seats = [];
        for ($row = 1; $row <= 3; $row++) {
            for ($col = 1; $col <= 12; $col++) {
                $seat_code = "V" . $row . sprintf("%02d", $col);
                $vip_seats[] = "('$event_id', '$seat_code', 'VIP', 0)";
            }
        }
        
        // Tạo ghế Standard (7 hàng sau)
        $standard_seats = [];
        for ($row = 4; $row <= 10; $row++) {
            for ($col = 1; $col <= 12; $col++) {
                $seat_code = "S" . $row . sprintf("%02d", $col);
                $standard_seats[] = "('$event_id', '$seat_code', 'Standard', 0)";
            }
        }
        
        $all_seats = array_merge($vip_seats, $standard_seats);
        $seats_sql = "INSERT INTO seats (event_id, seat_code, seat_type, is_booked) VALUES " . implode(', ', $all_seats);
        
        if ($conn->query($seats_sql)) {
            $success_message = "✅ Đã tạo " . count($all_seats) . " ghế cho sự kiện!";
        } else {
            $error_message = "❌ Lỗi: " . $conn->error;
        }
    } else {
        $error_message = "⚠️ Sự kiện này đã có ghế rồi!";
    }
}

// Lấy danh sách sự kiện
$events = $conn->query("SELECT id, title FROM events ORDER BY id");

// Lấy danh sách ghế theo sự kiện với thông tin người đặt
$event_filter = isset($_GET['event_id']) ? intval($_GET['event_id']) : 0;
if ($event_filter > 0) {
    $result = mysqli_query($conn, "SELECT s.*, e.title as event_title, 
                                          b.user_id, u.name as user_name, u.email as user_email,
                                          b.created_at as booking_date, b.status as booking_status
                                   FROM seats s 
                                   JOIN events e ON s.event_id = e.id 
                                   LEFT JOIN bookings b ON s.event_id = b.event_id AND FIND_IN_SET(s.seat_code, REPLACE(b.selected_seats, ',', ',')) > 0
                                   LEFT JOIN users u ON b.user_id = u.id
                                   WHERE s.event_id = $event_filter 
                                   ORDER BY s.seat_code ASC");
} else {
    $result = mysqli_query($conn, "SELECT s.*, e.title as event_title,
                                          b.user_id, u.name as user_name, u.email as user_email,
                                          b.created_at as booking_date, b.status as booking_status
                                   FROM seats s 
                                   JOIN events e ON s.event_id = e.id 
                                   LEFT JOIN bookings b ON s.event_id = b.event_id AND FIND_IN_SET(s.seat_code, REPLACE(b.selected_seats, ',', ',')) > 0
                                   LEFT JOIN users u ON b.user_id = u.id
                                   ORDER BY s.event_id, s.seat_code ASC");
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
    <title>Quản lý ghế - EventHub Admin</title>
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

        .form-row {
            display: flex;
            gap: 15px;
            align-items: end;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .form-group {
            flex: 1;
            min-width: 200px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #fff;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid rgba(255,255,255,0.1);
            border-radius: 15px;
            background: rgba(255,255,255,0.1);
            color: #fff !important;
            font-size: 16px;
            font-weight: 500;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
            -webkit-appearance: none;
            -moz-appearance: none;
            appearance: none;
            background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='white' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6,9 12,15 18,9'%3e%3c/polyline%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 15px center;
            background-size: 20px;
            padding-right: 45px;
        }

        .form-group select:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 20px rgba(255,107,107,0.3);
            background-color: rgba(255,255,255,0.15);
            color: #fff !important;
        }

        .form-group select option {
            background: #1a1d22;
            color: #fff !important;
            padding: 10px;
            font-weight: 500;
        }

        .form-group select option:hover {
            background: var(--gradient);
            color: #fff !important;
        }

        .btn {
            background: var(--gradient-accent);
            color: #fff;
            padding: 12px 25px;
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
            white-space: nowrap;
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

        .seats-table {
            width: 100%;
    border-collapse: collapse;
            background: rgba(255,255,255,0.05);
            border-radius: 20px;
            overflow: hidden;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.1);
        }

        .seats-table th {
            background: var(--gradient);
            color: #fff;
            padding: 15px;
            font-weight: 600;
            text-align: left;
        }

        .seats-table td {
            padding: 12px 15px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            color: #fff;
        }

        .seats-table tr:hover {
            background: rgba(255,255,255,0.05);
        }

        .seat-type-vip {
            color: #ff6b6b;
            font-weight: 600;
        }

        .seat-type-standard {
            color: #4fa3ff;
            font-weight: 600;
        }

.status-booked {
            color: var(--danger);
            font-weight: 600;
}

.status-available {
            color: var(--success);
            font-weight: 600;
        }

        .status-confirmed {
            color: var(--success);
            font-weight: 600;
        }

        .status-pending {
            color: var(--warning);
            font-weight: 600;
        }

        .message {
            background: rgba(0,255,102,0.1);
            color: var(--success);
            padding: 15px 20px;
            border-radius: 15px;
            margin-bottom: 25px;
            border: 1px solid rgba(0,255,102,0.3);
            font-weight: 600;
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

        .info-text {
            color: var(--muted);
            font-size: 0.85rem;
            margin-top: 10px;
            font-style: italic;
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
            
            .form-row {
                flex-direction: column;
                align-items: stretch;
            }
            
            .seats-table {
                font-size: 0.85rem;
            }
            
            .seats-table th,
            .seats-table td {
                padding: 8px 10px;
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
            <a href="../index.php">🌐 Trang chủ</a>
            <a href="logout.php">🚪 Đăng xuất</a>
        </div>
    </div>

    <div class="container">
        <div class="back-link">
            <a href="admin_dashboard.php">← Quay lại Dashboard</a>
        </div>
        
        <?php if (isset($success_message)): ?>
            <div class="message"><?= $success_message ?></div>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
            <div class="error-message"><?= $error_message ?></div>
        <?php endif; ?>
        
        <div class="section">
            <h2 class="section-title">🎭 Tạo ghế demo cho sự kiện</h2>
            
            <?php 
            $events->data_seek(0); // Reset pointer
            $events_count = $events->num_rows;
            ?>
            
            <?php if ($events_count == 0): ?>
                <div class="error-message">
                    <h3>⚠️ Chưa có sự kiện nào!</h3>
                    <p>Bạn cần tạo sự kiện trước khi có thể tạo ghế demo.</p>
                    <p><a href="../create_demo_events.php" class="btn btn-secondary" style="margin-top: 10px;">🎉 Tạo sự kiện demo</a></p>
                    <p><a href="manage_events.php" class="btn" style="margin-top: 10px;">📅 Quản lý sự kiện</a></p>
                </div>
            <?php else: ?>
                <form method="POST">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Chọn sự kiện</label>
                            <select name="event_id" required>
                                <option value="">Chọn sự kiện...</option>
                                <?php 
                                $events->data_seek(0); // Reset pointer
                                while ($event = $events->fetch_assoc()): 
                                ?>
                                    <option value="<?= $event['id'] ?>"><?= htmlspecialchars($event['title']) ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <button type="submit" name="create_demo_seats" class="btn">🎫 Tạo ghế demo</button>
                        </div>
                    </div>
                    <div class="info-text">
                        Tạo 84 ghế: 36 VIP (V1-V3) + 48 Standard (S4-S10)
                    </div>
                </form>
            <?php endif; ?>
        </div>
        
        <div class="section">
            <h2 class="section-title">🔍 Lọc và xem ghế</h2>
            
            <?php if ($events_count == 0): ?>
                <div class="error-message">
                    <p>Không có sự kiện nào để lọc. Hãy tạo sự kiện trước.</p>
                </div>
            <?php else: ?>
                <form method="GET">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Lọc theo sự kiện</label>
                            <select name="event_id">
                                <option value="0">Tất cả sự kiện</option>
                                <?php 
                                $events->data_seek(0); // Reset pointer
                                while ($event = $events->fetch_assoc()): 
                                ?>
                                    <option value="<?= $event['id'] ?>" <?= ($event_filter == $event['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($event['title']) ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <button type="submit" class="btn btn-secondary">🔍 Lọc</button>
                        </div>
                    </div>
                </form>
            <?php endif; ?>
        </div>
        
        <div class="section">
            <h2 class="section-title">💺 Danh sách ghế</h2>
            <table class="seats-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Sự kiện</th>
                        <th>Mã ghế</th>
                        <th>Loại</th>
                        <th>Trạng thái</th>
                        <th>Người đặt</th>
                        <th>Ngày đặt</th>
                        <th>Hành động</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = mysqli_fetch_assoc($result)): ?>
                    <tr>
                        <td><?= $row['id'] ?></td>
                        <td><?= htmlspecialchars($row['event_title']) ?></td>
                        <td><strong><?= htmlspecialchars($row['seat_code']) ?></strong></td>
                        <td class="<?= $row['seat_type'] == 'VIP' ? 'seat-type-vip' : 'seat-type-standard' ?>">
                            <?= $row['seat_type'] ?>
                        </td>
                        <td class="<?= $row['is_booked'] ? 'status-booked' : 'status-available' ?>">
                            <?= $row['is_booked'] ? 'Đã đặt' : 'Còn trống' ?>
                        </td>
                        <td>
                            <?php if ($row['is_booked'] && $row['user_name']): ?>
                                <div style="font-size: 0.85rem;">
                                    <div style="font-weight: 600; color: #fff;"><?= htmlspecialchars(auto_fix_encoding($row['user_name'])) ?></div>
                                    <div style="color: var(--muted);"><?= htmlspecialchars($row['user_email']) ?></div>
                                    <div style="color: var(--muted); font-size: 0.75rem;">
                                        Status: <span class="status-<?= $row['booking_status'] ?>"><?= ucfirst($row['booking_status']) ?></span>
                                    </div>
                                </div>
                            <?php else: ?>
                                <span style="color: var(--muted);">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($row['is_booked'] && $row['booking_date']): ?>
                                <small style="color: var(--muted);">
                                    <?= date('d/m/Y H:i', strtotime($row['booking_date'])) ?>
                                </small>
                            <?php else: ?>
                                <span style="color: var(--muted);">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php 
                            $can_delete = false;
                            $delete_reason = '';
                            
                            if (!$row['is_booked']) {
                                $delete_reason = 'Ghế chưa được đặt';
                            } elseif ($row['booking_status'] === 'confirmed') {
                                $delete_reason = 'Đã xác nhận';
                            } else {
                                $can_delete = true;
                            }
                            ?>
                            
                            <?php if ($can_delete): ?>
                                <a href="delete_seat.php?id=<?= $row['id'] ?>" 
                                   onclick="return confirm('Bạn có chắc muốn hủy đặt chỗ ghế <?= htmlspecialchars($row['seat_code']) ?>?\n\nĐiều này sẽ:\n- Hủy đặt chỗ ghế này\n- Cập nhật đơn đặt vé\n- Ghế sẽ trở về trạng thái trống')" 
                                   class="btn-danger" 
                                   style="padding: 5px 10px; font-size: 0.8rem;">🗑️ Hủy đặt</a>
                            <?php else: ?>
                                <span style="color: var(--muted); font-size: 0.8rem; padding: 5px 10px; background: rgba(255,255,255,0.1); border-radius: 5px;">
                                    <?= $delete_reason === 'Ghế chưa được đặt' ? '🚫 Không thể xóa' : '🔒 Đã xác nhận' ?>
                                </span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
