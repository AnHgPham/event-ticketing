<?php
session_start();
include 'config/config.php';
mysqli_set_charset($conn, "utf8mb4");

echo "<h2>🎫 Tạo Dataset Giá Vé Thực Tế</h2>";

// Dataset giá vé cho các loại sự kiện khác nhau
$price_datasets = [
    'concert' => [
        'VIP' => 800000,
        'Standard' => 500000,
        'Economy' => 300000
    ],
    'festival' => [
        'VIP' => 600000,
        'Standard' => 400000,
        'Economy' => 250000
    ],
    'theater' => [
        'VIP' => 700000,
        'Standard' => 450000,
        'Economy' => 280000
    ],
    'sports' => [
        'VIP' => 900000,
        'Standard' => 600000,
        'Economy' => 350000
    ],
    'conference' => [
        'VIP' => 500000,
        'Standard' => 300000,
        'Economy' => 200000
    ]
];

// Lấy danh sách sự kiện
$events = $conn->query("SELECT id, title, description FROM events ORDER BY id");
$total_events = 0;
$total_tickets_created = 0;

while ($event = $events->fetch_assoc()) {
    $event_id = $event['id'];
    $event_title = $event['title'];
    $event_desc = strtolower($event['description'] ?? '');
    
    echo "<h3>📅 Sự kiện: " . htmlspecialchars($event_title) . " (ID: $event_id)</h3>";
    
    // Xác định loại sự kiện dựa trên title và description
    $event_type = 'concert'; // default
    foreach ($price_datasets as $type => $prices) {
        if (strpos($event_desc, $type) !== false || 
            strpos(strtolower($event_title), $type) !== false) {
            $event_type = $type;
            break;
        }
    }
    
    // Xóa ticket types cũ
    $conn->query("DELETE FROM ticket_types WHERE event_id = $event_id");
    
    // Tạo ticket types mới
    $tickets_created = 0;
    foreach ($price_datasets[$event_type] as $type_name => $price) {
        $description = get_ticket_description($type_name, $event_type);
        $sql = "INSERT INTO ticket_types (event_id, type_name, price, description) 
                VALUES ($event_id, '$type_name', $price, '$description')";
        
        if ($conn->query($sql)) {
            echo "<p>✅ Đã tạo vé $type_name: " . number_format($price, 0, ',', '.') . "₫</p>";
            $tickets_created++;
        } else {
            echo "<p>❌ Lỗi tạo vé $type_name: " . $conn->error . "</p>";
        }
    }
    
    echo "<p><strong>Loại sự kiện:</strong> $event_type</p>";
    echo "<p><strong>Tổng vé tạo:</strong> $tickets_created</p>";
    echo "<hr>";
    
    $total_events++;
    $total_tickets_created += $tickets_created;
}

echo "<h2>📊 Tổng kết:</h2>";
echo "<p>✅ Đã xử lý $total_events sự kiện</p>";
echo "<p>✅ Đã tạo $total_tickets_created loại vé</p>";

// Function tạo mô tả vé
function get_ticket_description($type_name, $event_type) {
    $descriptions = [
        'VIP' => [
            'concert' => 'Ghế VIP với view tốt nhất, có quà tặng đặc biệt',
            'festival' => 'Ghế VIP với không gian riêng và dịch vụ cao cấp',
            'theater' => 'Ghế VIP hàng đầu với view hoàn hảo',
            'sports' => 'Ghế VIP với view sân tốt nhất và dịch vụ VIP',
            'conference' => 'Ghế VIP với tài liệu và coffee break miễn phí'
        ],
        'Standard' => [
            'concert' => 'Ghế Standard với view tốt và âm thanh chất lượng',
            'festival' => 'Ghế Standard với view tốt và không gian thoải mái',
            'theater' => 'Ghế Standard với view tốt và âm thanh rõ ràng',
            'sports' => 'Ghế Standard với view sân tốt',
            'conference' => 'Ghế Standard với tài liệu và coffee break'
        ],
        'Economy' => [
            'concert' => 'Ghế Economy với giá hợp lý và view ổn',
            'festival' => 'Ghế Economy với giá phải chăng',
            'theater' => 'Ghế Economy với view ổn định',
            'sports' => 'Ghế Economy với view sân tốt',
            'conference' => 'Ghế Economy với tài liệu cơ bản'
        ]
    ];
    
    return $descriptions[$type_name][$event_type] ?? 'Ghế ' . $type_name . ' với chất lượng tốt';
}

echo "<p><a href='index.php'>🏠 Về trang chủ</a> | <a href='admin/admin_dashboard.php'>⚙️ Admin Panel</a></p>";
?>

<style>
body {
    font-family: Arial, sans-serif;
    max-width: 800px;
    margin: 0 auto;
    padding: 20px;
    background: #0f0f0f;
    color: #fff;
    line-height: 1.6;
}
h2, h3 { color: #00ffa3; }
p { margin: 10px 0; }
a { color: #00ffff; text-decoration: none; }
a:hover { text-decoration: underline; }
hr { border: 1px solid #333; margin: 20px 0; }
</style>
