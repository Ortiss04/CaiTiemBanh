<?php
// admin/api_get_notifications.php
include '../config/config.php';

// Lấy 5 đơn hàng mới nhất
$sql = "SELECT MaDonHang, TenKH, NgayDat, TrangThai FROM donhang ORDER BY NgayDat DESC LIMIT 5";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    echo '<li><h6 class="dropdown-header">Đơn hàng gần đây</h6></li>';
    while ($row = $result->fetch_assoc()) {
        $time = date('H:i d/m', strtotime($row['NgayDat']));
        // Nếu đơn chưa xử lý thì tô đậm hoặc thêm icon
        $statusClass = ($row['TrangThai'] == 0) ? 'fw-bold text-dark' : 'text-muted';
        $icon = ($row['TrangThai'] == 0) ? '<i class="fas fa-circle text-warning fs-6 me-1" style="font-size: 8px;"></i>' : '';
        
        echo '<li>
                <a class="dropdown-item d-flex align-items-center gap-2 py-2" href="xem.php?id='.$row['MaDonHang'].'">
                    <div class="flex-grow-1">
                        <div class="'.$statusClass.' small">'.$icon.' Đơn #'.$row['MaDonHang'].' - '.$row['TenKH'].'</div>
                        <div class="text-muted" style="font-size: 0.75rem;">'.$time.'</div>
                    </div>
                </a>
              </li>';
        echo '<li><hr class="dropdown-divider my-0"></li>';
    }
    echo '<li><a class="dropdown-item text-center small text-primary py-2" href="#orders-section">Xem tất cả đơn hàng</a></li>';
} else {
    echo '<li><span class="dropdown-item text-muted small">Chưa có thông báo nào</span></li>';
}
$conn->close();
?>