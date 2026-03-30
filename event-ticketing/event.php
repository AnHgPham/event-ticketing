<?php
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
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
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
}

* {
  box-sizing: border-box;
  margin: 0;
  padding: 0;
}

body {
  font-family: 'Poppins', sans-serif;
  background: var(--bg);
  color: #fff;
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

.header {
  background: rgba(26, 29, 34, 0.9);
  backdrop-filter: blur(20px);
  padding: 20px 30px;
  color: #fff;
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

.header a {
  color: #fff;
  text-decoration: none;
  margin-left: 20px;
  font-weight: 500;
  padding: 8px 16px;
  border-radius: 25px;
  transition: all 0.3s ease;
  position: relative;
}

.header a:hover {
  background: var(--gradient-accent);
  transform: translateY(-2px);
  box-shadow: 0 8px 25px rgba(255,107,107,0.4);
}

.container {
  max-width: 1000px;
  margin: 40px auto;
  padding: 40px;
  background: var(--panel);
  backdrop-filter: blur(20px);
  border-radius: 25px;
  box-shadow: var(--shadow);
  border: 1px solid rgba(255,255,255,0.1);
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

.banner {
  width: 100%;
  height: 400px;
  object-fit: cover;
  border-radius: 20px;
  margin-bottom: 30px;
  box-shadow: var(--shadow);
  transition: transform 0.3s ease;
}

.banner:hover {
  transform: scale(1.02);
}

h1 {
  margin: 0 0 20px;
  font-size: 2.5rem;
  font-weight: 700;
  background: var(--gradient);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
  line-height: 1.2;
}

.meta {
  color: var(--muted);
  font-size: 1.1rem;
  margin-bottom: 30px;
  display: flex;
  align-items: center;
  gap: 20px;
  flex-wrap: wrap;
}

.meta-item {
  display: flex;
  align-items: center;
  gap: 8px;
  background: rgba(255,255,255,0.05);
  padding: 10px 15px;
  border-radius: 15px;
  backdrop-filter: blur(10px);
  border: 1px solid rgba(255,255,255,0.1);
}

.description {
  font-size: 1.1rem;
  line-height: 1.8;
  margin-bottom: 40px;
  color: #e6eef6;
}

.btn {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  background: var(--gradient-accent);
  color: #fff;
  text-decoration: none;
  padding: 18px 35px;
  border-radius: 25px;
  font-weight: 600;
  font-size: 1.1rem;
  transition: all 0.3s ease;
  box-shadow: 0 8px 25px rgba(255,107,107,0.3);
  border: none;
  cursor: pointer;
}

.btn:hover {
  transform: translateY(-3px);
  box-shadow: 0 15px 35px rgba(255,107,107,0.4);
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

.btn:active {
  transform: translateY(-1px);
}

/* Responsive */
@media (max-width: 768px) {
  .header {
    flex-direction: column;
    gap: 15px;
    padding: 15px 20px;
  }
  
  .container {
    margin: 20px;
    padding: 30px 20px;
  }
  
  h1 {
    font-size: 2rem;
  }
  
  .banner {
    height: 250px;
  }
  
  .meta {
    flex-direction: column;
    align-items: flex-start;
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
    <a href="mybookings.php">🎟 Vé của tôi</a>
    <a href="admin/admin_login.php" style="background: var(--gradient); color: #fff; padding: 8px 16px; border-radius: 25px; font-weight: 600; box-shadow: 0 8px 25px rgba(102,126,234,0.3);">👑 Admin</a>
  </div>
</div>

<div class="container">
  <img src="<?= htmlspecialchars($event['image_url'] ?: 'https://images.unsplash.com/photo-1504805572947-34fad45aed93?w=1200') ?>" class="banner" alt="<?= htmlspecialchars($event['title']) ?>">
  
  <h1><?= htmlspecialchars($event['title']) ?></h1>
  
  <div class="meta">
    <div class="meta-item">
      <span>📅</span>
      <span><?= date('d/m/Y H:i', strtotime($event['event_date'])) ?></span>
    </div>
    <div class="meta-item">
      <span>📍</span>
      <span><?= htmlspecialchars($event['location']) ?></span>
    </div>
  </div>
  
  <div class="description">
    <?= nl2br(htmlspecialchars($event['description'])) ?>
  </div>
  
  <a href="booking.php?event_id=<?= $event['id'] ?>" class="btn">
    🎟️ Đặt vé ngay
  </a>
</div>

</body>
</html>
