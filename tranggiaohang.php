<?php
session_start();
include 'config/config.php'; // Đảm bảo đường dẫn này chính xác

$orders = []; // Mảng để chứa các đơn hàng
$isLoggedIn = false;
$customer_email = '';

// Kiểm tra xem khách hàng đã đăng nhập chưa
// (Giả định email được lưu trong session khi đăng nhập)
if (isset($_SESSION['email'])) {
    $isLoggedIn = true;
    $customer_email = $_SESSION['email'];

    // 1. Lấy thông tin đơn hàng và chi tiết sản phẩm
    // THAY ĐỔI 1: Thêm "dh.DiaChi" vào câu SELECT
    $sql = "SELECT 
                dh.MaDonHang, 
                dh.NgayDat, 
                dh.TongTien, 
                dh.TrangThai,
                dh.DiaChi, 
                ct.MaSP,
                ct.SoLuong,
                ct.Gia AS GiaLucMua,
                sp.TieuDe AS TenSP,
                sp.Anh AS AnhSP
            FROM donhang dh
            JOIN chitietdonhang ct ON dh.MaDonHang = ct.MaDonHang
            JOIN sanpham sp ON ct.MaSP = sp.MaSP
            WHERE dh.email = ?
            ORDER BY dh.NgayDat DESC, dh.MaDonHang DESC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $customer_email);
    $stmt->execute();
    $result = $stmt->get_result();

    // 2. Nhóm các sản phẩm lại theo từng đơn hàng
    while ($row = $result->fetch_assoc()) {
        $maDonHang = $row['MaDonHang'];
        
        // Nếu đơn hàng này chưa được thêm vào mảng, tạo mới
        if (!isset($orders[$maDonHang])) {
            // THAY ĐỔI 2: Thêm "DiaChi" vào mảng $orders
            $orders[$maDonHang] = [
                'NgayDat'   => $row['NgayDat'],
                'TongTien'  => $row['TongTien'],
                'TrangThai' => $row['TrangThai'],
                'DiaChi'    => $row['DiaChi'], // Thêm địa chỉ vào đây
                'ChiTiet'   => []
            ];
        }

        // Thêm chi tiết sản phẩm vào đơn hàng
        $orders[$maDonHang]['ChiTiet'][] = [
            'TenSP'     => $row['TenSP'],
            'AnhSP'     => $row['AnhSP'],
            'SoLuong'   => $row['SoLuong'],
            'GiaLucMua' => $row['GiaLucMua']
        ];
    }
    $stmt->close();
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Cái Tiệm Bánh - Giao Hàng & Lịch Sử Đơn Hàng</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  <link rel="stylesheet" href="css/stylegiaohang.css">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark navbar-custom">
<div class="container"><a class="navbar-brand" href="index.php"> <img src="imgs/logo.png" alt="Logo" class="rounded-circle" /> </a> <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"> <span class="navbar-toggler-icon"></span> </button>
<div class="collapse navbar-collapse" id="navbarNav">
<ul class="navbar-nav">
<li class="nav-item"><a class="nav-link" href="index.php">TRANG CHỦ</a></li>
<li class="nav-item dropdown"><a class="nav-link dropdown-toggle" href="#" id="menuBanhDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false"> MENU BÁNH </a>
<ul class="dropdown-menu" aria-labelledby="menuBanhDropdown">
<li><a class="dropdown-item" href="Sweetbox.php">Sweetbox</a></li>
<li><a class="dropdown-item" href="Sweetinbox.php">Sweetin Bánh hộp thiếc cao cấp</a></li>
<li><a class="dropdown-item" href="Mousse.php">Bánh Mousse</a></li>
<li><a class="dropdown-item" href="Kembap.php">Bánh kem bắp</a></li>
<li><a class="dropdown-item" href="Entremet.php">Bánh Entremet</a></li>
<li><a class="dropdown-item" href="Entremet.php">Bánh Entremet</a></li>
<li><a class="dropdown-item" href="FlanGato.php">Bánh Flan Gato</a></li>
<li><a class="dropdown-item" href="#">BÁNH QUÀ TẶNG</a></li>
<li><hr class="dropdown-divider" style="border-color: rgba(255,255,255,0.2);" /></li>
</ul>
</li>
<li class="nav-item"><a class="nav-link" href="khachhang.html">KHÁCH HÀNG THÂN THIẾT</a></li>
<li class="nav-item"><a class="nav-link active" href="tranggiaohang.php">GIAO HÀNG</a></li>
<li class="nav-item"><a class="nav-link" href="tranglienhe.html">LIÊN HỆ</a></li>
<li class="nav-item dropdown"><a class="nav-link dropdown-toggle" href="#" id="menuBanhDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">TIN TỨC</a>
<ul class="dropdown-menu" aria-labelledby="menuBanhDropdown">
<li><a class="dropdown-item" href="trangtintuc.html">BLOG</a></li>
<li><a class="dropdown-item" href="tranguudai.html">ƯU ĐÃI</a></li>
<li><hr class="dropdown-divider" style="border-color: rgba(255,255,255,0.2);" /></li>
</ul>
</li>
<li class="nav-item"><a class="nav-link" href="admin/dangnhap.php">ĐĂNG NHẬP</a></li>
</ul>
</div>
</div>
</nav>
<section class="hero-section">
<div class="hero-banner"></div>
<div class="container">
<div class="header-content">
<div class="updated-date">
<p>Chính sách giao hàng của Cái Tiệm Bánh được cập nhật ngày <strong>1/12/2024</strong></p>
</div>
<a href="giohang.php" class="btn btn-cart"> <i class="fas fa-shopping-cart"></i> Xem giỏ hàng </a></div>
<p>Chúng tôi xây dựng đội ngũ giao hàng riêng để đảm bảo cho khách hàng trải nghiệm mua hàng tốt nhất. Hiện nay, chúng tôi giao hàng đến các quận, huyện tại khu vực Thành Phố Mỹ Tho các ngày trong tuần.</p>
<p>Khách hàng có thể biết phí giao hàng khi nhập địa chỉ nhận tại form đặt hàng. Để được giải đáp thêm về phí giao hàng, khu vực giao hàng khách hàng liên hệ Hotline:028.8888.3388 để được hỗ trợ.</p>
<p>Dựa vào thông tin đặt hàng, chúng tôi sẽ cố gắng giao hàng đến địa chỉ nhận hàng chênh lệch tối đa 30 phút (hoặc có thể sớm hơn tùy tuyến đường và điều kiện giao thông, điều kiện thời tiết lúc giao hàng). Trong mọi trường hợp, nhân viên giao hàng sẽ liên hệ với khách hàng để xác nhận trước khi giao hàng.</p>
<p>Khi nhận bánh, khách hàng kiểm tra bánh đã đúng theo yêu cầu, phụ kiện kèm theo đầy đủ chung tôi xử lý sự cố (nếu có) một cách nhanh nhất. Trường hợp sự cố phát hiện sau khi nhân viên giao hàng đã rời đi, chúng tôi sẽ hỗ trợ một số trường hợp nhất định. Tuy nhiên thời gian hỗ trợ có thể sẽ mất thêm thời gian. Mong khách hàng thông cảm.</p>
</div>
</section>
<section class="order-history-section py-5 bg-light">
    <div class="container">
        <h2 class="text-center mb-4">Lịch Sử Đơn Hàng Của Bạn</h2>

        <?php if (!$isLoggedIn): ?>
            <div class="alert alert-warning text-center" role="alert">
                Vui lòng <a href="admin/dangnhap.php" class="alert-link">đăng nhập</a> để xem lịch sử đơn hàng.
            </div>

        <?php elseif (empty($orders)): ?>
            <div class="alert alert-info text-center" role="alert">
                Bạn chưa có đơn hàng nào. Hãy bắt đầu <a href="index.php" class="alert-link">mua sắm</a>!
            </div>

        <?php else: ?>
            <div class="accordion" id="orderHistoryAccordion">
                
                <?php foreach ($orders as $maDonHang => $order): ?>
                <div class="accordion-item mb-2">
                    <h2 class="accordion-header" id="heading<?php echo $maDonHang; ?>">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse<?php echo $maDonHang; ?>" aria-expanded="false" aria-controls="collapse<?php echo $maDonHang; ?>">
                            <div class="d-flex justify-content-between w-100">
                                <div>
                                    <strong>Đơn hàng: #<?php echo $maDonHang; ?></strong>
                                    <span class="ms-3 text-muted">Ngày đặt: <?php echo date('d/m/Y', strtotime($order['NgayDat'])); ?></span>
                                </div>
                                <div>
                                    <span class="me-3"><strong>Tổng tiền: <?php echo number_format($order['TongTien'], 0, ',', '.'); ?> đ</strong></span>
                                    <?php if ($order['TrangThai'] == 1): ?>
                                        <span class="badge bg-success">Đã xử lý</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark">Chờ xử lý</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </button>
                    </h2>
                    
                    <div id="collapse<?php echo $maDonHang; ?>" class="accordion-collapse collapse" aria-labelledby="heading<?php echo $maDonHang; ?>" data-bs-parent="#orderHistoryAccordion">
                        <div class="accordion-body">

                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <strong>Trạng thái đơn hàng:</strong>
                                    <p>
                                        <?php if ($order['TrangThai'] == 1): ?>
                                            <span class="badge bg-success">Đã xử lý</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning text-dark">Chờ xử lý</span>
                                        <?php endif; ?>
                                    </p>
                                </div>
                                <div class="col-md-6">
                                    <strong>Địa chỉ giao hàng:</strong>
                                    <p class="mb-0"><?php echo htmlspecialchars($order['DiaChi']); ?></p>
                                </div>
                            </div>
                            
                            <hr> <h5>Chi tiết sản phẩm:</h5> <ul class="list-group">
                                <?php foreach ($order['ChiTiet'] as $item): ?>
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <div class="d-flex align-items-center">
                                            <img src="imgs/<?php echo htmlspecialchars($item['AnhSP']); ?>" alt="<?php echo htmlspecialchars($item['TenSP']); ?>" style="width: 50px; height: 50px; object-fit: cover; margin-right: 15px; border-radius: 5px;">
                                            <span><?php echo htmlspecialchars($item['TenSP']); ?></span>
                                        </div>
                                        <div>
                                            <span class="me-4">Số lượng: <?php echo $item['SoLuong']; ?></span>
                                            <span style="min-width: 150px; display: inline-block; text-align: right;">Giá: <?php echo number_format($item['GiaLucMua'], 0, ',', '.'); ?> đ</span>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>

            </div>
        <?php endif; ?>
    </div>
