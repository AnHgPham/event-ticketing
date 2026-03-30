<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit;
}

include '../config/config.php';
mysqli_set_charset($conn, "utf8mb4");

$seat_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($seat_id <= 0) {
    $_SESSION['error_message'] = 'ID ghế không hợp lệ!';
    header("Location: manage_seats.php");
    exit;
}

// Lấy thông tin ghế
$seat_info = $conn->query("SELECT s.*, e.title as event_title FROM seats s 
                          JOIN events e ON s.event_id = e.id 
                          WHERE s.id = $seat_id")->fetch_assoc();

if (!$seat_info) {
    $_SESSION['error_message'] = 'Không tìm thấy ghế!';
    header("Location: manage_seats.php");
    exit;
}

// Kiểm tra trạng thái ghế
if (!$seat_info['is_booked']) {
    $_SESSION['error_message'] = 'Không thể xóa ghế chưa được đặt! Ghế này vẫn còn trống.';
    header("Location: manage_seats.php");
    exit;
}

// Lấy thông tin booking liên quan
$booking_info = $conn->query("SELECT b.*, u.name as user_name, u.email as user_email 
                             FROM bookings b 
                             JOIN users u ON b.user_id = u.id 
                             WHERE b.event_id = {$seat_info['event_id']} 
                             AND FIND_IN_SET('{$seat_info['seat_code']}', REPLACE(b.selected_seats, ',', ',')) > 0
                             LIMIT 1")->fetch_assoc();

if (!$booking_info) {
    $_SESSION['error_message'] = 'Không tìm thấy thông tin đặt chỗ!';
    header("Location: manage_seats.php");
    exit;
}

// Kiểm tra trạng thái booking
if ($booking_info['status'] === 'confirmed') {
    $_SESSION['error_message'] = 'Không thể xóa ghế đã được xác nhận! Đơn đặt vé #' . $booking_info['id'] . ' đã được confirm.';
    header("Location: manage_seats.php");
    exit;
}

// Bắt đầu transaction
$conn->autocommit(false);

try {
    // Xóa ghế khỏi danh sách selected_seats trong booking
    $current_seats = explode(',', $booking_info['selected_seats']);
    $updated_seats = array_filter($current_seats, function($seat) use ($seat_info) {
        return trim($seat) !== $seat_info['seat_code'];
    });
    
    $new_seats = implode(',', $updated_seats);
    $new_quantity = count($updated_seats);
    
    // Tính lại tổng tiền
    $ticket_map = [];
    $res = $conn->query("SELECT type_name, price FROM ticket_types WHERE event_id = {$seat_info['event_id']}");
    while ($r = $res->fetch_assoc()) {
        $ticket_map[$r['type_name']] = $r['price'];
    }
    
    $new_total_price = 0;
    foreach ($updated_seats as $seat_code) {
        $seat_type = $conn->query("SELECT seat_type FROM seats WHERE event_id = {$seat_info['event_id']} AND seat_code = '" . mysqli_real_escape_string($conn, trim($seat_code)) . "'")->fetch_assoc();
        if ($seat_type && isset($ticket_map[$seat_type['seat_type']])) {
            $new_total_price += $ticket_map[$seat_type['seat_type']];
        }
    }
    
    // Cập nhật booking
    $update_booking = $conn->query("UPDATE bookings SET 
                                   selected_seats = '" . mysqli_real_escape_string($conn, $new_seats) . "',
                                   quantity = $new_quantity,
                                   total_price = $new_total_price
                                   WHERE id = {$booking_info['id']}");
    
    if (!$update_booking) {
        throw new Exception('Lỗi cập nhật booking: ' . $conn->error);
    }
    
    // Đánh dấu ghế là chưa đặt
    $update_seat = $conn->query("UPDATE seats SET is_booked = 0 WHERE id = $seat_id");
    
    if (!$update_seat) {
        throw new Exception('Lỗi cập nhật ghế: ' . $conn->error);
    }
    
    // Nếu không còn ghế nào trong booking, xóa booking
    if ($new_quantity == 0) {
        $delete_booking = $conn->query("DELETE FROM bookings WHERE id = {$booking_info['id']}");
        if (!$delete_booking) {
            throw new Exception('Lỗi xóa booking: ' . $conn->error);
        }
        $message = "Đã hủy đặt chỗ ghế {$seat_info['seat_code']} và xóa đơn đặt vé #{$booking_info['id']} của {$booking_info['user_name']}.";
    } else {
        $message = "Đã hủy đặt chỗ ghế {$seat_info['seat_code']} từ đơn đặt vé #{$booking_info['id']} của {$booking_info['user_name']}. Còn lại {$new_quantity} ghế.";
    }
    
    // Commit transaction
    $conn->commit();
    $_SESSION['success_message'] = $message;
    
} catch (Exception $e) {
    // Rollback transaction
    $conn->rollback();
    $_SESSION['error_message'] = $e->getMessage();
}

// Khôi phục autocommit
$conn->autocommit(true);

// Redirect về trang quản lý ghế
header("Location: manage_seats.php");
exit;
?>
