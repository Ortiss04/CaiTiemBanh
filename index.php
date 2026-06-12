<?php
include 'config/config.php';

// Lấy sản phẩm mới
$sql_new = "SELECT * FROM sanpham ORDER BY MaSP DESC LIMIT 8";
$new_products_result = $conn->query($sql_new);

// Lấy sản phẩm phổ biến
$sql_popular = "SELECT * FROM sanpham ORDER BY MaSP ASC LIMIT 8"; 
$popular_products_result = $conn->query($sql_popular);

$conn->close();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Cái Tiệm Bánh</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  <link rel="stylesheet" href="css/style.css?v=1">
  
</head>
<body>
  <!-- Navigation Bar -->
  <nav class="navbar navbar-expand-lg navbar-dark navbar-custom">
    <div class="container">
      <a class="navbar-brand" href="#">
        <img src="imgs/logo.png" alt="Logo" class="rounded-circle">
      </a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="navbarNav">
        <ul class="navbar-nav">
          <li class="nav-item">
            <a class="nav-link" href="index.php">TRANG CHỦ</a>
          </li>
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" id="menuBanhDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
              MENU BÁNH
            </a>
            <ul class="dropdown-menu" aria-labelledby="menuBanhDropdown">
              <li><a class="dropdown-item" href="Sweetbox.php">Sweetbox</a></li>
              <li><a class="dropdown-item" href="Sweetinbox.php">Sweetin Bánh hộp thiếc cao cấp</a></li>
              <li><a class="dropdown-item" href="Mousse.php">Bánh Mousse</a></li>
              <li><a class="dropdown-item" href="Kembap.php">Bánh kem bắp</a></li>
              <li><a class="dropdown-item" href="Entremet.php">Bánh Entremet</a></li>
              <li><a class="dropdown-item" href="#">Bánh Healthy</a></li>
              <li><a class="dropdown-item" href="FlanGato.php">Bánh Flan Gato</a></li>
              <li><a class="dropdown-item" href="#">BÁNH QUÀ TẶNG</a></li>
              <li><hr class="dropdown-divider" style="border-color: rgba(255,255,255,0.2);"></li>
            </ul>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="khachhang.html">KHÁCH HÀNG THÂN THIẾT</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="tranggiaohang.php">GIAO HÀNG</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="tranglienhe.html">LIÊN HỆ</a>
          </li>
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" id="menuTinTucDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">TIN TỨC</a>
            <ul class="dropdown-menu" aria-labelledby="menuTinTucDropdown">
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

  <!-- Hero Section -->
  <section class="hero-section">
    <div class="container">
      <div class="hero-banner">
        <img src="imgs/banner.jpg" alt="Banner image" class="img-fluid">
      </div>

      <!-- Sản phẩm mới -->
      <div class="container mt-4">
        <h2 class="section-title">Sản phẩm mới</h2>
        <div id="productCarouselNew" class="carousel slide" data-bs-ride="carousel">
          <div class="carousel-inner">
            <?php
            $new_products = [];
            while ($product = $new_products_result->fetch_assoc()) {
                $new_products[] = $product;
            }
            $chunks = array_chunk($new_products, 4); // Chia thành các nhóm 4 sản phẩm
            foreach ($chunks as $index => $chunk) {
                echo '<div class="carousel-item ' . ($index === 0 ? 'active' : '') . '">';
                echo '<div class="row">';
                foreach ($chunk as $product) {
                    echo '<div class="col-6 col-md-3">';
                    echo '<div class="product-card">';
                    echo '<a href="SP.php?MaSP=' . $product['MaSP'] . '">';
                    echo '<img src="imgs/' . htmlspecialchars($product['Anh']) . '" alt="' . htmlspecialchars($product['TieuDe']) . '" class="img-fluid">';
                    echo '<h4>' . htmlspecialchars($product['TieuDe']) . '</h4>';
                    echo '<p>' . number_format($product['Gia'], 0, ',', '.') . ' đ</p>';
                    echo '</a>';
                    echo '</div>';
                    echo '</div>';
                }
                echo '</div>';
                echo '</div>';
            }
            ?>
          </div>
          <button class="carousel-control-prev" type="button" data-bs-target="#productCarouselNew" data-bs-slide="prev">
            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
          </button>
          <button class="carousel-control-next" type="button" data-bs-target="#productCarouselNew" data-bs-slide="next">
            <span class="carousel-control-next-icon" aria-hidden="true"></span>
          </button>
        </div>
      </div>

      <!-- Được nhiều khách hàng yêu thích -->
      <div class="container mt-4">
        <h3 class="section-title">Được nhiều khách hàng yêu thích</h3>
        <div id="productCarouselPopular" class="carousel slide" data-bs-ride="carousel">
          <div class="carousel-inner">
            <?php
            $popular_products = [];
            while ($product = $popular_products_result->fetch_assoc()) {
                $popular_products[] = $product;
            }
            $chunks = array_chunk($popular_products, 4); // Chia thành các nhóm 4 sản phẩm
            foreach ($chunks as $index => $chunk) {
                echo '<div class="carousel-item ' . ($index === 0 ? 'active' : '') . '">';
                echo '<div class="row">';
                foreach ($chunk as $product) {
                    echo '<div class="col-6 col-md-3">';
                    echo '<div class="product-card">';
                    echo '<a href="SP.php?MaSP=' . $product['MaSP'] . '">';
                    echo '<img src="imgs/' . htmlspecialchars($product['Anh']) . '" alt="' . htmlspecialchars($product['TieuDe']) . '" class="img-fluid">';
                    echo '<h4>' . htmlspecialchars($product['TieuDe']) . '</h4>';
                    echo '<p>' . number_format($product['Gia'], 0, ',', '.') . ' đ</p>';
                    echo '</a>';
                    echo '</div>';
                    echo '</div>';
                }
                echo '</div>';
                echo '</div>';
            }
            ?>
          </div>
          <button class="carousel-control-prev" type="button" data-bs-target="#productCarouselPopular" data-bs-slide="prev">
            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
          </button>
          <button class="carousel-control-next" type="button" data-bs-target="#productCarouselPopular" data-bs-slide="next">
            <span class="carousel-control-next-icon" aria-hidden="true"></span>
          </button>
        </div>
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

  <!-- Bootstrap JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
  <script src="Xuli/FADEIN.js"></script>
  <script src="Xuli/cb.js"></script>
  <script>
document.addEventListener("DOMContentLoaded", function() {
    // Check for welcome session
    <?php if(isset($_SESSION['show_welcome']) && $_SESSION['show_welcome']): ?>
        // Show chatbot
        document.getElementById("chatbotContainer").style.display = "flex";
        document.getElementById("chatbotIcon").style.display = "none";
        
        // Add welcome message
        const welcomeMessage = `<div class="message bot-message">Xin chào ${<?php echo json_encode($_SESSION['user_name']); ?>}! Tôi có thể giúp gì cho bạn?</div>`;
        document.getElementById("chatMessages").innerHTML += welcomeMessage;
        
        // Scroll to bottom of chat
        document.getElementById("chatMessages").scrollTop = document.getElementById("chatMessages").scrollHeight;
        
        <?php 
        // Clear the welcome flag
        unset($_SESSION['show_welcome']); 
        ?>
    <?php endif; ?>
});
</script>
</body>
</html>