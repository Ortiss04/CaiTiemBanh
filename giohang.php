<?php
session_start();

// Khởi tạo giỏ hàng nếu chưa tồn tại
if (!isset($_SESSION['cart'])) {
  $_SESSION['cart'] = [];
}

// Xử lý xóa sản phẩm khỏi giỏ hàng
if (isset($_GET['action']) && $_GET['action'] === 'remove' && isset($_GET['MaSP'])) {
  $maSP = $_GET['MaSP'];
  foreach ($_SESSION['cart'] as $index => $item) {
    if ($item['MaSP'] == $maSP) {
      unset($_SESSION['cart'][$index]);
      break;
    }
  }
  $_SESSION['cart'] = array_values($_SESSION['cart']); // Sắp xếp lại mảng
  header('Location: giohang.php');
  exit;
}

// Nhận dữ liệu từ AJAX (giữ nguyên từ trước)
$input = json_decode(file_get_contents('php://input'), true);

// Xử lý khi nhấn nút "Thêm vào giỏ hàng" qua AJAX
if (isset($input['add_to_cart'])) {
  $maSP = $input['MaSP'];
  $tieuDe = $input['TieuDe'];
  $gia = $input['Gia'];
  $quantity = $input['quantity'];

  // Tạo sản phẩm mới
  $product = [
    'MaSP' => $maSP,
    'TieuDe' => $tieuDe,
    'Gia' => $gia,
    'Quantity' => $quantity
  ];

  // Kiểm tra xem sản phẩm đã có trong giỏ hàng chưa
  $found = false;
  foreach ($_SESSION['cart'] as &$item) {
    if ($item['MaSP'] == $maSP) {
      $item['Quantity'] += $quantity; // Tăng số lượng nếu sản phẩm đã có
      $found = true;
      break;
    }
  }

  // Nếu sản phẩm chưa có, thêm mới vào giỏ hàng
  if (!$found) {
    $_SESSION['cart'][] = $product;
  }

  // Trả về kết quả dưới dạng JSON
  echo json_encode(['success' => true, 'message' => 'Thêm vào giỏ hàng thành công!']);
  exit;
}

// Nếu không phải yêu cầu AJAX, hiển thị trang giỏ hàng
?>

<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Giỏ hàng - Cái Tiệm Bánh</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <link rel="stylesheet" href="css/stylesp.css">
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
              <li><a class="dropdown-item" href="#">Sweetbox</a></li>
              <li><a class="dropdown-item" href="#">Sweetin Bánh hộp thiếc cao cấp</a></li>
              <li><a class="dropdown-item" href="#">Bánh Mousse</a></li>
              <li><a class="dropdown-item" href="#">Bánh kem bắp</a></li>
              <li><a class="dropdown-item" href="#">Bánh Healthy</a></li>
              <li><a class="dropdown-item" href="#">Bánh Flan Gato</a></li>
              <li><a class="dropdown-item" href="#">BÁNH QUÀ TẶNG</a></li>
              <li><hr class="dropdown-divider" style="border-color: rgba(255,255,255,0.2);"></li>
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

  <!-- Giỏ hàng -->
  <section class="cart-section py-5">
    <div class="container">
      <h1 class="mb-4">Giỏ hàng của bạn</h1>
      <?php if (empty($_SESSION['cart'])): ?>
        <p>Giỏ hàng của bạn đang trống!</p>
        <a href="index.php" class="btn btn-primary">Tiếp tục mua sắm</a>
      <?php else: ?>
        <table class="table table-bordered">
          <thead>
            <tr>
              <th>Tên sản phẩm</th>
              <th>Giá</th>
              <th>Số lượng</th>
              <th>Tổng</th>
              <th>Hành động</th>
            </tr>
          </thead>
          <tbody>
            <?php
            $total = 0;
            $totalQuantity = 0;
            foreach ($_SESSION['cart'] as $item):
              $subtotal = $item['Gia'] * $item['Quantity'];
              $total += $subtotal;
              $totalQuantity += $item['Quantity'];
            ?>
              <tr>
                <td><?php echo htmlspecialchars($item['TieuDe']); ?></td>
                <td><?php echo number_format($item['Gia'], 0, ',', '.') . ' đ'; ?></td>
                <td><?php echo $item['Quantity']; ?></td>
                <td><?php echo number_format($subtotal, 0, ',', '.') . ' đ'; ?></td>
                <td>
                  <a href="giohang.php?action=remove&MaSP=<?php echo $item['MaSP']; ?>" class="btn btn-danger btn-sm">Xóa</a>
                </td>
              </tr>
            <?php endforeach; ?>
            <tr>
              <td colspan="2" class="text-end"><strong>Tổng số lượng:</strong></td>
              <td><strong><?php echo $totalQuantity; ?></strong></td>
              <td><strong><?php echo number_format($total, 0, ',', '.') . ' đ'; ?></strong></td>
              <td></td>
            </tr>
          </tbody>
        </table>
        <div class="text-end">
          <a href="index.php" class="btn btn-primary">Tiếp tục mua sắm</a>
          <a href="thanhtoan.php" class="btn btn-success">Thanh toán</a>
        </div>
      <?php endif; ?>
    </div>
  </section>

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
            <li><i class="fas fa-envelope me-2"></i> info@caitiembanh.com</li>
            <li><i class="fas fa-clock me-2"></i> 08:00 - 21:00 hàng ngày</li>
          </ul>
        </div>
      </div>
      <div class="footer-bottom"></div>
    </div>
  </footer>

  <div class="social-buttons">
    <a href="#" class="btn btn-facebook"><i class="fab fa-facebook-f"></i></a>
    <a href="#" class="btn btn-zalo">Z</a>
    <a href="tel:028.8888.3388" class="btn btn-phone"><i class="fas fa-phone"></i></a>
  </div>
  <div class="phone-number">028.8888.3388</div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>