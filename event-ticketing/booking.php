<?php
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
  --bg: linear-gradient(135deg, #0f0f10 0%, #1a1d22 100%);
  --panel: rgba(26, 29, 34, 0.9);
  --muted: #aeb6c0;
  --accent: #ff6b6b;
  --primary: #667eea;
  --secondary: #764ba2;
  --gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  --gradient-accent: linear-gradient(135deg, #ff6b6b 0%, #ff8e53 100%);
  --shadow: 0 20px 40px rgba(0,0,0,0.3);
  --shadow-hover: 0 30px 60px rgba(0,0,0,0.4);
  --text: #fff;
  --green: #0b6b5b;
  --vip: #ffb347;
  --standard: #4fa3ff;
  --booked: #555;
}
*{box-sizing:border-box;font-family:'Poppins',sans-serif;}
body{
  margin:0;
  background:var(--bg);
  color:var(--text);
  line-height:1.6;
  position: relative;
  overflow-x: hidden;
}
body::before {
  content: '';
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: radial-gradient(circle at 20% 50%, rgba(102, 126, 234, 0.1) 0%, transparent 50%),
              radial-gradient(circle at 80% 20%, rgba(255, 107, 107, 0.1) 0%, transparent 50%),
              radial-gradient(circle at 40% 80%, rgba(118, 75, 162, 0.1) 0%, transparent 50%);
  z-index: -1;
}
.header{
  background: rgba(26, 29, 34, 0.9);
  backdrop-filter: blur(20px);
  padding: 20px 30px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  width: 100%;
  max-width: 1400px;
  border-radius: 20px;
  margin: 20px auto;
  border: 1px solid rgba(255,255,255,0.1);
  box-shadow: var(--shadow);
  position: sticky;
  top: 20px;
  z-index: 1000;
}
.header a{
  color: #fff;
  text-decoration: none;
  margin-left: 20px;
  font-weight: 500;
  padding: 8px 16px;
  border-radius: 25px;
  transition: all 0.3s ease;
}
.header a:hover{
  background: var(--gradient-accent);
  transform: translateY(-2px);
  box-shadow: 0 8px 25px rgba(255,107,107,0.4);
}
.header a[href*="admin"]:hover{
  background: var(--gradient);
  box-shadow: 0 8px 25px rgba(102,126,234,0.4);
}
.container{
  max-width:1200px;
  margin:40px auto;
  background:var(--panel);
  backdrop-filter: blur(20px);
  border-radius:25px;
  box-shadow:var(--shadow);
  border: 1px solid rgba(255,255,255,0.1);
  overflow:hidden;
  animation: fadeInUp 0.8s ease-out;
}
@keyframes fadeInUp {
  from {
    opacity: 0;
    transform: translateY(30px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}
.event-header img{width:100%;height:320px;object-fit:cover;display:block}
.ticket-form{padding:24px;background:#121418;border-top:1px solid rgba(255,255,255,.08)}
.stage{
  position: relative;
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  color: #fff;
  padding: 20px;
  margin-bottom: 30px;
  text-align: center;
  font-weight: bold;
  border-radius: 20px;
  font-size: 20px;
  text-shadow: 0 2px 8px rgba(0,0,0,0.5);
  box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
  border: 2px solid rgba(255,255,255,0.2);
  overflow: hidden;
}

.stage-glow {
  position: absolute;
  top: -50%;
  left: -50%;
  width: 200%;
  height: 200%;
  background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
  animation: stageGlow 4s ease-in-out infinite;
}

.stage-text {
  position: relative;
  z-index: 2;
  font-size: 24px;
  letter-spacing: 2px;
}

.stage-lights {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 4px;
  background: linear-gradient(90deg, 
    transparent 0%, 
    rgba(255,255,255,0.8) 25%, 
    rgba(255,255,255,0.4) 50%, 
    rgba(255,255,255,0.8) 75%, 
    transparent 100%);
  animation: stageLights 3s linear infinite;
}

@keyframes stageGlow {
  0%, 100% { transform: rotate(0deg) scale(1); opacity: 0.3; }
  50% { transform: rotate(180deg) scale(1.1); opacity: 0.6; }
}

@keyframes stageLights {
  0% { transform: translateX(-100%); }
  100% { transform: translateX(100%); }
}
.seat-container{text-align:center;margin-bottom:30px}
.seat-container {
  background: linear-gradient(135deg, #1a1d22 0%, #2d3748 100%);
  border-radius: 20px;
  padding: 30px;
  margin: 20px 0;
  border: 2px solid rgba(255,255,255,0.1);
  box-shadow: 0 10px 30px rgba(0,0,0,0.3);
}

.seat-grid{
  display: grid;
  grid-template-columns: repeat(12, 1fr);
  gap: 8px;
  justify-items: center;
  margin: 30px 0;
  padding: 20px;
  background: rgba(0,0,0,0.2);
  border-radius: 15px;
  border: 1px solid rgba(255,255,255,0.05);
}

.seat{
  width: 38px;
  height: 38px;
  line-height: 38px;
  border-radius: 10px;
  cursor: pointer;
  color: #fff;
  transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
  font-weight: 700;
  font-size: 11px;
  position: relative;
  box-shadow: 0 4px 12px rgba(0,0,0,0.3);
  border: 2px solid transparent;
}

.seat[data-type="VIP"]{
  background: linear-gradient(135deg, #ff6b6b 0%, #ff8e53 100%);
  border-color: #ff4757;
  box-shadow: 0 4px 15px rgba(255, 107, 107, 0.4);
}

.seat[data-type="Standard"]{
  background: linear-gradient(135deg, #4fa3ff 0%, #6c5ce7 100%);
  border-color: #3742fa;
  box-shadow: 0 4px 15px rgba(79, 163, 255, 0.4);
}

.seat:hover:not(.booked):not(.selected){
  transform: scale(1.1) translateY(-2px);
  box-shadow: 0 8px 25px rgba(255,255,255,0.2);
}

.seat.selected{
  background: linear-gradient(135deg, #00d2d3 0%, #54a0ff 100%);
  transform: scale(1.15);
  box-shadow: 0 0 25px rgba(0, 210, 211, 0.8);
  border-color: #00d2d3;
  z-index: 10;
}

.seat.booked{
  background: linear-gradient(135deg, #555 0%, #333 100%);
  cursor: not-allowed;
  opacity: 0.4;
  border-color: #666;
  transform: scale(0.9);
}
.legend{
  display: flex;
  gap: 25px;
  justify-content: center;
  margin-bottom: 20px;
  padding: 15px;
  background: rgba(255,255,255,0.05);
  border-radius: 10px;
  border: 1px solid rgba(255,255,255,0.1);
}

.legend span{
  display: flex;
  align-items: center;
  font-weight: 600;
  color: #fff;
}

.legend-box{
  width: 20px;
  height: 20px;
  display: inline-block;
  margin-right: 8px;
  border-radius: 6px;
  box-shadow: 0 2px 6px rgba(0,0,0,0.3);
}

.legend-vip{
  background: linear-gradient(135deg, #ff6b6b 0%, #ff8e53 100%);
  border: 2px solid #ff4757;
}

.legend-standard{
  background: linear-gradient(135deg, #4fa3ff 0%, #6c5ce7 100%);
  border: 2px solid #3742fa;
}

.legend-booked{
  background: linear-gradient(135deg, #555 0%, #333 100%);
  border: 2px solid #666;
}
.summary{background:#1e2229;padding:16px;border-radius:8px;margin-top:20px;}
.summary p{margin:6px 0;font-size:15px;}
.btn-submit{margin-top:20px;width:100%;padding:12px;background:var(--accent);border:none;color:#fff;font-weight:700;font-size:16px;border-radius:8px;cursor:pointer;transition:.3s}
.btn-submit:hover{opacity:.9}
#realtime-status{
  text-align:center;
  color:#888;
  font-size:13px;
  margin-top:6px;
  padding: 10px;
  background: rgba(255,255,255,0.05);
  border-radius: 8px;
  border: 1px solid rgba(255,255,255,0.1);
}

/* Hiệu ứng ánh sáng cho sân khấu */
.stage::before {
  content: '';
  position: absolute;
  top: -10px;
  left: 50%;
  transform: translateX(-50%);
  width: 120%;
  height: 20px;
  background: linear-gradient(90deg, transparent, rgba(255,255,255,0.1), transparent);
  border-radius: 50%;
  animation: spotlight 3s ease-in-out infinite;
}

@keyframes spotlight {
  0%, 100% { opacity: 0.3; }
  50% { opacity: 0.8; }
}

/* Hiệu ứng hover cho container */
.seat-container:hover {
  transform: translateY(-2px);
  box-shadow: 0 15px 40px rgba(0,0,0,0.4);
}

/* Hiệu ứng loading cho ghế */
.seat {
  animation: seatAppear 0.6s ease-out;
}

@keyframes seatAppear {
  0% { 
    opacity: 0; 
    transform: scale(0.5) rotate(180deg); 
  }
  100% { 
    opacity: 1; 
    transform: scale(1) rotate(0deg); 
  }
}

/* Hiệu ứng ripple khi click */
.seat::after {
  content: '';
  position: absolute;
  top: 50%;
  left: 50%;
  width: 0;
  height: 0;
  border-radius: 50%;
  background: rgba(255,255,255,0.3);
  transform: translate(-50%, -50%);
  transition: width 0.6s, height 0.6s;
}

.seat:active::after {
  width: 100px;
  height: 100px;
}

/* Responsive cho mobile */
@media (max-width: 768px) {
  .seat-grid {
    grid-template-columns: repeat(8, 1fr);
    gap: 6px;
    padding: 15px;
  }
  
  .seat {
    width: 32px;
    height: 32px;
    line-height: 32px;
    font-size: 10px;
  }
  
  .legend {
    flex-direction: column;
    gap: 10px;
  }
}
</style>
</head>
<body>

<div class="header">
  <div style="font-weight:700;display:flex;align-items:center;gap:30px;">
    <a href="index.php" style="font-size:24px;background: var(--gradient);-webkit-background-clip: text;-webkit-text-fill-color: transparent;background-clip: text;">🎵 EventHub</a>
  </div>
  <div style="display:flex;align-items:center;gap:15px;">
    <a href="index.php">🏠 Trang chủ</a>
    <a href="logout.php">🚪 Đăng xuất</a>
    <a href="admin/admin_login.php" style="background: var(--gradient); color: #fff; padding: 8px 16px; border-radius: 25px; font-weight: 600; box-shadow: 0 8px 25px rgba(102,126,234,0.3);">👑 Admin</a>
  </div>
</div>

<div class="event-header" style="max-width:1200px;margin:40px auto;border-radius:25px;overflow:hidden;box-shadow:var(--shadow);background:var(--panel);backdrop-filter: blur(20px);border: 1px solid rgba(255,255,255,0.1);">
  <img src="<?= htmlspecialchars($event['image_url'] ?: 'https://images.unsplash.com/photo-1504805572947-34fad45aed93?w=1200') ?>" alt="Banner sự kiện" style="width:100%;height:400px;object-fit:cover;display:block;">
  <div style="padding:30px 40px;">
    <h2 style="margin:0 0 15px;font-size:2rem;font-weight:700;background: var(--gradient);-webkit-background-clip: text;-webkit-text-fill-color: transparent;background-clip: text;"><?= htmlspecialchars($event['title']) ?></h2>
    <p style="color:var(--muted);font-size:1rem;margin-bottom:15px;">📅 <?= date('d/m/Y H:i', strtotime($event['event_date'])) ?> &nbsp;&nbsp; 📍 <?= htmlspecialchars($event['location']) ?></p>
    <p style="color:#e6eef6;line-height:1.6;"><?= nl2br(htmlspecialchars(mb_substr($event['description'] ?? 'Chưa có mô tả.', 0, 350))) ?>...</p>
  </div>
</div>

<div class="container">
  <div class="ticket-form">
    <h3>🪑 Sơ đồ ghế</h3>
    <div class="seat-container">
      <div class="stage">
        <div class="stage-glow"></div>
        <div class="stage-text">🎭 SÂN KHẤU</div>
        <div class="stage-lights"></div>
      </div>
      
      <div class="seat-grid">
        <?php
        $seats = $conn->query("SELECT * FROM seats WHERE event_id=$event_id ORDER BY seat_code ASC");
        $seat_count = 0;
        while($s = $seats->fetch_assoc()):
          $booked = $s['is_booked'] == 1 ? 'booked' : '';
          $type = $s['seat_type'] ?? 'Standard';
          $seat_count++;
          echo "<div class='seat $booked' data-seat='{$s['seat_code']}' data-type='{$type}' style='animation-delay: " . ($seat_count * 0.05) . "s;'>{$s['seat_code']}</div>";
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
  seat.addEventListener('click', function() {
    if (this.classList.contains('booked')) return;
    
    // Hiệu ứng click
    this.style.transform = 'scale(0.95)';
    setTimeout(() => {
      this.style.transform = '';
    }, 150);
    
    this.classList.toggle('selected');
    const code = this.dataset.seat;
    if (this.classList.contains('selected')) {
      selectedSeats.add(code);
      // Hiệu ứng ánh sáng khi chọn
      this.style.boxShadow = '0 0 30px rgba(0, 210, 211, 1)';
    } else {
      selectedSeats.delete(code);
      // Reset shadow
      if (this.dataset.type === 'VIP') {
        this.style.boxShadow = '0 4px 15px rgba(255, 107, 107, 0.4)';
      } else {
        this.style.boxShadow = '0 4px 15px rgba(79, 163, 255, 0.4)';
      }
    }
    updateSummary();
  });
  
  // Hiệu ứng hover
  seat.addEventListener('mouseenter', function() {
    if (!this.classList.contains('booked')) {
      this.style.transform = 'scale(1.1) translateY(-3px)';
    }
  });
  
  seat.addEventListener('mouseleave', function() {
    if (!this.classList.contains('selected')) {
      this.style.transform = '';
    }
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
