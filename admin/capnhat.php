<?php
session_start();


// Kiểm tra quyền truy cập Admin
if (!isset($_SESSION['admin']) || $_SESSION['admin'] !== true) {
    header('Location: dangnhap.php');
    exit;
}

include '../config/config.php';

$maDonHang = $_GET['id'];
$status = $_GET['status'];

$sql = "UPDATE donhang SET TrangThai = ? WHERE MaDonHang = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $status, $maDonHang);
$stmt->execute();

$conn->close();
header('Location: admin.php');
exit;
?>