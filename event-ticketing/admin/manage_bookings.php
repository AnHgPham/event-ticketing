<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit;
}
include '../config/config.php';
mysqli_set_charset($conn, "utf8mb4");

// Xử lý cập nhật trạng thái booking
if ($_POST && isset($_POST['update_status'])) {
    $booking_id = intval($_POST['booking_id']);
    $new_status = mysqli_real_escape_string($conn, $_POST['status']);
    
    $sql = "UPDATE bookings SET status = '$new_status', updated_at = NOW() WHERE id = $booking_id";
    if ($conn->query($sql)) {
        $success_message = "✅ Đã cập nhật trạng thái booking thành công!";
    } else {
        $error_message = "❌ Lỗi: " . $conn->error;
    }
}

// Lấy danh sách bookings với thông tin user và event
$bookings_query = "SELECT b.*, u.name as user_name, u.email as user_email, u.phone as user_phone, 
                          e.title as event_title, e.event_date, e.location
                   FROM bookings b 
                   JOIN users u ON b.user_id = u.id 
                   JOIN events e ON b.event_id = e.id 
                   ORDER BY b.created_at DESC";
$bookings_result = $conn->query($bookings_query);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý đặt vé - EventHub Admin</title>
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
            max-width: 1400px;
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

        .bookings-table {
            width: 100%;
            border-collapse: collapse;
            background: rgba(255,255,255,0.05);
            border-radius: 20px;
            overflow: hidden;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.1);
        }

        .bookings-table th {
            background: var(--gradient);
            color: #fff;
            padding: 15px;
            font-weight: 600;
            text-align: left;
        }

        .bookings-table td {
            padding: 12px 15px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            color: #fff;
        }

        .bookings-table tr:hover {
            background: rgba(255,255,255,0.05);
        }

        .status-pending {
            color: var(--warning);
            font-weight: 600;
        }

        .status-confirmed {
            color: var(--success);
            font-weight: 600;
        }

        .status-cancelled {
            color: var(--danger);
            font-weight: 600;
        }

        .user-info {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }

        .user-name {
            font-weight: 600;
            color: #fff;
        }

        .user-contact {
            font-size: 0.85rem;
            color: var(--muted);
        }

        .seats-info {
            font-family: monospace;
            background: rgba(255,255,255,0.1);
            padding: 4px 8px;
            border-radius: 8px;
            font-size: 0.85rem;
        }

        .price-info {
            font-weight: 600;
            color: var(--success);
        }

        .status-form {
            display: flex;
            gap: 8px;
            align-items: center;
        }

        .status-select {
            padding: 6px 10px;
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 8px;
            background: rgba(255,255,255,0.1);
            color: #fff !important;
            font-size: 0.85rem;
            font-weight: 500;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
            -webkit-appearance: none;
            -moz-appearance: none;
            appearance: none;
            background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='white' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6,9 12,15 18,9'%3e%3c/polyline%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 8px center;
            background-size: 16px;
            padding-right: 30px;
        }

        .status-select:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 15px rgba(255,107,107,0.3);
            background-color: rgba(255,255,255,0.15);
            color: #fff !important;
        }

        .status-select option {
            background: #1a1d22;
            color: #fff !important;
            padding: 8px;
            font-weight: 500;
        }

        .status-select option:hover {
            background: var(--gradient);
            color: #fff !important;
        }

        .status-select option:checked {
            background: var(--gradient);
            color: #fff !important;
        }

        .btn {
            background: var(--gradient-accent);
            color: #fff;
            padding: 6px 12px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            font-size: 0.85rem;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
            box-shadow: 0 4px 15px rgba(255,107,107,0.2);
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(255,107,107,0.4);
            background: linear-gradient(135deg, #ff8e53 0%, #ff6b6b 100%);
        }

        .btn:active {
            transform: translateY(0);
        }

        .btn-secondary {
            background: var(--gradient);
            box-shadow: 0 4px 15px rgba(102,126,234,0.3);
        }

        .btn-secondary:hover {
            box-shadow: 0 8px 25px rgba(102,126,234,0.4);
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

        .stats-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: rgba(255,255,255,0.05);
            padding: 20px;
            border-radius: 15px;
            text-align: center;
            border: 1px solid rgba(255,255,255,0.1);
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: var(--accent);
            margin-bottom: 5px;
        }

        .stat-label {
            color: var(--muted);
            font-size: 0.9rem;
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
            
            .bookings-table {
                font-size: 0.8rem;
            }
            
            .bookings-table th,
            .bookings-table td {
                padding: 8px 6px;
            }
            
            .status-form {
                flex-direction: column;
                gap: 5px;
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
            <a href="admin_dashboard.php">← Quay lại Dashboard</a>
        </div>
        
        <?php if (isset($success_message)): ?>
            <div class="message"><?= $success_message ?></div>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
            <div class="error-message"><?= $error_message ?></div>
        <?php endif; ?>
        
        <div class="section">
            <h2 class="section-title">📊 Thống kê đặt vé</h2>
            <?php
            // Thống kê
            $total_bookings = $conn->query("SELECT COUNT(*) as count FROM bookings")->fetch_assoc()['count'];
            $pending_bookings = $conn->query("SELECT COUNT(*) as count FROM bookings WHERE status = 'pending'")->fetch_assoc()['count'];
            $confirmed_bookings = $conn->query("SELECT COUNT(*) as count FROM bookings WHERE status = 'confirmed'")->fetch_assoc()['count'];
            $total_revenue = $conn->query("SELECT SUM(total_price) as total FROM bookings WHERE status = 'confirmed'")->fetch_assoc()['total'] ?? 0;
            ?>
            <div class="stats-row">
                <div class="stat-card">
                    <div class="stat-number"><?= $total_bookings ?></div>
                    <div class="stat-label">Tổng đặt vé</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?= $pending_bookings ?></div>
                    <div class="stat-label">Chờ xác nhận</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?= $confirmed_bookings ?></div>
                    <div class="stat-label">Đã xác nhận</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?= number_format($total_revenue, 0, ',', '.') ?>₫</div>
                    <div class="stat-label">Doanh thu</div>
                </div>
            </div>
        </div>
        
        <div class="section">
            <h2 class="section-title">🎫 Danh sách đặt vé</h2>
            <table class="bookings-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Khách hàng</th>
                        <th>Sự kiện</th>
                        <th>Ghế đã đặt</th>
                        <th>Số lượng</th>
                        <th>Tổng tiền</th>
                        <th>Trạng thái</th>
                        <th>Ngày đặt</th>
                        <th>Hành động</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($booking = $bookings_result->fetch_assoc()): ?>
                    <tr>
                        <td><strong>#<?= $booking['id'] ?></strong></td>
                        <td>
                            <div class="user-info">
                                <div class="user-name"><?= htmlspecialchars($booking['user_name']) ?></div>
                                <div class="user-contact">📧 <?= htmlspecialchars($booking['user_email']) ?></div>
                                <div class="user-contact">📞 <?= htmlspecialchars($booking['user_phone']) ?></div>
                            </div>
                        </td>
                        <td>
                            <div>
                                <strong><?= htmlspecialchars($booking['event_title']) ?></strong><br>
                                <small style="color: var(--muted);">
                                    📅 <?= date('d/m/Y H:i', strtotime($booking['event_date'])) ?><br>
                                    📍 <?= htmlspecialchars($booking['location']) ?>
                                </small>
                            </div>
                        </td>
                        <td>
                            <div class="seats-info"><?= htmlspecialchars($booking['selected_seats']) ?></div>
                        </td>
                        <td><strong><?= $booking['quantity'] ?></strong></td>
                        <td class="price-info"><?= number_format($booking['total_price'], 0, ',', '.') ?>₫</td>
                        <td>
                            <span class="status-<?= $booking['status'] ?>">
                                <?= ucfirst($booking['status']) ?>
                            </span>
                        </td>
                        <td>
                            <small style="color: var(--muted);">
                                <?= date('d/m/Y H:i', strtotime($booking['created_at'])) ?>
                            </small>
                        </td>
                        <td>
                            <form method="POST" class="status-form">
                                <input type="hidden" name="booking_id" value="<?= $booking['id'] ?>">
                                <select name="status" class="status-select">
                                    <option value="pending" <?= $booking['status'] == 'pending' ? 'selected' : '' ?>>Chờ xác nhận</option>
                                    <option value="confirmed" <?= $booking['status'] == 'confirmed' ? 'selected' : '' ?>>Đã xác nhận</option>
                                    <option value="cancelled" <?= $booking['status'] == 'cancelled' ? 'selected' : '' ?>>Đã hủy</option>
                                </select>
                                <button type="submit" name="update_status" class="btn btn-secondary">Cập nhật</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
