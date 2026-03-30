<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
include 'config/config.php';
mysqli_set_charset($conn, "utf8mb4");

// Tự động sửa encoding nếu cần (chạy ngầm)
auto_fix_database_encoding($conn);

$flash_message = $_SESSION['flash_message'] ?? '';
if ($flash_message) unset($_SESSION['flash_message']);

$is_logged_in = isset($_SESSION['user_id']);
$user_name = auto_fix_encoding($_SESSION['user_name'] ?? '');

function has_column($conn, $col) {
    $res = mysqli_query($conn, "SHOW COLUMNS FROM `events` LIKE '" . mysqli_real_escape_string($conn, $col) . "'");
    return ($res && mysqli_num_rows($res) > 0);
}

$has_featured_col = has_column($conn, 'is_featured');
$has_special_col  = has_column($conn, 'is_special');
$has_price = has_column($conn, 'price');

$base_select = "id,title,image_url,event_date,location,description";
$select_with_price = $base_select . ",price";

$sql_hero = "SELECT id,title,image_url,event_date FROM events WHERE event_date >= NOW() ORDER BY event_date ASC LIMIT 6";
$sel = $has_price ? $select_with_price : $base_select;

$sql_row1 = "SELECT {$sel} FROM events WHERE event_date >= NOW() ORDER BY event_date ASC LIMIT 12";
$sql_row2 = "SELECT {$sel} FROM events WHERE event_date >= NOW() ORDER BY RAND() LIMIT 8";
$sql_row3 = "SELECT {$sel} FROM events WHERE event_date >= NOW() ORDER BY RAND() LIMIT 12";

$res_hero = mysqli_query($conn, $sql_hero);
$res_row1 = mysqli_query($conn, $sql_row1);
$res_row2 = mysqli_query($conn, $sql_row2);
$res_row3 = mysqli_query($conn, $sql_row3);

function hero_slide_html($row) {
    $img = $row['image_url'] ?: 'https://images.unsplash.com/photo-1504805572947-34fad45aed93?w=1400';
    $title = htmlspecialchars($row['title']);
    $date = $row['event_date'] ? date('d M Y', strtotime($row['event_date'])) : '';
    $id = (int)$row['id'];
    return "<div class='hero-slide' style='background-image:url(" . htmlspecialchars($img) . ")'>
                <div class='hero-center'>
                    <h1>{$title}</h1>
                    <div class='hero-sub'>{$date} <a class='hero-btn' href='booking.php?event_id={$id}'>Mua vé</a></div>
                </div>
            </div>";
}

function compact_card_html($row) {
    $img = $row['image_url'] ?: 'https://images.unsplash.com/photo-1542751371-adc38448a05e?w=800';
    $title = htmlspecialchars($row['title']);
    $date = $row['event_date'] ? date('d/m/Y', strtotime($row['event_date'])) : '';
    $loc = htmlspecialchars($row['location'] ?? '');
    
    // Lấy range giá từ ticket_types
    $event_id = (int)$row['id'];
    $price_range = get_price_range($event_id);
    
    $desc = strlen($row['description'] ?? '') ? htmlspecialchars(mb_substr($row['description'], 0, 120)) . '...' : '';
    $id = (int)$row['id'];

    return "<article class='grid-card'>
                <div class='gc-media'><img src='" . htmlspecialchars($img) . "' alt='" . htmlspecialchars($title) . "'></div>
                <div class='gc-body'>
                    <div class='gc-top'>
                        <h4 class='gc-title'>{$title}</h4>
                        <span class='gc-price'>{$price_range}</span>
                    </div>
                    <div class='gc-meta'>{$loc} &middot; {$date}</div>
                    <p class='gc-desc'>{$desc}</p>
                    <div class='gc-actions'>
                        <a href='" . ($GLOBALS['is_logged_in'] ? "booking.php?event_id={$id}" : "#") . "' class='btn btn-muave'>Mua vé</a>
                        <a href='event.php?id={$id}' class='link'>Chi tiết</a>
                    </div>
                    <!-- Debug info (chỉ hiển thị khi có lỗi) -->
                    <div style='font-size: 10px; color: #666; margin-top: 5px;'>" . debug_price_range($id) . "</div>
                </div>
            </article>";
}

