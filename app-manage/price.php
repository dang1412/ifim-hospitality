<?php
// module/hospitality/app-manage/price.php

error_reporting(E_ALL); ini_set('display_errors', 1);
ob_start();

include_once '/home/huykhoib/public_html/include/config.php';
include_once $root_dir . '/include/mysql_conn.php';
include_once $root_dir . '/include/func_user.php';

// 1. KIỂM TRA QUYỀN & LẤY THÔNG TIN PHÒNG
$u_id = $_SESSION['visitor_id'] ?? 0;
if ($u_id == 0) {
    die("<h3 style='color:black;text-align:center;margin-top:50px;'>Vui lòng đăng nhập để quản lý.</h3>");
}

$room_id = isset($_GET['room_id']) ? intval($_GET['room_id']) : 0;
if ($room_id <= 0) die("Mã phòng không hợp lệ.");

$stmt_info = $conn->prepare("
    SELECT r.room_name, h.name AS homestay_name 
    FROM hosp_rooms r 
    JOIN hosp_homestays h ON r.homestay_id = h.id 
    WHERE r.id = ?
");
$stmt_info->bind_param("i", $room_id);
$stmt_info->execute();
$room_info = $stmt_info->get_result()->fetch_assoc();

if (!$room_info) die("Không tìm thấy thông tin phòng. Vui lòng kiểm tra lại ID.");
$display_name = htmlspecialchars($room_info['homestay_name'] . ' - ' . $room_info['room_name']);

$message = "";

// 2. XỬ LÝ LƯU GIÁ CHỈNH TAY (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] == 'save_custom') {
        $p_date = $_POST['price_date'];
        $c_price = intval($_POST['custom_price']);
        
        // Kiểm tra xem ngày này đã có trong bảng chưa
        $stmt_check = $conn->prepare("SELECT id FROM hosp_price WHERE room_id = ? AND price_date = ?");
        $stmt_check->bind_param("is", $room_id, $p_date);
        $stmt_check->execute();
        
        if ($stmt_check->get_result()->num_rows > 0) {
            // Đã có -> Cập nhật và khóa is_custom = 1
            $stmt_upd = $conn->prepare("UPDATE hosp_price SET current_price = ?, is_custom = 1 WHERE room_id = ? AND price_date = ?");
            $stmt_upd->bind_param("iis", $c_price, $room_id, $p_date);
            $stmt_upd->execute();
        } else {
            // Chưa có -> Tạo mới và khóa is_custom = 1
            $stmt_ins = $conn->prepare("INSERT INTO hosp_price (room_id, price_date, current_price, is_custom) VALUES (?, ?, ?, 1)");
            $stmt_ins->bind_param("isi", $room_id, $p_date, $c_price);
            $stmt_ins->execute();
        }
        $message = "<div class='alert alert-success'><i class='fas fa-check-circle'></i> Đã lưu giá tùy chỉnh thành công cho ngày " . date('d/m/Y', strtotime($p_date)) . "</div>";
    }
    
    // Khôi phục về trạng thái tự động (Gỡ is_custom = 0)
    if (isset($_POST['action']) && $_POST['action'] == 'reset_auto') {
        $p_date = $_POST['price_date'];
        $stmt_reset = $conn->prepare("UPDATE hosp_price SET is_custom = 0 WHERE room_id = ? AND price_date = ?");
        $stmt_reset->bind_param("is", $room_id, $p_date);
        if ($stmt_reset->execute()) {
            $message = "<div class='alert alert-warning'><i class='fas fa-unlock'></i> Đã mở khóa ngày " . date('d/m/Y', strtotime($p_date)) . ". Giá sẽ được cập nhật theo Bộ Set ở lần nạp tới.</div>";
        }
    }
}

// 3. THIẾT LẬP THÁNG/NĂM HIỂN THỊ
$m = isset($_GET['m']) ? intval($_GET['m']) : intval(date('m'));
$y = isset($_GET['y']) ? intval($_GET['y']) : intval(date('Y'));

