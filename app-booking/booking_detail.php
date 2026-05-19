<?php
error_reporting(E_ALL); ini_set('display_errors', 1);
ob_start();

include_once '/home/huykhoib/public_html/include/config.php';
include_once $root_dir . '/include/mysql_conn.php';
include_once $root_dir . '/include/func_user.php';

$u_id = $_SESSION['visitor_id'] ?? 0;
if ($u_id == 0) die("Vui lòng đăng nhập.");

// XỬ LÝ HỦY ĐẶT PHÒNG
if (isset($_GET['action']) && $_GET['action'] == 'cancel' && isset($_GET['id'])) {
    $b_id = intval($_GET['id']);
    $conn->query("UPDATE hosp_bookings SET status = 'cancelled' WHERE id = $b_id AND sale_id = $u_id");
    header("Location: booking_detail.php?msg=cancelled"); exit;
}

// LẤY DANH SÁCH BOOKING CỦA SALES NÀY
$bookings = $conn->query("
    SELECT b.*, r.room_name, h.name as h_name 
    FROM hosp_bookings b 
    JOIN hosp_rooms r ON b.room_id = r.id 
    JOIN hosp_homestays h ON r.homestay_id = h.id 
    WHERE b.sale_id = $u_id 
    ORDER BY b.check_in DESC
");
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Danh sách đơn đặt phòng</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-light p-4">
<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-list-ul text-primary"></i> Đơn đã đặt</h2>
        <a href="booking.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left"></i> Quay lại</a>
    </div>

    <table class="table table-hover bg-white shadow-sm rounded">
        <thead class="table-dark">
            <tr>
                <th>Khách</th><th>Phòng</th><th>Thời gian</th><th>Tổng tiền</th><th>Trạng thái</th><th>Thao tác</th>
            </tr>
        </thead>
        <tbody>
            <?php while($b = $bookings->fetch_assoc()): ?>
            <tr>
                <td><strong><?= htmlspecialchars($b['guest_name']) ?></strong><br><small><?= $b['guest_phone'] ?></small></td>
                <td><?= $b['h_name'] ?> - <?= $b['room_name'] ?></td>
                <td><?= date('d/m', strtotime($b['check_in'])) ?> - <?= date('d/m', strtotime($b['check_out'])) ?></td>
                <td class="text-danger fw-bold"><?= number_format($b['total_price']) ?>đ</td>
                <td>
                    <?php 
                        $status_map = ['pending'=>'Chờ', 'checked_in'=>'Đang ở', 'checked_out'=>'Trả phòng', 'cancelled'=>'Đã hủy'];
                        echo $status_map[$b['status']] ?? 'Khác'; 
                    ?>
                </td>
                <td>
                    <?php if($b['status'] != 'cancelled'): ?>
                        <button class="btn btn-sm btn-info text-white" onclick="alert('Tính năng sửa đang phát triển')">Sửa</button>
                        <a href="?action=cancel&id=<?= $b['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Xác nhận hủy?')">Hủy</a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>
</body>
</html>