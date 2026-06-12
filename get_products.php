<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

include '../config/config.php';

// Truy vấn danh sách sản phẩm
$sql = "select name,tieude, mota,gia FROM sanpham,danhmuc
            where sanpham.MaDMuc=danhmuc.id";
$result = $conn->query($sql);

$products = [];
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $products[] = [
            'name' => $row['tieude'],
            'price' => number_format($row['gia'], 0, ',', '.') . ' đ',
            'priceRaw' => (int)$row['gia'], // Giá gốc để so sánh
            'description' => $row['mota'] ?: 'Không có mô tả.',
            'type' => $row['name'] ?: 'Không xác định'
        ];
    }
}

$conn->close();

// Trả về dữ liệu dưới dạng JSON
echo json_encode($products);
?>