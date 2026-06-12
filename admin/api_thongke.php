<?php
// admin/api_thongke.php
header('Content-Type: application/json');
include '../config/config.php'; // Đảm bảo đường dẫn đúng tới file config

// 1. Thống kê DOANH THU 7 ngày gần nhất
// Logic: Lấy ngày và tổng tiền từ bảng donhang, nhóm theo NgayDat
$sqlDoanhThu = "SELECT NgayDat, SUM(TongTien) as DoanhThu 
                FROM donhang 
                WHERE TrangThai != -1  -- Chỉ lấy đơn chưa hủy (tuỳ quy ước của bạn)
                GROUP BY NgayDat 
                ORDER BY NgayDat DESC 
                LIMIT 7";
$resultDoanhThu = $conn->query($sqlDoanhThu);

$labelsDoanhThu = [];
$dataDoanhThu = [];

// Lưu ý: Đảo ngược mảng để ngày cũ nhất hiện bên trái biểu đồ
$rows = [];
while($row = $resultDoanhThu->fetch_assoc()) {
    $rows[] = $row;
}
$rows = array_reverse($rows);

foreach($rows as $row) {
    $labelsDoanhThu[] = date('d/m', strtotime($row['NgayDat'])); // Định dạng ngày/tháng
    $dataDoanhThu[] = (int)$row['DoanhThu'];
}

// 2. Thống kê TOP 5 SẢN PHẨM BÁN CHẠY
// Logic: Join bảng chitietdonhang với sanpham, sum SoLuong
$sqlTopSP = "SELECT sp.TieuDe, SUM(ct.SoLuong) as TongBan 
             FROM chitietdonhang ct
             JOIN sanpham sp ON ct.MaSP = sp.MaSP
             GROUP BY ct.MaSP 
             ORDER BY TongBan DESC 
             LIMIT 5";
$resultTopSP = $conn->query($sqlTopSP);

$labelsTopSP = [];
$dataTopSP = [];

while($row = $resultTopSP->fetch_assoc()) {
    $labelsTopSP[] = $row['TieuDe']; // Tên bánh
    $dataTopSP[] = (int)$row['TongBan'];
}

// Trả về JSON chung
echo json_encode([
    'doanh_thu' => [
        'labels' => $labelsDoanhThu,
        'data' => $dataDoanhThu
    ],
    'top_sp' => [
        'labels' => $labelsTopSP,
        'data' => $dataTopSP
    ]
]);
?>