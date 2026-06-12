<?php
session_start();

// Định nghĩa tài khoản admin
define('ADMIN_USERNAME', 'Thuan');
define('ADMIN_PASSWORD', '00001');

// Kiểm tra kết nối database
include_once '../config/config.php';

if (!$conn) {
    die("Kết nối database thất bại: " . mysqli_connect_error());
}

// Xử lý đăng ký
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'register') {
    $tenNgDung = htmlspecialchars($_POST['tenNgDung']);
    $email = htmlspecialchars($_POST['email']);
    $sdt = htmlspecialchars($_POST['sdt']);
    $diaChi = htmlspecialchars($_POST['diaChi']);
    $password = $_POST['password']; // Không mã hóa mật khẩu
    $maVT = 2;
    $ngayTao = date('Y-m-d H:i:s');
    $ngayCapNhat = date('Y-m-d H:i:s');

    try {
        // Kiểm tra email đã tồn tại
        $check_email = $conn->prepare("SELECT email FROM nguoidung WHERE email = ?");
        if (!$check_email) {
            throw new Exception("Lỗi kiểm tra email: " . $conn->error);
        }
        $check_email->bind_param("s", $email);
        $check_email->execute();
        $result = $check_email->get_result();

        if ($result->num_rows > 0) {
            header("Location: dangnhap.php?submitted=true&error=" . urlencode("Email đã được sử dụng! Vui lòng chọn email khác."));
            exit();
        }
        $check_email->close();

        // Chèn dữ liệu vào bảng nguoidung
        $stmt = $conn->prepare("INSERT INTO nguoidung (TenNgDung, email, SDT, DiaChi, password, MaVT, NgayTao, NgayCapNhat) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        if (!$stmt) {
            throw new Exception("Lỗi prepare statement: " . $conn->error);
        }

        $stmt->bind_param("sssssiss", $tenNgDung, $email, $sdt, $diaChi, $password, $maVT, $ngayTao, $ngayCapNhat);
        
        if ($stmt->execute()) {
            header("Location: dangnhap.php?submitted=true&success=" . urlencode("Đăng ký thành công! Vui lòng đăng nhập."));
            exit();
        } else {
            header("Location: dangnhap.php?submitted=true&error=" . urlencode("Đăng ký thất bại: " . $conn->error));
            exit();
        }
        $stmt->close();
    } catch (Exception $e) {
        header("Location: dangnhap.php?submitted=true&error=" . urlencode("Đăng ký thất bại: " . $e->getMessage()));
        exit();
    }
}

