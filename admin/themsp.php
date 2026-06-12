<?php
session_start();

include '../config/config.php';

// Kiểm tra quyền truy cập Admin
if (!isset($_SESSION['admin']) || $_SESSION['admin'] !== true) {
    header('Location: dangnhap.php');
    exit;
}

// Xử lý thêm sản phẩm
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $maDMuc = isset($_POST['maDMuc']) ? (int)$_POST['maDMuc'] : 0;
    $tieuDe = isset($_POST['tieuDe']) ? htmlspecialchars($_POST['tieuDe']) : '';
    $gia = isset($_POST['gia']) ? (float)$_POST['gia'] : 0;
    $giaGiam = isset($_POST['giaGiam']) && $_POST['giaGiam'] !== '' ? (float)$_POST['giaGiam'] : null;
    $moTa = isset($_POST['moTa']) ? htmlspecialchars($_POST['moTa']) : '';
    $ngayTao = date('Y-m-d');

    // Xử lý upload ảnh chính
    $hinhAnh = '';
    if (isset($_FILES['hinhAnh']) && $_FILES['hinhAnh']['error'] == 0) {
        $targetDir = "../imgs/";
        $fileName = basename($_FILES['hinhAnh']['name']);
        $targetFile = $targetDir . time() . '_' . $fileName;
        if (move_uploaded_file($_FILES['hinhAnh']['tmp_name'], $targetFile)) {
            $hinhAnh = basename($targetFile);
        }
    }

    // Thêm sản phẩm vào bảng sanpham
    if ($maDMuc > 0 && !empty($tieuDe) && $gia > 0 && !empty($hinhAnh)) {
        $sql = "INSERT INTO sanpham (MaDMuc, TieuDe, Gia, GiaGiam, Anh, MoTa, NgayTao, NgayCapNhat) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("isddssss", $maDMuc, $tieuDe, $gia, $giaGiam, $hinhAnh, $moTa, $ngayTao, $ngayTao);
        $stmt->execute();
        $maSP = $conn->insert_id; // Lấy MaSP vừa thêm
        $stmt->close();

        // Xử lý upload ảnh phụ
        if (isset($_FILES['anhPhu']) && !empty($_FILES['anhPhu']['name'][0])) {
            $files = $_FILES['anhPhu'];
            $fileCount = count($files['name']);
            for ($i = 0; $i < $fileCount; $i++) {
                if ($files['error'][$i] == 0) {
                    $fileName = time() . '_' . basename($files['name'][$i]);
                    $targetFile = $targetDir . $fileName;
                    if (move_uploaded_file($files['tmp_name'][$i], $targetFile)) {
                        $sql = "INSERT INTO dmucanh (MaSP, anhdmuc) VALUES (?, ?)";
                        $stmt = $conn->prepare($sql);
                        $stmt->bind_param("is", $maSP, $fileName);
                        $stmt->execute();
                        $stmt->close();
                    }
                }
            }
        }
    }

    $conn->close();
    header('Location: admin.php#products-section');
    exit;
}
?>