</section>

<div class="chatbot-container" id="chatbotContainer">
   <div class="chatbot-header">
     <h5 class="mb-0">Chatbot Cái Tiệm Bánh</h5>
     <button type="button" class="btn-close" id="closeChatbot"></button>
   </div>
   <div class="chatbot-body" id="chatbotBody">
     <div class="chat-messages" id="chatMessages"></div>
     <div class="chat-input">
       <input type="text" class="form-control" id="chatInput" placeholder="Bạn muốn hỏi gì đó về...">
       <button class="btn btn-primary" id="sendMessage"><i class="fas fa-paper-plane"></i></button>
     </div>
   </div>
</div>
<div class="chatbot-icon" id="chatbotIcon">
  <i class="fas fa-comment"></i>
</div>

 <footer class="footer">
   <div class="container">
     <div class="row">
       <div class="col-md-4 mb-4">
         <img src="imgs/logo.png" alt="Logo" class="footer-logo rounded-circle">
         <p>chuyên cung cấp các loại bánh ngọt, bánh sinh nhật, bánh cưới với chất lượng tuyệt vời và giá cả hợp lý.</p>
         <div class="mt-3">
           <a href="#" class="me-3 text-white"><i class="fab fa-facebook-f"></i></a>
           <a href="#" class="me-3 text-white"><i class="fab fa-instagram"></i></a>
           <a href="#" class="text-white"><i class="fab fa-youtube"></i></a>
         </div>
       </div>
       <div class="col-md-2 mb-4">
         <h5>DANH MỤC</h5>
         <ul>
           <li><a href="#">Bánh sinh nhật</a></li>
           <li><a href="#">Bánh cưới</a></li>
           <li><a href="#">Bánh sự kiện</a></li>
           <li><a href="#">Bánh theo mùa</a></li>
         </ul>
       </div>
       <div class="col-md-3 mb-4">
         <h5>THÔNG TIN</h5>
         <ul>
           <li><a href="#">Về chúng tôi</a></li>
           <li><a href="#">Chính sách đặt hàng</a></li>
           <li><a href="#">Điều khoản sử dụng</a></li>
           <li><a href="#">Chính sách bảo mật</a></li>
         </ul>
       </div>
       <div class="col-md-3 mb-4">
         <h5>LIÊN HỆ</h5>
         <ul>
           <li><i class="fas fa-map-marker-alt me-2"></i> 123 Nguyễn Văn Linh, Q.7, TP.HCM</li>
           <li><i class="fas fa-phone me-2"></i> 028.8888.3388</li>
           <li><i class="fas fa-envelope me-2"></i> info@@@@@@com</li>
           <li><i class="fas fa-clock me-2"></i> 08:00 - 21:00 hàng ngày</li>
         </ul>
       </div>
     </div>
     <div class="footer-bottom">
       
     </div>
   </div>
 </footer>

 
 <div class="social-buttons">
   <a href="#" class="btn btn-facebook">
     <i class="fab fa-facebook-f"></i>
   </a>
   <a href="#" class="btn btn-zalo">
     Z
   </a>
   <a href="tel:028.8888.3388" class="btn btn-phone">
     <i class="fas fa-phone"></i>
   </a>
 </div>
 <div class="phone-number">028.8888.3388</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
<script src="chatbot.js"></script>
</body>
</html>