<?php
session_start();

// Kiểm tra nếu không có mã đơn hàng, chuyển hướng về trang giỏ hàng
if (!isset($_GET['maDonHang'])) {
    header('Location: giohang.php');
    exit;
}

$maDonHang = $_GET['maDonHang'];

// Kết nối cơ sở dữ liệu
include 'config/config.php';

// Lấy thông tin đơn hàng
$sql = "SELECT * FROM donhang WHERE MaDonHang = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $maDonHang);
$stmt->execute();
$donHang = $stmt->get_result()->fetch_assoc();

// Kiểm tra nếu không tìm thấy đơn hàng
if (!$donHang) {
    die('Lỗi: Không tìm thấy đơn hàng với mã #' . $maDonHang);
}

// Lấy chi tiết đơn hàng
$sql = "SELECT ct.*, sp.TieuDe 
        FROM chitietdonhang ct 
        JOIN sanpham sp ON ct.MaSP = sp.MaSP 
        WHERE ct.MaDonHang = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $maDonHang);
$stmt->execute();
$chiTietDonHang = $stmt->get_result();

// Dùng link ảnh QR public (không cần cURL)
$qrImageURL = null;
if ($donHang['phuongThucThanhToan'] === 'Chuyển khoản ngân hàng') {
    $accountNo   = "1038842259"; // số tài khoản nhận
    $bankId      = "970436";     // mã ngân hàng Vietcombank
    $amount      = (int)$donHang['TongTien'];
    $addInfo     = "ThanhToanDonHang" . $maDonHang;

    // URL ảnh QR từ VietQR (không cần gọi API)
    $qrImageURL = "https://img.vietqr.io/image/{$bankId}-{$accountNo}-compact2.png?amount={$amount}&addInfo={$addInfo}";
}

$stmt->close();
$conn->close();
?>


