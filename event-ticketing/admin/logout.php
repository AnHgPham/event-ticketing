<?php
session_start();

// Xóa tất cả session
session_destroy();

// Redirect về trang login admin
header("Location: admin_login.php");
exit;
?>