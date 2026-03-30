<?php
/**
 * Trang "Vé của tôi":
 * - Yêu cầu đăng nhập
 * - Liệt kê tất cả đơn đặt vé của user (JOIN events, ticket_types)
 * - Cho phép huỷ, thanh toán tiếp, đổi vé, xem chi tiết sự kiện
 */
session_start();
include 'config/config.php';
mysqli_set_charset($conn, "utf8mb4");

if (!isset($_SESSION['user_id'])) {
    $_SESSION['flash_message'] = 'Vui lòng đăng nhập để xem danh sách vé của bạn.';
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

$sql = "
SELECT 
    b.id AS booking_id,
    e.id AS event_id,
    e.title AS event_title,
    e.image_url,
    e.event_date,
    e.location,
    t.type_name AS ticket_type,
    b.quantity,
    b.total_price,
    b.status,
    b.created_at
FROM bookings b
LEFT JOIN events e ON b.event_id = e.id
LEFT JOIN ticket_types t ON b.ticket_type_id = t.id
WHERE b.user_id = $user_id
ORDER BY b.created_at DESC
";
$result = mysqli_query($conn, $sql);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>Vé của tôi - EventHub</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600&display=swap" rel="stylesheet">
<style>
:root{
  --bg:#0f0f10;
  --panel:#1a1d22;
  --muted:#b0b7c3;
  --accent:#ff6b6b;
  --green:#0b6b5b;
}
*{box-sizing:border-box;font-family:'Inter',sans-serif;}
body{margin:0;background:var(--bg);color:#fff;line-height:1.5;}
.header{background:var(--green);padding:16px 24px;display:flex;justify-content:space-between;align-items:center;}
.header a{color:#fff;text-decoration:none;margin-left:12px;font-weight:600;}
.container{max-width:1000px;margin:30px auto;padding:0 20px;}
h2{margin-bottom:20px;}
.card{
  background:var(--panel);
  padding:18px;
  border-radius:12px;
  margin-bottom:18px;
  display:flex;
  gap:16px;
  align-items:center;
  box-shadow:0 4px 14px rgba(0,0,0,.4);
  transition:transform .2s, box-shadow .2s;
}
.card:hover{
  transform:translateY(-2px);
  box-shadow:0 6px 20px rgba(0,0,0,.5);
}
.card img{
  width:140px;
  height:90px;
  object-fit:cover;
  border-radius:8px;
}
.info{flex:1;}
.info h3{margin:0 0 6px;font-size:18px;}
.meta{color:var(--muted);font-size:13px;margin-bottom:6px;}
.price{font-weight:700;color:var(--accent);margin-top:5px;}
.status{
  font-size:13px;
  font-weight:600;
  padding:3px 10px;
  border-radius:8px;
  display:inline-block;
  margin-top:6px;
}
.status.pending{background:#3b2f00;color:#ffd166;}
.status.confirmed{background:#033b27;color:#95f3c2;}
.status.cancelled{background:#3b0f0f;color:#ffb3b3;}
.empty{color:var(--muted);text-align:center;padding:60px 0;}
.flash{background:#063c2d;color:#aef1d1;padding:10px;border-radius:6px;margin-bottom:16px;}
.actions{
  margin-top:10px;
  display:flex;
  flex-wrap:wrap;
  gap:8px;
}
.btn{
  text-decoration:none;
  font-weight:600;
  padding:7px 14px;
  border-radius:8px;
  display:inline-block;
  transition:.3s;
  font-size:14px;
}
.btn.cancel{background:#ff6b6b;color:#fff;border:none;}
.btn.pay{background:#007bff;color:#fff;}
.btn.exchange{background:#ffc107;color:#000;}
.btn.detail{background:#1f6f5f;color:#fff;}
.btn:hover{opacity:.9;}
.footer{text-align:center;margin-top:40px;color:var(--muted);font-size:14px;}
@media(max-width:640px){
  .card{flex-direction:column;align-items:flex-start;}
  .card img{width:100%;height:160px;}
  .actions{flex-direction:column;align-items:stretch;}
  .btn{width:100%;text-align:center;}
}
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

<div class="container">
  <h2>🎟️ Vé của tôi</h2>

  <?php if (isset($_SESSION['flash_message'])): ?>
    <div class="flash"><?= htmlspecialchars($_SESSION['flash_message']); unset($_SESSION['flash_message']); ?></div>
  <?php endif; ?>

  <?php if ($result && mysqli_num_rows($result) > 0): ?>
      <?php while($r = mysqli_fetch_assoc($result)): ?>
      <div class="card">
        <img src="<?= htmlspecialchars($r['image_url'] ?: 'https://images.unsplash.com/photo-1504805572947-34fad45aed93?w=800') ?>" alt="event">
        <div class="info">
          <h3><?= htmlspecialchars($r['event_title']) ?></h3>
          <div class="meta">
            📅 <?= date('d/m/Y', strtotime($r['event_date'])) ?> &nbsp; | &nbsp;
            📍 <?= htmlspecialchars($r['location']) ?> <br>
            Loại vé: <?= htmlspecialchars($r['ticket_type'] ?: '—') ?> &nbsp; | &nbsp;
            Số lượng: <?= (int)$r['quantity'] ?>
          </div>
          <div class="price">💰 <?= number_format($r['total_price'], 0, ',', '.') ?> ₫</div>
          <div class="status <?= htmlspecialchars($r['status']) ?>">
            <?= $r['status'] === 'pending' ? 'Đang chờ thanh toán' : ($r['status'] === 'confirmed' ? 'Đã xác nhận' : 'Đã huỷ') ?>
          </div>

          <?php if ($r['status'] !== 'cancelled'): ?>
          <div class="actions">
            <form action="cancelbooking.php" method="post" style="display:inline;">
              <input type="hidden" name="booking_id" value="<?= $r['booking_id'] ?>">
              <button type="submit" class="btn cancel">❌ Huỷ vé</button>
            </form>

            <?php if ($r['status'] === 'pending'): ?>
              <a href="payment.php?booking_id=<?= $r['booking_id'] ?>" class="btn pay">💳 Tiếp tục thanh toán</a>
            <?php endif; ?>

            <a href="exchange_ticket.php?booking_id=<?= $r['booking_id'] ?>" class="btn exchange">🔄 Đổi vé</a>
            <a href="event.php?id=<?= $r['event_id'] ?>" class="btn detail">📄 Chi tiết sự kiện</a>
          </div>
          <?php endif; ?>
        </div>
      </div>
      <?php endwhile; ?>
  <?php else: ?>
      <div class="empty">Bạn chưa đặt vé nào.</div>
  <?php endif; ?>

  <div class="footer">
    <a href="index.php" style="color:#61dafb;text-decoration:none;">← Quay lại trang chủ</a>
  </div>
</div>

</body>
</html>

<?php mysqli_close($conn); ?>
