<?php
session_start();
include '../config/config.php'; // Đảm bảo đường dẫn này chính xác

// Kiểm tra quyền truy cập Admin
if (!isset($_SESSION['admin']) || $_SESSION['admin'] !== true) {
    header('Location: dangnhap.php');
    exit;
}

if (!isset($_GET['email']) || empty($_GET['email'])) {
    $_SESSION['error_message'] = "Không có email khách hàng được cung cấp.";
    header('Location: index.php#customers-section'); // Quay lại trang admin
    exit;
}

$email = $_GET['email'];

// Bắt đầu Transaction để đảm bảo an toàn dữ liệu
$conn->begin_transaction();

try {
    // 1. Lấy tất cả MaDonHang của khách hàng này
    $sqlSelect = "SELECT MaDonHang FROM donhang WHERE email = ?";
    $stmtSelect = $conn->prepare($sqlSelect);
    $stmtSelect->bind_param("s", $email);
    $stmtSelect->execute();
    $result = $stmtSelect->get_result();

    $maDonHangList = [];
    while ($row = $result->fetch_assoc()) {
        $maDonHangList[] = $row['MaDonHang'];
    }
    
    $stmtSelect->close();

    if (count($maDonHangList) > 0) {
        // 2. Xóa tất cả ChiTietDonHang liên quan
        // (Vì database không thiết lập ON DELETE CASCADE, chúng ta phải xóa thủ công)
        
        $placeholders = implode(',', array_fill(0, count($maDonHangList), '?'));
        $types = str_repeat('i', count($maDonHangList));
        
        $sqlDeleteCT = "DELETE FROM chitietdonhang WHERE MaDonHang IN ($placeholders)";
        $stmtDeleteCT = $conn->prepare($sqlDeleteCT);
        $stmtDeleteCT->bind_param($types, ...$maDonHangList);
        $stmtDeleteCT->execute();
        $stmtDeleteCT->close();

        // 3. Xóa tất cả DonHang của khách hàng
        $sqlDeleteDH = "DELETE FROM donhang WHERE email = ?";
        $stmtDeleteDH = $conn->prepare($sqlDeleteDH);
        $stmtDeleteDH->bind_param("s", $email);
        $stmtDeleteDH->execute();
        $stmtDeleteDH->close();
    }

    // 4. Commit transaction
    $conn->commit();

    $_SESSION['success_message'] = "Đã xóa thành công khách hàng '$email' và tất cả đơn hàng liên quan.";

} catch (Exception $e) {
    // 5. Rollback nếu có lỗi
    $conn->rollback();
    $_SESSION['error_message'] = "Lỗi khi xóa khách hàng: " . $e->getMessage();
}

$conn->close();

// Quay lại trang admin và nhảy đến phần khách hàng
header('Location: admin.php#customers-section');
exit;
?>