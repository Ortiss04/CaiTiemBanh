<?php
session_start();

ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', 'php_errors.log');

include '../config/config.php'; // đảm bảo đường dẫn đúng

if (!isset($_GET['id'])) {
    header("Location: admin.php");
    exit;
}

$maSP = intval($_GET['id']);

// ---------------- LẤY VÀ XOÁ ẢNH SẢN PHẨM ----------------
$sql = "SELECT Anh FROM sanpham WHERE MaSP = ?";
$stmt = $conn->prepare($sql);
if ($stmt) {
    $stmt->bind_param("i", $maSP);
    $stmt->execute();
    $stmt->bind_result($anh);
    if ($stmt->fetch()) {
        if (!empty($anh) && file_exists("../imgs/" . $anh)) {
            unlink("../imgs/" . $anh);
        }
    }
    $stmt->close();
}

// ---------------- LẤY VÀ XOÁ ẢNH TRONG DANH MỤC ẢNH ----------------
$sql = "SELECT anhdmuc FROM dmucanh WHERE MaSP = ?";
$stmt = $conn->prepare($sql);
if ($stmt) {
    $stmt->bind_param("i", $maSP);
    $stmt->execute();
    $stmt->bind_result($anhdmuc);
    while ($stmt->fetch()) {
        if (!empty($anhdmuc) && file_exists("../imgs/" . $anhdmuc)) {
            unlink("../imgs/" . $anhdmuc);
        }
    }
    $stmt->close();
}

// ---------------- XOÁ DỮ LIỆU LIÊN QUAN ----------------
$sql = "DELETE FROM dmucanh WHERE MaSP = ?";
$stmt = $conn->prepare($sql);
if ($stmt) {
    $stmt->bind_param("i", $maSP);
    $stmt->execute();
    $stmt->close();
}

$sql = "DELETE FROM sanpham WHERE MaSP = ?";
$stmt = $conn->prepare($sql);
if ($stmt) {
    $stmt->bind_param("i", $maSP);
    $stmt->execute();
    $stmt->close();
}

$conn->close();

// ---------------- CHUYỂN HƯỚNG ----------------
header("Location: admin.php");
exit;
?>
