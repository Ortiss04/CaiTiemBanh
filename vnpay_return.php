<?php
session_start();
require_once("config_vnpay.php");
include 'config/config.php'; // Kết nối CSDL

$vnp_SecureHash = $_GET['vnp_SecureHash'];
$inputData = array();
foreach ($_GET as $key => $value) {
    if (substr($key, 0, 4) == "vnp_") {
        $inputData[$key] = $value;
    }
}

unset($inputData['vnp_SecureHash']);
ksort($inputData);
$i = 0;
$hashdata = "";
foreach ($inputData as $key => $value) {
    if ($i == 1) {
        $hashdata .= '&' . urlencode($key) . "=" . urlencode($value);
    } else {
        $hashdata .= urlencode($key) . "=" . urlencode($value);
        $i = 1;
    }
}

$secureHash = hash_hmac('sha512', $hashdata, $vnp_HashSecret);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <title>Kết quả thanh toán VNPAY</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <div class="card shadow">
            <div class="card-header bg-primary text-white">
                <h4>Kết quả thanh toán</h4>
            </div>
            <div class="card-body text-center">
                <?php
                // Kiểm tra tính toàn vẹn dữ liệu
                if ($secureHash == $vnp_SecureHash) {
                    if ($_GET['vnp_ResponseCode'] == '00') {
                        // --- THANH TOÁN THÀNH CÔNG ---
                        $maDonHang = $_GET['vnp_TxnRef']; // Lấy mã đơn hàng
                        
                        // CẬP NHẬT TRẠNG THÁI ĐƠN HÀNG TRONG DATABASE
                        // Giả sử TrangThai = 1 là "Đã thanh toán"
                        $sql = "UPDATE donhang SET TrangThai = 1 WHERE MaDonHang = ?";
                        $stmt = $conn->prepare($sql);
                        $stmt->bind_param("i", $maDonHang);
                        $stmt->execute();
                        
                        echo "<div class='alert alert-success'>
                                <i class='fas fa-check-circle'></i> Giao dịch thành công!<br>
                                Đơn hàng #$maDonHang đã được thanh toán.
                              </div>";
                        echo "<a href='index.php' class='btn btn-primary'>Về trang chủ</a>";
                    } else {
                        // --- GIAO DỊCH THẤT BẠI ---
                        echo "<div class='alert alert-danger'>Giao dịch không thành công. Mã lỗi: " . $_GET['vnp_ResponseCode'] . "</div>";
                        echo "<a href='thanhtoan.php' class='btn btn-warning'>Thử lại</a>";
                    }
                } else {
                    echo "<div class='alert alert-danger'>Chuữ ký không hợp lệ!</div>";
                }
                ?>
            </div>
        </div>
    </div>
</body>
</html>