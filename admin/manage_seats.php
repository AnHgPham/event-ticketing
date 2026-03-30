<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit;
}
include '../config/config.php';
mysqli_set_charset($conn, "utf8mb4");

$result = mysqli_query($conn, "SELECT * FROM seats ORDER BY seat_number ASC");
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <link rel="stylesheet" href="admin_style.css">

<meta charset="UTF-8">
<title>Quản lý ghế</title>
<style>
body {
    background: #0d0d0d;
    color: #00ffb3;
    font-family: Arial, sans-serif;
    text-align: center;
}
table {
    width: 80%;
    margin: 30px auto;
    border-collapse: collapse;
    background: #1a1a1a;
    border-radius: 10px;
}
th, td {
    padding: 10px;
    border-bottom: 1px solid #333;
}
th {
    background: #00cc99;
    color: black;
}
.status-booked {
    color: red;
}
.status-available {
    color: #00ff66;
}
a {
    color: #00ffff;
}
</style>
</head>
<body>

<h1>💺 Quản lý ghế ngồi</h1>

<table>
<tr>
    <th>ID</th>
    <th>Số ghế</th>
    <th>Trạng thái</th>
    <th>Hành động</th>
</tr>

<?php while ($row = mysqli_fetch_assoc($result)): ?>
<tr>
    <td><?= $row['id'] ?></td>
    <td><?= htmlspecialchars($row['seat_number']) ?></td>
    <td class="<?= $row['is_booked'] ? 'status-booked' : 'status-available' ?>">
        <?= $row['is_booked'] ? 'Đã đặt' : 'Còn trống' ?>
    </td>
    <td>
        <a href="#">🗑️ Xóa</a>
    </td>
</tr>
<?php endwhile; ?>
</table>

<p><a href="admin_dashboard.php">← Quay lại trang quản trị</a></p>

</body>
</html>
