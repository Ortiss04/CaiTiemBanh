<?php
session_start();
include '../config/config.php'; // Đảm bảo đường dẫn này chính xác

// Kiểm tra quyền truy cập Admin
if (!isset($_SESSION['admin']) || $_SESSION['admin'] !== true) {
    // Nếu không phải admin, có thể chuyển hướng hoặc báo lỗi
    die("Bạn không có quyền truy cập.");
}

// Kiểm tra nếu là phương thức POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // 1. Lấy thông tin khách hàng từ form
    $TenKH = $_POST['TenKH'] ?? '';
    $email = $_POST['email'] ?? '';
    $SDT = $_POST['SDT'] ?? '';
    $DiaChi = $_POST['DiaChi'] ?? '';
    $GhiChu = $_POST['GhiChu'] ?? '';
    $TrangThai = (int)($_POST['TrangThai'] ?? 0);
    $phuongThucThanhToan = $_POST['phuongThucThanhToan'] ?? 'Tiền mặt';
    
    // 2. Lấy danh sách sản phẩm và số lượng
    $quantities = $_POST['quantity'] ?? [];
    
    // Lọc ra các sản phẩm có số lượng > 0
    $selectedProducts = [];
    foreach ($quantities as $MaSP => $SoLuong) {
        $SoLuong = (int)$SoLuong;
        if ($SoLuong > 0) {
            $selectedProducts[$MaSP] = $SoLuong;
        }
    }

    // 3. Kiểm tra xem có sản phẩm nào được chọn không
    if (empty($selectedProducts)) {
        $_SESSION['error_message'] = "Lỗi: Bạn chưa chọn sản phẩm nào hoặc số lượng không hợp lệ.";
        header('Location: index.php');
        exit;
    }

    // Bắt đầu Transaction
    $conn->begin_transaction();

    try {
        $totalOrderAmount = 0;
        $productDetails = [];

        // 4. Lấy giá và tính tổng tiền
        $sqlGetPrice = "SELECT Gia FROM sanpham WHERE MaSP = ?";
        $stmtGetPrice = $conn->prepare($sqlGetPrice);

        foreach ($selectedProducts as $MaSP => $SoLuong) {
            $stmtGetPrice->bind_param("i", $MaSP);
            $stmtGetPrice->execute();
            $result = $stmtGetPrice->get_result();
            
            if ($row = $result->fetch_assoc()) {
                $Gia = (int)$row['Gia'];
                $itemTotal = $Gia * $SoLuong;
                $totalOrderAmount += $itemTotal;
                
                // Lưu lại để insert vào chitietdonhang
                $productDetails[] = [
                    'MaSP' => $MaSP,
                    'SoLuong' => $SoLuong,
                    'Gia' => $Gia,
                    'TongTien' => $itemTotal
                ];
            }
        }
        $stmtGetPrice->close();

        // 5. Insert vào bảng 'donhang'
        $sqlOrder = "INSERT INTO donhang (TenKH, email, SDT, DiaChi, GhiChu, NgayDat, TrangThai, TongTien, phuongThucThanhToan) VALUES (?, ?, ?, ?, ?, NOW(), ?, ?, ?)";
        $stmtOrder = $conn->prepare($sqlOrder);
        $stmtOrder->bind_param("sssssids", $TenKH, $email, $SDT, $DiaChi, $GhiChu, $TrangThai, $totalOrderAmount, $phuongThucThanhToan);
        
        if (!$stmtOrder->execute()) {
            throw new Exception("Lỗi khi tạo đơn hàng: " . $stmtOrder->error);
        }
        
        $MaDonHang = $conn->insert_id; // Lấy MaDonHang vừa tạo
        $stmtOrder->close();

        // 6. Insert vào bảng 'chitietdonhang'
        $sqlDetail = "INSERT INTO chitietdonhang (MaDonHang, MaSP, Gia, SoLuong, TongTien) VALUES (?, ?, ?, ?, ?)";
        $stmtDetail = $conn->prepare($sqlDetail);
        
        foreach ($productDetails as $item) {
            $stmtDetail->bind_param(
                "iiiii",
                $MaDonHang,
                $item['MaSP'],
                $item['Gia'],
                $item['SoLuong'],
                $item['TongTien']
            );
            
            if (!$stmtDetail->execute()) {
                throw new Exception("Lỗi khi thêm chi tiết đơn hàng: " . $stmtDetail->error);
            }
        }
        $stmtDetail->close();

        // 7. Commit transaction
        $conn->commit();
        $_SESSION['success_message'] = "Đã thêm thành công đơn hàng mới (Mã: #$MaDonHang).";

    } catch (Exception $e) {
        // 8. Rollback nếu có lỗi
        $conn->rollback();
        $_SESSION['error_message'] = "Không thể thêm đơn hàng: " . $e->getMessage();
    }

    $conn->close();
    header('Location: admin.php');
    exit;

} else {
    // Nếu không phải POST, quay về trang chủ
    header('Location:admin.php');
    exit;
}
?>