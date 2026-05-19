<?php
error_reporting(E_ALL); ini_set('display_errors', 1);
ob_start();

include_once '/home/huykhoib/public_html/include/config.php';

include_once $root_dir . '/include/mysql_conn.php';
include_once $root_dir . '/include/func_user.php';

// Kiểm tra đăng nhập
$u_id = $_SESSION['visitor_id'] ?? 0;
if ($u_id == 0) {
    header('location: https://ifim.shop/tv/login.php?redir=https://ifim.shop/module/hospitality/app-manage/manage.php');
    die("<h3 style='text-align:center;margin-top:50px;'>Vui lòng đăng nhập để quản lý Homestay.</h3>");
}

// Hàm quét thư mục theme
function getAvailableThemes() {
    $theme_dir = "../theme/"; // Thư mục theme
    $themes = [];
    if (is_dir($theme_dir)) {
        $dirs = array_filter(glob($theme_dir . '*'), 'is_dir');
        foreach ($dirs as $dir) {
            $themes[] = basename($dir); // Lấy tên folder (VD: default, art_light)
        }
    }
    // Nếu chưa có thư mục nào, trả về default
    return empty($themes) ? ['default'] : $themes;
}
$available_themes = getAvailableThemes();

// Hàm hỗ trợ đọc ảnh hiện có
function getHospImages($type, $id) {
    global $root_dir;
    $dir = $root_dir . "/pictures/hospitality/";
    $images = [];
    if (file_exists($dir)) {
        $files = glob($dir . $type . "_" . $id . "_*.png");
        foreach ($files as $file) $images[] = basename($file);
    }
    return $images;
}

