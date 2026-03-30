<?php
include 'config/config.php';

$event_id = isset($_GET['event_id']) ? intval($_GET['event_id']) : 0;
if ($event_id <= 0) {
    echo json_encode([]);
    exit;
}

// Lấy danh sách ghế đã đặt
$sql = "SELECT seat_code FROM seats WHERE event_id = $event_id AND is_booked = 1";
$result = $conn->query($sql);

$booked = [];
while ($row = $result->fetch_assoc()) {
    $booked[] = $row['seat_code'];
}

header('Content-Type: application/json');
echo json_encode($booked);
?>
