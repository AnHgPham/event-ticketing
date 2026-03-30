<?php
session_start();
session_destroy();
header("Location: index.php");
echo "👋 Bạn đã đăng xuất.";

?>