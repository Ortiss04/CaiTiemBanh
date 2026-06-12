<?php
session_start();

// 1. KIỂM TRA ĐĂNG NHẬP
$isLoggedIn = isset($_SESSION['email']); 

// 2. KIỂM TRA GIỎ HÀNG
if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    header('Location: giohang.php');
    exit;
}

// 3. XỬ LÝ POST (KHI NHẤN THANH TOÁN)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Lấy thông tin khách hàng
    if ($isLoggedIn) {
        $hoTen = $_SESSION['TenNgDung'] ?? '';    
        $email = $_SESSION['email'] ?? '';     
        $soDienThoai = $_SESSION['SDT'] ?? ''; 
    } else {
        $hoTen = isset($_POST['hoTen']) ? htmlspecialchars($_POST['hoTen']) : '';
        $email = isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '';
        $soDienThoai = isset($_POST['soDienThoai']) ? htmlspecialchars($_POST['soDienThoai']) : '';
    }

    $diaChi = isset($_POST['diaChi']) ? htmlspecialchars($_POST['diaChi']) : '';
    $ghiChu = isset($_POST['ghiChu']) ? htmlspecialchars($_POST['ghiChu']) : ''; 
    $phuongThucThanhToan = isset($_POST['phuongThucThanhToan']) ? htmlspecialchars($_POST['phuongThucThanhToan']) : '';

    // Validate
    if (empty($hoTen) || empty($email) || empty($soDienThoai) || empty($diaChi) || empty($phuongThucThanhToan)) {
        $error = "Vui lòng điền đầy đủ thông tin giao hàng và chọn phương thức thanh toán!";
    } else {
        // Kết nối CSDL
        include 'config/config.php';

        if ($conn->connect_error) {
            $error = "Kết nối cơ sở dữ liệu thất bại: " . $conn->connect_error;
        } else {
            // Tính tổng tiền
            $total = 0;
            foreach ($_SESSION['cart'] as $item) {
                $total += $item['Gia'] * $item['Quantity'];
            }

            // Bắt đầu Transaction (Lưu đơn hàng)
            $conn->begin_transaction();
            try {
                // Insert Đơn Hàng
                $ngayDat = date('Y-m-d');
                $trangThai = 0; // 0: Chờ xử lý

                $sql = "INSERT INTO donhang (TenKH, email, SDT, DiaChi, GhiChu, phuongThucThanhToan, NgayDat, TrangThai, TongTien) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("sssssssii", $hoTen, $email, $soDienThoai, $diaChi, $ghiChu, $phuongThucThanhToan, $ngayDat, $trangThai, $total);
                $stmt->execute();
                $maDonHang = $conn->insert_id; // Lấy ID đơn vừa tạo

                // Insert Chi Tiết Đơn Hàng
                $sqlCT = "INSERT INTO chitietdonhang (MaDonHang, MaSP, Gia, SoLuong, TongTien) VALUES (?, ?, ?, ?, ?)";
                $stmtCT = $conn->prepare($sqlCT);

                foreach ($_SESSION['cart'] as $item) {
                    $tongTienSP = $item['Gia'] * $item['Quantity'];
                    $stmtCT->bind_param("iiiii", $maDonHang, $item['MaSP'], $item['Gia'], $item['Quantity'], $tongTienSP);
                    $stmtCT->execute();
                }

                // Lưu thành công -> Xóa giỏ hàng
                $conn->commit();
                unset($_SESSION['cart']);
                
                $stmt->close();
                $conn->close();

                // === XỬ LÝ CHUYỂN HƯỚNG THEO PHƯƠNG THỨC THANH TOÁN ===
                
                if ($phuongThucThanhToan == 'VNPAY') {
                    // --- LOGIC VNPAY ĐÃ SỬA (CHO CHỌN NHIỀU NGÂN HÀNG) ---
                    require_once("config_vnpay.php"); // Đảm bảo file này tồn tại

                    $vnp_TxnRef = $maDonHang; 
                    $vnp_OrderInfo = 'Thanh toan don hang #' . $maDonHang;
                    $vnp_OrderType = 'billpayment';
                    
                    // QUAN TRỌNG: Ép kiểu số nguyên để tránh lỗi chữ ký
                    $vnp_Amount = (int)$total * 100; 
                    
                    $vnp_Locale = 'vn';
                    $vnp_IpAddr = $_SERVER['REMOTE_ADDR'];

                    $inputData = array(
                        "vnp_Version" => "2.1.0",
                        "vnp_TmnCode" => $vnp_TmnCode,
                        "vnp_Amount" => $vnp_Amount,
                        "vnp_Command" => "pay",
                        "vnp_CreateDate" => date('YmdHis'),
                        "vnp_CurrCode" => "VND",
                        "vnp_IpAddr" => $vnp_IpAddr,
                        "vnp_Locale" => $vnp_Locale,
                        "vnp_OrderInfo" => $vnp_OrderInfo,
                        "vnp_OrderType" => $vnp_OrderType,
                        "vnp_ReturnUrl" => $vnp_Returnurl,
                        "vnp_TxnRef" => $vnp_TxnRef
                    );

                    // LƯU Ý: Đã xóa vnp_BankCode ở đây để VNPAY hiện danh sách ngân hàng

                    ksort($inputData);
                    $query = "";
                    $i = 0;
                    $hashdata = "";
                    foreach ($inputData as $key => $value) {
                        if ($i == 1) {
                            $hashdata .= '&' . urlencode($key) . "=" . urlencode($value);
                        } else {
                            $hashdata .= urlencode($key) . "=" . urlencode($value);
                            $i = 1;
                        }
                        $query .= urlencode($key) . "=" . urlencode($value) . '&';
                    }

                    $vnp_Url = $vnp_Url . "?" . $query;
                    if (isset($vnp_HashSecret)) {
                        $vnpSecureHash = hash_hmac('sha512', $hashdata, $vnp_HashSecret);
                        $vnp_Url .= 'vnp_SecureHash=' . $vnpSecureHash;
                    }
                    
                    // Chuyển hướng sang VNPAY
                    header('Location: ' . $vnp_Url);
                    exit;

                } else {
                    // Nếu là COD hoặc Bank -> Chuyển về trang xác nhận
                    header('Location: xacnhan.php?maDonHang=' . $maDonHang);
                    exit;
                }

            } catch (Exception $e) {
                $conn->rollback();
                $error = "Có lỗi xảy ra: " . $e->getMessage();
                if (isset($stmt)) $stmt->close();
                $conn->close();
            }
        }
    }
}

