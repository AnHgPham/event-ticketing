<?php
session_start();
include 'config/config.php';
mysqli_set_charset($conn, "utf8mb4");

if (!isset($_SESSION['user_id'])) {
    $_SESSION['flash_message'] = 'Vui lòng đăng nhập để đổi vé.';
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$booking_id = isset($_GET['booking_id']) ? (int)$_GET['booking_id'] : 0;
if ($booking_id <= 0) die("<p style='color:red;'>❌ Mã vé không hợp lệ.</p>");

// Lấy thông tin vé hiện tại
$sql = "
SELECT 
    b.id AS booking_id, b.event_id, b.selected_seats, b.total_price,
    e.title AS event_title, e.image_url, e.event_date, e.location
FROM bookings b
JOIN events e ON b.event_id = e.id
WHERE b.id = $booking_id AND b.user_id = $user_id
";
$booking = mysqli_fetch_assoc(mysqli_query($conn, $sql));
if (!$booking) die("<p style='color:red;'>❌ Không tìm thấy vé hoặc bạn không có quyền đổi vé này.</p>");

$event_id = (int)$booking['event_id'];
$seats = mysqli_query($conn, "SELECT * FROM seats WHERE event_id=$event_id ORDER BY seat_code ASC");

// Lấy bảng giá loại vé
$ticket_prices = [];
$ticket_res = mysqli_query($conn, "SELECT type_name, price FROM ticket_types WHERE event_id=$event_id");
while ($row = mysqli_fetch_assoc($ticket_res)) {
    $ticket_prices[$row['type_name']] = (float)$row['price'];
}

// Khi xác nhận đổi vé
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $selected_seats = trim($_POST['selected_seats'] ?? '');
    if (!$selected_seats) die("<p style='color:red;'>⚠️ Vui lòng chọn ít nhất 1 ghế.</p>");

    $selected_list = explode(',', $selected_seats);
    $new_total = 0;

    foreach ($selected_list as $seat) {
        $s = mysqli_fetch_assoc(mysqli_query($conn, "SELECT seat_type FROM seats WHERE event_id=$event_id AND seat_code='$seat'"));
        $seat_type = $s['seat_type'] ?? 'Standard';
        $new_total += $ticket_prices[$seat_type] ?? 0;
    }

    // Cập nhật thông tin vé mới
    mysqli_query($conn, "
        UPDATE bookings 
        SET selected_seats='" . mysqli_real_escape_string($conn, $selected_seats) . "', 
            total_price=$new_total, status='pending', updated_at=NOW()
        WHERE id=$booking_id AND user_id=$user_id
    ");

    // Trả ghế cũ
    if (!empty($booking['selected_seats'])) {
        foreach (explode(',', $booking['selected_seats']) as $code) {
            $code = mysqli_real_escape_string($conn, trim($code));
            mysqli_query($conn, "UPDATE seats SET is_booked=0 WHERE event_id=$event_id AND seat_code='$code'");
        }
    }

    // Đánh dấu ghế mới
    foreach ($selected_list as $code) {
        $code = mysqli_real_escape_string($conn, trim($code));
        mysqli_query($conn, "UPDATE seats SET is_booked=1 WHERE event_id=$event_id AND seat_code='$code'");
    }

    $_SESSION['flash_message'] = '✅ Đổi vé thành công! Vui lòng thanh toán lại.';
    header("Location: mybookings.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>Đổi vé - <?= htmlspecialchars($booking['event_title']) ?></title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">
<style>
:root {
  --bg:#0f0f10;--panel:#1a1d22;--muted:#b0b7c3;
  --accent:#ff6b6b;--green:#0b6b5b;
  --vip:#ffb347;--standard:#4fa3ff;--booked:#555;
}
*{box-sizing:border-box;font-family:'Inter',sans-serif;}
body{margin:0;background:var(--bg);color:#fff;}
.header{background:var(--green);padding:16px 24px;display:flex;justify-content:space-between;align-items:center;}
.header a{color:#fff;text-decoration:none;margin-left:10px;font-weight:600;}
.container{max-width:900px;margin:30px auto;background:var(--panel);border-radius:12px;padding:24px;box-shadow:0 6px 20px rgba(0,0,0,.5);}
.event-header{text-align:center;margin-bottom:20px;}
.stage{background:#333;padding:10px;margin-bottom:15px;text-align:center;font-weight:bold;border-radius:8px;}
.seat-grid{display:grid;grid-template-columns:repeat(10,1fr);gap:8px;justify-items:center;margin-bottom:10px;}
.seat{width:40px;height:40px;line-height:40px;border-radius:6px;cursor:pointer;color:#fff;transition:.2s;font-weight:600;}
.seat[data-type="VIP"]{background:var(--vip);}
.seat[data-type="Standard"]{background:var(--standard);}
.seat:hover{filter:brightness(1.2);}
.seat.selected{outline:3px solid #00ffae;outline-offset:2px;}
.seat.booked{background:var(--booked);cursor:not-allowed;text-decoration:line-through;color:#999;}
.legend{display:flex;justify-content:center;gap:20px;font-size:14px;color:#ccc;margin-bottom:10px;}
.legend span{display:inline-flex;align-items:center;gap:6px;}
.legend-box{width:18px;height:18px;border-radius:4px;display:inline-block;}
.legend-vip{background:var(--vip);}
.legend-standard{background:var(--standard);}
.legend-booked{background:var(--booked);}
.info{text-align:right;font-size:15px;color:#bbb;margin-top:10px;}
.total{text-align:right;margin-top:4px;font-weight:600;font-size:16px;color:#fff;}
.btn-submit{margin-top:16px;width:100%;padding:12px;background:var(--accent);border:none;color:#fff;font-weight:700;font-size:16px;border-radius:8px;cursor:pointer;transition:.3s;}
.btn-submit:hover{opacity:.9;}
</style>
</head>
<body>
<div class="header">
  <div><strong>EventHub</strong></div>
  <div>
    <a href="mybookings.php">← Vé của tôi</a>
    <a href="logout.php">Đăng xuất</a>
  </div>
</div>

<div class="container">
  <div class="event-header">
    <h2>🎫 Đổi vé cho: <?= htmlspecialchars($booking['event_title']) ?></h2>
    <p>📅 <?= date('d/m/Y', strtotime($booking['event_date'])) ?> | 📍 <?= htmlspecialchars($booking['location']) ?></p>
    <p>Vé cũ: <?= htmlspecialchars($booking['selected_seats'] ?: 'Chưa chọn') ?> — <?= number_format($booking['total_price'],0,',','.') ?>đ</p>
  </div>

  <div class="stage">SÂN KHẤU</div>
  <div class="seat-grid">
    <?php while($s = mysqli_fetch_assoc($seats)): 
      $booked = $s['is_booked'] == 1 ? 'booked' : '';
      $type = $s['seat_type'] ?? 'Standard';
    ?>
      <div class="seat <?= $booked ?>" data-seat="<?= $s['seat_code'] ?>" data-type="<?= $type ?>">
        <?= $s['seat_code'] ?>
      </div>
    <?php endwhile; ?>
  </div>

  <div class="legend">
    <span><span class="legend-box legend-vip"></span>VIP</span>
    <span><span class="legend-box legend-standard"></span>Standard</span>
    <span><span class="legend-box legend-booked"></span>Đã đặt</span>
  </div>

  <form method="post">
    <input type="hidden" name="selected_seats" id="selected_seats">
    <div class="info" id="seatInfo">Chưa chọn ghế nào.</div>
    <div class="total" id="totalDisplay">Tổng tiền: 0đ</div>
    <button type="submit" class="btn-submit">💾 Xác nhận đổi vé</button>
  </form>
</div>

<script>
const seatPrices = <?= json_encode($ticket_prices) ?>;
const selectedSeats = new Set();

document.querySelectorAll('.seat').forEach(seat=>{
  seat.addEventListener('click', ()=>{
    if(seat.classList.contains('booked')) return;
    seat.classList.toggle('selected');
    const code = seat.dataset.seat;
    if(seat.classList.contains('selected')) selectedSeats.add(code);
    else selectedSeats.delete(code);
    document.getElementById('selected_seats').value = Array.from(selectedSeats).join(',');
    updateInfo();
  });
});

function updateInfo(){
  const seatElements = Array.from(document.querySelectorAll('.seat.selected'));
  let total = 0;
  let vipCount = 0, standardCount = 0;

  seatElements.forEach(seat=>{
    const type = seat.dataset.type;
    if(type === "VIP") vipCount++;
    else standardCount++;
    total += seatPrices[type] || 0;
  });

  const totalSeats = vipCount + standardCount;
  const seatText = totalSeats
    ? `Đã chọn ${totalSeats} ghế — ${vipCount>0 ? vipCount+' VIP' : ''}${vipCount && standardCount ? ', ' : ''}${standardCount>0 ? standardCount+' Standard' : ''}`
    : "Chưa chọn ghế nào.";

  document.getElementById('seatInfo').textContent = seatText;
  document.getElementById('totalDisplay').textContent = "Tổng tiền: " + total.toLocaleString('vi-VN') + "đ";
}
</script>
</body>
</html>
