<?php
// Kiểm tra tham số MaSP
if (!isset($_GET['MaSP']) || !is_numeric($_GET['MaSP'])) {
    header('Location: index.php'); // Chuyển hướng nếu không có MaSP hợp lệ
    exit;
}

$maSP = (int)$_GET['MaSP'];

// Kết nối cơ sở dữ liệu
include 'config/config.php';

// Truy vấn thông tin sản phẩm từ bảng sanpham
$sql = "SELECT * FROM sanpham WHERE MaSP = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $maSP);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();

// Kiểm tra nếu không tìm thấy sản phẩm
if (!$product) {
    echo "<div class='container'><p class='text-danger text-center mt-5'>Không tìm thấy sản phẩm!</p></div>";
    include 'footer.php'; // Nếu footer được tách riêng
    exit;
}

// Lấy các ảnh phụ từ bảng dmucanh
$gallery_sql = "SELECT anhdmuc FROM dmucanh WHERE MaSP = ?";
$stmt = $conn->prepare($gallery_sql);
$stmt->bind_param("i", $product['MaSP']);
$stmt->execute();
$gallery_result = $stmt->get_result();
$gallery_images = [];
while ($row = $gallery_result->fetch_assoc()) {
    $gallery_images[] = $row['anhdmuc'];
}