// Function debug để xem giá trong database
function debug_price_range($event_id) {
    global $conn;
    
    $sql = "SELECT type_name, price FROM ticket_types WHERE event_id = $event_id ORDER BY price ASC";
    $result = mysqli_query($conn, $sql);
    
    $debug_info = "Event ID $event_id: ";
    if ($result && mysqli_num_rows($result) > 0) {
        $prices = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $prices[] = $row['type_name'] . '=' . number_format($row['price'], 0, ',', '.') . '₫';
        }
        $debug_info .= implode(', ', $prices);
    } else {
        $debug_info .= 'Không có ticket types';
    }
    
    return $debug_info;
}

// Function lấy range giá từ ticket_types
function get_price_range($event_id) {
    global $conn;
    
    $sql = "SELECT MIN(price) as min_price, MAX(price) as max_price FROM ticket_types WHERE event_id = $event_id";
    $result = mysqli_query($conn, $sql);
    
    if ($result && $row = mysqli_fetch_assoc($result)) {
        $min_price = (float)$row['min_price'];
        $max_price = (float)$row['max_price'];
        
        // Nếu không có ticket types
        if ($min_price === null || $max_price === null) {
            return 'Liên hệ';
        }
        
        if ($min_price == 0 && $max_price == 0) {
            return 'Miễn phí';
        } elseif ($min_price == $max_price) {
            return number_format($min_price, 0, ',', '.') . '₫';
        } else {
            return number_format($min_price, 0, ',', '.') . '₫ - ' . number_format($max_price, 0, ',', '.') . '₫';
        }
    }
    
    return 'Liên hệ';
}
?>
<!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8">
<title>EventHub — Trang chủ</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap&subset=vietnamese" rel="stylesheet">
<style>
:root{
  --bg: linear-gradient(135deg, #0f0f10 0%, #1a1d22 100%);
  --panel: rgba(26, 29, 34, 0.8);
  --muted: #aeb6c0;
  --accent: #ff6b6b;
  --primary: #667eea;
  --secondary: #764ba2;
  --gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  --gradient-accent: linear-gradient(135deg, #ff6b6b 0%, #ff8e53 100%);
  --shadow: 0 20px 40px rgba(0,0,0,0.3);
  --shadow-hover: 0 30px 60px rgba(0,0,0,0.4);
}
*{box-sizing:border-box;font-family:'Poppins',sans-serif}
body{
  margin:0;
  background: var(--bg);
  color:#e6eef6;
  min-height: 100vh;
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
  color:#fff;
  display:flex;
  justify-content:space-between;
  align-items:center;
  width:100%;
  max-width:1400px;
  border-radius:20px;
  margin:20px auto;
  border: 1px solid rgba(255,255,255,0.1);
  box-shadow: var(--shadow);
  position: sticky;
  top: 20px;
  z-index: 1000;
}
.header a{
  color:#fff;
  text-decoration:none;
  margin-left:20px;
  font-weight:500;
  padding: 8px 16px;
  border-radius: 25px;
  transition: all 0.3s ease;
  position: relative;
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
.container{max-width:1400px;width:100%;margin:40px auto;padding:0 20px}
.hero{
  height:500px;
  border-radius:25px;
  overflow:hidden;
  position:relative;
  background:#222;
  margin-bottom:50px;
  box-shadow: var(--shadow);
  border: 1px solid rgba(255,255,255,0.1);
}
.hero-slide{
  position:absolute;
  inset:0;
  background-size:cover;
  background-position:center;
  opacity:0;
  transition:opacity 1.2s ease-in-out;
}
.hero-slide.active{opacity:1}
.hero-slide::before {
  content: '';
  position: absolute;
  inset: 0;
  background: linear-gradient(45deg, rgba(0,0,0,0.6) 0%, rgba(0,0,0,0.3) 100%);
  z-index: 1;
}
.hero-center{
  position:absolute;
  left:50px;
  bottom:40px;
  color:#fff;
  max-width:60%;
  text-shadow:0 8px 24px rgba(0,0,0,.8);
  z-index: 2;
}
.hero-center h1{margin:0 0 8px;font-size:34px;font-weight:700}
.hero-sub{font-size:15px;opacity:.95}
.hero-btn{background:var(--accent);padding:8px 14px;border-radius:8px;color:#fff;text-decoration:none;margin-left:10px;font-weight:600}
.section{margin:12px 0 28px}
.section h3{color:#fff;margin:6px 0 16px;font-size:22px;font-weight:600;text-align:center}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:20px}
.grid-card{background:linear-gradient(180deg,rgba(255,255,255,0.02),transparent);border-radius:12px;overflow:hidden;display:flex;flex-direction:column;box-shadow:0 8px 24px rgba(0,0,0,.6);transition:transform .2s}
.grid-card:hover{transform:translateY(-3px)}
.gc-media img{width:100%;height:180px;object-fit:cover;display:block}
.gc-body{padding:14px;display:flex;flex-direction:column;gap:8px;flex:1}
.gc-top{display:flex;justify-content:space-between;align-items:center}
.gc-title{margin:0;font-size:16px;color:#fff;font-weight:600}
.gc-price{background:rgba(255,255,255,0.06);padding:6px 8px;border-radius:8px;font-weight:700;color:var(--accent);font-size:13px;white-space:nowrap}
.gc-meta{font-size:13px;color:var(--muted)}
.gc-desc{margin:6px 0 0;color:var(--muted);font-size:13px;line-height:1.4}
.gc-actions{display:flex;gap:10px;margin-top:auto;align-items:center}
.btn{background:var(--accent);padding:8px 12px;border-radius:8px;color:#fff;text-decoration:none;font-weight:600;cursor:pointer}
.link{color:var(--muted);text-decoration:none;font-size:13px}
.footer{height:60px;background:#060607;margin-top:40px;border-top:1px solid rgba(255,255,255,.03);width:100%}
.my-tickets{background:#1a1d22;padding:22px;border-radius:14px;margin-top:30px;text-align:center}
.my-tickets h3{margin-top:0;color:#fff}
.ticket-item{background:#111;padding:14px;border-radius:10px;display:flex;gap:14px;align-items:center;margin-bottom:10px;justify-content:center;max-width:650px;margin-inline:auto}
.ticket-item img{width:90px;height:70px;border-radius:6px;object-fit:cover}
.ticket-info{flex:1;text-align:left}
.ticket-info h4{margin:0 0 4px;font-size:15px}
.ticket-info p{margin:0;color:#aaa;font-size:13px}
.ticket-status{font-weight:600;font-size:13px}
.ticket-status.pending{color:#ffd166}
.ticket-status.confirmed{color:#8fffc1}
.ticket-status.cancelled{color:#ff8b8b}

/* Animations */
@keyframes slideInDown {
  from {
    opacity: 0;
    transform: translateY(-30px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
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

@keyframes pulse {
  0%, 100% {
    transform: scale(1);
  }
  50% {
    transform: scale(1.05);
  }
}

/* Section improvements */
.section h3 {
  background: var(--gradient);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
  font-size: 28px;
  font-weight: 700;
  margin: 40px 0 30px;
  text-align: center;
  position: relative;
}

.section h3::after {
  content: '';
  position: absolute;
  bottom: -10px;
  left: 50%;
  transform: translateX(-50%);
  width: 60px;
  height: 3px;
  background: var(--gradient-accent);
  border-radius: 2px;
}

/* Grid improvements */
.grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
  gap: 25px;
  margin: 30px 0;
}

/* Responsive */
@media (max-width: 768px) {
  .header {
    flex-direction: column;
    gap: 15px;
    padding: 15px 20px;
  }
  
  .hero {
    height: 400px;
  }
  
  .hero-center {
    left: 20px;
    bottom: 20px;
    max-width: 90%;
  }
  
  .grid {
    grid-template-columns: 1fr;
    gap: 20px;
  }
}
</style>
</head>
<body>

<div class="header">
  <div style="font-weight:700;display:flex;align-items:center;gap:30px;">
    <a href="index.php" style="font-size:24px;background: var(--gradient);-webkit-background-clip: text;-webkit-text-fill-color: transparent;background-clip: text;">🎵 EventHub</a>
    <?php if($is_logged_in): ?>
      <a href="mybookings.php" style="padding:10px 20px;background:var(--gradient-accent);border-radius:25px;box-shadow: 0 8px 25px rgba(255,107,107,0.3);">🎟 Vé của tôi</a>
    <?php endif; ?>
  </div>
  <div style="display:flex;align-items:center;gap:15px;">
    <?php if($is_logged_in): ?>
      <span style="font-size:14px;opacity:.9;background: rgba(255,255,255,0.1);padding: 8px 16px;border-radius: 20px;">👋 Xin chào, <?=htmlspecialchars($user_name)?></span>
      <a href="logout.php">🚪 Đăng xuất</a>
    <?php else: ?>
      <a href="login.php">🔑 Đăng nhập</a>
      <a href="register.php">📝 Đăng ký</a>
    <?php endif; ?>
    <a href="admin/admin_login.php" style="background: var(--gradient); color: #fff; padding: 8px 16px; border-radius: 25px; font-weight: 600; box-shadow: 0 8px 25px rgba(102,126,234,0.3);">👑 Admin</a>
  </div>
</div>

<div class="container">
  <?php if ($flash_message): ?>
    <div style="background: var(--gradient-accent);color:#fff;padding:20px;border-radius:15px;margin:30px 0;text-align:center;box-shadow: 0 10px 30px rgba(255,107,107,0.3);animation: slideInDown 0.6s ease-out;">
      <div style="font-size:18px;font-weight:600;">✨ <?=htmlspecialchars($flash_message)?></div>
    </div>
  <?php endif; ?>

  <div class="hero" id="hero">
    <?php
    if ($res_hero && mysqli_num_rows($res_hero)>0) {
        $i=0;
        while($h = mysqli_fetch_assoc($res_hero)){
            echo str_replace('class="hero-slide"', 'class="hero-slide'.($i===0?' active':'').'"', hero_slide_html($h));
            $i++;
        }
    } else {
        echo '<div class="hero-slide active" style="background:#333"><div class="hero-center"><h1>Không có sự kiện nổi bật</h1></div></div>';
    }
    ?>
  </div>

  <main>
    <section class="section">
      <h3>Sự kiện nổi bật</h3>
      <div class="grid">
        <?php
        if ($res_row1 && mysqli_num_rows($res_row1)>0) {
            while($r = mysqli_fetch_assoc($res_row1)) echo compact_card_html($r);
        } else echo '<div style="color:var(--muted)">Không có sự kiện.</div>';
        ?>
      </div>
    </section>

    <?php if ($is_logged_in): ?>
    <section class="my-tickets">
      <h3>🎟️ Vé của tôi</h3>
      <?php
      $uid = $_SESSION['user_id'];
      $my_tickets = $conn->query("SELECT b.id AS booking_id,e.title,e.image_url,b.status,b.total_price,b.created_at FROM bookings b JOIN events e ON b.event_id=e.id WHERE b.user_id=$uid ORDER BY b.created_at DESC LIMIT 3");
      if ($my_tickets && $my_tickets->num_rows>0):
        while($t=$my_tickets->fetch_assoc()):
      ?>
      <div class="ticket-item">
        <img src="<?=htmlspecialchars($t['image_url']?:'https://images.unsplash.com/photo-1504805572947-34fad45aed93?w=400')?>">
        <div class="ticket-info">
          <h4><?=htmlspecialchars($t['title'])?></h4>
          <p><?=number_format($t['total_price'],0,',','.')?> ₫ — <?=date('d/m/Y',strtotime($t['created_at']))?></p>
        </div>
        <span class="ticket-status <?=htmlspecialchars($t['status'])?>">
          <?php if($t['status']=='confirmed') echo '✅ Đã xác nhận';
                elseif($t['status']=='cancelled') echo '❌ Đã huỷ';
                else echo '⌛ Chờ thanh toán'; ?>
        </span>
      </div>
      <?php endwhile; ?>
      <div style="margin-top:10px;">
        <a href="mybookings.php" style="color:#61dafb;text-decoration:none;">→ Xem tất cả vé của tôi</a>
      </div>
      <?php else: ?>
        <p style="color:#aaa">Bạn chưa đặt vé nào.</p>
      <?php endif; ?>
    </section>
    <?php endif; ?>

    <section class="section">
      <h3>Dành cho bạn</h3>
      <div class="grid">
        <?php
        if ($res_row3 && mysqli_num_rows($res_row3)>0) {
            while($r = mysqli_fetch_assoc($res_row3)) echo compact_card_html($r);
        } else echo '<div style="color:var(--muted)">Không có gợi ý.</div>';
        ?>
      </div>
    </section>
  </main>
</div>

<div class="footer"></div>

<script>
(function(){
  const slides=document.querySelectorAll('.hero-slide');
  if(!slides.length)return;
  let idx=0;
  setInterval(()=>{slides[idx].classList.remove('active');idx=(idx+1)%slides.length;slides[idx].classList.add('active');},4500);
})();
</script>
<?php mysqli_close($conn); ?>
</body>
</html>
