<?php
/**
 * Trang thanh toán đơn đặt vé:
 * - Yêu cầu đăng nhập và truyền booking_id
 * - Hiển thị chi tiết đơn và trạng thái
 * - Giả lập xác nhận thanh toán (chọn phương thức, bấm xác nhận)
 * - Cập nhật bookings.status = 'confirmed' khi thành công
 */
session_start();
include 'config/config.php';

if (!isset($_SESSION['user_id'])) {
    $_SESSION['flash_message'] = 'Vui lòng đăng nhập để tiếp tục thanh toán.';
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$booking_id = isset($_GET['booking_id']) ? intval($_GET['booking_id']) : 0;
if ($booking_id <= 0) {
    die('Thiếu mã đặt vé hợp lệ.');
}

// Lấy đơn đặt vé & kiểm tra quyền sở hữu
$sql = "
    SELECT b.*, e.title AS event_title, t.type_name, t.price
    FROM bookings b
    LEFT JOIN events e ON b.event_id = e.id
    LEFT JOIN ticket_types t ON b.ticket_type_id = t.id
    WHERE b.id = $booking_id
    LIMIT 1
";
$res = mysqli_query($conn, $sql);
if (!$res || mysqli_num_rows($res) === 0) {
    die('Không tìm thấy đơn đặt vé.');
}
$booking = mysqli_fetch_assoc($res);

// kiểm tra user sở hữu booking (nếu cần)
if ((int)$booking['user_id'] !== (int)$user_id) {
    die('Bạn không có quyền truy cập đơn đặt vé này.');
}

$show_success = false;
$method = '';
$error_msg = '';

// Nếu user submit form (bấm Xác nhận thanh toán)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // lấy phương thức (không quan trọng, vì giả lập thành công với mọi phương thức)
    $method = $_POST['method'] ?? '';

    // Cập nhật trạng thái booking sang confirmed
    $update_sql = "UPDATE bookings SET status='confirmed', updated_at=NOW() WHERE id = " . intval($booking_id);
    if (mysqli_query($conn, $update_sql)) {
        $show_success = true;
        // cập nhật biến booking để hiển thị thông tin mới
        $booking['status'] = 'confirmed';
    } else {
        $error_msg = "Lỗi khi cập nhật đơn: " . mysqli_error($conn);
    }
}

?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>Thanh toán vé - <?= htmlspecialchars($booking['event_title']) ?></title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">
<style>
body{margin:0;background:#0f0f10;color:#fff;font-family:Inter,system-ui,Arial}
.wrap{max-width:720px;margin:60px auto;padding:20px}
.card{background:#151618;padding:28px;border-radius:12px;box-shadow:0 10px 30px rgba(0,0,0,.5)}
h1{color:#8ef9a3;margin:0 0 12px}
.details{color:#cfd6dc;line-height:1.8}
label{display:block;margin-top:12px;color:#cfd6dc}
select,button{width:100%;padding:12px;border-radius:8px;border:none;background:#1f2226;color:#fff;margin-top:8px}
button.primary{background:#0b6b5b;font-weight:700}
.success-banner{background:#083725;color:#bff3d1;padding:12px;border-radius:8px;margin-bottom:14px}
.btns{display:flex;gap:12px;margin-top:18px}
.btns a{display:inline-block;padding:10px 14px;border-radius:8px;text-decoration:none;color:#fff}
.btn-home{background:#0b6b5b}
.btn-my{background:#ff6b6b}
.error{background:#3b1010;color:#ffb3b3;padding:10px;border-radius:8px;margin-bottom:12px}
.small{font-size:13px;color:#9aa3ad;margin-top:6px}
</style>
</head>
<body>
<div class="wrap">
  <div class="card">
    <?php if ($show_success): ?>
        <div class="success-banner">
            <strong>✅ Thanh toán thành công!</strong>
            <div class="small">Phương thức: <?= htmlspecialchars($method ?: 'Không xác định') ?></div>
        </div>

        <h1>🎉 Thanh toán hoàn tất</h1>
        <div class="details">
            <div><strong>Sự kiện:</strong> <?= htmlspecialchars($booking['event_title']) ?></div>
            <div><strong>Loại vé:</strong> <?= htmlspecialchars($booking['type_name']) ?></div>
            <div><strong>Số lượng:</strong> <?= (int)$booking['quantity'] ?> vé</div>
            <div><strong>Tổng tiền:</strong> <?= number_format($booking['total_price'],0,',','.') ?> ₫</div>
            <div class="small">Mã đơn: #<?= intval($booking['id']) ?> — Ngày: <?= date('d/m/Y H:i', strtotime($booking['created_at'])) ?></div>
        </div>

        <div class="btns">
            <a class="btn-home" href="index.php">🏠 Trang chủ</a>
            <a class="btn-my" href="mybookings.php">📘 Vé của tôi</a>
        </div>

    <?php else: ?>

        <h1>💳 Thanh toán cho đơn #<?= intval($booking['id']) ?></h1>

        <?php if ($error_msg): ?>
            <div class="error"><?= htmlspecialchars($error_msg) ?></div>
        <?php endif; ?>

        <div class="details">
            <div><strong>Sự kiện:</strong> <?= htmlspecialchars($booking['event_title']) ?></div>
            <div><strong>Loại vé:</strong> <?= htmlspecialchars($booking['type_name']) ?></div>
            <div><strong>Số lượng:</strong> <?= (int)$booking['quantity'] ?> vé</div>
            <div><strong>Tổng tiền:</strong> <?= number_format($booking['total_price'],0,',','.') ?> ₫</div>
            <div class="small">Trạng thái hiện tại: <?= htmlspecialchars($booking['status']) ?></div>
        </div>

        <form method="post" style="margin-top:16px">
            <label>Chọn phương thức thanh toán (giả lập)</label>
            <select name="method" required>
                <option value="">-- Chọn phương thức --</option>
                <option value="momo">💜 Momo</option>
                <option value="vnpay">💙 VNPay</option>
                <option value="zalo">💚 ZaloPay</option>
                <option value="cash">💵 Tiền mặt</option>
            </select>

            <button type="submit" class="primary">Xác nhận thanh toán</button>
        </form>

        <div class="small">Lưu ý: Đây là chức năng giả lập. Chọn bất kỳ phương thức nào và xác nhận sẽ đánh dấu đơn là <strong>Đã xác nhận</strong>.</div>

    <?php endif; ?>
  </div>
</div>
</body>
</html>
<?php mysqli_close($conn); ?>
