<?php
session_start();
include '../config/config.php';

// Kiểm tra quyền truy cập Admin
if (!isset($_SESSION['admin']) || $_SESSION['admin'] !== true) {
    header('Location: dangnhap.php');
    exit;
}

// Kiểm tra ID đơn hàng
if (!isset($_GET['id']) || (int)$_GET['id'] <= 0) {
    die("Đơn hàng không hợp lệ!");
}

$maDonHang = (int)$_GET['id'];

// Lấy thông tin đơn hàng
$sql = "SELECT * FROM donhang WHERE MaDonHang = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $maDonHang);
$stmt->execute();
$donHang = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$donHang) {
    die("Đơn hàng không tồn tại!");
}

// Lấy chi tiết đơn hàng và lưu vào mảng
$sql = "SELECT c.*, s.TieuDe FROM chitietdonhang c 
        LEFT JOIN sanpham s ON c.MaSP = s.MaSP 
        WHERE c.MaDonHang = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $maDonHang);
$stmt->execute();
$chiTietResult = $stmt->get_result();

// Lưu dữ liệu chi tiết đơn hàng vào mảng
$chiTietDonHang = [];
while ($item = $chiTietResult->fetch_assoc()) {
    $chiTietDonHang[] = [
        'TieuDe' => htmlspecialchars($item['TieuDe']),
        'SoLuong' => $item['SoLuong'],
        'Gia' => $item['Gia'], // Sử dụng cột Gia thay vì DonGia
        'ThanhTien' => $item['SoLuong'] * $item['Gia'] // Tính thành tiền với Gia
    ];
}
$stmt->close();

