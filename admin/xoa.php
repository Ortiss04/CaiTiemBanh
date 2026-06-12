<?php
session_start();
require_once '../config/config.php';

// Kiểm tra quyền truy cập Admin
if (!isset($_SESSION['admin']) || $_SESSION['admin'] !== true) {
    header('Location: dangnhap.php');
    exit;
}

// Kiểm tra tham số id (MaDonHang)
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: admin.php');
    exit;
}

$maDonHang = (int)$_GET['id'];

// Kết nối cơ sở dữ liệu


try {
    // Bắt đầu transaction để đảm bảo tính toàn vẹn dữ liệu
    $conn->begin_transaction();

    // Xóa chi tiết đơn hàng (hóa đơn) từ bảng chitietdonhang
    $sql = "DELETE FROM chitietdonhang WHERE MaDonHang = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $maDonHang);
    $stmt->execute();

    // Xóa đơn hàng từ bảng donhang
    $sql = "DELETE FROM donhang WHERE MaDonHang = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $maDonHang);
    $stmt->execute();

    // Commit transaction
    $conn->commit();

    // Đóng statement
    $stmt->close();
} catch (Exception $e) {
    // Nếu có lỗi, rollback transaction
    $conn->rollback();
    die("Lỗi khi xóa đơn hàng: " . $e->getMessage());
}

// Đóng kết nối
$conn->close();

// Chuyển hướng về trang admin.php
header('Location: admin.php');
exit;
?>