<?php
/**
 * Đăng xuất người dùng:
 * - Hủy session hiện tại và quay về trang chủ
 */
session_start();
session_destroy();
header("Location: index.php");
echo "👋 Bạn đã đăng xuất.";

?>