// Chuẩn bị dữ liệu hiển thị Form
$hoTen_value = $isLoggedIn ? htmlspecialchars($_SESSION['TenNgDung'] ?? '') : '';
$email_value = $isLoggedIn ? htmlspecialchars($_SESSION['email'] ?? '') : '';
$sdt_value = $isLoggedIn ? htmlspecialchars($_SESSION['SDT'] ?? '') : '';
$readonly_attr = $isLoggedIn ? 'readonly' : '';
?>

<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Thanh Toán - Cái Tiệm Bánh</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <link rel="stylesheet" href="css/stylesp.css">
</head>
<body>
  <nav class="navbar navbar-expand-lg navbar-dark navbar-custom">
    <div class="container">
      <a class="navbar-brand" href="index.php"><img src="imgs/logo.png" alt="Logo" class="rounded-circle"></a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"><span class="navbar-toggler-icon"></span></button>
      <div class="collapse navbar-collapse" id="navbarNav">
        <ul class="navbar-nav">
          <li class="nav-item"><a class="nav-link" href="index.php">TRANG CHỦ</a></li>
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">MENU BÁNH</a>
            <ul class="dropdown-menu">
              <li><a class="dropdown-item" href="Sweetbox.php">Sweetbox</a></li>
              <li><a class="dropdown-item" href="Mousse.php">Bánh Mousse</a></li>
              <li><a class="dropdown-item" href="Entremet.php">Bánh Entremet</a></li>
              <li><a class="dropdown-item" href="FlanGato.php">Bánh Flan Gato</a></li>
            </ul>
          </li>
          <li class="nav-item"><a class="nav-link" href="#">LIÊN HỆ</a></li>
        </ul>
      </div>
    </div>
  </nav>

  <section class="checkout-section py-5">
    <div class="container">
      <h1 class="mb-4">Thanh Toán</h1>

      <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
      <?php endif; ?>

      <div class="row">
        <div class="col-lg-6 mb-4">
          <h3>Thông tin đơn hàng</h3>
          <table class="table table-bordered">
            <thead><tr><th>Tên sản phẩm</th><th>Giá</th><th>SL</th><th>Tổng</th></tr></thead>
            <tbody>
              <?php
              $total = 0; $totalQty = 0;
              foreach ($_SESSION['cart'] as $item):
                $subtotal = $item['Gia'] * $item['Quantity'];
                $total += $subtotal; $totalQty += $item['Quantity'];
              ?>
                <tr>
                  <td><?php echo htmlspecialchars($item['TieuDe']); ?></td>
                  <td><?php echo number_format($item['Gia'], 0, ',', '.') . ' đ'; ?></td>
                  <td><?php echo $item['Quantity']; ?></td>
                  <td><?php echo number_format($subtotal, 0, ',', '.') . ' đ'; ?></td>
                </tr>
              <?php endforeach; ?>
              <tr>
                <td colspan="2" class="text-end"><strong>Tổng cộng:</strong></td>
                <td><strong><?php echo $totalQty; ?></strong></td>
                <td class="text-success fw-bold"><strong><?php echo number_format($total, 0, ',', '.') . ' đ'; ?></strong></td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="col-lg-6">
          <h3>Thông tin giao hàng</h3>
          <form method="POST" action="thanhtoan.php">
            <div class="mb-3"><label class="form-label">Họ tên *</label><input type="text" class="form-control" name="hoTen" required value="<?php echo $hoTen_value; ?>" <?php echo $readonly_attr; ?>></div>
            <div class="mb-3"><label class="form-label">Email *</label><input type="email" class="form-control" name="email" required value="<?php echo $email_value; ?>" <?php echo $readonly_attr; ?>></div>
            <div class="mb-3"><label class="form-label">SĐT *</label><input type="tel" class="form-control" name="soDienThoai" required value="<?php echo $sdt_value; ?>" <?php echo $readonly_attr; ?>></div>
            <div class="mb-3"><label class="form-label">Địa chỉ *</label><textarea class="form-control" name="diaChi" rows="2" required></textarea></div>
            <div class="mb-3"><label class="form-label">Ghi chú</label><textarea class="form-control" name="ghiChu" rows="2"></textarea></div>
            
            <div class="mb-3">
              <label class="form-label fw-bold">Phương thức thanh toán *</label>
              <div class="border p-3 rounded">
                <div class="form-check mb-2">
                  <input class="form-check-input" type="radio" name="phuongThucThanhToan" id="cod" value="Thanh toán khi nhận hàng" required>
                  <label class="form-check-label" for="cod">Thanh toán khi nhận hàng (COD)</label>
                </div>
                <div class="form-check mb-2">
                  <input class="form-check-input" type="radio" name="phuongThucThanhToan" id="bank" value="Chuyển khoản ngân hàng">
                  <label class="form-check-label" for="bank">Chuyển khoản ngân hàng</label>
                </div>
                <div class="form-check">
                  <input class="form-check-input" type="radio" name="phuongThucThanhToan" id="vnpay" value="VNPAY">
                  <label class="form-check-label" for="vnpay">
                    Thanh toán Online qua VNPAY (ATM/QR) 
                    <img src="https://sandbox.vnpayment.vn/paymentv2/images/img/logos/bank/VNPAYQR.svg" height="24" alt="VNPAY">
                  </label>
                </div>
              </div>
            </div>

            <div class="text-end">
              <a href="giohang.php" class="btn btn-secondary">Quay lại</a>
              <button type="submit" class="btn btn-success">XÁC NHẬN THANH TOÁN</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </section>

  <footer class="footer bg-dark text-white py-4">
    <div class="container text-center"><p>&copy; 2024 Cái Tiệm Bánh. All rights reserved.</p></div>
  </footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>