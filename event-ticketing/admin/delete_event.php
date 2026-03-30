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

// Kiểm tra xem sự kiện có tồn tại không
$event_check = $conn->query("SELECT id, title FROM events WHERE id = $event_id")->fetch_assoc();

if (!$event_check) {
    $_SESSION['error_message'] = 'Không tìm thấy sự kiện!';
    header("Location: manage_events.php");
    exit;
}

// Kiểm tra xem sự kiện có booking không
$booking_check = $conn->query("SELECT COUNT(*) as count FROM bookings WHERE event_id = $event_id")->fetch_assoc();

if ($booking_check['count'] > 0) {
    $_SESSION['error_message'] = 'Không thể xóa sự kiện đã có đặt vé! Có ' . $booking_check['count'] . ' đơn đặt vé.';
    header("Location: manage_events.php");
    exit;
}

// Bắt đầu transaction để đảm bảo tính toàn vẹn dữ liệu
$conn->autocommit(false);

try {
    // Xóa ghế liên quan
    $conn->query("DELETE FROM seats WHERE event_id = $event_id");
    
    // Xóa loại vé liên quan
    $conn->query("DELETE FROM ticket_types WHERE event_id = $event_id");
    
    // Xóa sự kiện
    $delete_result = $conn->query("DELETE FROM events WHERE id = $event_id");
    
    if ($delete_result) {
        // Commit transaction
        $conn->commit();
        $_SESSION['success_message'] = 'Đã xóa sự kiện "' . htmlspecialchars($event_check['title']) . '" thành công!';
    } else {
        throw new Exception('Lỗi khi xóa sự kiện: ' . $conn->error);
    }
    
} catch (Exception $e) {
    // Rollback transaction nếu có lỗi
    $conn->rollback();
    $_SESSION['error_message'] = $e->getMessage();
}

// Khôi phục autocommit
$conn->autocommit(true);

// Redirect về trang quản lý sự kiện
header("Location: manage_events.php");
exit;
?>
