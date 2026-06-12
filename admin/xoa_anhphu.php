<?php
session_start();

include '../config/config.php';

// Kiểm tra quyền truy cập Admin
if (!isset($_SESSION['admin']) || $_SESSION['admin'] !== true) {
    header('Location: dangnhap.php');
    exit;
}

// Xử lý xóa ảnh phụ
if (isset($_GET['id'])) {
    $maDMAnh = (int)$_GET['id'];
    if ($maDMAnh > 0) {
        // Lấy thông tin ảnh phụ để xóa file trên server
        $sql = "SELECT anhdmuc FROM dmucanh WHERE MaDMAnh = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $maDMAnh);
        $stmt->execute();
        $result = $stmt->get_result();
        $anhPhu = $result->fetch_assoc();
        $stmt->close();

        // Xóa file ảnh trên server
        if ($anhPhu && $anhPhu['anhdmuc'] && file_exists("../imgs/" . $anhPhu['anhdmuc'])) {
            unlink("../imgs/" . $anhPhu['anhdmuc']);
        }

        // Xóa ảnh phụ khỏi cơ sở dữ liệu
        $sql = "DELETE FROM dmucanh WHERE MaDMAnh = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $maDMAnh);
        $stmt->execute();
        $stmt->close();
    }
}

$conn->close();
header('Location: admin.php#products-section');
exit;
?>