$stmt->close();
// GIỮ KẾT NỐI $conn HOẠT ĐỘNG ĐỂ TRUY VẤN SẢN PHẨM GỢI Ý BÊN DƯỚI
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($product['TieuDe']); ?> - Cái Tiệm Bánh</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="css/stylesp.css">
</head>
<body>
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
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">TRANG CHỦ</a></li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="menuBanhDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            MENU BÁNH
                        </a>
                        <ul class="dropdown-menu" aria-labelledby="menuBanhDropdown">
                            <li><a class="dropdown-item" href="sweetbox.php">Sweetbox</a></li>
                            <li><a class="dropdown-item" href="sweetinbox.php">Sweetin Bánh hộp thiếc cao cấp</a></li>
                            <li><a class="dropdown-item" href="Mousse.php">Bánh Mousse</a></li>
                            <li><a class="dropdown-item" href="kembap.php">Bánh kem bắp</a></li>
                            <li><a class="dropdown-item" href="Entremet.php">Bánh Entremet</a></li>
                            <li><a class="dropdown-item" href="flangato.php">Bánh Flan Gato</a></li>
                            <li><a class="dropdown-item" href="#">BÁNH QUÀ TẶNG</a></li>
                            <li><hr class="dropdown-divider" style="border-color: rgba(255,255,255,0.2);"></li>
                        </ul>
                    </li>
                    <li class="nav-item"><a class="nav-link" href="khachhang.html">KHÁCH HÀNG THÂN THIẾT</a></li>
                    <li class="nav-item"><a class="nav-link" href="tranggiaohang.php">GIAO HÀNG</a></li>
                    <li class="nav-item"><a class="nav-link" href="tranglienhe.html">LIÊN HỆ</a></li>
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

    <section class="hero-section">
        <div class="container">
            <div class="product-main-info">
                <div class="product-image">
                    <img id="main-image" src="imgs/<?php echo htmlspecialchars($product['Anh']); ?>" alt="<?php echo htmlspecialchars($product['TieuDe']); ?>">

                    <div class="thumbnail-gallery">
                        <?php
                        $images = array_merge([$product['Anh']], $gallery_images);
                        if (empty($images)) {
                            echo "<p>Không có ảnh để hiển thị.</p>";
                        } else {
                            foreach ($images as $index => $image) {
                                echo '<img class="thumbnail ' . ($index === 0 ? 'active' : '') . '" src="imgs/' . htmlspecialchars($image) . '" alt="Thumbnail ' . ($index + 1) . '" data-index="' . $index . '">';
                            }
                        }
                        ?>
                    </div>
                </div>

                <div class="product-details">
                    <h1><?php echo htmlspecialchars($product['TieuDe']); ?></h1>
                    <div><strong>Hương vị:</strong>
                        <?php
                        echo "<ul>";
                        $package_contents = explode("\n", $product['MoTa']);
                        foreach ($package_contents as $tp) {
                            if (!empty(trim($tp))) {
                                echo "<li>" . trim($tp) . ".</li>";
                            }
                        }
                        echo "</ul>";
                        ?>
                    </div>
                    <p class="price"><?php echo number_format($product['Gia'], 0, ',', '.') . ' đ'; ?></p>

                    <div class="add-to-cart">
                        <div class="quantity-control">
                            <button class="quantity-btn" onclick="changeQuantity(-1)">-</button>
                            <input type="text" id="quantity" value="1" readonly>
                            <button class="quantity-btn" onclick="changeQuantity(1)">+</button>
                        </div>
                        <button class="add-to-cart-btn" onclick="addToCart(<?php echo $product['MaSP']; ?>, '<?php echo htmlspecialchars($product['TieuDe']); ?>', <?php echo $product['Gia']; ?>)">THÊM VÀO GIỎ HÀNG</button>
                    </div>

                    <p><strong>Phân loại:</strong> <?php echo htmlspecialchars($product['MaDMuc'] == 2 ? 'Bánh Flan Gato' : 'Loại khác'); ?></p>
                </div>
            </div> </div>

        <div class="product-description">
            <h2>Mô tả</h2>
            <hr>
            <p>Hay bắt đầu hành trình <strong>Sweetin</strong> với <strong><?php echo htmlspecialchars($product['TieuDe']); ?></strong> – loại bánh truyền chân Âu dành cho những tín đồ yêu chocolate. Lớp bánh chocolate đậm vị xen kẽ từng lớp kem mịn màng và phủ ngoài một lớp ganache bóng mượt chính là “giấc mơ” ngọt ngào mà bạn không thể bỏ lỡ.</p>
            <p>Từng lớp bánh chocolate đậm vị xen kẽ lớp kem mịn màng, phủ ngoài một lớp ganache bóng mượt – tất cả hòa quyện để tạo nên một trải nghiệm ngọt ngào đậm chất cao.</p>
            <p>Với 5 lớp bánh kết cấu khác biệt, cảm giác được muỗng “đập” vỡ lớp mặt giòn để khám phá những tầng bánh bên dưới sẽ khiến bạn thích thú. Hương vị đậm đà của chocolate nguyên chất được cân chỉnh hoàn hảo giữa ngọt và đắng, cùng chút hương thơm nồng nàn từ rượu Rhum trắng Bacardi, mang đến một món tráng miếng đầy thi vị.</p>
            <p><strong><?php echo htmlspecialchars($product['TieuDe']); ?></strong> có 02 phiên bản:</p>
            <ul>
                <li><strong>Classic:</strong> Đậm đà nguyên bản, với hạt giòn giòn bùi làm điểm nhấn.</li>
                <li><strong>Delight:</strong> Dành cho những ai yêu thích kết cấu mềm mịn và vị chocolate thanh túy.</li>
            </ul>
            <p>Bánh được đựng trong hộp thiếc sang trọng, giúp bảo quản tươi vui và mang lại cảm giác đẳng cấp.</p>
            <p>Xem thêm các loại bánh khác:</p>
        </div>

        <div class="container mt-5">
            <div class="related-products pt-4 border-top">
                <h3 class="mb-4 text-uppercase fw-bold" style="color: #b28509; font-size: 1.5rem;">Sản phẩm bạn có thể thích</h3>
                <div class="row row-cols-2 row-cols-md-4 g-4">
                    <?php
                    // Lấy ngẫu nhiên tối đa 4 sản phẩm cùng danh mục (loại trừ sản phẩm hiện tại)
                    $current_dmuc = $product['MaDMuc'];
                    $current_masp = $product['MaSP'];
                    
                    $suggest_sql = "SELECT * FROM sanpham WHERE MaDMuc = ? AND MaSP != ? ORDER BY RAND() LIMIT 4";
                    $stmt_suggest = $conn->prepare($suggest_sql);
                    $stmt_suggest->bind_param("ii", $current_dmuc, $current_masp);
                    $stmt_suggest->execute();
                    $suggest_result = $stmt_suggest->get_result();

                    // Nếu danh mục hiện tại không còn sản phẩm khác, lấy ngẫu nhiên 4 sản phẩm bất kỳ
                    if ($suggest_result->num_rows == 0) {
                        $suggest_sql = "SELECT * FROM sanpham WHERE MaSP != ? ORDER BY RAND() LIMIT 4";
                        $stmt_suggest = $conn->prepare($suggest_sql);
                        $stmt_suggest->bind_param("i", $current_masp);
                        $stmt_suggest->execute();
                        $suggest_result = $stmt_suggest->get_result();
                    }

                    while ($row_sp = $suggest_result->fetch_assoc()) {
                    ?>
                        <div class="col">
                            <div class="card h-100 shadow-sm border-0 product-card-hover">
                                <a href="SP.php?MaSP=<?php echo $row_sp['MaSP']; ?>" class="text-decoration-none text-dark">
                                    <div class="ratio ratio-1x1 overflow-hidden rounded-top">
                                        <img src="imgs/<?php echo htmlspecialchars($row_sp['Anh']); ?>" 
                                             class="card-img-top object-fit-cover img-fluid" 
                                             alt="<?php echo htmlspecialchars($row_sp['TieuDe']); ?>"
                                             style="transition: transform 0.3s ease;">
                                    </div>
                                    <div class="card-body p-3 d-flex flex-column justify-content-between">
                                        <h5 class="card-title fs-6 text-truncate mb-2" title="<?php echo htmlspecialchars($row_sp['TieuDe']); ?>">
                                            <?php echo htmlspecialchars($row_sp['TieuDe']); ?>
                                        </h5>
                                        <p class="card-text fw-bold text-danger mb-0">
                                            <?php echo number_format($row_sp['Gia'], 0, ',', '.') . ' đ'; ?>
                                        </p>
                                    </div>
                                </a>
                            </div>
                        </div>
                    <?php 
                    }
                    $stmt_suggest->close();
                    $conn->close(); // Đóng kết nối CSDL tại cuối trang an toàn
                    ?>
                </div>
            </div>
        </div>
        </section>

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

    <div class="social-buttons">
        <a href="#" class="btn btn-facebook"><i class="fab fa-facebook-f"></i></a>
        <a href="#" class="btn btn-zalo">Z</a>
        <a href="tel:028.8888.3388" class="btn btn-phone"><i class="fas fa-phone"></i></a>
    </div>
    <div class="phone-number">028.8888.3388</div>
    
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

    <script src="Xuli/FADEIN.js"></script>
    <script src="Xuli/cb.js"></script>
    <div class="toast-container position-fixed top-0 end-0 p-3">
        <div id="addToCartToast" class="toast" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="toast-header">
                <strong class="me-auto">Thông báo</strong>
                <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
            <div class="toast-body">
                Thêm vào giỏ hàng thành công!
                <div class="mt-2">
                    <a href="giohang.php" class="btn btn-sm btn-primary">Xem giỏ hàng</a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Xử lý tăng/giảm số lượng
        function changeQuantity(change) {
            const quantityInput = document.getElementById('quantity');
            let quantity = parseInt(quantityInput.value);

            quantity += change;

            // Giới hạn số lượng: tối thiểu 1, tối đa 99
            if (quantity < 1) quantity = 1;
            if (quantity > 99) quantity = 99;

            quantityInput.value = quantity;
        }

        // Xử lý thêm vào giỏ hàng qua AJAX
        function addToCart(maSP, tieuDe, gia) {
            const quantity = document.getElementById('quantity').value;

            // Tạo đối tượng dữ liệu để gửi
            const data = {
                add_to_cart: true,
                MaSP: maSP,
                TieuDe: tieuDe,
                Gia: gia,
                quantity: quantity
            };

            // Gửi yêu cầu AJAX
            fetch('giohang.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(data)
            })
            .then(response => response.json())
            .then(result => {
                const toastElement = document.getElementById('addToCartToast');
                const toastBody = toastElement.querySelector('.toast-body');
                if (result.success) {
                    toastBody.innerHTML = 'Thêm vào giỏ hàng thành công!<div class="mt-2"><a href="giohang.php" class="btn btn-sm btn-primary">Xem giỏ hàng</a></div>';
                    toastElement.classList.remove('bg-danger');
                    toastElement.classList.add('bg-success', 'text-white');
                } else {
                    toastBody.textContent = 'Có lỗi xảy ra, vui lòng thử lại!';
                    toastElement.classList.remove('bg-success');
                    toastElement.classList.add('bg-danger', 'text-white');
                }
                const toast = new bootstrap.Toast(toastElement);
                toast.show();
            })
            .catch(error => {
                console.error('Error:', error);
                const toastElement = document.getElementById('addToCartToast');
                const toastBody = toastElement.querySelector('.toast-body');
                toastBody.textContent = 'Có lỗi xảy ra, vui lòng thử lại!';
                toastElement.classList.remove('bg-success');
                toastElement.classList.add('bg-danger', 'text-white');
                const toast = new bootstrap.Toast(toastElement);
                toast.show();
            });
        }

        // Xử lý click vào thumbnail
        const thumbnails = document.querySelectorAll('.thumbnail-gallery .thumbnail');
        const mainImage = document.getElementById('main-image');
        thumbnails.forEach(thumbnail => {
            thumbnail.addEventListener('click', function() {
                thumbnails.forEach(thumb => thumb.classList.remove('active'));
                this.classList.add('active');
                mainImage.src = this.src;
            });
        });
    </script>
    <script src="Xuli/FADEIN.js" defer></script>
</body>
</html>