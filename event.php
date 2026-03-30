<?php
/**
 * Trang chi tiết sự kiện:
 * - Lấy id sự kiện từ query string (?id=)
 * - Hiển thị banner, ngày, địa điểm, mô tả
 * - Nút "Đặt vé ngay" chuyển đến booking.php?event_id=
 */
session_start();
include 'config/config.php';

$event_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($event_id <= 0) die("ID sự kiện không hợp lệ.");

$event = $conn->query("SELECT * FROM events WHERE id=$event_id")->fetch_assoc();
if (!$event) die("Không tìm thấy sự kiện.");
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title><?= htmlspecialchars($event['title']) ?> - EventHub</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600&display=swap" rel="stylesheet">
<style>
body{margin:0;background:#0f0f10;color:#fff;font-family:'Inter',sans-serif;line-height:1.6;}
.container{max-width:900px;margin:40px auto;padding:20px;background:#1a1d22;border-radius:12px;box-shadow:0 6px 20px rgba(0,0,0,.4);}
.header{background:#0b6b5b;padding:16px 24px;display:flex;justify-content:space-between;align-items:center;}
.header a{color:#fff;text-decoration:none;margin-left:12px;font-weight:600}
img.banner{width:100%;height:340px;object-fit:cover;border-radius:10px;margin-bottom:20px;}
h1{margin:0 0 10px;}
.meta{color:#b0b7c3;font-size:14px;margin-bottom:10px;}
.btn{display:inline-block;margin-top:10px;background:#ff6b6b;color:#fff;text-decoration:none;padding:10px 16px;border-radius:8px;font-weight:600;}
.btn:hover{opacity:.9;}
</style>
</head>
<body>

<div class="header">
  <div><strong>EventHub</strong></div>
  <div>
    <a href="index.php">Trang chủ</a>
    <a href="mybookings.php">Vé của tôi</a>
  </div>
</div>

<div class="container">
  <img src="<?= htmlspecialchars($event['image_url'] ?: 'https://images.unsplash.com/photo-1504805572947-34fad45aed93?w=1200') ?>" class="banner" alt="">
  <h1><?= htmlspecialchars($event['title']) ?></h1>
  <div class="meta">
    📅 <?= date('d/m/Y', strtotime($event['event_date'])) ?> &nbsp; | &nbsp;
    📍 <?= htmlspecialchars($event['location']) ?>
  </div>
  <p><?= nl2br(htmlspecialchars($event['description'])) ?></p>
  <a href="booking.php?event_id=<?= $event['id'] ?>" class="btn">🎟️ Đặt vé ngay</a>
</div>

</body>
</html>