// Xử lý đăng nhập
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'login') {
    $username = $_POST['username']; // Tên người dùng thay vì email
    $password = $_POST['password'];

    // Kiểm tra thông tin đăng nhập admin
    if ($username === ADMIN_USERNAME && $password === ADMIN_PASSWORD) {
        $_SESSION['admin'] = true;
        header("Location: admin.php");
        exit();
    } else {
        // Kiểm tra đăng nhập người dùng thường với TenNgDung
        $stmt = $conn->prepare("SELECT * FROM nguoidung WHERE TenNgDung = ? AND password = ?");
        if (!$stmt) {
            die("Lỗi prepare statement: " . $conn->error);
        }

        $stmt->bind_param("ss", $username, $password);
        
        if (!$stmt->execute()) {
            die("Lỗi execute statement: " . $stmt->error);
        }

        $result = $stmt->get_result();
        
        if ($result && $result->num_rows > 0) {
            $user = $result->fetch_assoc();
            $_SESSION['user_id'] = $user['MaNgDung'];
            $_SESSION['user_name'] = $user['TenNgDung']; // Giữ lại cho các mục đích khác
            $_SESSION['user_role'] = $user['MaVT'];

            // === PHẦN ĐÃ SỬA ĐỂ FIX LỖI THANH TOÁN ===
            // Lưu thông tin để trang thanh toán tự động điền
            $_SESSION['TenNgDung'] = $user['TenNgDung']; 
            $_SESSION['email'] = $user['email']; 
            $_SESSION['SDT'] = $user['SDT'];
            // === KẾT THÚC PHẦN SỬA ===

            header("Location: ../index.php");
            exit();
        } else {
            header("Location: dangnhap.php?submitted=true&error=" . urlencode("Tên đăng nhập hoặc mật khẩu không đúng!") . "&tab=login");
            exit();
        }
        $stmt->close();
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng Nhập - Cái Tiệm Bánh</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <style>
        :root {
            --primary-color: #396f10; /* Màu xanh chủ đạo */
            --accent-color: #FFEB3B;  /* Màu vàng điểm nhấn */
            --bg-color: #f4f7f2;      /* Màu nền nhẹ */
            --text-color: #333;
            --error-color: #dc3545;
            --success-color: #198754;
        }

        body {
            font-family: 'Arial', sans-serif;
            background-color: var(--bg-color);
            background-image: radial-gradient(#396f10 0.5px, transparent 0.5px), radial-gradient(#396f10 0.5px, var(--bg-color) 0.5px);
            background-size: 20px 20px;
            background-position: 0 0, 10px 10px;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            padding: 20px;
        }

        .login-wrapper {
            width: 100%;
            max-width: 400px;
            animation: fadeIn 0.5s ease-in-out;
        }

        .login-container {
            background-color: #ffffff;
            box-shadow: 0 10px 25px rgba(57, 111, 16, 0.15);
            border-radius: 20px;
            overflow: hidden;
            border: 1px solid rgba(57, 111, 16, 0.1);
        }

        .logo-area {
            text-align: center;
            padding: 30px 20px 10px;
            background-color: #fff;
        }

        .logo-area img {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--primary-color);
            padding: 3px;
        }

        .logo-area h2 {
            margin: 15px 0 0;
            color: var(--primary-color);
            font-size: 24px;
            font-weight: bold;
        }

        .tab {
            display: flex;
            background-color: #f8f9fa;
            padding: 10px 20px 0;
            border-bottom: 1px solid #eee;
        }

        .tab button {
            flex: 1;
            padding: 15px;
            border: none;
            background-color: transparent;
            color: #6c757d;
            cursor: pointer;
            font-weight: bold;
            font-size: 16px;
            transition: all 0.3s;
            border-bottom: 3px solid transparent;
        }

        .tab button.active {
            color: var(--primary-color);
            border-bottom: 3px solid var(--primary-color);
            background-color: #fff;
            border-radius: 10px 10px 0 0;
        }

        .tab button:hover:not(.active) {
            color: var(--primary-color);
            background-color: rgba(57, 111, 16, 0.05);
        }

        .form-section {
            padding: 30px;
            display: none;
        }

        .form-section.active {
            display: block;
            animation: slideUp 0.3s ease-out;
        }

        label {
            display: block;
            margin-bottom: 8px;
            color: var(--text-color);
            font-weight: 600;
            font-size: 14px;
        }

        .input-group {
            position: relative;
            margin-bottom: 20px;
        }

        input[type="text"],
        input[type="password"],
        input[type="email"],
        input[type="tel"] {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e9ecef;
            border-radius: 10px;
            box-sizing: border-box;
            font-size: 14px;
            transition: border-color 0.3s;
            background-color: #fdfdfd;
        }

        input:focus {
            outline: none;
            border-color: var(--primary-color);
            background-color: #fff;
        }

        .password-input-group {
            position: relative;
        }

        .toggle-password {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            color: #6c757d;
            padding: 0;
        }

        .toggle-password:hover {
            color: var(--primary-color);
        }

        button[type="submit"] {
            width: 100%;
            padding: 14px;
            background-color: var(--primary-color);
            color: #fff;
            border: none;
            border-radius: 30px;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 6px rgba(57, 111, 16, 0.2);
        }

        button[type="submit"]:hover {
            background-color: #2d5a0c;
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(57, 111, 16, 0.3);
        }

        .error-message,
        .success-message {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
            font-size: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .error-message {
            background-color: #fde8e8;
            color: var(--error-color);
            border: 1px solid #fbd5d5;
        }

        .success-message {
            background-color: #def7ec;
            color: var(--success-color);
            border: 1px solid #bcf0da;
        }

        .forgot-password {
            margin-top: 20px;
            text-align: center;
            font-size: 14px;
        }

        .forgot-password a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 600;
        }

        .forgot-password a:hover {
            text-decoration: underline;
            color: #2d5a0c;
        }

        .back-home {
            text-align: center;
            margin-top: 20px;
        }
        
        .back-home a {
            color: #666;
            text-decoration: none;
            font-size: 14px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: color 0.3s;
        }

        .back-home a:hover {
            color: var(--primary-color);
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>
    <div class="login-wrapper">
        <div class="login-container">
            <div class="logo-area">
                <img src="../imgs/logo.png" alt="Cái Tiệm Bánh Logo">
                <h2>Cái Tiệm Bánh</h2>
            </div>

            <div class="tab">
                <button class="tablinks" onclick="openTab(event, 'login')">ĐĂNG NHẬP</button>
                <button class="tablinks" onclick="openTab(event, 'register')">ĐĂNG KÝ</button>
            </div>

            <div id="login" class="form-section active">
                <?php if (isset($_GET['error'])): ?>
                    <div class="error-message" style="display: flex;">
                        <i class="fas fa-exclamation-circle"></i>
                        <?php echo htmlspecialchars($_GET['error']); ?>
                    </div>
                <?php endif; ?>

                <form action="dangnhap.php" method="POST">
                    <input type="hidden" name="action" value="login">
                    <div class="input-group">
                        <label for="username">Tên Người Dùng</label>
                        <input type="text" id="username" name="username" required placeholder="Nhập tên đăng nhập...">
                    </div>

                    <div class="input-group">
                        <label for="password">Mật Khẩu</label>
                        <div class="password-input-group">
                            <input type="password" id="password" name="password" required placeholder="Nhập mật khẩu...">
                            <button type="button" class="toggle-password" onclick="togglePassword('password')">
                                <i class="far fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit">Đăng Nhập</button>
                </form>

                <div class="forgot-password">
                    <p>Quên mật khẩu? <a href="#">Khôi phục ngay</a></p>
                </div>
            </div>

            <div id="register" class="form-section">
                <?php if (isset($_GET['success'])): ?>
                    <div class="success-message" style="display: flex;">
                        <i class="fas fa-check-circle"></i>
                        <?php echo htmlspecialchars($_GET['success']); ?>
                    </div>
                <?php endif; ?>
                <?php if (isset($_GET['error'])): ?>
                    <div class="error-message" style="display: flex;">
                        <i class="fas fa-exclamation-circle"></i>
                        <?php echo htmlspecialchars($_GET['error']); ?>
                    </div>
                <?php endif; ?>

                <form action="dangnhap.php" method="POST">
                    <input type="hidden" name="action" value="register">
                    
                    <div class="input-group">
                        <label for="tenNgDung">Tên Người Dùng</label>
                        <input type="text" id="tenNgDung" name="tenNgDung" required placeholder="Chọn tên hiển thị...">
                    </div>

                    <div class="input-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" required placeholder="example@email.com">
                    </div>

                    <div class="input-group">
                        <label for="sdt">Số Điện Thoại</label>
                        <input type="tel" id="sdt" name="sdt" required placeholder="09xxxxxxxx">
                    </div>

                    <div class="input-group">
                        <label for="diaChi">Địa Chỉ</label>
                        <input type="text" id="diaChi" name="diaChi" required placeholder="Số nhà, đường, phường...">
                    </div>

                    <div class="input-group">
                        <label for="reg-password">Mật Khẩu</label>
                        <div class="password-input-group">
                            <input type="password" id="reg-password" name="password" required placeholder="Tạo mật khẩu...">
                            <button type="button" class="toggle-password" onclick="togglePassword('reg-password')">
                                <i class="far fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit">Đăng Ký Thành Viên</button>
                </form>
            </div>
        </div>
        
        <div class="back-home">
            <a href="../index.php"><i class="fas fa-arrow-left"></i> Quay lại Trang Chủ</a>
        </div>
    </div>

   <script>
    function openTab(event, tabName) {
        var i, tabcontent, tablinks;
        tabcontent = document.getElementsByClassName("form-section");
        for (i = 0; i < tabcontent.length; i++) {
            tabcontent[i].classList.remove("active");
            tabcontent[i].style.display = "none";
        }
        tablinks = document.getElementsByClassName("tablinks");
        for (i = 0; i < tablinks.length; i++) {
            tablinks[i].className = tablinks[i].className.replace(" active", "");
        }
        document.getElementById(tabName).style.display = "block";
        // Trigger reflow to restart animation
        void document.getElementById(tabName).offsetWidth; 
        document.getElementById(tabName).classList.add("active");

        if (event) {
            event.currentTarget.className += " active";
        } else {
            const tabButtons = document.querySelectorAll(".tab button");
            tabButtons.forEach(btn => {
                if (btn.textContent.toLowerCase().includes(tabName === 'login' ? 'đăng nhập' : 'đăng ký')) {
                    btn.classList.add('active');
                } else {
                    btn.classList.remove('active');
                }
            });
        }
    }

    function hideMessages() {
        const messages = document.querySelectorAll('.error-message, .success-message');
        messages.forEach(message => {
            message.style.opacity = '0';
            setTimeout(() => {
                message.style.display = 'none';
                message.style.opacity = '1';
            }, 500);
        });
    }

    function togglePassword(inputId) {
        const passwordInput = document.getElementById(inputId);
        const toggleButton = passwordInput.nextElementSibling;
        const icon = toggleButton.querySelector('i');

        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        } else {
            passwordInput.type = 'password';
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    }

    document.addEventListener("DOMContentLoaded", function() {
        const urlParams = new URLSearchParams(window.location.search);
        const submitted = urlParams.has('submitted');
        const success = urlParams.get('success');
        const error = urlParams.get('error');
        const tab = urlParams.get('tab');

        if (submitted) {
            if (success) {
                openTab(null, 'login');
                const msg = document.createElement('div');
                msg.className = 'success-message';
                msg.style.display = 'flex';
                msg.innerHTML = '<i class="fas fa-check-circle"></i> ' + decodeURIComponent(success);
                document.getElementById('login').insertBefore(msg, document.getElementById('login').firstChild);
            } else if (error) {
                const targetTab = tab || 'register';
                openTab(null, targetTab);
                
                const targetSection = document.getElementById(targetTab);
                const msg = document.createElement('div');
                msg.className = 'error-message';
                msg.style.display = 'flex';
                msg.innerHTML = '<i class="fas fa-exclamation-circle"></i> ' + decodeURIComponent(error);
                targetSection.insertBefore(msg, targetSection.firstChild);
            }

            setTimeout(hideMessages, 5000); // Ẩn thông báo sau 5 giây
        } else {
            openTab(null, 'login');
        }
    });
</script>

</body>
</html>