// 1. XỬ LÝ LƯU & XÓA DỮ LIỆU (POST & GET)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] == 'save') {
    $type = $_POST['type'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    
    // Hàm Upload ảnh
    $processUploads = function($t_type, $t_id) {
        global $root_dir;
        $target_dir = $root_dir . "/pictures/hospitality/";
        if (!file_exists($target_dir)) mkdir($target_dir, 0777, true);
        if (isset($_FILES['images']['name'][0]) && $_FILES['images']['name'][0] != '') {
            $existing = glob($target_dir . $t_type . "_" . $t_id . "_*.png");
            $next_index = count($existing) + 1;
            foreach ($_FILES['images']['tmp_name'] as $key => $tmp_name) {
                if ($_FILES['images']['error'][$key] == 0) {
                    $file_name = $t_type . "_" . $t_id . "_" . $next_index . ".png";
                    move_uploaded_file($tmp_name, $target_dir . $file_name);
                    $next_index++;
                }
            }
        }
    };

    if ($type == 'homestay') {
        $name = $_POST['name']; $msg = $_POST['welcome_msg'];
        $ssid = $_POST['wifi_ssid']; $pwd = $_POST['wifi_pass'];
        $hotline = $_POST['hotline']; $address = $_POST['address'];
        $map = $_POST['google_map_link'];
        $lat = !empty($_POST['lat']) ? (float)$_POST['lat'] : null;
        $lng = !empty($_POST['lng']) ? (float)$_POST['lng'] : null;
        $theme = $_POST['theme'] ?? 'default';
        $comm_rate = !empty($_POST['commission_rate']) ? (float)$_POST['commission_rate'] : 0.00;
        $dep_bank = $_POST['deposit_bank'] ?? '';

        if ($id > 0) {
            $stmt = $conn->prepare("UPDATE hosp_homestays SET name=?, welcome_msg=?, wifi_ssid=?, wifi_pass=?, hotline=?, address=?, google_map_link=?, lat=?, lng=?, theme=?, commission_rate=?, deposit_bank=? WHERE id=? AND user_id=?");
            $stmt->bind_param("sssssssddsdsii", $name, $msg, $ssid, $pwd, $hotline, $address, $map, $lat, $lng, $theme, $comm_rate, $dep_bank, $id, $u_id);
            $stmt->execute();
        } else {
            $stmt = $conn->prepare("INSERT INTO hosp_homestays (user_id, name, welcome_msg, wifi_ssid, wifi_pass, hotline, address, google_map_link, lat, lng, theme, commission_rate, deposit_bank) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("isssssssddsds", $u_id, $name, $msg, $ssid, $pwd, $hotline, $address, $map, $lat, $lng, $theme, $comm_rate, $dep_bank);
            $stmt->execute();
            $id = $conn->insert_id;
        }
        $processUploads('homestay', $id); // upload ảnh
    } 
    elseif ($type == 'room') {
        $homestay_id = (int)$_POST['homestay_id'];
        $room_name = $_POST['room_name'];
        $tv_code = $_POST['tv_device_code'];

        if ($id > 0) {
            $stmt = $conn->prepare("UPDATE hosp_rooms SET homestay_id=?, room_name=?, tv_device_code=? WHERE id=?");
            $stmt->bind_param("issi", $homestay_id, $room_name, $tv_code, $id);
            $stmt->execute();
        } else {
            $stmt = $conn->prepare("INSERT INTO hosp_rooms (homestay_id, room_name, tv_device_code) VALUES (?, ?, ?)");
            $stmt->bind_param("iss", $homestay_id, $room_name, $tv_code);
            $stmt->execute();
            $id = $conn->insert_id;
        }
        $processUploads('room', $id);
    }
    elseif ($type == 'booking') {
        $room_id = (int)$_POST['room_id'];
        $guest_name = $_POST['guest_name'];
        $check_in = str_replace('T', ' ', $_POST['check_in']); // Định dạng HTML5 datetime-local sang MySQL
        $check_out = str_replace('T', ' ', $_POST['check_out']);
        $status = $_POST['status'];

        if ($id > 0) {
            $stmt = $conn->prepare("UPDATE hosp_bookings SET room_id=?, guest_name=?, check_in=?, check_out=?, status=? WHERE id=?");
            $stmt->bind_param("issssi", $room_id, $guest_name, $check_in, $check_out, $status, $id);
            $stmt->execute();
        } else {
            $stmt = $conn->prepare("INSERT INTO hosp_bookings (room_id, guest_name, check_in, check_out, status) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("issss", $room_id, $guest_name, $check_in, $check_out, $status);
            $stmt->execute();
        }
    }
    header("Location: manage.php?tab=" . $type); exit;
}

// Xử lý XÓA
if (isset($_GET['action']) && $_GET['action'] == 'del') {
    $type = $_GET['type'];
    $id = (int)$_GET['id'];
    // Xóa Homestay (Tự động xóa luôn Room và Booking nhờ ON DELETE CASCADE)
    if ($type == 'homestay') $conn->query("DELETE FROM hosp_homestays WHERE id=$id AND user_id=$u_id");
    if ($type == 'room') $conn->query("DELETE FROM hosp_rooms WHERE id=$id");
    if ($type == 'booking') $conn->query("DELETE FROM hosp_bookings WHERE id=$id");
    header("Location: manage.php?tab=" . $type); exit;
}

// 2. LẤY DỮ LIỆU HIỂN THỊ
$tab = $_GET['tab'] ?? 'homestay';

// Lấy danh sách Homestay
$homestays = $conn->query("SELECT * FROM hosp_homestays WHERE user_id = $u_id ORDER BY id DESC");
$homestay_list = [];
while ($h = $homestays->fetch_assoc()) {
    $h['images'] = getHospImages('homestay', $h['id']);
    $homestay_list[] = $h;
}

// Lấy danh sách Phòng (kèm tên Homestay)
$rooms = $conn->query("SELECT r.*, h.name as h_name FROM hosp_rooms r JOIN hosp_homestays h ON r.homestay_id = h.id WHERE h.user_id = $u_id ORDER BY r.id DESC");
$room_list = [];
while ($r = $rooms->fetch_assoc()) {
    $r['images'] = getHospImages('room', $r['id']);
    $room_list[] = $r;
}

// Lấy danh sách Booking (kèm tên Phòng và Homestay)
$bookings = $conn->query("SELECT b.*, r.room_name, h.name as h_name FROM hosp_bookings b JOIN hosp_rooms r ON b.room_id = r.id JOIN hosp_homestays h ON r.homestay_id = h.id WHERE h.user_id = $u_id ORDER BY b.check_in DESC");
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý Hệ thống Hospitality</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <style>
        :root { --accent: #f97316; }
        body { background: #080808; color: #eee; font-family: 'Segoe UI', Tahoma, sans-serif; }
        .nav-tabs .nav-link { color: #aaa; font-weight: bold; border: none; }
        .nav-tabs .nav-link.active { background: transparent; color: var(--accent); border-bottom: 3px solid var(--accent); }
        .table-dark { background-color: #151515; }
        .modal-content { background-color: #1a1a1a; color: white; border: 1px solid #333; }
        .form-control, .form-select { background-color: #2a2a2a; color: white; border: 1px solid #444; }
        .form-control:focus, .form-select:focus { background-color: #333; color: white; border-color: var(--accent); box-shadow: none; }
        
        /* Container tổng */
        .manage-nav-wrapper {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 25px;
            background: #f8fafc;
            padding: 15px 20px;
            border-radius: 15px;
            border: 1px solid #e2e8f0;
        }
        
        .nav-label {
            font-weight: 700;
            color: #475569;
            font-size: 0.95rem;
            white-space: nowrap;
        }
        
        /* Container của Select để tùy biến mũi tên */
        .custom-select-container {
            position: relative;
            width: 250px;
        }
        
        .modern-select {
            width: 100%;
            padding: 10px 15px;
            font-size: 0.95rem;
            font-weight: 600;
            color: #1e293b;
            background-color: #ffffff;
            border: 2px solid #cbd5e1;
            border-radius: 10px;
            appearance: none; /* Ẩn mũi tên mặc định */
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        /* Hiệu ứng khi Hover và Focus */
        .modern-select:hover {
            border-color: #f97316; /* Màu cam iFIM */
            background-color: #fff7ed;
        }
        
        .modern-select:focus {
            outline: none;
            border-color: #f97316;
            box-shadow: 0 0 0 3px rgba(249, 115, 22, 0.1);
        }
        
        /* Tạo mũi tên tùy chỉnh */
        .select-arrow {
            position: absolute;
            top: 50%;
            right: 15px;
            transform: translateY(-50%);
            width: 0; 
            height: 0; 
            border-left: 5px solid transparent;
            border-right: 5px solid transparent;
            border-top: 6px solid #64748b;
            pointer-events: none;
        }
        
        .modern-select:focus + .select-arrow {
            border-top-color: #f97316;
        }
</style>
</head>
<body>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-white"><i class="fas fa-building text-warning me-2"></i>QUẢN LÝ HOSPITALITY</h2>
        <div class="manage-nav-wrapper">
            <div class="custom-select-container">
                <select class="modern-select" onChange="window.location.href='destination_manage.php?view=' + this.value;">
                    <option value="">Destination Manage</option>
                    <option value="place">📍 Điểm Đến</option>
                    <option value="food">🍲 Ẩm Thực</option>
                    <option value="others">🛎️ Khác</option>
                </select>
                <div class="select-arrow"></div>
            </div>
            <a href="<?= $domain ?>/module/hospitality/index.php" class="btn btn-outline-secondary">Hospitality</a>
        </div>
    </div>

    <ul class="nav nav-tabs mb-4">
        <li class="nav-item">
            <a class="nav-link <?= $tab=='homestay'?'active':'' ?>" href="?tab=homestay"><i class="fas fa-home me-1"></i> Homestay</a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $tab=='room'?'active':'' ?>" href="?tab=room"><i class="fas fa-door-open me-1"></i> Danh sách Phòng</a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $tab=='booking'?'active':'' ?>" href="?tab=booking"><i class="fas fa-calendar-check me-1"></i> Khách lưu trú</a>
        </li>
    </ul>

    <div class="tab-content">
        
        <?php if ($tab == 'homestay'): ?>
        <div class="mb-3 text-end">
            <button class="btn btn-warning fw-bold" onclick="showHomestayModal()"><i class="fas fa-plus-circle"></i> THÊM TÒA NHÀ/KHU</button>
        </div>
        <div class="table-responsive">
            <table class="table table-dark table-hover border-secondary align-middle">
                <thead><tr><th>ID</th><th>Tên Homestay</th><th>Wifi</th><th>Địa chỉ</th><th>Hoa hồng & TK Cọc</th><th>Thao tác</th></tr></thead>
                <tbody>
                    <?php foreach($homestay_list as $h): ?>
                    <tr>
                        <td><?= $h['id'] ?></td>
                        <td class="fw-bold text-warning">
                            <?= htmlspecialchars($h['name']) ?>
                            <span class="badge bg-secondary fw-normal mt-1" style="cursor: pointer;" onclick="previewTheme('<?= htmlspecialchars($h['theme'] ?? 'default') ?>')">
                                <i class="fas fa-palette me-1"></i> <?= htmlspecialchars($h['theme'] ?? 'default') ?> 
                                <i class="fas fa-search ms-1" style="font-size: 0.8em;"></i>
                            </span>
                        </td>
                        <td><small>SSID: <?= htmlspecialchars($h['wifi_ssid']) ?><br>Pass: <?= htmlspecialchars($h['wifi_pass']) ?></small></td>
                        <td><?= htmlspecialchars($h['address']) ?></td>
                        <td>
                            <small>
                                <i class="fas fa-percentage text-danger me-1"></i>: <strong class="text-danger"><?= $h['commission_rate'] ?>%</strong><br>
                                <i class="fas fa-university text-info me-1"></i>: <span class="text-muted"><?= !empty($h['deposit_bank']) ? htmlspecialchars($h['deposit_bank']) : 'Chưa cấu hình' ?></span>
                            </small>
                        </td>
                        <td>
                            <button class="btn btn-sm btn-info text-white" onclick='editHomestay(<?= json_encode($h, JSON_HEX_APOS|JSON_HEX_QUOT) ?>)'><i class="fas fa-edit"></i></button>
                            <a href="?action=del&type=homestay&id=<?= $h['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Xóa khu này sẽ xóa TOÀN BỘ phòng và booking bên trong. Bạn chắc chứ?')"><i class="fas fa-trash"></i></a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <?php if ($tab == 'room'): ?>
        <div class="mb-3 text-end">
            <button class="btn btn-warning fw-bold" onclick="showRoomModal()"><i class="fas fa-plus-circle"></i> THÊM PHÒNG MỚI</button>
        </div>
        <div class="table-responsive">
            <table class="table table-dark table-hover border-secondary align-middle">
                <thead><tr><th>ID</th><th>Thuộc Khu/Tòa</th><th>Tên Phòng</th><th>Mã thiết bị TV (TV_Code)</th><th>Thao tác</th></tr></thead>
                <tbody>
                    <?php foreach($room_list as $r): ?>
                    <tr>
                        <td><?= $r['id'] ?></td>
                        <td class="text-info"><?= htmlspecialchars($r['h_name']) ?></td>
                        <td class="fw-bold"><?= htmlspecialchars($r['room_name']) ?></td>
                        <td><code class="text-warning"><?= htmlspecialchars($r['tv_device_code']) ?></code></td>
                        <td>
                            <button class="btn btn-sm btn-info text-white" onclick='editRoom(<?= json_encode($r, JSON_HEX_APOS|JSON_HEX_QUOT) ?>)'><i class="fas fa-edit"></i></button>
                            <a href="price_set.php?room_id=<?= $r['id'] ?>" class="btn btn-sm btn-success text-white" title="Cấu hình Giá phòng">
                                <i class="fas fa-tags"></i>
                            </a> ||
                            <a href="?action=del&type=room&id=<?= $r['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Xóa phòng này?')"><i class="fas fa-trash"></i></a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <?php if ($tab == 'booking'): ?>
        <div class="mb-3 text-end">
            <button class="btn btn-warning fw-bold" onclick="showBookingModal()"><i class="fas fa-plus-circle"></i> THÊM BOOKING MỚI</button>
        </div>
        <div class="table-responsive">
            <table class="table table-dark table-hover border-secondary align-middle">
                <thead><tr><th>Phòng</th><th>Tên Khách</th><th>Check-in</th><th>Check-out</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
                <tbody>
                    <?php while($b = $bookings->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <span class="text-info small"><?= htmlspecialchars($b['h_name']) ?></span><br>
                            <span class="fw-bold"><?= htmlspecialchars($b['room_name']) ?></span>
                        </td>
                        <td class="text-warning fw-bold"><?= htmlspecialchars($b['guest_name']) ?></td>
                        <td><?= date('d/m/Y H:i', strtotime($b['check_in'])) ?></td>
                        <td><?= date('d/m/Y H:i', strtotime($b['check_out'])) ?></td>
                        <td>
                            <?php 
                                if($b['status']=='checked_in') echo '<span class="badge bg-success">Đang ở</span>';
                                elseif($b['status']=='checked_out') echo '<span class="badge bg-secondary">Đã đi</span>';
                                elseif($b['status']=='pending') echo '<span class="badge bg-warning text-dark">Chờ nhận</span>';
                                else echo '<span class="badge bg-danger">Đã hủy</span>';
                            ?>
                        </td>
                        <td>
                            <button class="btn btn-sm btn-info text-white" onclick='editBooking(<?= json_encode($b, JSON_HEX_APOS|JSON_HEX_QUOT) ?>)'><i class="fas fa-edit"></i></button>
                            <a href="?action=del&type=booking&id=<?= $b['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Xóa booking này?')"><i class="fas fa-trash"></i></a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<div class="modal fade" id="homestayModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <form class="modal-content" method="POST" enctype="multipart/form-data">
      <div class="modal-header border-secondary">
        <h5 class="modal-title text-warning" id="hs_title">Thêm Homestay</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="type" value="homestay">
        <input type="hidden" name="id" id="hs_id" value="">
        
        <div class="row">
            <div class="col-md-8">
                <div class="mb-3">
                    <label>Tên Homestay / Khu *</label>
                    <input type="text" name="name" id="hs_name" class="form-control" required placeholder="VD: Sun Urban City">
                </div>
                <div class="mb-3">
                    <label>Hotline Lễ Tân</label>
                    <input type="text" name="hotline" id="hs_hotline" class="form-control">
                </div>
            </div>
            
            <div class="col-md-4 mb-3">
                <label>Giao diện (Theme)</label>
                <select name="theme" id="hs_theme" class="form-select" onchange="updateThemePreviewInForm()">
                    <?php foreach($available_themes as $t): ?>
                        <option value="<?= htmlspecialchars($t) ?>"><?= ucfirst($t) ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="mt-2 text-center bg-dark border border-secondary" style="height: 100px; border-radius: 8px; overflow: hidden;">
                    <img id="hs_theme_preview_img" 
                        src="../theme/default/preview.jpg" 
                        alt="Preview" 
                        style="object-fit: cover; height: 100%; width: 100%; cursor: pointer;"
                        onclick="previewTheme(document.getElementById('hs_theme').value)"
                        onerror="this.src='https://placehold.co/400x225/1e293b/fff?text=No+Preview';">
                </div>
            </div>
            
            <div class="col-12 mb-3">
                <label>Câu Chào Mừng (Hiển thị to trên TV)</label>
                <textarea name="welcome_msg" id="hs_msg" class="form-control" rows="2" placeholder="Chúc bạn có một kỳ nghỉ thật tuyệt vời..."></textarea>
            </div>
            <div class="col-md-6 mb-3">
                <label>Wifi SSID</label>
                <input type="text" name="wifi_ssid" id="hs_ssid" class="form-control">
            </div>
            <div class="col-md-6 mb-3">
                <label>Wifi Password</label>
                <input type="text" name="wifi_pass" id="hs_pwd" class="form-control">
            </div>
            <div class="col-12 mb-3">
                <label>Địa chỉ</label>
                <input type="text" name="address" id="hs_address" class="form-control">
            </div>
            <div class="col-12 mb-3">
                <label>Link Google Maps</label>
                <input type="text" name="google_map_link" id="hs_map" class="form-control">
            </div>
            <div class="col-md-6 mb-3">
                <label>Vĩ độ (Lat)</label>
                <input type="text" name="lat" id="hs_lat" class="form-control" placeholder="VD: 20.9676504">
            </div>
            <div class="col-md-6 mb-3">
                <label>Kinh độ (Lng)</label>
                <input type="text" name="lng" id="hs_lng" class="form-control" placeholder="VD: 105.8243514">
            </div>
            <div class="col-md-4 mb-3">
                <label>Tỷ lệ hoa hồng (%)</label>
                <input type="number" step="0.01" name="commission_rate" id="hs_comm" class="form-control" placeholder="VD: 5.00">
            </div>
            <div class="col-md-8 mb-3">
                <label>Tài khoản ngân hàng nhận đặt cọc</label>
                <input type="text" name="deposit_bank" id="hs_bank" class="form-control" placeholder="VD: MB Bank - 123456789 - NGUYEN VAN A">
            </div>
        </div>
        <div class="col-12 mb-3">
            <label>Upload Ảnh Homestay (Nhiều ảnh, định dạng PNG/JPG)</label>
            <input type="file" name="images[]" class="form-control" multiple accept="image/*">
            <div id="hs_image_preview" class="d-flex flex-wrap gap-2 mt-2"></div>
        </div>
      </div>
      <div class="modal-footer border-secondary">
        <button type="submit" class="btn btn-warning w-100 fw-bold">LƯU THÔNG TIN</button>
      </div>
    </form>
  </div>
</div>

<div class="modal fade" id="roomModal" tabindex="-1">
  <div class="modal-dialog">
    <form class="modal-content" method="POST" enctype="multipart/form-data">
      <div class="modal-header border-secondary">
        <h5 class="modal-title text-warning" id="rm_title">Thêm Phòng</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="type" value="room">
        <input type="hidden" name="id" id="rm_id" value="">
        
        <div class="mb-3">
            <label>Thuộc Homestay/Khu *</label>
            <select name="homestay_id" id="rm_homestay" class="form-select" required>
                <?php foreach($homestay_list as $h): ?>
                    <option value="<?= $h['id'] ?>"><?= htmlspecialchars($h['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label>Tên/Số Phòng *</label>
            <input type="text" name="room_name" id="rm_name" class="form-control" required placeholder="VD: Phòng 101, Villa A">
        </div>
        <div class="mb-3">
            <label>Mã thiết bị TV (TV Device Code)</label>
            <input type="text" name="tv_device_code" id="rm_code" class="form-control" placeholder="Để app iFIM nhận diện tự động">
        </div>
        <div class="mb-3">
            <label>Upload Ảnh Phòng (Nhiều ảnh)</label>
            <input type="file" name="images[]" class="form-control" multiple accept="image/*">
            <div id="rm_image_preview" class="d-flex flex-wrap gap-2 mt-2"></div>
        </div>
      </div>
      <div class="modal-footer border-secondary">
        <button type="submit" class="btn btn-warning w-100 fw-bold">LƯU PHÒNG</button>
      </div>
    </form>
  </div>
</div>

<div class="modal fade" id="bookingModal" tabindex="-1">
  <div class="modal-dialog">
    <form class="modal-content" method="POST">
      <div class="modal-header border-secondary">
        <h5 class="modal-title text-warning" id="bk_title">Thêm Khách (Booking)</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="type" value="booking">
        <input type="hidden" name="id" id="bk_id" value="">
        
        <div class="mb-3">
            <label>Chọn Phòng *</label>
            <select name="room_id" id="bk_room" class="form-select" required>
                <?php foreach($room_list as $r): ?>
                    <option value="<?= $r['id'] ?>"><?= htmlspecialchars($r['h_name']) ?> - <?= htmlspecialchars($r['room_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label>Tên Khách Hàng (Sẽ hiển thị trên TV) *</label>
            <input type="text" name="guest_name" id="bk_guest" class="form-control" required placeholder="VD: Chị Thủy">
        </div>
        <div class="row">
            <div class="col-6 mb-3">
                <label>Check-in *</label>
                <input type="datetime-local" name="check_in" id="bk_in" class="form-control" required>
            </div>
            <div class="col-6 mb-3">
                <label>Check-out *</label>
                <input type="datetime-local" name="check_out" id="bk_out" class="form-control" required>
            </div>
        </div>
        <div class="mb-3">
            <label>Trạng Thái</label>
            <select name="status" id="bk_status" class="form-select">
                <option value="pending">Chờ nhận phòng</option>
                <option value="checked_in" selected>Đang ở (Checked in)</option>
                <option value="checked_out">Đã trả phòng</option>
                <option value="cancelled">Hủy</option>
            </select>
        </div>
      </div>
      <div class="modal-footer border-secondary">
        <button type="submit" class="btn btn-warning w-100 fw-bold">LƯU BOOKING</button>
      </div>
    </form>
  </div>
</div>

<div class="modal fade" id="themePreviewModal" tabindex="-1" style="z-index: 1060;">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content bg-dark border-secondary">
      <div class="modal-header border-0 pb-2">
        <h5 class="modal-title text-warning"><i class="fas fa-image me-2"></i>Xem trước Theme: <span id="preview_theme_name" class="text-white"></span></h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body text-center p-0">
        <img id="preview_theme_img" src="" alt="Theme Preview" class="img-fluid w-100" style="border-bottom-left-radius: inherit; border-bottom-right-radius: inherit;" onerror="this.src='https://placehold.co/800x450/1e293b/fff?text=Chưa+có+ảnh+Preview';">
      </div>
    </div>
  </div>
</div>

<script>
// Logic Homestay
const modalHomestay = new bootstrap.Modal(document.getElementById('homestayModal'));
function showHomestayModal() {
    document.getElementById('hs_id').value = '';
    document.getElementById('hs_title').innerText = 'Thêm Tòa Nhà/Khu Mới';
    document.querySelector('#homestayModal form').reset();
    document.getElementById('hs_image_preview').innerHTML = '';
    document.getElementById('hs_comm').value = '';
    document.getElementById('hs_bank').value = '';
    
    // BỔ SUNG: Đặt về theme mặc định và load ảnh
    const themeSelect = document.getElementById('hs_theme');
    if (themeSelect.options.length > 0) {
        themeSelect.selectedIndex = 0; // Chọn dòng đầu tiên
    }
    updateThemePreviewInForm();
    
    modalHomestay.show();
}
function editHomestay(data) {
    document.getElementById('hs_id').value = data.id;
    document.getElementById('hs_title').innerText = 'Cập nhật Tòa Nhà/Khu';
    document.getElementById('hs_name').value = data.name;
    document.getElementById('hs_msg').value = data.welcome_msg;
    document.getElementById('hs_ssid').value = data.wifi_ssid;
    document.getElementById('hs_pwd').value = data.wifi_pass;
    document.getElementById('hs_hotline').value = data.hotline;
    document.getElementById('hs_address').value = data.address;
    document.getElementById('hs_map').value = data.google_map_link;
    document.getElementById('hs_lat').value = data.lat;
    document.getElementById('hs_lng').value = data.lng;
    document.getElementById('hs_theme').value = data.theme || 'default';
    document.getElementById('hs_comm').value = data.commission_rate || 0;
    document.getElementById('hs_bank').value = data.deposit_bank || '';
    
    // update ảnh theme
    updateThemePreviewInForm();
    
    renderImages('hs_image_preview', data.images);
    modalHomestay.show();
}

// Logic Room
const modalRoom = new bootstrap.Modal(document.getElementById('roomModal'));
function showRoomModal() {
    document.getElementById('rm_id').value = '';
    document.getElementById('rm_title').innerText = 'Thêm Phòng Mới';
    document.querySelector('#roomModal form').reset();
    document.getElementById('rm_image_preview').innerHTML = '';
    modalRoom.show();
}
function editRoom(data) {
    document.getElementById('rm_id').value = data.id;
    document.getElementById('rm_title').innerText = 'Cập nhật Phòng';
    document.getElementById('rm_homestay').value = data.homestay_id;
    document.getElementById('rm_name').value = data.room_name;
    document.getElementById('rm_code').value = data.tv_device_code;
    renderImages('rm_image_preview', data.images);
    modalRoom.show();
}

// AUTO-OPEN MODAL KHI VỪA UPLOAD XONG
document.addEventListener("DOMContentLoaded", function() {
    const urlParams = new URLSearchParams(window.location.search);
    const openId = urlParams.get('open_id');
    const tab = urlParams.get('tab');
    
    if (openId) {
        if (tab === 'homestay') {
            const hs_data = <?= json_encode($homestay_list, JSON_HEX_APOS|JSON_HEX_QUOT) ?>;
            const hs = hs_data.find(item => item.id == openId);
            if(hs) editHomestay(hs);
        } else if (tab === 'room') {
            const rm_data = <?= json_encode($room_list, JSON_HEX_APOS|JSON_HEX_QUOT) ?>;
            const rm = rm_data.find(item => item.id == openId);
            if(rm) editRoom(rm);
        } else if (tab === 'booking') {
            // Không có ảnh nhưng cứ tự mở booking cho đủ bộ
            const bk_data = [];
        }
    }
});

// Logic Booking
const modalBooking = new bootstrap.Modal(document.getElementById('bookingModal'));
function showBookingModal() {
    document.getElementById('bk_id').value = '';
    document.getElementById('bk_title').innerText = 'Thêm Booking Mới';
    document.querySelector('#bookingModal form').reset();
    
    // Gợi ý giờ checkin hiện tại
    const now = new Date();
    now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
    document.getElementById('bk_in').value = now.toISOString().slice(0,16);
    
    modalBooking.show();
}
function editBooking(data) {
    document.getElementById('bk_id').value = data.id;
    document.getElementById('bk_title').innerText = 'Cập nhật Booking';
    document.getElementById('bk_room').value = data.room_id;
    document.getElementById('bk_guest').value = data.guest_name;
    // Chuyển đổi định dạng từ MySQL (YYYY-MM-DD HH:MM:SS) sang HTML5 datetime-local (YYYY-MM-DDTHH:MM)
    document.getElementById('bk_in').value = data.check_in.replace(' ', 'T').substring(0, 16);
    document.getElementById('bk_out').value = data.check_out.replace(' ', 'T').substring(0, 16);
    document.getElementById('bk_status').value = data.status;
    modalBooking.show();
}

// Hàm tạo preview ảnh
function renderImages(containerId, images) {
    const container = document.getElementById(containerId);
    container.innerHTML = '';
    if(images && images.length > 0) {
        images.forEach(img => {
            container.innerHTML += `<img src="<?= $domain ?>/pictures/hospitality/${img}" style="width:80px; height:80px; object-fit:cover; border-radius:8px; border:2px solid #444;">`;
        });
    } else {
        container.innerHTML = '<span class="text-muted small">Chưa có ảnh nào</span>';
    }
}

// Logic Xem trước Theme (Preview)
const modalThemePreview = new bootstrap.Modal(document.getElementById('themePreviewModal'));
function previewTheme(themeName) {
    // 1. Cập nhật tên Theme lên tiêu đề Modal
    document.getElementById('preview_theme_name').innerText = themeName;
    
    // 2. Nối chuỗi tạo đường dẫn ảnh (VD: theme/art_light/preview.jpg)
    const imgPath = '../theme/' + themeName + '/preview.jpg';
    
    // 3. Đưa ảnh vào thẻ <img> và hiển thị Modal
    document.getElementById('preview_theme_img').src = imgPath;
    modalThemePreview.show();
}

// Hàm tự động đổi ảnh Preview khi chọn Dropdown
function updateThemePreviewInForm() {
    const selectedTheme = document.getElementById('hs_theme').value;
    const imgPath = '../theme/' + selectedTheme + '/preview.jpg';
    document.getElementById('hs_theme_preview_img').src = imgPath;
}
</script>

</body>
</html>
<?php ob_end_flush(); ?>