<?php
session_start();

// Kiểm tra quyền truy cập Admin
if (!isset($_SESSION['admin']) || $_SESSION['admin'] !== true) {
    header('Location: dangnhap.php');
    exit;
}

include '../config/config.php';

$maDonHang = $_GET['id'];

// Lấy thông tin đơn hàng
$sql = "SELECT * FROM donhang WHERE MaDonHang = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $maDonHang);
$stmt->execute();
$donHang = $stmt->get_result()->fetch_assoc();

if (!$donHang) {
    die('Không tìm thấy đơn hàng.');
}

// Lấy chi tiết đơn hàng
$sql = "SELECT ct.*, sp.TieuDe FROM chitietdonhang ct JOIN sanpham sp ON ct.MaSP = sp.MaSP WHERE ct.MaDonHang = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $maDonHang);
$stmt->execute();
$chiTietResult = $stmt->get_result();

$conn->close();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hóa Đơn #<?php echo $maDonHang; ?> - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; }
        .content { padding: 20px; }
        .card { border: none; border-radius: 10px; box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1); }
        .card-header { background-color: #e9ecef; font-weight: bold; font-size: 1.25rem; }
        .highlight-text { color: #dc3545; font-weight: bold; }
    </style>
</head>
<body>
    <div class="container content">
        <h1 class="mb-4">Hóa Đơn #<?php echo $maDonHang; ?></h1>
        <div class="card">
            <div class="card-header">Thông Tin Đơn Hàng</div>
            <div class="card-body">
                <ul class="list-unstyled">
                    <li><strong>Mã Đơn Hàng:</strong> #<?php echo $maDonHang; ?></li>
                    <li><strong>Khách Hàng:</strong> <?php echo htmlspecialchars($donHang['TenKH']); ?></li>
                    <li><strong>Email:</strong> <?php echo htmlspecialchars($donHang['email']); ?></li>
                    <li><strong>Số Điện Thoại:</strong> <?php echo htmlspecialchars($donHang['SDT']); ?></li>
                    <li><strong>Địa Chỉ:</strong> <?php echo htmlspecialchars($donHang['DiaChi']); ?></li>
                    <li><strong>Phương Thức Thanh Toán:</strong> <?php echo htmlspecialchars($donHang['phuongThucThanhToan']); ?></li>
                    <li><strong>Ngày Đặt:</strong> <?php echo $donHang['NgayDat']; ?></li>
                    <li><strong>Trạng Thái:</strong> <?php echo $donHang['TrangThai'] == 0 ? 'Chờ xử lý' : 'Đã xử lý'; ?></li>
                </ul>
            </div>
        </div>

        <div class="card">
            <div class="card-header">Chi Tiết Đơn Hàng</div>
            <div class="card-body">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>Tên Sản Phẩm</th>
                            <th>Giá</th>
                            <th>Số Lượng</th>
                            <th>Tổng</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $totalQuantity = 0;
                        while ($item = $chiTietResult->fetch_assoc()): 
                            $totalQuantity += $item['SoLuong'];
                        ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['TieuDe']); ?></td>
                                <td><?php echo number_format($item['Gia'], 0, ',', '.') . ' đ'; ?></td>
                                <td><?php echo $item['SoLuong']; ?></td>
                                <td><?php echo number_format($item['TongTien'], 0, ',', '.') . ' đ'; ?></td>
                            </tr>
                        <?php endwhile; ?>
                        <tr>
                            <td colspan="2" class="text-end"><strong>Tổng Số Lượng:</strong></td>
                            <td><strong><?php echo $totalQuantity; ?></strong></td>
                            <td></td>
                        </tr>
                        <tr>
                            <td colspan="3" class="text-end"><strong>Tổng Cộng:</strong></td>
                            <td><strong class="highlight-text"><?php echo number_format($donHang['TongTien'], 0, ',', '.') . ' đ'; ?></strong></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="text-end">
            <a href="admin.php" class="btn btn-primary">Quay Lại</a>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>