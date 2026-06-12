<?php
session_start();

// Debug: Kiểm tra session
if (session_status() !== PHP_SESSION_ACTIVE) {
    die("Session không hoạt động!");
}

include '../config/config.php';

// Kiểm tra quyền Admin
if (!isset($_SESSION['admin']) || $_SESSION['admin'] !== true) {
    header('Location: dangnhap.php');
    exit;
}

// --- PHẦN XỬ LÝ DỮ LIỆU ---

// 1. Lấy ID đơn hàng mới nhất
$sqlLatest = "SELECT MAX(MaDonHang) as max_id FROM donhang";
$resLatest = $conn->query($sqlLatest);
$rowLatest = $resLatest->fetch_assoc();
$currentMaxOrderId = $rowLatest['max_id'] ?? 0;

// 2. Lấy danh sách đơn hàng
$sql = "SELECT * FROM donhang ORDER BY NgayDat DESC";
$donHangResult = $conn->query($sql);

// 3. Lấy danh sách sản phẩm
$sql = "SELECT s.*, d.name AS DanhMuc FROM sanpham s LEFT JOIN danhmuc d ON s.MaDMuc = d.id ORDER BY s.MaSP DESC";
$sanPhamResult = $conn->query($sql);

// 4. Lấy danh mục
$sql = "SELECT * FROM danhmuc";
$danhMucResult = $conn->query($sql);

// 5. Lấy ảnh phụ
$anhPhuList = [];
$sql = "SELECT * FROM dmucanh ORDER BY MaSP, MaDMAnh";
$anhPhuResult = $conn->query($sql);
while ($anhPhu = $anhPhuResult->fetch_assoc()) {
    $anhPhuList[$anhPhu['MaSP']][] = $anhPhu;
}

// 6. Thống kê khách hàng
$sql = "SELECT MAX(TenKH) AS TenKH, email, MAX(SDT) AS SDT, COUNT(MaDonHang) AS SoDonHang, SUM(TongTien) AS TongTienDaChi FROM donhang GROUP BY email ORDER BY TongTienDaChi DESC";
$khachHangResult = $conn->query($sql);

// 7. Thống kê doanh thu tổng quan
$today = date('Y-m-d');
$month = date('Y-m');
$year = date('Y');

$sqlRevenueToday = "SELECT SUM(TongTien) as revenue FROM donhang WHERE DATE(NgayDat) = '$today' AND TrangThai = 1";
$sqlRevenueMonth = "SELECT SUM(TongTien) as revenue FROM donhang WHERE DATE_FORMAT(NgayDat, '%Y-%m') = '$month' AND TrangThai = 1";
$sqlRevenueYear = "SELECT SUM(TongTien) as revenue FROM donhang WHERE YEAR(NgayDat) = '$year' AND TrangThai = 1";

$revenueToday = $conn->query($sqlRevenueToday)->fetch_assoc()['revenue'] ?? 0;
$revenueMonth = $conn->query($sqlRevenueMonth)->fetch_assoc()['revenue'] ?? 0;
$revenueYear = $conn->query($sqlRevenueYear)->fetch_assoc()['revenue'] ?? 0;

// 8. Thống kê theo danh mục (Dùng cho cả Bảng và Biểu đồ Tròn)
$sqlStatCategory = "SELECT d.id AS IDDanhMuc, d.name AS TenDanhMuc, 
                    COUNT(DISTINCT s.MaSP) AS TongSanPham, 
                    COALESCE(SUM(CASE WHEN dh.TrangThai = 1 THEN ct.SoLuong ELSE 0 END), 0) AS SoLuongDaBan, 
                    COALESCE(SUM(CASE WHEN dh.TrangThai = 1 THEN ct.SoLuong * ct.Gia ELSE 0 END), 0) AS DoanhThuDanhMuc 
                    FROM danhmuc d 
                    LEFT JOIN sanpham s ON d.id = s.MaDMuc 
                    LEFT JOIN chitietdonhang ct ON s.MaSP = ct.MaSP 
                    LEFT JOIN donhang dh ON ct.MaDonHang = dh.MaDonHang 
                    GROUP BY d.id, d.name 
                    ORDER BY DoanhThuDanhMuc DESC";
