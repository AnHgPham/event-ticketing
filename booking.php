<?php
/**
 * Trang đặt vé cho 1 sự kiện:
 * - Yêu cầu đăng nhập
 * - Hiển thị banner sự kiện, sơ đồ ghế
 * - Chọn ghế, tự tính tiền (JS), cập nhật trạng thái ghế realtime
 * - Gửi form đến booking_process.php
 */
session_start();
include 'config/config.php';
mysqli_set_charset($conn, "utf8mb4");

if (!isset($_SESSION['user_id'])) {
    $_SESSION['flash_message'] = 'Vui lòng đăng nhập để đặt vé.';
    header('Location: login.php');
    exit;
}

$event_id = isset($_GET['event_id']) ? (int)$_GET['event_id'] : 0;
if ($event_id <= 0) {
    die('ID sự kiện không hợp lệ.');
}

$event = $conn->query("SELECT * FROM events WHERE id=$event_id")->fetch_assoc();
if (!$event) die('Không tìm thấy sự kiện.');

$tickets = [];
$res = $conn->query("SELECT * FROM ticket_types WHERE event_id=$event_id");
while($row = $res->fetch_assoc()) {
  $tickets[$row['type_name']] = $row['price'];
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>Đặt vé - <?= htmlspecialchars($event['title']) ?></title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<style>
:root {
  --bg:#0f0f10;--panel:#1a1d22;--muted:#b0b7c3;
  --accent:#ff6b6b;--text:#fff;--green:#0b6b5b;
  --vip:#ffb347;--standard:#4fa3ff;--booked:#555;
}
*{box-sizing:border-box;font-family:'Inter',sans-serif;}
body{margin:0;background:var(--bg);color:var(--text);line-height:1.6;}
.header{background:var(--green);padding:16px 24px;display:flex;justify-content:space-between;align-items:center;}
.header a{color:#fff;text-decoration:none;margin-left:10px;font-weight:600}
.container{max-width:900px;margin:30px auto;background:var(--panel);border-radius:12px;box-shadow:0 6px 20px rgba(0,0,0,.4);overflow:hidden;}
.event-header img{width:100%;height:320px;object-fit:cover;display:block}
.ticket-form{padding:24px;background:#121418;border-top:1px solid rgba(255,255,255,.08)}
.stage{background:#333;color:#fff;padding:10px;margin-bottom:15px;text-align:center;font-weight:bold;border-radius:8px}
.seat-container{text-align:center;margin-bottom:30px}
.seat-grid{display:grid;grid-template-columns:repeat(10,1fr);gap:8px;justify-items:center;margin-bottom:10px;}
.seat{width:40px;height:40px;line-height:40px;border-radius:6px;cursor:pointer;color:#fff;transition:.2s;font-weight:600}
.seat[data-type="VIP"]{background:var(--vip);}
.seat[data-type="Standard"]{background:var(--standard);}
.seat:hover{filter:brightness(1.2);}
.seat.selected{outline:3px solid #00ffae;outline-offset:2px;}
.seat.booked{background:var(--booked);cursor:not-allowed;text-decoration:line-through;color:#999}
.legend{display:flex;justify-content:center;gap:20px;font-size:14px;color:#ccc;margin-bottom:10px;}
.legend span{display:inline-flex;align-items:center;gap:6px;}
.legend-box{width:18px;height:18px;border-radius:4px;display:inline-block;}
.legend-vip{background:var(--vip);}
.legend-standard{background:var(--standard);}
.legend-booked{background:var(--booked);}
.summary{background:#1e2229;padding:16px;border-radius:8px;margin-top:20px;}
.summary p{margin:6px 0;font-size:15px;}
.btn-submit{margin-top:20px;width:100%;padding:12px;background:var(--accent);border:none;color:#fff;font-weight:700;font-size:16px;border-radius:8px;cursor:pointer;transition:.3s}
.btn-submit:hover{opacity:.9}
#realtime-status{text-align:center;color:#888;font-size:13px;margin-top:6px;}
</style>
</head>
<body>

<div class="header">
  <div><strong>EventHub</strong></div>
  <div>
    <a href="index.php">Trang chủ</a>
    <a href="logout.php">Đăng xuất</a>
  </div>
</div>

<div class="event-header" style="max-width:900px;margin:30px auto;border-radius:12px;overflow:hidden;box-shadow:0 6px 20px rgba(0,0,0,.4);background:#111;">
  <img src="<?= htmlspecialchars($event['image_url'] ?: 'https://images.unsplash.com/photo-1504805572947-34fad45aed93?w=1200') ?>" alt="Banner sự kiện">
  <div style="padding:20px 26px;">
    <h2><?= htmlspecialchars($event['title']) ?></h2>
    <p style="color:#bbb;">📅 <?= date('d/m/Y', strtotime($event['event_date'])) ?> &nbsp;&nbsp; 📍 <?= htmlspecialchars($event['location']) ?></p>
    <p style="color:#ccc;"><?= nl2br(htmlspecialchars(mb_substr($event['description'] ?? 'Chưa có mô tả.', 0, 350))) ?>...</p>
  </div>
</div>

<div class="container">
  <div class="ticket-form">
    <h3>🪑 Sơ đồ ghế</h3>
    <div class="seat-container">
      <div class="stage">SÂN KHẤU</div>
      <div class="seat-grid">
        <?php
        $seats = $conn->query("SELECT * FROM seats WHERE event_id=$event_id ORDER BY seat_code ASC");
        while($s = $seats->fetch_assoc()):
          $booked = $s['is_booked'] == 1 ? 'booked' : '';
          $type = $s['seat_type'] ?? 'Standard';
          echo "<div class='seat $booked' data-seat='{$s['seat_code']}' data-type='{$type}'>{$s['seat_code']}</div>";
        endwhile;
        ?>
      </div>
      <div class="legend">
        <span><span class="legend-box legend-vip"></span>VIP</span>
        <span><span class="legend-box legend-standard"></span>Standard</span>
        <span><span class="legend-box legend-booked"></span>Đã đặt</span>
      </div>
      <p id="realtime-status">Cập nhật trạng thái ghế mỗi 5 giây...</p>
    </div>

    <form action="booking_process.php" method="post" id="bookingForm">
      <input type="hidden" name="event_id" value="<?= $event_id ?>">
      <input type="hidden" name="selected_seats" id="selected_seats">

      <div class="summary">
        <p><strong>Ghế đã chọn:</strong> <span id="seatList">Chưa chọn</span></p>
        <p><strong>Loại vé:</strong> <span id="seatType">–</span></p>
        <p><strong>Tổng tiền:</strong> <span id="seatTotal">0đ</span></p>
      </div>

      <button type="submit" class="btn-submit">Đặt vé ngay</button>
    </form>
  </div>
</div>

<script>
const selectedSeats = new Set();
const prices = {
  "VIP": <?= $tickets['VIP'] ?? 0 ?>,
  "Standard": <?= $tickets['Standard'] ?? 0 ?>
};

document.querySelectorAll('.seat').forEach(seat => {
  seat.addEventListener('click', () => {
    if (seat.classList.contains('booked')) return;
    seat.classList.toggle('selected');
    const code = seat.dataset.seat;
    if (seat.classList.contains('selected')) selectedSeats.add(code);
    else selectedSeats.delete(code);
    updateSummary();
  });
});

function updateSummary() {
  const seatArr = Array.from(selectedSeats);
  document.getElementById('selected_seats').value = seatArr.join(',');

  const seatList = document.getElementById('seatList');
  const seatType = document.getElementById('seatType');
  const seatTotal = document.getElementById('seatTotal');

  if (seatArr.length === 0) {
    seatList.textContent = 'Chưa chọn';
    seatType.textContent = '–';
    seatTotal.textContent = '0đ';
    return;
  }

  let vipCount = 0, stdCount = 0, total = 0;
  seatArr.forEach(code => {
    const el = document.querySelector(`.seat[data-seat="${code}"]`);
    const type = el.dataset.type;
    if (type === 'VIP') {
      vipCount++;
      total += prices.VIP;
    } else {
      stdCount++;
      total += prices.Standard;
    }
  });

  seatList.textContent = seatArr.join(', ');
  if (vipCount && stdCount)
    seatType.textContent = `${vipCount} VIP + ${stdCount} Standard`;
  else if (vipCount)
    seatType.textContent = 'VIP';
  else
    seatType.textContent = 'Standard';

  seatTotal.textContent = total.toLocaleString('vi-VN') + 'đ';
}

// Realtime update ghế
const eventId = <?= json_encode($event_id) ?>;
async function fetchBookedSeats() {
  try {
    const res = await fetch(`fetch_seats.php?event_id=${eventId}`);
    const booked = await res.json();
    const now = new Date().toLocaleTimeString();
    document.getElementById('realtime-status').textContent = "Cập nhật lúc " + now;

    document.querySelectorAll('.seat').forEach(seat => {
      const code = seat.dataset.seat;
      if (booked.includes(code)) {
        seat.classList.add('booked');
        seat.classList.remove('selected');
        seat.style.cursor = 'not-allowed';
        selectedSeats.delete(code);
        updateSummary();
      } else {
        seat.classList.remove('booked');
        seat.style.cursor = 'pointer';
      }
    });
  } catch (err) {
    console.error('Fetch seat error:', err);
  }
}

fetchBookedSeats();
setInterval(fetchBookedSeats, 5000);
</script>
</body>
</html>
