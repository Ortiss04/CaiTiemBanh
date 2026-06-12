<?php
date_default_timezone_set('Asia/Ho_Chi_Minh');

/*
 * CẤU HÌNH VNPAY
 */
$vnp_TmnCode = "8DHAVWEW"; // Thay bằng mã của bạn
$vnp_HashSecret = "YYY661633ISQ45W9GJJ3RYNTQEOVQ16T"; // Thay bằng mã của bạn
$vnp_Url = "https://sandbox.vnpayment.vn/paymentv2/vpcpay.html";
// Link trả về sau khi thanh toán xong (Sửa lại tên miền của bạn)
$vnp_Returnurl = "http://caitiembanh.free.nf/vnpay_return.php"; 
$vnp_apiUrl = "http://sandbox.vnpayment.vn/merchant_webapi/merchant.html";
$apiUrl = "https://sandbox.vnpayment.vn/merchant_webapi/api/transaction";
$startTime = date("YmdHis");
$expire = date('YmdHis',strtotime('+15 minutes',strtotime($startTime)));
?>