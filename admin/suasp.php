<?php
session_start();

include '../config/config.php';

// Kiểm tra quyền truy cập Admin
if (!isset($_SESSION['admin']) || $_SESSION['admin'] !== true) {
    header('Location: dangnhap.php');
    exit;
}

// Xử lý sửa sản phẩm
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $maSP = isset($_POST['maSP']) ? (int)$_POST['maSP'] : 0;
    $maDMuc = isset($_POST['maDMuc']) ? (int)$_POST['maDMuc'] : 0;
    $tieuDe = isset($_POST['tieuDe']) ? htmlspecialchars($_POST['tieuDe']) : '';
    $gia = isset($_POST['gia']) ? (float)$_POST['gia'] : 0;
    $giaGiam = isset($_POST['giaGiam']) && $_POST['giaGiam'] !== '' ? (float)$_POST['giaGiam'] : null;
    $moTa = isset($_POST['moTa']) ? htmlspecialchars($_POST['moTa']) : '';
    $hinhAnhCu = isset($_POST['hinhAnhCu']) ? htmlspecialchars($_POST['hinhAnhCu']) : '';
    $ngayCapNhat = date('Y-m-d');

    // Xử lý upload ảnh mới (nếu có)
    $hinhAnh = $hinhAnhCu;
    if (isset($_FILES['hinhAnh']) && $_FILES['hinhAnh']['error'] == 0) {
        $targetDir = "../imgs/";
        $fileName = basename($_FILES['hinhAnh']['name']);
        $targetFile = $targetDir . time() . '_' . $fileName;
        if (move_uploaded_file($_FILES['hinhAnh']['tmp_name'], $targetFile)) {
            $hinhAnh = basename($targetFile);
            // Xóa ảnh cũ nếu cần
            if ($hinhAnhCu && file_exists("../imgs/" . $hinhAnhCu)) {
                unlink("../imgs/" . $hinhAnhCu);
            }
        }
    }

    if ($maSP > 0 && $maDMuc > 0 && !empty($tieuDe) && $gia > 0) {
        $sql = "UPDATE sanpham SET MaDMuc = ?, TieuDe = ?, Gia = ?, GiaGiam = ?, Anh = ?, MoTa = ?, NgayCapNhat = ? WHERE MaSP = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("isddsssi", $maDMuc, $tieuDe, $gia, $giaGiam, $hinhAnh, $moTa, $ngayCapNhat, $maSP);
        $stmt->execute();
        $stmt->close();
    }

    $conn->close();
    header('Location: admin.php#products-section');
    exit;
}
?>