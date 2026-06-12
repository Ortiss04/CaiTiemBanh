<?php
// admin/api_check_order.php
include '../config/config.php';

header('Content-Type: application/json');

// Lấy mã đơn hàng lớn nhất hiện tại
$sql = "SELECT MAX(MaDonHang) as max_id, COUNT(*) as total_orders FROM donhang";
$result = $conn->query($sql);
$row = $result->fetch_assoc();

echo json_encode([
    'max_id' => $row['max_id'] ?? 0,
    'total_orders' => $row['total_orders']
]);

$conn->close();
?>