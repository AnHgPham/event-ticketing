<?php
// Script tạo ghế demo - Chạy một lần duy nhất
session_start();
include 'config/config.php';
mysqli_set_charset($conn, "utf8mb4");

echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>Tạo ghế demo</title></head><body>";
echo "<h1>🎭 Tạo ghế demo cho tất cả sự kiện</h1>";

// Lấy danh sách tất cả sự kiện
$events = $conn->query("SELECT id, title FROM events ORDER BY id");
$total_events = 0;
$total_seats_created = 0;

while ($event = $events->fetch_assoc()) {
    $event_id = $event['id'];
    $event_title = $event['title'];
    
    echo "<h3>📅 Sự kiện: " . htmlspecialchars($event_title) . " (ID: $event_id)</h3>";
    
    // Kiểm tra xem sự kiện đã có ghế chưa
    $existing_seats = $conn->query("SELECT COUNT(*) as count FROM seats WHERE event_id = $event_id")->fetch_assoc();
    
    if ($existing_seats['count'] > 0) {
        echo "<p>✅ Đã có {$existing_seats['count']} ghế</p>";
        continue;
    }
    
    // Tạo ghế VIP (hàng đầu)
    $vip_seats = [];
    for ($row = 1; $row <= 3; $row++) {
        for ($col = 1; $col <= 12; $col++) {
            $seat_code = "V" . $row . sprintf("%02d", $col);
            $vip_seats[] = "('$event_id', '$seat_code', 'VIP', 0)";
        }
    }
    
    // Tạo ghế Standard (các hàng sau)
    $standard_seats = [];
    for ($row = 4; $row <= 10; $row++) {
        for ($col = 1; $col <= 12; $col++) {
            $seat_code = "S" . $row . sprintf("%02d", $col);
            $standard_seats[] = "('$event_id', '$seat_code', 'Standard', 0)";
        }
    }
    
    // Ghép tất cả ghế
    $all_seats = array_merge($vip_seats, $standard_seats);
    $seats_sql = "INSERT INTO seats (event_id, seat_code, seat_type, is_booked) VALUES " . implode(', ', $all_seats);
    
    if ($conn->query($seats_sql)) {
        $seats_created = count($all_seats);
        echo "<p>✅ Đã tạo $seats_created ghế:</p>";
        echo "<ul>";
        echo "<li>VIP: " . count($vip_seats) . " ghế (V1-V3)</li>";
        echo "<li>Standard: " . count($standard_seats) . " ghế (S4-S10)</li>";
        echo "</ul>";
        $total_seats_created += $seats_created;
    } else {
        echo "<p>❌ Lỗi tạo ghế: " . $conn->error . "</p>";
    }
    
    $total_events++;
    echo "<hr>";
}

// Tạo ticket types nếu chưa có
echo "<h3>🎫 Tạo loại vé mặc định:</h3>";
$ticket_types_sql = "INSERT IGNORE INTO ticket_types (event_id, type_name, price) 
                    SELECT id, 'VIP', 500000 FROM events 
                    UNION ALL 
                    SELECT id, 'Standard', 300000 FROM events";
                    
if ($conn->query($ticket_types_sql)) {
    echo "<p>✅ Đã tạo loại vé mặc định (VIP: 500,000₫, Standard: 300,000₫)</p>";
} else {
    echo "<p>❌ Lỗi tạo loại vé: " . $conn->error . "</p>";
}

echo "<h2>📊 Tổng kết:</h2>";
echo "<p>✅ Đã xử lý $total_events sự kiện</p>";
echo "<p>✅ Đã tạo $total_seats_created ghế</p>";

echo "<p><a href='index.php'>🏠 Về trang chủ</a> | <a href='admin/admin_dashboard.php'>⚙️ Admin Panel</a></p>";

echo "<style>
body { font-family: Arial, sans-serif; max-width: 800px; margin: 0 auto; padding: 20px; background: #0f0f0f; color: #fff; line-height: 1.6; }
h2, h3 { color: #00ffa3; }
p { margin: 10px 0; }
ul { margin: 10px 0; padding-left: 20px; }
a { color: #00ffff; text-decoration: none; }
a:hover { text-decoration: underline; }
hr { border: 1px solid #333; margin: 20px 0; }
</style>";

echo "</body></html>";
?>
