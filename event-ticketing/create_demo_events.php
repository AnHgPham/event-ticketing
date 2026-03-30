	<?php
// Script tạo sự kiện demo
include 'config/config.php';
mysqli_set_charset($conn, "utf8mb4");

echo "<h2>🎉 Tạo sự kiện demo</h2>";

// Kiểm tra xem đã có sự kiện chưa
$existing_events = $conn->query("SELECT COUNT(*) as count FROM events")->fetch_assoc();

if ($existing_events['count'] > 0) {
    echo "<p>✅ Đã có {$existing_events['count']} sự kiện trong database.</p>";
    echo "<p><a href='admin/manage_events.php'>📅 Xem danh sách sự kiện</a></p>";
} else {
    echo "<h3>🎭 Tạo sự kiện demo...</h3>";
    
    // Tạo các sự kiện demo
    $demo_events = [
        [
            'title' => 'Những thành phố mơ màng - Concert',
            'description' => 'Buổi hòa nhạc đặc biệt với những ca khúc nổi tiếng từ bộ phim "Những thành phố mơ màng". Trải nghiệm âm nhạc tuyệt vời với dàn nhạc giao hưởng và ca sĩ nổi tiếng.',
            'location' => 'Nhà hát lớn Hà Nội',
            'event_date' => '2024-12-25 20:00:00',
            'image_url' => 'https://images.unsplash.com/photo-1493225457124-a3eb161ffa5f?w=1200'
        ],
        [
            'title' => 'Rock Night - Live Music',
            'description' => 'Đêm nhạc rock sôi động với các ban nhạc nổi tiếng. Cùng thưởng thức những bản hit rock kinh điển và những ca khúc mới nhất.',
            'location' => 'Sân vận động Quốc gia Mỹ Đình',
            'event_date' => '2024-12-30 19:30:00',
            'image_url' => 'https://images.unsplash.com/photo-1571266028243-e68e757834b1?w=1200'
        ],
        [
            'title' => 'Jazz & Blues Festival',
            'description' => 'Lễ hội nhạc Jazz và Blues với các nghệ sĩ quốc tế. Trải nghiệm âm nhạc đầy cảm xúc và nghệ thuật.',
            'location' => 'Trung tâm Hội nghị Quốc gia',
            'event_date' => '2025-01-15 18:00:00',
            'image_url' => 'https://images.unsplash.com/photo-1514525253161-7a46d19cd819?w=1200'
        ],
        [
            'title' => 'Pop Music Concert',
            'description' => 'Buổi hòa nhạc pop với các ca sĩ trẻ tài năng. Những ca khúc pop hit và những màn trình diễn đặc sắc.',
            'location' => 'Sân khấu Lan Anh',
            'event_date' => '2025-01-20 20:00:00',
            'image_url' => 'https://images.unsplash.com/photo-1470229722913-7c0e2dbbafd3?w=1200'
        ]
    ];
    
    $created_count = 0;
    
    foreach ($demo_events as $event) {
        $sql = "INSERT INTO events (title, description, location, event_date, image_url) VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('sssss', $event['title'], $event['description'], $event['location'], $event['event_date'], $event['image_url']);
        
        if ($stmt->execute()) {
            $created_count++;
            echo "<p>✅ Đã tạo sự kiện: <strong>" . htmlspecialchars($event['title']) . "</strong></p>";
        } else {
            echo "<p>❌ Lỗi tạo sự kiện: " . $conn->error . "</p>";
        }
        
        $stmt->close();
    }
    
    echo "<h3>🎫 Tạo loại vé demo...</h3>";
    
    // Tạo loại vé cho tất cả sự kiện
    $events_result = $conn->query("SELECT id FROM events ORDER BY id");
    while ($event = $events_result->fetch_assoc()) {
        $event_id = $event['id'];
        
        // Tạo vé VIP
        $vip_sql = "INSERT INTO ticket_types (event_id, type_name, price, description) VALUES ($event_id, 'VIP', 500000, 'Ghế VIP với view tốt nhất')";
        if ($conn->query($vip_sql)) {
            echo "<p>✅ Đã tạo vé VIP cho sự kiện ID: $event_id</p>";
        }
        
        // Tạo vé Standard
        $standard_sql = "INSERT INTO ticket_types (event_id, type_name, price, description) VALUES ($event_id, 'Standard', 300000, 'Ghế Standard với giá hợp lý')";
        if ($conn->query($standard_sql)) {
            echo "<p>✅ Đã tạo vé Standard cho sự kiện ID: $event_id</p>";
        }
    }
    
    echo "<div style='background: #1b1b1b; padding: 20px; border-radius: 10px; margin: 20px 0;'>";
    echo "<h3>🎉 Hoàn thành!</h3>";
    echo "<p>✅ Đã tạo <strong>$created_count</strong> sự kiện demo</p>";
    echo "<p>✅ Đã tạo loại vé VIP (500,000₫) và Standard (300,000₫) cho tất cả sự kiện</p>";
    echo "<p><a href='admin/manage_events.php' style='background: #00cc99; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>📅 Quản lý sự kiện</a></p>";
    echo "<p><a href='admin/manage_seats.php' style='background: #4fa3ff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>💺 Tạo ghế demo</a></p>";
    echo "</div>";
}

$conn->close();
?>
