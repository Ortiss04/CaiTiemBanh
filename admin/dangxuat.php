<?php
session_start();

// Xóa session
session_destroy();

// Chuyển hướng về trang đăng nhập
header('Location: ../index.php');
exit;
?>