// Tính số ngày trong tháng
$days_in_month = cal_days_in_month(CAL_GREGORIAN, $m, $y);
$start_date = "$y-" . str_pad($m, 2, "0", STR_PAD_LEFT) . "-01";
$end_date = "$y-" . str_pad($m, 2, "0", STR_PAD_LEFT) . "-" . str_pad($days_in_month, 2, "0", STR_PAD_LEFT);

// Lấy toàn bộ dữ liệu giá của tháng này
$prices_data = [];
$stmt_prices = $conn->prepare("SELECT price_date, current_price, is_custom FROM hosp_price WHERE room_id = ? AND price_date BETWEEN ? AND ?");
$stmt_prices->bind_param("iss", $room_id, $start_date, $end_date);
$stmt_prices->execute();
$res_prices = $stmt_prices->get_result();
while ($row = $res_prices->fetch_assoc()) {
    $prices_data[$row['price_date']] = $row;
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Chỉnh Sửa Giá Ngày - <?php echo $display_name; ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .weekend-row { background-color: #fff7ed !important; } /* Nền cam nhạt cho cuối tuần */
        .custom-row { border-left: 4px solid #ef4444 !important; } /* Vạch đỏ cho ngày sửa tay */
    </style>
</head>
<body class="bg-light py-4">

<div class="container" style="max-width: 1000px;">
    <div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom">
        <h2 class="m-0">
            <i class="fas fa-calendar-alt text-warning me-2"></i>Lịch Giá: 
            <span class="text-primary fw-bold"><?php echo $display_name; ?></span>
        </h2>
        <div>
            <a href="price_set.php?room_id=<?= $room_id ?>" class="btn btn-primary fw-bold px-3 me-2">
                <i class="fas fa-layer-group me-1"></i> Về Đặt Giá
            </a>
            <a href="manage.php?tab=room" class="btn btn-outline-secondary fw-bold px-3">
                <i class="fas fa-arrow-left me-1"></i> HOME
            </a>
        </div>
    </div>
    
    <?php if(!empty($message)) echo $message; ?>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center py-3">
            <h5 class="m-0 fw-bold"><i class="fas fa-filter me-2"></i>Bảng giá chi tiết từng ngày</h5>
            <form method="GET" class="d-flex gap-2">
                <input type="hidden" name="room_id" value="<?= $room_id ?>">
                <select name="m" class="form-select form-select-sm w-auto fw-bold">
                    <?php for($i=1; $i<=12; $i++): ?>
                        <option value="<?= $i ?>" <?= $i==$m ? 'selected' : '' ?>>Tháng <?= $i ?></option>
                    <?php endfor; ?>
                </select>
                <select name="y" class="form-select form-select-sm w-auto fw-bold">
                    <?php for($i=date('Y')-1; $i<=date('Y')+2; $i++): ?>
                        <option value="<?= $i ?>" <?= $i==$y ? 'selected' : '' ?>>Năm <?= $i ?></option>
                    <?php endfor; ?>
                </select>
                <button type="submit" class="btn btn-sm btn-warning fw-bold px-3">Xem</button>
            </form>
        </div>
        
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Ngày</th>
                            <th>Thứ</th>
                            <th>Giá áp dụng (VND)</th>
                            <th>Trạng thái</th>
                            <th class="text-center">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        for ($d = 1; $d <= $days_in_month; $d++): 
                            $date_str = "$y-" . str_pad($m, 2, "0", STR_PAD_LEFT) . "-" . str_pad($d, 2, "0", STR_PAD_LEFT);
                            $timestamp = strtotime($date_str);
                            $day_name = date('l', $timestamp);
                            $day_num = date('N', $timestamp);
                            
                            // Dịch thứ sang tiếng Việt
                            $vn_days = ['Monday'=>'Thứ Hai', 'Tuesday'=>'Thứ Ba', 'Wednesday'=>'Thứ Tư', 'Thursday'=>'Thứ Năm', 'Friday'=>'Thứ Sáu', 'Saturday'=>'Thứ Bảy', 'Sunday'=>'Chủ Nhật'];
                            $is_weekend = ($day_num >= 5); // T6, T7, CN
                            
                            $has_data = isset($prices_data[$date_str]);
                            $is_custom = $has_data ? $prices_data[$date_str]['is_custom'] : 0;
                            $current_price = $has_data ? $prices_data[$date_str]['current_price'] : 0;
                            
                            // Class CSS báo hiệu
                            $row_class = '';
                            if ($is_weekend) $row_class .= ' weekend-row';
                            if ($is_custom) $row_class .= ' custom-row';
                        ?>
                        <tr class="<?= $row_class ?>">
                            <td class="ps-4 fw-bold"><?= date('d/m/Y', $timestamp) ?></td>
                            <td><?= $vn_days[$day_name] ?></td>
                            <td>
                                <?php if($has_data): ?>
                                    <span class="fs-5 fw-bold <?= $is_custom ? 'text-danger' : 'text-success' ?>">
                                        <?= number_format($current_price) ?>đ
                                    </span>
                                <?php else: ?>
                                    <span class="text-muted fst-italic">Chưa có giá</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if($is_custom): ?>
                                    <span class="badge bg-danger"><i class="fas fa-lock"></i> Sửa tay (Khóa đè)</span>
                                <?php elseif($has_data): ?>
                                    <span class="badge bg-success"><i class="fas fa-robot"></i> Auto Set</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Trống</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <button class="btn btn-sm btn-info text-white fw-bold px-3" 
                                        onclick="openCustomModal('<?= $date_str ?>', '<?= date('d/m/Y', $timestamp) ?>', <?= $current_price ?>)">
                                    <i class="fas fa-edit"></i> Sửa giá
                                </button>
                                
                                <?php if($is_custom): ?>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Gỡ khóa chỉnh tay? Giá của ngày này sẽ bị đè lại khi bạn chạy Bộ Set ở lần tiếp theo.');">
                                        <input type="hidden" name="action" value="reset_auto">
                                        <input type="hidden" name="price_date" value="<?= $date_str ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger px-2" title="Mở khóa auto"><i class="fas fa-unlock"></i></button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endfor; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="customPriceModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered modal-sm">
    <form class="modal-content" method="POST">
      <div class="modal-header bg-danger text-white">
        <h5 class="modal-title fw-bold"><i class="fas fa-pen-nib"></i> Sửa giá đặc biệt</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="action" value="save_custom">
        <input type="hidden" name="price_date" id="modal_date_val">
        
        <div class="text-center mb-3">
            <span class="text-muted">Áp dụng cho ngày</span><br>
            <h4 class="fw-bold text-primary" id="modal_date_display"></h4>
        </div>
        
        <div class="mb-3">
            <label class="form-label fw-bold text-danger">Nhập giá trị mới:</label>
            <div class="input-group">
                <input type="number" name="custom_price" id="modal_price_input" class="form-control form-control-lg fw-bold text-danger" required min="0">
                <span class="input-group-text">VND</span>
            </div>
            <small class="text-muted mt-2 d-block">
                <i class="fas fa-info-circle"></i> Khi lưu, ngày này sẽ được <b>khóa (is_custom=1)</b>, không bị ghi đè bởi cấu hình tự động nữa.
            </small>
        </div>
      </div>
      <div class="modal-footer border-0">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
        <button type="submit" class="btn btn-danger fw-bold">LƯU & KHÓA GIÁ</button>
      </div>
    </form>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const cpModal = new bootstrap.Modal(document.getElementById('customPriceModal'));
    
    function openCustomModal(dbDate, displayDate, currentPrice) {
        document.getElementById('modal_date_val').value = dbDate;
        document.getElementById('modal_date_display').innerText = displayDate;
        document.getElementById('modal_price_input').value = currentPrice > 0 ? currentPrice : '';
        cpModal.show();
    }
</script>

</body>
</html>
<?php ob_end_flush(); ?>