<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Xác Nhận Đơn Hàng - Cái Tiệm Bánh</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="css/stylesp.css">
    <!-- Thêm CSS tùy chỉnh -->
    <style>
        body {
            background-color: #f8f9fa;
        }
        .confirmation-section {
            padding: 40px 0;
        }
        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            margin-bottom: 10px;
            padding: 0;
    
        }
        .card-header {
            background-color: #e9ecef;
            border-bottom: none;
            font-weight: bold;
            font-size: 1.25rem;
            padding: 15px 20px;
            border-radius: 10px 10px 0 0;
        }
        .card-body {
            padding: 20px;
        }
        .highlight-text {
            color: #dc3545;
            font-weight: bold;
        }
        .qrcode-container {
            text-align: center;
            margin-top: 20px;
        }
        .qrcode-container img {
            max-width: 220px;
            width: 100%;
        }
        .bank-info {
            margin-top: 20px;
            padding: 15px;
            background-color: #f1f3f5;
            border-radius: 5px;
        }
        .bank-info p {
            margin: 5px 0;
        }
        .copy-btn {
            cursor: pointer;
            color:rgb(24, 96, 32);
            font-size: 0.9rem;
        }
        .copy-btn:hover {
            text-decoration: underline;
        }
        .table {
            margin-bottom: 0;
        }
        .table th, .table td {
            vertical-align: middle;
        }
        @media (max-width: 768px) {
            .card-header {
                font-size: 1.1rem;
            }
            .card-body {
                padding: 1px;
            }
            .qrcode-container img {
                max-width: 180px;
            }
            .bank-info {
                font-size: 0.9rem;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-dark navbar-custom">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <img src="imgs/logo.png" alt="Logo" class="rounded-circle">
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav">
                    <li class="nav-item"><a class="nav-link" href="index.php">TRANG CHỦ</a></li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="menuBanhDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            MENU BÁNH
                        </a>
                        <ul class="dropdown-menu" aria-labelledby="menuBanhDropdown">
                            <li><a class="dropdown-item" href="Sweetbox.php">Sweetbox</a></li>
                            <li><a class="dropdown-item" href="Sweetinbox.php">Sweetin Bánh hộp thiếc cao cấp</a></li>
                            <li><a class="dropdown-item" href="Mousse.php">Bánh Mousse</a></li>
                            <li><a class="dropdown-item" href="Kembap.php">Bánh kem bắp</a></li>
                            <li><a class="dropdown-item" href="#">Bánh Healthy</a></li>
                            <li><a class="dropdown-item" href="FlanGato.php">Bánh Flan Gato</a></li>
                            <li><a class="dropdown-item" href="#">BÁNH QUÀ TẶNG</a></li>
                            <li>
                                <hr class="dropdown-divider" style="border-color: rgba(255,255,255,0.2);">
                            </li>
                        </ul>
                    </li>
                    <li class="nav-item"><a class="nav-link" href="#">KHÁCH HÀNG THÂN THIẾT</a></li>
                    <li class="nav-item"><a class="nav-link" href="#">GIAO HÀNG</a></li>
                    <li class="nav-item"><a class="nav-link" href="#">LIÊN HỆ</a></li>
                    <li class="nav-item"><a class="nav-link" href="#">TIN TỨC</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Xác nhận đơn hàng -->
    <section class="confirmation-section">
        <div class="container">
            <div class="row">
                <!-- Thông tin khách hàng - Cột trái -->
                <div class="col-md-6">
                    <div class="card h-100">
                        <div class="card-header">
                            Thông Tin Khách Hàng
                        </div>
                        <div class="card-body">
                            <ul class="list-unstyled">
                                <li><strong>Họ và tên:</strong> <?php echo htmlspecialchars($donHang['TenKH']); ?></li>
                                <li><strong>Email:</strong> <?php echo htmlspecialchars($donHang['email']); ?></li>
                                <li><strong>Số điện thoại:</strong> <?php echo htmlspecialchars($donHang['SDT']); ?></li>
                                <li><strong>Địa chỉ:</strong> <?php echo htmlspecialchars($donHang['DiaChi']); ?></li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- Mã đơn hàng và Thông tin giao hàng - Cột phải -->
                <div class="col-md-6">
                    <div class="card h-100">
                        <div class="card-header">
                            Thông Tin Đơn Hàng 
                        </div>
                        <div class="card-body d-flex flex-column justify-content-between">
                            <div class="order-success">
                                <p>Cảm ơn bạn đã đặt hàng tại <strong>Cái Tiệm Bánh</strong>.</p>
                                <p>Mã đơn hàng: <span class="highlight-text">#<?php echo $maDonHang; ?></span></p>
                            </div>
                            <div class="shipping-info mt-auto">
                                <ul class="list-unstyled mb-0">
                                    <li><strong>Phương thức thanh toán:</strong> <?php echo htmlspecialchars($donHang['phuongThucThanhToan']); ?></li>
                                    <li><strong>Ngày đặt hàng:</strong> <?php echo $donHang['NgayDat']; ?></li>
                                    <li><strong>Trạng thái:</strong> <?php echo $donHang['TrangThai'] == 0 ? 'Chờ xử lý' : 'Đã xử lý'; ?></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Chi tiết đơn hàng và thanh toán -->
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            Chi Tiết Đơn Hàng và Thanh Toán
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <!-- Chi tiết đơn hàng -->
                                <div class="col-md-7">
                                    <table class="table table-bordered">
                                        <thead>
                                            <tr>
                                                <th>Tên sản phẩm</th>
                                                <th>Giá</th>
                                                <th>Số lượng</th>
                                                <th>Tổng</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php while ($item = $chiTietDonHang->fetch_assoc()): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($item['TieuDe']); ?></td>
                                                    <td><?php echo number_format($item['Gia'], 0, ',', '.') . ' đ'; ?></td>
                                                    <td><?php echo $item['SoLuong']; ?></td>
                                                    <td><?php echo number_format($item['TongTien'], 0, ',', '.') . ' đ'; ?></td>
                                                </tr>
                                            <?php endwhile; ?>
                                            <tr>
                                                <td colspan="3" class="text-end"><strong>Tổng cộng:</strong></td>
                                                <td><strong class="highlight-text"><?php echo number_format($donHang['TongTien'], 0, ',', '.') . ' đ'; ?></strong></td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>

                                <!-- Thanh toán qua Vietcombank -->
                                <?php if ($donHang['phuongThucThanhToan'] === 'Chuyển khoản ngân hàng' && $qrImageURL): ?>
                                    <div class="col-md-5">
                                        <div class="qrcode-container">
                                            <h5>Thanh Toán Qua Vietcombank</h5>
                                            <img src="<?php echo $qrImageURL; ?>" alt="VietQR">
                                            <p>Quét mã để chuyển khoản <span class="highlight-text"><?php echo number_format($donHang['TongTien'], 0, ',', '.') . ' đ'; ?></span> đến <strong>Vietcombank - VANG DUY THUAN</strong>.</p>
                                            
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="text-end">
                <a href="index.php" class="btn btn-primary">Tiếp tục mua sắm</a>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer bg-dark text-white py-4">
        <div class="container">
            <p class="text-center mb-0">© 2025 Cái Tiệm Bánh. All rights reserved.</p>
        </div>
    </footer>

    <!-- JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function copyToClipboard(text) {
            navigator.clipboard.writeText(text).then(() => {
                alert('Đã sao chép: ' + text);
            }).catch(err => {
                console.error('Lỗi khi sao chép: ', err);
            });
        }
    </script>
</body>
</html>