<?php
session_start();
include 'config/config.php';
mysqli_set_charset($conn, "utf8mb4");

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$booking_id = (int)($_POST['booking_id'] ?? 0);

if ($booking_id > 0) {
    // Lấy dữ liệu đơn đặt vé để biết ghế nào
    $q = $conn->query("SELECT b.*, e.event_date 
                       FROM bookings b 
                       JOIN events e ON b.event_id = e.id 
                       WHERE b.id=$booking_id AND b.user_id=$user_id");
    
    if ($q && $q->num_rows > 0) {
        $booking = $q->fetch_assoc();
        
        if (strtotime($booking['event_date']) > time()) {

            // Cập nhật trạng thái đơn
            $conn->query("UPDATE bookings SET status='cancelled', updated_at=NOW() WHERE id=$booking_id");

            // Nếu có cột selected_seats → trả lại ghế
            if (!empty($booking['selected_seats'])) {
                $seat_codes = explode(',', $booking['selected_seats']);
                $event_id = (int)$booking['event_id'];

                foreach ($seat_codes as $code) {
                    $code = trim($code);
                    if ($code !== '') {
                        $conn->query("UPDATE seats 
                                      SET is_booked=0 
                                      WHERE event_id=$event_id AND seat_code='$code'");
                    }
                }
            }

            $_SESSION['flash_message'] = 'Huỷ vé thành công. Ghế đã được mở lại.';
        } else {
            $_SESSION['flash_message'] = 'Không thể huỷ vé sau khi sự kiện đã diễn ra.';
        }

    } else {
        $_SESSION['flash_message'] = 'Không tìm thấy vé hợp lệ.';
    }
} else {
    $_SESSION['flash_message'] = 'Không tìm thấy vé cần huỷ.';
}

header('Location: mybookings.php');
exit;
?>
