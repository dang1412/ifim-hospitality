<?php
// module/hospitality/app-manage/price_set.php

error_reporting(E_ALL); ini_set('display_errors', 1);
ob_start();

include_once '/home/huykhoib/public_html/include/config.php';
include_once $root_dir . '/include/mysql_conn.php';
include_once $root_dir . '/include/func_user.php';

// Kiểm tra quyền
$u_id = $_SESSION['visitor_id'] ?? 0;
if ($u_id == 0) {
    die("<h3 style='color:black;text-align:center;margin-top:50px;'>Vui lòng đăng nhập để quản lý.</h3>");
}

// Lấy room_id từ URL
$room_id = isset($_GET['room_id']) ? intval($_GET['room_id']) : 0;
if ($room_id <= 0) die("Mã phòng không hợp lệ.");

$message = "";

// Lấy Tên Homestay - Tên Phòng
$stmt_info = $conn->prepare("
    SELECT r.room_name, h.name AS homestay_name 
    FROM hosp_rooms r 
    JOIN hosp_homestays h ON r.homestay_id = h.id 
    WHERE r.id = ?
");
$stmt_info->bind_param("i", $room_id);
$stmt_info->execute();
$room_info = $stmt_info->get_result()->fetch_assoc();

if (!$room_info) {
    die("Không tìm thấy thông tin phòng. Vui lòng kiểm tra lại ID.");
}
$display_name = htmlspecialchars($room_info['homestay_name'] . ' - ' . $room_info['room_name']);

// =========================================================================
// XỬ LÝ CÁC ACTION (POST & GET)
// =========================================================================

// 1. THÊM MỚI BỘ GIÁ
if (isset($_POST['action']) && $_POST['action'] == 'add_price_set') {
    $set_name = $_POST['set_name'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $weekday_price = intval($_POST['weekday_price']);
    $weekend_price = intval($_POST['weekend_price']);
    $holiday_price = intval($_POST['holiday_price']);

    $stmt_insert = $conn->prepare("INSERT INTO hosp_price_set (room_id, set_name, start_date, end_date, weekday_price, weekend_price, holiday_price, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)");
    $stmt_insert->bind_param("isssiii", $room_id, $set_name, $start_date, $end_date, $weekday_price, $weekend_price, $holiday_price);
    
    if ($stmt_insert->execute()) {
        $message = "<div class='alert alert-success'><i class='fas fa-check-circle'></i> Thêm bộ giá mẫu mới thành công!</div>";
    } else {
        $message = "<div class='alert alert-danger'>Lỗi: " . $stmt_insert->error . "</div>";
    }
}

// 2. CẬP NHẬT (SỬA) BỘ GIÁ
if (isset($_POST['action']) && $_POST['action'] == 'edit_price_set') {
    $set_id = intval($_POST['set_id']);
    $set_name = $_POST['set_name'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $weekday_price = intval($_POST['weekday_price']);
    $weekend_price = intval($_POST['weekend_price']);
    $holiday_price = intval($_POST['holiday_price']);

    $stmt_update = $conn->prepare("UPDATE hosp_price_set SET set_name=?, start_date=?, end_date=?, weekday_price=?, weekend_price=?, holiday_price=? WHERE id=? AND room_id=?");
    $stmt_update->bind_param("sssiiiii", $set_name, $start_date, $end_date, $weekday_price, $weekend_price, $holiday_price, $set_id, $room_id);
    
    if ($stmt_update->execute()) {
        $message = "<div class='alert alert-success'><i class='fas fa-check-circle'></i> Cập nhật bộ giá thành công!</div>";
    } else {
        $message = "<div class='alert alert-danger'>Lỗi: " . $stmt_update->error . "</div>";
    }
}

// 3. XÓA HOÀN TOÀN BỘ GIÁ
if (isset($_GET['action']) && $_GET['action'] == 'del_set') {
    $set_id = intval($_GET['set_id']);
    $stmt_del = $conn->prepare("DELETE FROM hosp_price_set WHERE id = ? AND room_id = ?");
    $stmt_del->bind_param("ii", $set_id, $room_id);
    if ($stmt_del->execute()) {
        $message = "<div class='alert alert-success'><i class='fas fa-trash-alt'></i> Đã xóa bộ giá thành công!</div>";
    }
}

// 4. CHẠY BỘ GIÁ VÀO BẢNG hosp_price
if (isset($_POST['action']) && $_POST['action'] == 'run_price_set') {
    $set_id = intval($_POST['set_id']);
    
    $stmt_set = $conn->prepare("SELECT * FROM hosp_price_set WHERE id = ? AND room_id = ?");
    $stmt_set->bind_param("ii", $set_id, $room_id);
    $stmt_set->execute();
    $row_set = $stmt_set->get_result()->fetch_assoc();
    
    if ($row_set) {
        $start = new DateTime($row_set['start_date']);
        $end = new DateTime($row_set['end_date']);
        $end->modify('+1 day'); 

        $interval = new DateInterval('P1D');
        $daterange = new DatePeriod($start, $interval ,$end);

        $success_count = 0;
        $ignored_count = 0;
        
        $holidays = [];
        $res_holidays = $conn->query("SELECT holiday_date FROM hosp_holidays");
        if ($res_holidays) {
            while ($h = $res_holidays->fetch_assoc()) {
                $holidays[] = $h['holiday_date'];
            }
        }

        $stmt_check = $conn->prepare("SELECT is_custom FROM hosp_price WHERE room_id = ? AND price_date = ?");
        $stmt_update = $conn->prepare("UPDATE hosp_price SET current_price = ? WHERE room_id = ? AND price_date = ?");
        $stmt_insert = $conn->prepare("INSERT INTO hosp_price (room_id, price_date, current_price, is_custom) VALUES (?, ?, ?, 0)");

        foreach($daterange as $date){
            $current_date = $date->format("Y-m-d");
            $day_of_week = $date->format("N"); 
            
            if (in_array($current_date, $holidays)) {
                $applied_price = $row_set['holiday_price'];
            } elseif ($day_of_week >= 5) { 
                $applied_price = $row_set['weekend_price'];
            } else { 
                $applied_price = $row_set['weekday_price'];
            }

            $stmt_check->bind_param("is", $room_id, $current_date);
            $stmt_check->execute();
            $res_check = $stmt_check->get_result();
            
            if ($row_check = $res_check->fetch_assoc()) {
                if ($row_check['is_custom'] == 1) {
                    $ignored_count++;
                    continue;
                } else {
                    $stmt_update->bind_param("iis", $applied_price, $room_id, $current_date);
                    if ($stmt_update->execute()) $success_count++;
                }
            } else {
                $stmt_insert->bind_param("isi", $room_id, $current_date, $applied_price);
                if ($stmt_insert->execute()) $success_count++;
            }
        }
        
        $msg_detail = "Đã áp dụng giá thành công cho <strong>$success_count ngày</strong>.";
        if ($ignored_count > 0) {
            $msg_detail .= " Giữ nguyên <strong>$ignored_count ngày</strong> do chủ nhà tự đặt tay.";
        }
        $message = "<div class='alert alert-info'><i class='fas fa-info-circle'></i> $msg_detail</div>";
    }
}

// 5. GỠ BỎ ÁP DỤNG (XÓA GIÁ AUTO KHỎI hosp_price)
if (isset($_POST['action']) && $_POST['action'] == 'clear_applied') {
    $set_id = intval($_POST['set_id']);
    
    $stmt_set = $conn->prepare("SELECT start_date, end_date FROM hosp_price_set WHERE id = ? AND room_id = ?");
    $stmt_set->bind_param("ii", $set_id, $room_id);
    $stmt_set->execute();
    $row_set = $stmt_set->get_result()->fetch_assoc();
    
    if ($row_set) {
        $start = $row_set['start_date'];
        $end = $row_set['end_date'];
        
        // CHỈ xóa những ngày tự động sinh (is_custom = 0)
        $stmt_clear = $conn->prepare("DELETE FROM hosp_price WHERE room_id = ? AND price_date BETWEEN ? AND ? AND is_custom = 0");
        $stmt_clear->bind_param("iss", $room_id, $start, $end);
        $stmt_clear->execute();
        $deleted_rows = $stmt_clear->affected_rows;
        
        $message = "<div class='alert alert-warning'><i class='fas fa-eraser'></i> Đã gỡ bỏ <strong>$deleted_rows ngày</strong> thiết lập tự động trong khoảng $start đến $end. (Các ngày sửa tay vẫn được giữ nguyên).</div>";
    }
}

// Lấy danh sách bộ giá mẫu hiện tại
$stmt_list = $conn->prepare("SELECT * FROM hosp_price_set WHERE room_id = ? ORDER BY id DESC");
$stmt_list->bind_param("i", $room_id);
$stmt_list->execute();
$result_list = $stmt_list->get_result();

// Chuẩn bị statement để đếm trạng thái (Dùng trong vòng lặp)
$stmt_status = $conn->prepare("SELECT COUNT(*) as cnt FROM hosp_price WHERE room_id = ? AND price_date BETWEEN ? AND ?");
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Bộ Giá - <?php echo $display_name; ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .action-group form { display: inline-block; margin: 0; }
    </style>
</head>
<body class="bg-light py-4">

<div class="container-fluid" style="max-width: 1400px;">
    <div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom">
        <h2 class="m-0">
            <i class="fas fa-tags text-warning me-2"></i>Cấu hình giá: 
            <span class="text-primary fw-bold"><?php echo $display_name; ?></span>
        </h2>
        <a href="price.php?room_id=<?= $room_id ?>" class="btn btn-outline-secondary fw-bold px-4">
            <i class="fas fa-calendar-days me-1"></i> LỊCH GIÁ CỤ THỂ
        </a>
        <a href="manage.php?tab=room" class="btn btn-outline-secondary fw-bold px-4">
            <i class="fas fa-arrow-left me-1"></i> HOME
        </a>
    </div>
    
    <?php if(!empty($message)) echo $message; ?>

    <div class="row">
        <div class="col-xl-3 col-lg-4 mb-4">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-primary text-white fw-bold"><i class="fas fa-plus-circle me-1"></i> Thêm bộ giá mới</div>
                <div class="card-body bg-white">
                    <form action="" method="POST">
                        <input type="hidden" name="action" value="add_price_set">
                        
                        <div class="mb-3">
                            <label class="form-label font-weight-bold">Tên bộ giá:</label>
                            <input type="text" name="set_name" class="form-control" placeholder="Ví dụ: Giá mùa hè 2026..." required>
                        </div>
                        <div class="row">
                            <div class="col-6 mb-3">
                                <label class="form-label">Từ ngày:</label>
                                <input type="date" name="start_date" class="form-control" required>
                            </div>
                            <div class="col-6 mb-3">
                                <label class="form-label">Đến ngày:</label>
                                <input type="date" name="end_date" class="form-control" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Giá ngày thường (T2-T5):</label>
                            <div class="input-group">
                                <input type="number" name="weekday_price" class="form-control" value="0" min="0" required>
                                <span class="input-group-text bg-light">VND</span>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Giá cuối tuần (T6-CN):</label>
                            <div class="input-group">
                                <input type="number" name="weekend_price" class="form-control" value="0" min="0" required>
                                <span class="input-group-text bg-light">VND</span>
                            </div>
                        </div>
                        <div class="mb-4">
                            <label class="form-label">Giá ngày Lễ/Tết:</label>
                            <div class="input-group">
                                <input type="number" name="holiday_price" class="form-control" value="0" min="0" required>
                                <span class="input-group-text bg-light">VND</span>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-success w-100 fw-bold">LƯU CẤU HÌNH</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-xl-9 col-lg-8">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-dark text-white fw-bold"><i class="fas fa-list me-1"></i> Danh sách bộ giá đã thiết lập</div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover mb-0 align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 20%;">Tên bộ giá</th>
                                    <th>Thời gian</th>
                                    <th>Bảng giá</th>
                                    <th class="text-center">Trạng thái</th>
                                    <th class="text-center" style="width: 260px;">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if($result_list->num_rows > 0): ?>
                                    <?php while($row = $result_list->fetch_assoc()): 
                                        // KIỂM TRA TRẠNG THÁI: Xem trong khoảng ngày này có giá nào được áp dụng chưa
                                        $stmt_status->bind_param("iss", $room_id, $row['start_date'], $row['end_date']);
                                        $stmt_status->execute();
                                        $status_res = $stmt_status->get_result()->fetch_assoc();
                                        $is_applied = ($status_res['cnt'] > 0);
                                    ?>
                                        <tr>
                                            <td><strong class="text-primary"><?php echo htmlspecialchars($row['set_name']); ?></strong></td>
                                            <td>
                                                <small class="text-muted">Từ:</small> <b><?php echo date('d/m/Y', strtotime($row['start_date'])); ?></b><br>
                                                <small class="text-muted">Đến:</small> <b><?php echo date('d/m/Y', strtotime($row['end_date'])); ?></b>
                                            </td>
                                            <td>
                                                <small class="text-muted d-block">T2-T5: <span class="text-success fw-bold"><?php echo number_format($row['weekday_price']); ?>đ</span></small>
                                                <small class="text-muted d-block">T6-CN: <span class="text-warning text-dark fw-bold"><?php echo number_format($row['weekend_price']); ?>đ</span></small>
                                                <small class="text-muted d-block">Lễ Tết: <span class="text-danger fw-bold"><?php echo number_format($row['holiday_price']); ?>đ</span></small>
                                            </td>
                                            
                                            <td class="text-center">
                                                <?php if($is_applied): ?>
                                                    <span class="badge bg-success px-2 py-1"><i class="fas fa-check"></i> Đã áp dụng</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary px-2 py-1">Chưa áp dụng</span>
                                                <?php endif; ?>
                                            </td>

                                            <td class="text-center action-group">
                                                <form action="" method="POST" onsubmit="return confirm('Tiến hành ĐẶT GIÁ vào lịch phòng?\n(Các ngày bạn đã tự sửa tay sẽ không bị ghi đè)');" class="mb-1">
                                                    <input type="hidden" name="action" value="run_price_set">
                                                    <input type="hidden" name="set_id" value="<?php echo $row['id']; ?>">
                                                    <button type="submit" class="btn btn-primary btn-sm px-2 fw-bold" title="Áp dụng giá vào lịch">
                                                        <i class="fas fa-bolt text-warning"></i> Nạp Giá
                                                    </button>
                                                </form>

                                                <form action="" method="POST" onsubmit="return confirm('Bạn muốn XÓA BỎ các mức giá tự động trong khoảng thời gian này?\n(Các ngày bạn đã tự sửa tay vẫn được giữ nguyên)');" class="mb-1">
                                                    <input type="hidden" name="action" value="clear_applied">
                                                    <input type="hidden" name="set_id" value="<?php echo $row['id']; ?>">
                                                    <button type="submit" class="btn btn-warning btn-sm px-2 fw-bold" <?= !$is_applied ? 'disabled' : '' ?> title="Gỡ bỏ giá đã áp dụng">
                                                        <i class="fas fa-eraser"></i> Gỡ
                                                    </button>
                                                </form>
                                                
                                                <br>

                                                <button type="button" class="btn btn-info btn-sm text-white px-2 mt-1" onclick='editPriceSet(<?= json_encode($row, JSON_HEX_APOS|JSON_HEX_QUOT) ?>)' title="Chỉnh sửa cấu hình">
                                                    <i class="fas fa-edit"></i> Sửa
                                                </button>

                                                <a href="?room_id=<?= $room_id ?>&action=del_set&set_id=<?= $row['id'] ?>" class="btn btn-danger btn-sm px-2 mt-1" onclick="return confirm('Bạn chắc chắn muốn XÓA VĨNH VIỄN bộ cấu hình giá này chứ?');" title="Xóa bộ cấu hình">
                                                    <i class="fas fa-trash"></i> Xóa Set
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="text-center p-5 text-muted">
                                            <i class="fas fa-box-open fs-2 mb-3 d-block opacity-50"></i>
                                            Chưa có cấu hình bộ giá mẫu nào cho phòng này.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="editSetModal" tabindex="-1">
  <div class="modal-dialog">
    <form class="modal-content" method="POST">
      <div class="modal-header bg-info text-white">
        <h5 class="modal-title fw-bold"><i class="fas fa-edit"></i> Sửa Bộ Giá</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="action" value="edit_price_set">
        <input type="hidden" name="set_id" id="edit_set_id" value="">
        
        <div class="mb-3">
            <label class="form-label fw-bold">Tên bộ giá:</label>
            <input type="text" name="set_name" id="edit_set_name" class="form-control" required>
        </div>
        <div class="row">
            <div class="col-6 mb-3">
                <label class="form-label">Từ ngày:</label>
                <input type="date" name="start_date" id="edit_start_date" class="form-control" required>
            </div>
            <div class="col-6 mb-3">
                <label class="form-label">Đến ngày:</label>
                <input type="date" name="end_date" id="edit_end_date" class="form-control" required>
            </div>
        </div>
        <div class="mb-3">
            <label class="form-label">Giá T2-T5:</label>
            <input type="number" name="weekday_price" id="edit_weekday_price" class="form-control" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Giá T6-CN:</label>
            <input type="number" name="weekend_price" id="edit_weekend_price" class="form-control" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Giá Lễ Tết:</label>
            <input type="number" name="holiday_price" id="edit_holiday_price" class="form-control" required>
        </div>
      </div>
      <div class="modal-footer">
        <button type="submit" class="btn btn-info text-white fw-bold w-100">CẬP NHẬT THAY ĐỔI</button>
      </div>
    </form>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const editModal = new bootstrap.Modal(document.getElementById('editSetModal'));
    
    function editPriceSet(data) {
        document.getElementById('edit_set_id').value = data.id;
        document.getElementById('edit_set_name').value = data.set_name;
        document.getElementById('edit_start_date').value = data.start_date;
        document.getElementById('edit_end_date').value = data.end_date;
        document.getElementById('edit_weekday_price').value = data.weekday_price;
        document.getElementById('edit_weekend_price').value = data.weekend_price;
        document.getElementById('edit_holiday_price').value = data.holiday_price;
        editModal.show();
    }
</script>

</body>
</html>
<?php ob_end_flush(); ?>