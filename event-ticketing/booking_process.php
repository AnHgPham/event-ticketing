<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
include 'config/config.php';
mysqli_set_charset($conn, "utf8mb4");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $event_id = $_POST['event_id'] ?? null;
    $selected_seats = $_POST['selected_seats'] ?? '';
    $user_id = $_SESSION['user_id'] ?? null;

    if (!$user_id) {
        die("<p style='color:red;'>⚠️ Bạn cần đăng nhập để đặt vé.</p>");
    }

    if (!$event_id || empty($selected_seats)) {
        die("<p style='color:red;'>⚠️ Thiếu dữ liệu: vui lòng chọn ít nhất 1 ghế.</p>");
    }

    // Danh sách ghế
    $seats = array_filter(array_map('trim', explode(',', $selected_seats)));
    $seat_count = count($seats);

    if ($seat_count == 0) {
        die("<p style='color:red;'>⚠️ Bạn chưa chọn ghế nào!</p>");
    }

    // --- Lấy thông tin loại vé và giá ---
    $ticket_map = [];
    $res = $conn->query("SELECT type_name, id, price FROM ticket_types WHERE event_id=$event_id");
    while ($r = $res->fetch_assoc()) {
        $ticket_map[$r['type_name']] = [
            'id' => $r['id'],
            'price' => $r['price']
        ];
    }

    if (empty($ticket_map)) {
        die("<p style='color:red;'>⚠️ Sự kiện này chưa có loại vé nào được cấu hình.</p>");
    }

    // --- Phân loại ghế VIP / Standard ---
    $vipSeats = [];
    $standardSeats = [];

    foreach ($seats as $code) {
        $seat = $conn->query("SELECT seat_type FROM seats WHERE event_id=$event_id AND seat_code='" . mysqli_real_escape_string($conn, $code) . "'")->fetch_assoc();
        if ($seat) {
            if ($seat['seat_type'] === 'VIP') $vipSeats[] = $code;
            else $standardSeats[] = $code;
        }
    }

    if (empty($vipSeats) && empty($standardSeats)) {
        die("<p style='color:red;'>⚠️ Không xác định được loại ghế hợp lệ.</p>");
    }

    // --- Tính tiền ---
    $total_price = 0;
    $summary = [];

    if (!empty($vipSeats) && isset($ticket_map['VIP'])) {
        $vip_total = count($vipSeats) * $ticket_map['VIP']['price'];
        $total_price += $vip_total;
        $summary[] = count($vipSeats) . " vé VIP (" . number_format($ticket_map['VIP']['price'], 0, ',', '.') . "₫)";
    }

    if (!empty($standardSeats) && isset($ticket_map['Standard'])) {
        $std_total = count($standardSeats) * $ticket_map['Standard']['price'];
        $total_price += $std_total;
        $summary[] = count($standardSeats) . " vé Standard (" . number_format($ticket_map['Standard']['price'], 0, ',', '.') . "₫)";
    }

    // --- Ghi dữ liệu vào bảng bookings ---
    $allSeats = implode(',', $seats);
    $summary_text = implode(' + ', $summary);

    $sql = "INSERT INTO bookings (user_id, event_id, quantity, total_price, selected_seats, status, created_at)
            VALUES ($user_id, $event_id, $seat_count, $total_price, '" . mysqli_real_escape_string($conn, $allSeats) . "', 'pending', NOW())";
    if (!$conn->query($sql)) {
        die("<p style='color:red;'>❌ Lỗi ghi đặt vé: " . $conn->error . "</p>");
    }

    $booking_id = $conn->insert_id;

    // --- Cập nhật ghế là đã đặt ---
    foreach ($seats as $code) {
        $code = mysqli_real_escape_string($conn, $code);
        $conn->query("UPDATE seats SET is_booked=1 WHERE event_id=$event_id AND seat_code='$code'");
    }

    // --- Lấy thông tin sự kiện để gửi email ---
    $event_info = $conn->query("SELECT title, location, event_date FROM events WHERE id=$event_id")->fetch_assoc();
    
    // --- Lấy thông tin người dùng ---
    $user_info = $conn->query("SELECT name, email FROM users WHERE id=$user_id")->fetch_assoc();
    
    // --- Gửi email xác nhận đặt vé ---
    if ($user_info && $user_info['email'] && $event_info) {
        require_once 'send_email.php';
        
        $event_details = [
            'name' => $event_info['title'],
            'location' => $event_info['location'],
            'date' => date('d/m/Y H:i', strtotime($event_info['event_date'])),
            'seats' => $allSeats,
            'quantity' => $seat_count,
            'total_price' => number_format($total_price, 0, ',', '.') . ' ₫'
        ];
        
        $email_sent = send_email($user_info['email'], $user_info['name'], $event_details, $booking_id);
        
        if ($email_sent) {
            $email_status = "<p style='color:#00e676;text-align:center;'>📧 Email xác nhận đã được gửi đến: " . htmlspecialchars($user_info['email']) . "</p>";
        } else {
            $email_status = "<p style='color:#ff9800;text-align:center;'>⚠️ Không thể gửi email xác nhận. Vui lòng kiểm tra email của bạn.</p>";
        }
    } else {
        $email_status = "";
    }

    // --- Giao diện thông báo ---
    echo "<div style='max-width:600px;margin:60px auto;background:#0f0f10;padding:24px;border-radius:12px;
                color:#fff;box-shadow:0 0 18px rgba(0,0,0,.5);font-family:Inter,Arial,sans-serif;'>
            <h2 style='color:#00e676;text-align:center;'>🎟️ Đặt vé thành công!</h2>
            <p><b>Sự kiện ID:</b> $event_id</p>
            <p><b>Ghế đã chọn:</b> " . htmlspecialchars($allSeats) . "</p>
            <p><b>Chi tiết:</b> $summary_text</p>
            <p><b>Tổng tiền:</b> " . number_format($total_price, 0, ',', '.') . " ₫</p>
            $email_status
            <hr style='border-color:rgba(255,255,255,.1)'>
            <p style='text-align:center;'>
                <a href='index.php' style='background:#0b6b5b;padding:10px 18px;border-radius:8px;
                    color:#fff;text-decoration:none;font-weight:600;margin-right:10px;'>⬅️ Trang chủ</a>
                <a href='mybookings.php' style='background:#ff6b6b;padding:10px 18px;border-radius:8px;
                    color:#fff;text-decoration:none;font-weight:600;'>🧾 Vé của tôi</a>
                <a href='payment.php?booking_id=$booking_id' 
                   style='padding:10px 20px;background:#0077ff;color:#fff;text-decoration:none;
                   border-radius:8px;font-weight:600;'>💳 Thanh toán ngay</a>
            </p>
          </div>";
} else {
    echo "<p>Trang này chỉ xử lý khi gửi form POST!</p>";
}
?>