$statCategoryResult = $conn->query($sqlStatCategory);

// --- XỬ LÝ DỮ LIỆU CHO BIỂU ĐỒ & BẢNG ---
$tableDataCategories = []; // Dữ liệu để hiển thị bảng
$catChartLabels = [];      // Nhãn cho biểu đồ tròn
$catChartData = [];        // Số liệu cho biểu đồ tròn

if ($statCategoryResult->num_rows > 0) {
    while($row = $statCategoryResult->fetch_assoc()) {
        $tableDataCategories[] = $row;
        // Chỉ đưa vào biểu đồ nếu có doanh thu > 0
        if ($row['DoanhThuDanhMuc'] > 0) {
            $catChartLabels[] = $row['TenDanhMuc'];
            $catChartData[] = $row['DoanhThuDanhMuc'];
        }
    }
}

// 9. Lấy chi tiết doanh thu từng sản phẩm (Accordion)
$productDetailsByCat = [];
$sqlProdDetails = "SELECT s.MaDMuc, s.TieuDe, s.Anh, 
                   COALESCE(SUM(CASE WHEN dh.TrangThai = 1 THEN ct.SoLuong ELSE 0 END), 0) AS DaBan,
                   COALESCE(SUM(CASE WHEN dh.TrangThai = 1 THEN ct.SoLuong * ct.Gia ELSE 0 END), 0) AS DoanhThuSP
                   FROM sanpham s
                   LEFT JOIN chitietdonhang ct ON s.MaSP = ct.MaSP
                   LEFT JOIN donhang dh ON ct.MaDonHang = dh.MaDonHang
                   GROUP BY s.MaSP, s.MaDMuc, s.TieuDe, s.Anh
                   ORDER BY DoanhThuSP DESC";
$resProdDetails = $conn->query($sqlProdDetails);
while($row = $resProdDetails->fetch_assoc()) {
    $productDetailsByCat[$row['MaDMuc']][] = $row;
}

// 10. Lấy sản phẩm cho modal thêm đơn
$sqlAllProducts = "SELECT MaSP, TieuDe, Gia FROM sanpham ORDER BY TieuDe";
$allProductsResult = $conn->query($sqlAllProducts);

