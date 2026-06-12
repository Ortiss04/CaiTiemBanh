<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Danh Sách Sản Phẩm - Cái Tiệm Bánh</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="css/stylelist.css">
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
                    <li class="nav-item"><a class="nav-link" href="tranggiaohang.php">GIAO HÀNG</a></li>
                    <li class="nav-item"><a class="nav-link" href="#">LIÊN HỆ</a></li>
                    <li class="nav-item dropdown">
                      <a class="nav-link dropdown-toggle"  href="#" id="menuBanhDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">TIN TỨC</a>
                      <ul class="dropdown-menu" aria-labelledby="menuBanhDropdown">
                         <li><a class="dropdown-item" href="trangtintuc.html">BLOG</a></li>
                         <li><a class="dropdown-item" href="tranguudai.html">ƯU ĐÃI</a></li>
                         <li><hr class="dropdown-divider" style="border-color: rgba(255,255,255,0.2);"></li>
                       </ul>
                    </li>
                    <li class="nav-item">
                     <a class="nav-link" href="admin/dangnhap.php">ĐĂNG NHẬP</a>
                    </li>
                                                
                </ul>
            </div>
        </div>
    </nav>

    <!-- Product List Section -->
    <section class="product-list-section py-5">
        <div class="container">
            <!-- Mô tả sản phẩm -->
            <div class="product-list-description mb-5">
                <ul>
                    <li> Bánh kem bắp Cái Lò Nướng được nhiều khách hàng lựa chọn bởi vị ngọt thanh và sự thân thuộc của hương thơm nhưng vô cùng tinh tế, sang trọng. Đặc biệt, bánh kem bắp còn là dòng bánh kem có đa dạng mẫu bánh nhằm giúp những khách hàng thân yêu khi lỡ yêu vị bắp Cái Lò Nướng thì luôn có nhiều sự lựa chọn.
                    </li>
                    <li>Tuy mỗi mẫu bánh kem được khoác lên mình “chiếc áo” khác nhau nhưng cùng có lớp mousse bắp mềm mịn ngon miệng được tạo từ những trái bắp tươi có hạt bóng tròn đầy đặn. Ở giữa lớp mousse bắp xay nhuyễn là 2 lớp cốt bánh gato nhằm giúp thực khách thưởng thức trọn vẹn chiếc bánh.
                    </li>
                    <li>Năm 2023, Cái Lò Nướng bổ sung vào “bộ sưu tập” bánh kem bắp mẫu bánh Pretty Swan – Bắp thiên nga với tạo hình mới lạ và hết sức cầu kỳ từ sô-cô-la trắng. Cùng với đó sự kết hợp với phần trang trí trái cây tươi cao cấp.
                    </li>
            </div>

            <!-- Danh sách sản phẩm -->
            <div class="row">
                <?php
                include 'config/config.php'; // Kết nối cơ sở dữ liệu

                // Lấy danh sách sản phẩm từ bảng sanpham
                $sql = "SELECT * from sanpham , danhmuc where danhmuc.id=6 and sanpham.MaDMuc = danhmuc.id"; // Giả định lấy 4 sản phẩm
                $result = $conn->query($sql);

                if ($result->num_rows > 0) {
                    while ($product = $result->fetch_assoc()) {
                ?>
                        <div class="col-lg-3 col-md-6 col-sm-12 mb-4">
                            <div class="product-card">
                                <a href="SP.php?MaSP=<?php echo $product['MaSP']; ?>">
                                    <img src="imgs/<?php echo htmlspecialchars($product['Anh']); ?>" alt="<?php echo htmlspecialchars($product['TieuDe']); ?>" class="product-image">
                                </a>
                                <h3 class="product-title"><?php echo htmlspecialchars($product['TieuDe']); ?></h3>
                                <p class="product-price"><?php echo number_format($product['Gia'], 0, ',', '.') . ' đ'; ?></p>
                            </div>
                        </div>
                <?php
                    }
                } else {
                    echo "<p class='text-danger text-center'>Không có sản phẩm nào để hiển thị!</p>";
                }

                $conn->close();
                ?>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-md-4 mb-4">
                    <img src="imgs/logo.png" alt="Logo" class="footer-logo rounded-circle">
                    <p>Chuyên cung cấp các loại bánh ngọt, bánh sinh nhật, bánh cưới với chất lượng tuyệt vời và giá cả hợp lý.</p>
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
                        <li><i class="fas fa-envelope me-2"></i> info@caitiembanh.com</li>
                        <li><i class="fas fa-clock me-2"></i> 08:00 - 21:00 hàng ngày</li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom"></div>
        </div>
    </footer>

    <!-- Social Buttons -->
    <div class="social-buttons">
        <a href="#" class="btn btn-facebook"><i class="fab fa-facebook-f"></i></a>
        <a href="#" class="btn btn-zalo">Z</a>
        <a href="tel:028.8888.3388" class="btn btn-phone"><i class="fas fa-phone"></i></a>
    </div>
    <div class="phone-number">028.8888.3388</div>

    <!-- Chatbot -->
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

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
   
  <script src="Xuli/FADEIN.js"></script>
  <script src="Xuli/cb.js"></script>
</body>
</html>