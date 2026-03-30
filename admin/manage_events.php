<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit;
}
include '../config/config.php';
mysqli_set_charset($conn, "utf8mb4");

$result = mysqli_query($conn, "SELECT * FROM events ORDER BY date DESC");
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <link rel="stylesheet" href="admin_style.css">

<meta charset="UTF-8">
<title>Quản lý sự kiện</title>
<style>
body {
    background: #0e0e0e;
    color: #00ffcc;
    font-family: Arial, sans-serif;
    text-align: center;
}
table {
    width: 90%;
    margin: 30px auto;
    border-collapse: collapse;
    background: #1a1a1a;
    border-radius: 10px;
    overflow: hidden;
}
th, td {
    padding: 12px;
    border-bottom: 1px solid #333;
}
th {
    background: #00cc99;
    color: black;
}
a {
    color: #00ffff;
    text-decoration: none;
}
a:hover {
    text-decoration: underline;
}
</style>
</head>
<body>

<h1>📅 Quản lý sự kiện</h1>
<table>
<tr>
    <th>ID</th>
    <th>Tên sự kiện</th>
    <th>Ngày</th>
    <th>Địa điểm</th>
    <th>Hành động</th>
</tr>

<?php while ($row = mysqli_fetch_assoc($result)): ?>
<tr>
    <td><?= $row['id'] ?></td>
    <td><?= htmlspecialchars($row['event_name']) ?></td>
    <td><?= $row['date'] ?></td>
    <td><?= htmlspecialchars($row['location']) ?></td>
    <td>
        <a href="#">✏️ Sửa</a> | <a href="#">🗑️ Xóa</a>
    </td>
</tr>
<?php endwhile; ?>
</table>

<p><a href="admin_dashboard.php">← Quay lại trang quản trị</a></p>

</body>
</html>
