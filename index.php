<?php
/**
 * Trang chủ: hiển thị sự kiện, hero slider, danh sách gợi ý và phần "Vé của tôi" nếu đã đăng nhập
 *
 * Luồng chính:
 * - Kết nối CSDL, đọc flash message (nếu có)
 * - Kiểm tra cột động của bảng events (ví dụ có cột price hay không)
 * - Truy vấn 3 nhóm sự kiện để hiển thị lưới thẻ
 * - Hero slider tự động chuyển slide mỗi 4.5s (JS cuối file)
 * - Nếu đã đăng nhập: show 3 vé gần nhất ở mục "Vé của tôi"
 */
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
include 'config/config.php';
mysqli_set_charset($conn, "utf8mb4");

$flash_message = $_SESSION['flash_message'] ?? '';
if ($flash_message) unset($_SESSION['flash_message']);

$is_logged_in = isset($_SESSION['user_id']);
$user_name = $_SESSION['user_name'] ?? '';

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
    $price = isset($row['price']) && $row['price'] !== null && $row['price'] !== ''
        ? number_format((float)$row['price'], 0, ',', '.') . 'đ'
        : 'Miễn phí';
    $desc = strlen($row['description'] ?? '') ? htmlspecialchars(mb_substr($row['description'], 0, 120)) . '...' : '';
    $id = (int)$row['id'];

    return "<article class='grid-card'>
                <div class='gc-media'><img src='" . htmlspecialchars($img) . "' alt='" . htmlspecialchars($title) . "'></div>
                <div class='gc-body'>
                    <div class='gc-top'>
                        <h4 class='gc-title'>{$title}</h4>
                        <span class='gc-price'>{$price}</span>
                    </div>
                    <div class='gc-meta'>{$loc} &middot; {$date}</div>
                    <p class='gc-desc'>{$desc}</p>
                    <div class='gc-actions'>
                        <a href='" . ($GLOBALS['is_logged_in'] ? "booking.php?event_id={$id}" : "#") . "' class='btn btn-muave'>Mua vé</a>
                        <a href='event.php?id={$id}' class='link'>Chi tiết</a>
                    </div>
                </div>
            </article>";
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
  --bg:#0f0f10;
  --panel:#0b1220;
  --muted:#aeb6c0;
  --accent:#ff6b6b;
}
*{box-sizing:border-box;font-family:'Poppins',sans-serif}
body{margin:0;background:var(--bg);color:#e6eef6;display:flex;flex-direction:column;align-items:center}
.header{
  background:#0b6b5b;
  padding:14px 26px;
  color:#fff;
  display:flex;
  justify-content:space-between;
  align-items:center;
  box-shadow:0 2px 8px rgba(0,0,0,.5);
  width:100%;
  max-width:1300px;
  border-radius:0 0 10px 10px;
}
.header a{
  color:#fff;text-decoration:none;font-weight:600;transition:.2s;
}
.header a:hover{background:rgba(255,255,255,0.2);border-radius:8px}
.container{max-width:1100px;width:100%;margin:26px auto;padding:0 18px}
.hero{height:380px;border-radius:14px;overflow:hidden;position:relative;background:#222;margin-bottom:30px}
.hero-slide{position:absolute;inset:0;background-size:cover;background-position:center;opacity:0;transition:opacity .6s}
.hero-slide.active{opacity:1}
.hero-center{position:absolute;left:40px;bottom:28px;color:#fff;max-width:55%;text-shadow:0 8px 24px rgba(0,0,0,.7)}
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
.gc-price{background:rgba(255,255,255,0.06);padding:6px 8px;border-radius:8px;font-weight:700;color:var(--accent)}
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
</style>
</head>
<body>

<div class="header">
  <div style="font-weight:700;display:flex;align-items:center;gap:20px;">
    <a href="index.php" style="font-size:18px;">EventHub</a>
    <?php if($is_logged_in): ?>
      <a href="mybookings.php" style="padding:6px 12px;background:rgba(255,255,255,0.12);border-radius:8px;">🎟 Vé của tôi</a>
    <?php endif; ?>
  </div>
  <div style="display:flex;align-items:center;gap:12px;">
    <?php if($is_logged_in): ?>
      <span style="font-size:14px;opacity:.9;">Xin chào, <?=htmlspecialchars($user_name)?></span>
      <a href="logout.php">Đăng xuất</a>
    <?php else: ?>
      <a href="login.php">Đăng nhập</a>
      <a href="register.php">Đăng ký</a>
    <?php endif; ?>
  </div>
</div>

<div class="container">
  <?php if ($flash_message): ?>
    <div style="background:#05281e;border:1px solid rgba(255,255,255,.02);color:#bdebd4;padding:10px;border-radius:6px;margin:14px 0;text-align:center">
      <?=htmlspecialchars($flash_message)?>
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