// 11. Dữ liệu cho biểu đồ Doanh thu 7 ngày gần nhất (Bar Chart)
$chartLabels = [];
$chartData = [];
// Lấy 7 ngày gần nhất
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $chartLabels[] = date('d/m', strtotime($date));
    
    // Query tổng tiền theo ngày (chỉ đơn thành công)
    $sqlDate = "SELECT SUM(TongTien) as Total FROM donhang WHERE DATE(NgayDat) = '$date' AND TrangThai = 1";
    $resDate = $conn->query($sqlDate);
    $rowDate = $resDate->fetch_assoc();
    $chartData[] = $rowDate['Total'] ?? 0;
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Cái Tiệm Bánh</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        body { background-color: #f8f9fa; }
        .sidebar {
            min-height: 100vh;
            background-color: #343a40;
            color: white;
            padding-top: 20px;
            position: sticky;
            top: 0;
        }
        .sidebar a {
            color: white;
            padding: 12px 20px;
            display: block;
            text-decoration: none;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .sidebar a:hover { background-color: #495057; }
        .content { padding: 20px; }
        
        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }
        .card-header {
            background-color: #e9ecef;
            font-weight: bold;
            font-size: 1.1rem;
            color: #333;
        }
        .highlight-text {
            color: #dc3545;
            font-weight: bold;
            font-size: 1.5rem;
        }
        
        .product-img, .sub-img { width: 50px; height: 50px; object-fit: cover; border-radius: 5px; margin-right: 5px; }
        
        @keyframes bell-ring {
            0% { transform: rotate(0); } 10% { transform: rotate(30deg); } 30% { transform: rotate(-28deg); } 50% { transform: rotate(34deg); } 70% { transform: rotate(-32deg); } 90% { transform: rotate(30deg); } 100% { transform: rotate(0); }
        }
        .bell-active { color: red; animation: bell-ring 1s infinite; }

        .notification-dropdown { width: 300px; max-height: 400px; overflow-y: auto; }
        
        .collapse-row { background-color: #f8f9fa; }
        .collapse-inner-table th { font-size: 0.9rem; background-color: #e2e3e5; }
        .collapse-inner-table td { font-size: 0.9rem; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-2 sidebar">
                <h4 class="text-center mb-4 py-2 border-bottom">Admin Panel</h4>
                <a href="../index.php"><i class="fas fa-home me-2"></i> Trang Chủ</a>
                <a href="#dashboard-section"><i class="fas fa-chart-line me-2"></i> Thống Kê</a>
                <a href="#orders-section"><i class="fas fa-receipt me-2"></i> Đơn Hàng <span id="new-order-badge" class="badge bg-danger float-end" style="display:none">New</span></a>
                <a href="#products-section"><i class="fas fa-box me-2"></i> Sản Phẩm</a>
                <a href="#customers-section"><i class="fas fa-users me-2"></i> Khách Hàng</a>
                <a href="dangxuat.php" class="text-danger mt-4 border-0"><i class="fas fa-sign-out-alt me-2"></i> Đăng Xuất</a>
            </div>

            <div class="col-md-10 content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Quản Lý Cửa Hàng</h2>
                    
                    <div class="dropdown">
                        <button class="btn btn-outline-secondary position-relative" type="button" id="dropdownMenuButton1" data-bs-toggle="dropdown" aria-expanded="false" onclick="clearBadge()">
                            <i class="fas fa-bell" id="notif-icon"></i>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" id="notif-badge" style="display:none;">!</span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end notification-dropdown" id="notification-list" aria-labelledby="dropdownMenuButton1">
                            <li><span class="dropdown-item text-center small text-muted">Đang tải...</span></li>
                        </ul>
                    </div>
                </div>

                <div id="dashboard-section" class="row">
                    <div class="col-md-4">
                        <div class="card text-center">
                            <div class="card-header">Doanh Thu Hôm Nay</div>
                            <div class="card-body">
                                <h5 class="highlight-text"><?php echo number_format($revenueToday, 0, ',', '.') . ' đ'; ?></h5>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card text-center">
                            <div class="card-header">Doanh Thu Tháng Này</div>
                            <div class="card-body">
                                <h5 class="highlight-text"><?php echo number_format($revenueMonth, 0, ',', '.') . ' đ'; ?></h5>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card text-center">
                            <div class="card-header">Doanh Thu Năm Này</div>
                            <div class="card-body">
                                <h5 class="highlight-text"><?php echo number_format($revenueYear, 0, ',', '.') . ' đ'; ?></h5>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card mt-2 mb-4" id="orders-section">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-receipt me-2"></i> Danh Sách Đơn Hàng</span>
                        <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#addOrderModal">
                            <i class="fas fa-plus"></i> Thêm Đơn
                        </button>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>Mã</th>
                                        <th>Khách Hàng</th>
                                        <th>Tổng Tiền</th>
                                        <th>Ngày Đặt</th>
                                        <th>Trạng Thái</th>
                                        <th>Hành Động</th>
                                    </tr>
                                </thead>
                                <tbody id="orders-table-body">
                                    <?php while ($donHang = $donHangResult->fetch_assoc()): ?>
                                        <tr class="<?php echo ($donHang['TrangThai'] == 0) ? 'table-warning' : ''; ?>">
                                            <td>#<?php echo $donHang['MaDonHang']; ?></td>
                                            <td><?php echo htmlspecialchars($donHang['TenKH']); ?></td>
                                            <td class="fw-bold"><?php echo number_format($donHang['TongTien'], 0, ',', '.') . ' đ'; ?></td>
                                            <td><?php echo date('d/m/Y H:i', strtotime($donHang['NgayDat'])); ?></td>
                                            <td>
                                                <?php if ($donHang['TrangThai'] == 0): ?>
                                                    <span class="badge bg-warning text-dark">Chờ xử lý</span>
                                                <?php elseif ($donHang['TrangThai'] == -1): ?>
                                                    <span class="badge bg-danger">Đã hủy</span>
                                                <?php else: ?>
                                                    <span class="badge bg-success">Đã xử lý</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <a href="xem.php?id=<?php echo $donHang['MaDonHang']; ?>" class="btn btn-info btn-sm text-white"><i class="fas fa-eye"></i></a>
                                                <?php if ($donHang['TrangThai'] == 0): ?>
                                                    <a href="capnhat.php?id=<?php echo $donHang['MaDonHang']; ?>&status=1" class="btn btn-success btn-sm"><i class="fas fa-check"></i></a>
                                                <?php endif; ?>
                                                <a href="inhoadon.php?id=<?php echo $donHang['MaDonHang']; ?>" class="btn btn-secondary btn-sm" target="_blank"><i class="fas fa-print"></i></a>
                                                <a href="xoa.php?id=<?php echo $donHang['MaDonHang']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Xóa đơn hàng này?');"><i class="fas fa-trash"></i></a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="row mt-2">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header bg-info text-white">
                                <i class="fas fa-chart-pie me-2"></i> Thống Kê Chi Tiết Theo Danh Mục
                            </div>
                            <div class="card-body">
                                <table class="table table-hover table-bordered mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Tên Danh Mục</th>
                                            <th class="text-center">Số Món</th>
                                            <th class="text-center">Đã Bán</th>
                                            <th class="text-end">Doanh Thu</th>
                                            <th class="text-end" style="width: 15%;">Tỷ Trọng</th>
                                            <th class="text-center">Chi Tiết</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($tableDataCategories)):
                                            $totalRevenueAll = 0;
                                            foreach ($tableDataCategories as $row) { $totalRevenueAll += $row['DoanhThuDanhMuc']; }
                                            
                                            foreach ($tableDataCategories as $stat): 
                                                $catId = $stat['IDDanhMuc'];
                                                $percent = ($totalRevenueAll > 0) ? ($stat['DoanhThuDanhMuc'] / $totalRevenueAll) * 100 : 0; 
                                        ?>
                                            <tr>
                                                <td><strong><?php echo htmlspecialchars($stat['TenDanhMuc']); ?></strong></td>
                                                <td class="text-center"><?php echo $stat['TongSanPham']; ?></td>
                                                <td class="text-center"><?php echo $stat['SoLuongDaBan']; ?></td>
                                                <td class="text-end fw-bold text-success"><?php echo number_format($stat['DoanhThuDanhMuc'], 0, ',', '.'); ?> đ</td>
                                                <td class="text-end">
                                                    <div class="d-flex align-items-center justify-content-end">
                                                        <span class="me-2 small"><?php echo number_format($percent, 1); ?>%</span>
                                                        <div class="progress" style="width: 50px; height: 6px;">
                                                            <div class="progress-bar bg-success" style="width: <?php echo $percent; ?>%"></div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="text-center">
                                                    <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#cat-detail-<?php echo $catId; ?>">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                            
                                            <tr class="collapse-row">
                                                <td colspan="6" class="p-0 border-0">
                                                    <div class="collapse" id="cat-detail-<?php echo $catId; ?>">
                                                        <div class="p-3">
                                                            <h6 class="text-muted mb-2"><i class="fas fa-level-down-alt me-2"></i>Chi tiết: <strong><?php echo htmlspecialchars($stat['TenDanhMuc']); ?></strong></h6>
                                                            <table class="table table-sm table-bordered collapse-inner-table bg-white">
                                                                <thead><tr><th>Hình Ảnh</th><th>Tên Bánh</th><th class="text-center">SL Đã Bán</th><th class="text-end">Doanh Thu</th></tr></thead>
                                                                <tbody>
                                                                    <?php if (isset($productDetailsByCat[$catId])): foreach ($productDetailsByCat[$catId] as $prod): ?>
                                                                        <tr>
                                                                            <td style="width: 60px;"><img src="../imgs/<?php echo htmlspecialchars($prod['Anh']); ?>" style="width:40px;height:40px;object-fit:cover;border-radius:4px;"></td>
                                                                            <td><?php echo htmlspecialchars($prod['TieuDe']); ?></td>
                                                                            <td class="text-center"><?php echo $prod['DaBan']; ?></td>
                                                                            <td class="text-end text-success"><?php echo number_format($prod['DoanhThuSP'], 0, ',', '.'); ?> đ</td>
                                                                        </tr>
                                                                    <?php endforeach; else: ?><tr><td colspan="4" class="text-center text-muted">Chưa có sản phẩm nào.</td></tr><?php endif; ?>
                                                                </tbody>
                                                            </table>
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; else: ?>
                                            <tr><td colspan="6" class="text-center">Chưa có dữ liệu</td></tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row mt-4 mb-4">
                    <div class="col-md-8">
                        <div class="card h-100 shadow-sm">
                            <div class="card-header bg-primary text-white">
                                <i class="fas fa-chart-bar me-2"></i> Xu Hướng Doanh Thu (7 Ngày Gần Nhất)
                            </div>
                            <div class="card-body">
                                <canvas id="revenueChart" style="max-height: 300px;"></canvas>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="card h-100 shadow-sm">
                            <div class="card-header bg-warning text-dark">
                                <i class="fas fa-chart-pie me-2"></i> Tỷ Trọng Doanh Thu
                            </div>
                            <div class="card-body d-flex justify-content-center align-items-center">
                                <div style="width: 100%; max-width: 250px;">
                                    <canvas id="categoryChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card mt-4" id="products-section">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-box me-2"></i> Quản Lý Sản Phẩm</span>
                        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addProductModal"><i class="fas fa-plus"></i> Thêm SP</button>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>ID</th>
                                        <th>Ảnh</th>
                                        <th>Ảnh Phụ</th>
                                        <th>Tên Sản Phẩm</th>
                                        <th>Danh Mục</th>
                                        <th>Giá</th>
                                        <th>Hành Động</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($sanPham = $sanPhamResult->fetch_assoc()): ?>
                                        <tr>
                                            <td>#<?php echo $sanPham['MaSP']; ?></td>
                                            <td><img src="../imgs/<?php echo htmlspecialchars($sanPham['Anh']); ?>" class="product-img"></td>
                                            <td>
                                                <div class="d-flex flex-wrap" style="gap:2px">
                                                <?php if (isset($anhPhuList[$sanPham['MaSP']])) {
                                                    foreach ($anhPhuList[$sanPham['MaSP']] as $anhPhu) {
                                                        echo '<div style="position:relative;display:inline-block"><img src="../imgs/' . htmlspecialchars($anhPhu['anhdmuc']) . '" class="sub-img" style="width:30px;height:30px"><a href="xoa_anhphu.php?id='.$anhPhu['MaDMAnh'].'" class="text-danger" style="position:absolute;top:-5px;right:-5px;background:white;border-radius:50%;width:15px;height:15px;text-align:center;line-height:15px;font-size:10px;border:1px solid red" onclick="return confirm(\'Xóa?\')">x</a></div>';
                                                    }
                                                } ?>
                                                </div>
                                            </td>
                                            <td><?php echo htmlspecialchars($sanPham['TieuDe']); ?></td>
                                            <td><?php echo htmlspecialchars($sanPham['DanhMuc']); ?></td>
                                            <td class="fw-bold"><?php echo number_format($sanPham['Gia'], 0, ',', '.'); ?></td>
                                            <td>
                                                <button class="btn btn-warning btn-sm edit-product-btn" 
                                                        data-id="<?php echo $sanPham['MaSP']; ?>" 
                                                        data-madmuc="<?php echo $sanPham['MaDMuc']; ?>"
                                                        data-tieude="<?php echo htmlspecialchars($sanPham['TieuDe']); ?>" 
                                                        data-gia="<?php echo $sanPham['Gia']; ?>" 
                                                        data-giagiam="<?php echo $sanPham['GiaGiam'] ?? ''; ?>" 
                                                        data-hinhanh="<?php echo htmlspecialchars($sanPham['Anh']); ?>" 
                                                        data-mota="<?php echo htmlspecialchars($sanPham['MoTa']); ?>" 
                                                        data-bs-toggle="modal" data-bs-target="#editProductModal"><i class="fas fa-edit"></i></button>
                                                <a href="xoasp.php?id=<?php echo $sanPham['MaSP']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Xóa sản phẩm này?');"><i class="fas fa-trash"></i></a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="card mt-4 mb-5" id="customers-section">
                    <div class="card-header"><i class="fas fa-users me-2"></i> Khách Hàng VIP</div>
                    <div class="card-body">
                        <table class="table table-bordered table-striped">
                            <thead class="table-light"><tr><th>Tên KH</th><th>Email</th><th>SĐT</th><th>Số Đơn</th><th>Chi Tiêu</th><th>Hành Động</th></tr></thead>
                            <tbody>
                                <?php if ($khachHangResult->num_rows > 0): while ($khachHang = $khachHangResult->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($khachHang['TenKH']); ?></td>
                                        <td><?php echo htmlspecialchars($khachHang['email']); ?></td>
                                        <td><?php echo htmlspecialchars($khachHang['SDT']); ?></td>
                                        <td class="text-center"><?php echo $khachHang['SoDonHang']; ?></td>
                                        <td class="fw-bold text-success"><?php echo number_format($khachHang['TongTienDaChi'], 0, ',', '.') . ' đ'; ?></td>
                                        <td><a href="xoa_khachhang.php?email=<?php echo urlencode($khachHang['email']); ?>" class="btn btn-outline-danger btn-sm" onclick="return confirm('CẢNH BÁO: Xóa khách hàng sẽ xóa TOÀN BỘ đơn hàng liên quan. Chắc chắn?');"><i class="fas fa-trash"></i> Xóa</a></td>
                                    </tr>
                                <?php endwhile; else: ?><tr><td colspan="6" class="text-center">Chưa có dữ liệu</td></tr><?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="toast-container position-fixed bottom-0 end-0 p-3">
        <div id="newOrderToast" class="toast" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="toast-header bg-success text-white">
                <i class="fas fa-bell me-2"></i> <strong class="me-auto">Thông Báo</strong> <small>Mới</small>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast"></button>
            </div>
            <div class="toast-body">Có đơn hàng mới! Danh sách đã được cập nhật.</div>
        </div>
    </div>
    <audio id="notificationSound" src="https://assets.mixkit.co/active_storage/sfx/2869/2869-preview.mp3" preload="auto"></audio>

    <div class="modal fade" id="addProductModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog"><div class="modal-content"><div class="modal-header"><h5 class="modal-title">Thêm Sản Phẩm</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><form action="themsp.php" method="POST" enctype="multipart/form-data"><div class="mb-3"><label class="form-label">Danh Mục</label><select class="form-control" name="maDMuc" required><?php while ($danhMuc = $danhMucResult->fetch_assoc()): ?><option value="<?php echo $danhMuc['id']; ?>"><?php echo htmlspecialchars($danhMuc['name']); ?></option><?php endwhile; $danhMucResult->data_seek(0); ?></select></div><div class="mb-3"><label class="form-label">Tên SP</label><input type="text" class="form-control" name="tieuDe" required></div><div class="row"><div class="col-6 mb-3"><label class="form-label">Giá</label><input type="number" class="form-control" name="gia" required></div><div class="col-6 mb-3"><label class="form-label">Giá Giảm</label><input type="number" class="form-control" name="giaGiam"></div></div><div class="mb-3"><label class="form-label">Hình Ảnh</label><input type="file" class="form-control" name="hinhAnh" accept="image/*" required></div><div class="mb-3"><label class="form-label">Ảnh Phụ</label><input type="file" class="form-control" name="anhPhu[]" accept="image/*" multiple></div><div class="mb-3"><label class="form-label">Mô Tả</label><textarea class="form-control" name="moTa" rows="3" required></textarea></div><button type="submit" class="btn btn-primary w-100">Thêm Mới</button></form></div></div></div></div>
    
    <div class="modal fade" id="editProductModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog"><div class="modal-content"><div class="modal-header"><h5 class="modal-title">Sửa Sản Phẩm</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><form action="suasp.php" method="POST" enctype="multipart/form-data"><input type="hidden" id="editMaSP" name="maSP"><div class="mb-3"><label class="form-label">Danh Mục</label><select class="form-control" id="editMaDMuc" name="maDMuc" required><?php while ($danhMuc = $danhMucResult->fetch_assoc()): ?><option value="<?php echo $danhMuc['id']; ?>"><?php echo htmlspecialchars($danhMuc['name']); ?></option><?php endwhile; $danhMucResult->data_seek(0); ?></select></div><div class="mb-3"><label class="form-label">Tên SP</label><input type="text" class="form-control" id="editTieuDe" name="tieuDe" required></div><div class="row"><div class="col-6 mb-3"><label class="form-label">Giá</label><input type="number" class="form-control" id="editGia" name="gia" required></div><div class="col-6 mb-3"><label class="form-label">Giá Giảm</label><input type="number" class="form-control" id="editGiaGiam" name="giaGiam"></div></div><div class="mb-3"><label class="form-label">Hình Ảnh (Chỉ chọn nếu đổi)</label><input type="file" class="form-control" id="editHinhAnh" name="hinhAnh" accept="image/*"><input type="hidden" id="editHinhAnhCu" name="hinhAnhCu"></div><div class="mb-3"><label class="form-label">Thêm Ảnh Phụ</label><input type="file" class="form-control" name="anhPhu[]" accept="image/*" multiple></div><div class="mb-3"><label class="form-label">Mô Tả</label><textarea class="form-control" id="editMoTa" name="moTa" rows="3" required></textarea></div><button type="submit" class="btn btn-warning w-100">Cập Nhật</button></form></div></div></div></div>

    <div class="modal fade" id="addOrderModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-lg"><div class="modal-content"><div class="modal-header"><h5 class="modal-title">Tạo Đơn Hàng</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><form action="them_donhang.php" method="POST"><div class="row"><div class="col-md-6 mb-2"><label class="form-label">Tên KH</label><input type="text" class="form-control" name="TenKH" required></div><div class="col-md-6 mb-2"><label class="form-label">Email</label><input type="email" class="form-control" name="email" required></div><div class="col-md-6 mb-2"><label class="form-label">SĐT</label><input type="text" class="form-control" name="SDT" required></div><div class="col-md-6 mb-2"><label class="form-label">Địa Chỉ</label><input type="text" class="form-control" name="DiaChi" required></div></div><h6 class="text-primary mt-3">Chọn Sản Phẩm</h6><div class="mb-3 p-2 border rounded" style="max-height: 250px; overflow-y: auto;"><?php if ($allProductsResult->num_rows > 0): while ($product = $allProductsResult->fetch_assoc()): ?><div class="d-flex justify-content-between align-items-center mb-2 border-bottom pb-1"><label class="form-label mb-0 w-75"><?php echo htmlspecialchars($product['TieuDe']); ?> <span class="text-success fw-bold">(<?php echo number_format($product['Gia'], 0, ',', '.'); ?> đ)</span></label><input type="number" class="form-control form-control-sm w-25" name="quantity[<?php echo $product['MaSP']; ?>]" min="0" value="0" placeholder="SL"></div><?php endwhile; $allProductsResult->data_seek(0); endif; ?></div><button type="submit" class="btn btn-success w-100 mt-3">Tạo Đơn</button></form></div></div></div></div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function loadNotifications() {
            fetch('api_get_notifications.php').then(response => response.text()).then(html => {
                document.getElementById('notification-list').innerHTML = html;
            });
        }
        loadNotifications();
        function clearBadge() {
            document.getElementById('notif-icon').classList.remove('bell-active');
            document.getElementById('notif-badge').style.display = 'none';
        }
        
        // Modal Sửa Sản Phẩm
        document.querySelectorAll('.edit-product-btn').forEach(button => {
            button.addEventListener('click', function () {
                document.getElementById('editMaSP').value = this.dataset.id;
                document.getElementById('editMaDMuc').value = this.dataset.madmuc;
                document.getElementById('editTieuDe').value = this.dataset.tieude;
                document.getElementById('editGia').value = this.dataset.gia;
                document.getElementById('editGiaGiam').value = this.dataset.giagiam;
                document.getElementById('editHinhAnhCu').value = this.dataset.hinhanh;
                document.getElementById('editMoTa').value = this.dataset.mota;
            });
        });

        // Polling Đơn Hàng Mới
        let currentMaxOrderId = <?php echo $currentMaxOrderId; ?>;
        function checkNewOrder() {
            fetch('api_check_order.php').then(response => response.json()).then(data => {
                if (data.max_id > currentMaxOrderId) {
                    document.getElementById('notificationSound').play().catch(e => console.log("Audio failed:", e));
                    const toast = new bootstrap.Toast(document.getElementById('newOrderToast'));
                    toast.show();
                    document.getElementById('notif-icon').classList.add('bell-active');
                    document.getElementById('notif-badge').style.display = 'block';
                    document.getElementById('new-order-badge').style.display = 'inline-block';
                    loadNotifications();
                    fetch('api_get_orders.php').then(res => res.text()).then(html => {
                        document.getElementById('orders-table-body').innerHTML = html;
                        currentMaxOrderId = data.max_id;
                    });
                }
            }).catch(error => console.error('Error polling:', error));
        }
        setInterval(checkNewOrder, 5000);

        // --- CHART.JS CONFIGURATION ---
        // 1. Bar Chart: Doanh thu 7 ngày
        const ctxRev = document.getElementById('revenueChart').getContext('2d');
        new Chart(ctxRev, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($chartLabels); ?>,
                datasets: [{
                    label: 'Doanh thu (VNĐ)',
                    data: <?php echo json_encode($chartData); ?>,
                    backgroundColor: 'rgba(54, 162, 235, 0.7)',
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 1,
                    borderRadius: 5
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: { 
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) { return value.toLocaleString('vi-VN') + ' đ'; }
                        }
                    }
                }
            }
        });

        // 2. Doughnut Chart: Tỷ trọng danh mục
        const ctxCat = document.getElementById('categoryChart').getContext('2d');
        new Chart(ctxCat, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode($catChartLabels); ?>,
                datasets: [{
                    data: <?php echo json_encode($catChartData); ?>,
                    backgroundColor: [
                        '#4e73df', '#1cc88a', '#36b9cc', '#f6c23e', '#e74a3b', '#858796', '#5a5c69'
                    ],
                    hoverOffset: 10
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom' }
                }
            }
        });
    </script>
</body>
</html>