// Tạo mã QR nếu trạng thái đơn hàng = 0 và phương thức thanh toán là chuyển khoản ngân hàng
$qrImageURL = null;
if ($donHang['TrangThai'] == 0 && $donHang['phuongThucThanhToan'] === 'Chuyển khoản ngân hàng') {
    $apiURL = "https://api.vietqr.io/v2/generate";

    $data = [
        "accountNo" => "1038842259", // Số tài khoản nhận
        "accountName" => "VANG DUY THUAN", // Tên tài khoản
        "acqId" => "970436", // Mã ngân hàng Vietcombank
        "amount" => (int)$donHang['TongTien'],
        "addInfo" => "ThanhToanDonHang" . $maDonHang,
        "template" => "compact2"
    ];

    $ch = curl_init($apiURL);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));

    $response = curl_exec($ch);
    curl_close($ch);

    $result = json_decode($response, true);

    if (isset($result['data']['qrDataURL'])) {
        $qrImageURL = $result['data']['qrDataURL'];
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hóa Đơn #<?php echo $maDonHang; ?> - Cái Tiệm Bánh</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            font-family: Arial, sans-serif;
            padding: 20px;
        }
        .invoice-box {
            max-width: 800px;
            margin: auto;
            padding: 30px;
            border: 1px solid #eee;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.15);
            font-size: 16px;
            line-height: 1.8; /* Tăng line-height */
            color: #555;
        }
        .invoice-box table {
            width: 100%;
            line-height: inherit;
            text-align: left;
            border-spacing: 0 8px; /* Thêm khoảng cách giữa các dòng */
            border-collapse: separate;
        }
        .invoice-box table td {
            padding: 12px 5px; /* Tăng padding trên dưới */
            vertical-align: top;
        }
        .invoice-box table tr.information table td {
            padding-bottom: 50px; /* Tăng khoảng cách phần thông tin */
        }
        .invoice-box table tr.heading td {
            background: #eee;
            border-bottom: 1px solid #ddd;
            font-weight: bold;
            padding: 15px 5px; /* Tăng padding cho phần heading */
        }
        .invoice-box table tr.item td {
            border-bottom: 1px solid #eee;
            padding: 12px 5px; /* Tăng padding cho các item */
        }
        .invoice-box table tr.total td {
            padding: 15px 5px; /* Tăng padding cho phần tổng */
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
        .highlight-text {
            color: #dc3545;
            font-weight: bold;
        }
        @media print {
            .no-print {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="invoice-box" id="invoice">
        <table cellpadding="0" cellspacing="0">
            <tr class="top">
                <td colspan="2">
                    <table>
                        <tr>
                            <td class="title" style="width: 50%;">
                                <img src="../imgs/logo.png" alt="Logo" style="max-width: 120px;">
                            </td>
                            <td style="text-align: right;">
                                Hóa Đơn #: <?php echo $maDonHang; ?><br>
                                Ngày: <?php echo $donHang['NgayDat']; ?>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>

            <tr class="information">
                <td colspan="2">
                    <table>
                        <tr>
                            <td>
                                Cái Tiệm Bánh<br>
                                123 Đường Bánh Ngọt, Quận 1<br>
                                TP. Hồ Chí Minh<br>
                                SĐT: (028) 1234-5678
                            </td>
                            <td>
                                Khách Hàng: <?php echo htmlspecialchars($donHang['TenKH']); ?><br>
                                Địa Chỉ: <?php echo htmlspecialchars($donHang['DiaChi']); ?><br>
                                SĐT: <?php echo htmlspecialchars($donHang['SDT']); ?><br>
                                Email: <?php echo htmlspecialchars($donHang['email']); ?><br>
                                Trạng Thái: <?php echo $donHang['TrangThai'] == 1 ? 'Đã xử lý' : 'Chờ xử lý'; ?>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>

            <tr class="heading">
                <td>Sản Phẩm</td>
                <td>Số Lượng</td>
                <td>Đơn Giá</td>
                <td>Thành Tiền</td>
            </tr>

            <?php if (empty($chiTietDonHang)): ?>
                <tr class="item">
                    <td colspan="4">Không có sản phẩm nào trong đơn hàng.</td>
                </tr>
            <?php else: ?>
                <?php 
                $totalQuantity = 0;
                foreach ($chiTietDonHang as $chiTiet): 
                    $totalQuantity += $chiTiet['SoLuong'];
                ?>
                    <tr class="item">
                        <td><?php echo $chiTiet['TieuDe']; ?></td>
                        <td><?php echo $chiTiet['SoLuong']; ?></td>
                        <td><?php echo number_format($chiTiet['Gia'], 0, ',', '.') . ' đ'; ?></td>
                        <td><?php echo number_format($chiTiet['ThanhTien'], 0, ',', '.') . ' đ'; ?></td>
                    </tr>
                <?php endforeach; ?>

                <tr class="total">
                    <td></td>
                    <td>Tổng:</td>
                    <td colspan="2"><?php echo $totalQuantity; ?></td>
                </tr>
                <tr class="total">
                    <td></td>
                    <td colspan="2">Tổng Cộng:</td>
                    <td><?php echo number_format($donHang['TongTien'], 0, ',', '.') . ' đ'; ?></td>
                </tr>
            <?php endif; ?>

            <?php if ($qrImageURL): ?>
                <tr>
                    <td colspan="4">
                        <div class="qrcode-container">
                            <h5>Thanh Toán Qua Vietcombank</h5>
                            <img src="<?php echo $qrImageURL; ?>" alt="VietQR" id="qrCodeImg">
                            <p>Quét mã để chuyển khoản <span class="highlight-text"><?php echo number_format($donHang['TongTien'], 0, ',', '.') . ' đ'; ?></span> đến <strong>Vietcombank - VANG DUY THUAN</strong>.</p>
                        </div>
                    </td>
                </tr>
            <?php endif; ?>
        </table>
    </div>
    <div class="text-center mt-4 no-print">
        <button onclick="window.print()" class="btn btn-primary"><i class="fas fa-print"></i> In Hóa Đơn</button>
        <button onclick="generatePDF()" class="btn btn-success"><i class="fas fa-download"></i> Lưu PDF</button>
        <a href="admin.php#products-section" class="btn btn-secondary">Quay Lại</a>
    </div>

    <!-- Tích hợp jsPDF và html2canvas -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script>
        const { jsPDF } = window.jspdf;

        async function generatePDF() {
            const element = document.getElementById('invoice');
            const canvas = await html2canvas(element, { scale: 2 });
            const imgData = canvas.toDataURL('image/png');
            
            const pdf = new jsPDF({
                orientation: 'portrait',
                unit: 'mm',
                format: 'a4'
            });

            const imgProps = pdf.getImageProperties(imgData);
            const pdfWidth = pdf.internal.pageSize.getWidth();
            const pdfHeight = (imgProps.height * pdfWidth) / imgProps.width;

            pdf.addImage(imgData, 'PNG', 0, 0, pdfWidth, pdfHeight);
            pdf.save(`HoaDon_${<?php echo $maDonHang; ?>}.pdf`);
        }
    </script>
</body>
</html>