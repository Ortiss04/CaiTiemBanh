<?php
// admin/api_get_orders.php
session_start();
include '../config/config.php';

// Kiểm tra quyền Admin
if (!isset($_SESSION['admin']) || $_SESSION['admin'] !== true) {
    exit('Access Denied');
}

// Lấy danh sách đơn hàng mới nhất
$sql = "SELECT * FROM donhang ORDER BY NgayDat DESC";
$donHangResult = $conn->query($sql);

if ($donHangResult->num_rows > 0) {
    while ($donHang = $donHangResult->fetch_assoc()) {
        // Tô màu vàng nếu đơn chưa xử lý
        $rowClass = ($donHang['TrangThai'] == 0) ? 'table-warning' : '';
        
        // Xử lý hiển thị trạng thái
        $statusBadge = ($donHang['TrangThai'] == 0) 
            ? '<span class="badge bg-warning text-dark">Chờ xử lý</span>' 
            : '<span class="badge bg-success">Đã xử lý</span>';

        // Xử lý nút xác nhận (chỉ hiện khi chưa xử lý)
        $confirmBtn = ($donHang['TrangThai'] == 0) 
            ? '<a href="capnhat.php?id='.$donHang['MaDonHang'].'&status=1" class="btn btn-success btn-sm"><i class="fas fa-check"></i></a> ' 
            : '';

        echo '<tr class="'.$rowClass.'">
                <td>#'.$donHang['MaDonHang'].'</td>
                <td>'.htmlspecialchars($donHang['TenKH']).'</td>
                <td class="fw-bold">'.number_format($donHang['TongTien'], 0, ',', '.').' đ</td>
                <td>'.date('d/m/Y H:i', strtotime($donHang['NgayDat'])).'</td>
                <td>'.$statusBadge.'</td>
                <td>
                    <a href="xem.php?id='.$donHang['MaDonHang'].'" class="btn btn-info btn-sm text-white"><i class="fas fa-eye"></i></a>
                    '.$confirmBtn.'
                    <a href="inhoadon.php?id='.$donHang['MaDonHang'].'" class="btn btn-secondary btn-sm" target="_blank"><i class="fas fa-print"></i></a>
                    <a href="xoa.php?id='.$donHang['MaDonHang'].'" class="btn btn-danger btn-sm" onclick="return confirm(\'Xóa đơn hàng này?\');"><i class="fas fa-trash"></i></a>
                </td>
              </tr>';
    }
} else {
    echo '<tr><td colspan="6" class="text-center">Chưa có đơn hàng nào.</td></tr>';
}
$conn->close();
?>