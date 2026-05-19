<?php
error_reporting(E_ALL); ini_set('display_errors', 1);
ob_start();

include_once '../../../include/config.php';
include_once '../../../include/mysql_conn.php';
include_once '../../../include/func_user.php';
include_once '../../../include/login_remember.php';

// 1. KIỂM TRA ĐĂNG NHẬP & PHÂN QUYỀN
if (!isset($_SESSION['visitor_logged_in']) || $_SESSION['visitor_logged_in'] === false) {
    header("Location: " . $domain . "/tv/login.php?redir=" . $_SERVER['REQUEST_URI']);
    exit;
}

$u_id = $_SESSION['visitor_id'];
$is_admin = hasRight($conn, $u_id, 'admin'); 
$is_manager = hasRight($conn, $u_id, 'manager') || $is_admin;

// 2. LẤY THÔNG TIN ĐIỂM ĐẾN
$view = $_GET['view'] ?? 'place'; // default là địa điểm tham quan
if(!in_array($view, ['food', 'place', 'others'])) $view = 'place';

// Tiêu đề theo category
$titles = [
    'food' => ['vn' => 'Ẩm Thực', 'icon' => 'fa-utensils', 'color' => '#f97316'],
    'place' => ['vn' => 'Gợi Ý Điểm Đến', 'icon' => 'fa-map-location-dot', 'color' => '#22c55e'],
    'others' => ['vn' => 'Dịch Vụ Khác', 'icon' => 'fa-bell-concierge', 'color' => '#3b82f6']
];

require_once '../include/destination_category_sub.php'; // Danh sách phân loại con cho từng mục chính
/* $sub_categories = [
    'food' => ['Nhà hàng', 'Quán ăn vặt', 'Cafe / Trà sữa', 'Quán nhậu / Bar', 'Đặc sản địa phương'],
    'place' => ['Di tích lịch sử', 'Khu vui chơi', 'Công viên / Sân vườn', 'Bảo tàng', 'Chợ / Siêu thị', 'Tâm linh'],
    'others' => ['Spa / Massage', 'Giặt ủi', 'Thuê xe', 'Nhà thuốc / Y tế', 'ATM / Ngân hàng', 'Cửa hàng tiện lợi']
];*/

// 3. XỬ LÝ CRUD (Chỉ dành cho Admin/Manager)
if ($is_manager && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] == 'save_dest') {
        $id = (int)$_POST['id'];
        $name = $_POST['name'];
        $s_desc = $_POST['short_desc'];
        $f_desc = $_POST['full_desc'];
        $addr = $_POST['address'];
        $g_map = $_POST['google_map_link'];
        $v_url = $_POST['video_url'];
        $rate = (float)$_POST['rating'];
        $rate_count = (int)$_POST['rating_count'];
        $cat = $_POST['category'];
        $cat_sub = $_POST['category_sub'] ?? '';
        $lat = !empty($_POST['lat']) ? (float)$_POST['lat'] : null;
        $lng = !empty($_POST['lng']) ? (float)$_POST['lng'] : null;

        if ($id > 0) {
            $stmt = $conn->prepare("UPDATE hosp_destinations SET name=?, short_desc=?, full_desc=?, address=?, google_map_link=?, video_url=?, rating=?, rating_count=?, category=?, category_sub=?, lat=?, lng=? WHERE id=?");
            $stmt->bind_param("ssssssdissddi", $name, $s_desc, $f_desc, $addr, $g_map, $v_url, $rate, $rate_count, $cat, $cat_sub, $lat, $lng, $id);
            $stmt->execute();
        } else {
            $stmt = $conn->prepare("INSERT INTO hosp_destinations (name, short_desc, full_desc, address, google_map_link, video_url, rating, rating_count, category, category_sub, lat, lng) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssssdissdd", $name, $s_desc, $f_desc, $addr, $g_map, $v_url, $rate, $rate_count, $cat, $cat_sub, $lat, $lng);
            $stmt->execute();
            $id = $conn->insert_id;
        }

        // Xử lý upload ảnh (tiền tố dest_)
        if (!empty($_FILES['image']['tmp_name'])) {
            $target_dir = "../../../pictures/hospitality/";
            if (!file_exists($target_dir)) mkdir($target_dir, 0777, true);
            $file_name = "dest_" . $id . ".png";
            move_uploaded_file($_FILES['image']['tmp_name'], $target_dir . $file_name);
        }
        header("Location: destination_manage.php?view=$view"); exit;
    }
}

// Xử lý Xóa
if ($is_manager && isset($_GET['del_id'])) {
    $del_id = (int)$_GET['del_id'];
    $conn->query("DELETE FROM hosp_destinations WHERE id = $del_id");
    header("Location: destination_manage.php?view=$view"); exit;
}

// Lấy danh sách hiển thị
$sub_filter = $_GET['sub'] ?? '';
$sub_active_res = $conn->query("SELECT DISTINCT category_sub FROM hosp_destinations WHERE category = '$view' AND category_sub != '' AND is_active = 1");
$active_subs = [];
while($srow = $sub_active_res->fetch_assoc()) $active_subs[] = $srow['category_sub'];

$where_clause = "category = '$view' AND is_active = 1";
if (!empty($sub_filter)) {
    $where_clause .= " AND category_sub = '" . $conn->real_escape_string($sub_filter) . "'";
}

$res = $conn->query("SELECT * FROM hosp_destinations WHERE $where_clause ORDER BY id DESC");
$destinations = [];
while($row = $res->fetch_assoc()) $destinations[] = $row;

?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $titles[$view]['vn'] ?> - iFIM Hospitality</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Urbanist:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --primary-color: <?= $titles[$view]['color'] ?>; }
        body { 
            background: #0f172a; color: white; font-family: 'Urbanist', sans-serif; 
            background-image: linear-gradient(rgba(15, 23, 42, 0.8), rgba(15, 23, 42, 0.8)), url('https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?q=80&w=2070');
            background-size: cover; background-attachment: fixed;
            min-height: 100vh;
        }
        .glass-panel { background: rgba(255, 255, 255, 0.1); backdrop-filter: blur(15px); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 25px; }
        
        /* Card Style */
        .dest-card { 
            transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275); cursor: pointer; border: none; overflow: hidden;
            background: rgba(255, 255, 255, 0.05); height: 100%;
        }
        .dest-card:hover, .dest-card:focus { transform: scale(1.05); background: rgba(255, 255, 255, 0.15); outline: 3px solid var(--primary-color); }
        .dest-img { height: 180px; object-fit: cover; width: 100%; border-radius: 15px; }
        
        .rating-badge { position: absolute; top: 15px; right: 15px; background: rgba(0,0,0,0.6); padding: 5px 12px; border-radius: 20px; font-weight: 700; color: #fbbf24; }

        /* Modal Custom */
        .modal-content { background: rgba(15, 23, 42, 0.95); backdrop-filter: blur(20px); border: 1px solid rgba(255,255,255,0.1); border-radius: 30px; color: white; }
        .video-container { position: relative; padding-bottom: 56.25%; height: 0; overflow: hidden; border-radius: 20px; background: #000; }
        .video-container iframe, .video-container video { position: absolute; top: 0; left: 0; width: 100%; height: 100%; border: none; }

        .btn-add { background: var(--primary-color); color: white; border-radius: 50px; padding: 12px 30px; font-weight: 700; border: none; }
        .admin-controls { background: rgba(0,0,0,0.4); padding: 20px; border-radius: 20px; margin-bottom: 30px; }
        
        .dest-card.active-focus {
            outline: 4px solid #fbbf24 !important;
            box-shadow: 0 0 30px rgba(251, 191, 36, 0.4);
        }
    </style>
</head>
<body>

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-5">
        <div>
            <a href="manage.php" class="text-white text-decoration-none opacity-75 mb-2 d-block"><i class="fas fa-arrow-left me-2"></i> Quay lại</a>
            <h1 class="fw-bold"><i class="fas <?= $titles[$view]['icon'] ?> text-warning me-3"></i><?= $titles[$view]['vn'] ?></h1>
        </div>
        <div class="text-end">
            <div class="h4 mb-0 fw-bold">iFIM <span style="color:var(--primary-color)">TV</span></div>
            <p class="small opacity-75">Hà Nam, Việt Nam</p>
        </div>
    </div>

    <?php if ($is_manager): ?>
    <div class="admin-controls d-flex justify-content-between align-items-center">
        <span class="text-warning fw-bold"><i class="fas fa-user-shield me-2"></i> CHẾ ĐỘ QUẢN LÝ</span>
        <button class="btn btn-add" onclick="showAddModal()"><i class="fas fa-plus-circle me-2"></i> THÊM ĐỊA ĐIỂM MỚI</button>
    </div>
    <?php endif; ?>

    <div class="mb-4 d-flex gap-2 pb-2" style="overflow-x: auto; white-space: nowrap; scrollbar-width: none;">
        <a href="?view=<?= $view ?>" class="btn btn-sm <?= empty($sub_filter) ? 'btn-warning' : 'btn-outline-light' ?> rounded-pill px-4">Tất cả</a>
        
        <?php foreach($active_subs as $s): ?>
            <a href="?view=<?= $view ?>&sub=<?= urlencode($s) ?>" 
               class="btn btn-sm <?= ($sub_filter == $s) ? 'btn-warning' : 'btn-outline-light' ?> rounded-pill px-4">
               <?= htmlspecialchars($s) ?>
            </a>
        <?php endforeach; ?>
    </div>
    
    <style>
        /* Ẩn thanh cuộn nhưng vẫn cuộn được */
        .mb-4::-webkit-scrollbar { display: none; }
    </style>

    <div class="row g-4">
        <?php foreach($destinations as $d): 
            $img_path = "../../../pictures/hospitality/dest_" . $d['id'] . ".png";
            $display_img = file_exists($img_path) ? $img_path : 'https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?q=80&w=2070';
        ?>
        <div class="col-6 col-md-4 col-lg-3">
            <div class="card dest-card glass-panel p-3" tabindex="0" onclick='showDetail(<?= json_encode($d, JSON_HEX_APOS|JSON_HEX_QUOT) ?>)'>
                <div class="rating-badge"><i class="fas fa-star me-1"></i> <?= $d['rating'] ?> <span class="fw-normal small" style="opacity:0.8">(<?= $d['rating_count'] ?>)</span></div>
                <img src="<?= $display_img ?>" class="dest-img mb-3">
                <h5 class="text-white fw-bold text-truncate"><?= htmlspecialchars($d['name']) ?></h5>
                <p class="text-white small opacity-75 text-truncate mb-0"><?= htmlspecialchars($d['short_desc']) ?></p>
                
                <?php if ($is_manager): ?>
                <div class="mt-3 d-flex gap-2">
                    <button class="btn btn-sm btn-info text-white flex-grow-1" onclick="event.stopPropagation(); editDest(<?= htmlspecialchars(json_encode($d)) ?>)"><i class="fas fa-edit"></i></button>
                    <a href="?view=<?= $view ?>&del_id=<?= $d['id'] ?>" class="btn btn-sm btn-danger flex-grow-1" onclick="event.stopPropagation(); return confirm('Xóa địa điểm này?')"><i class="fas fa-trash"></i></a>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<div class="modal fade" id="detailModal" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content p-4">
            <div class="row g-4">
                <div class="col-lg-7">
                    <div id="media-content">
                        </div>
                </div>
                <div class="col-lg-5">
                    <div class="d-flex justify-content-between">
                        <h2 id="det-name" class="fw-bold mb-3"></h2>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="mb-3">
                        <span class="badge bg-warning text-dark me-2"><i class="fas fa-star"></i> 
                            <span id="det-rate"></span>
                            <span id="det-rate-count" class="fw-normal ms-1"></span>
                        </span>
                        <span class="text-info"><i class="fas fa-map-marker-alt"></i> <span id="det-addr"></span></span>
                    </div>
                    <hr class="opacity-25">
                    <div id="det-desc" style="max-height: 300px; overflow-y: auto;" class="mb-4 opacity-75"></div>
                    
                    <div class="d-grid gap-3">
                        <a id="det-map" href="#" target="_blank" class="btn btn-outline-light rounded-pill"><i class="fab fa-google me-2"></i> Xem trên Google Maps</a>
                        <button class="btn btn-warning rounded-pill fw-bold" data-bs-dismiss="modal">ĐÓNG XEM CHI TIẾT</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="adminModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form id="destForm" class="modal-content" method="POST" enctype="multipart/form-data">
            <div class="modal-header border-0">
                <h5 class="modal-title" id="admin_title">Thêm Địa Điểm</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="action" value="save_dest">
                <input type="hidden" name="id" id="form_id" value="">
                <input type="hidden" name="category" value="<?= $view ?>">

                <div class="row">
                    <div class="col-md-8 mb-3">
                        <label>Tên địa điểm *</label>
                        <input type="text" name="name" id="form_name" class="form-control bg-dark text-white border-secondary" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label>Phân loại chi tiết</label>
                        <select name="category_sub" id="form_cat_sub" class="form-select bg-dark text-white border-secondary">
                            <option value="">-- Trống --</option>
                            <?php 
                            if (isset($sub_categories[$view])) {
                                foreach($sub_categories[$view] as $sub) {
                                    echo '<option value="'.htmlspecialchars($sub).'">'.htmlspecialchars($sub).'</option>';
                                }
                            }
                            ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label>Đánh giá (1-5)</label>
                        <input type="number" step="0.1" name="rating" id="form_rate" class="form-control bg-dark text-white border-secondary" value="5.0">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label>Số người đánh giá</label>
                        <input type="number" name="rating_count" id="form_rate_count" class="form-control bg-dark text-white border-secondary" value="0">
                    </div>
                    <div class="col-12 mb-3">
                        <label>Mô tả ngắn (Hiện ở Card)</label>
                        <input type="text" name="short_desc" id="form_short" class="form-control bg-dark text-white border-secondary">
                    </div>
                    <div class="col-12 mb-3">
                        <label>Mô tả chi tiết</label>
                        <textarea name="full_desc" id="form_full" class="form-control bg-dark text-white border-secondary" rows="4"></textarea>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label>Địa chỉ</label>
                        <input type="text" name="address" id="form_addr" class="form-control bg-dark text-white border-secondary">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label>Link Google Map</label>
                        <input type="text" name="google_map_link" id="form_map" class="form-control bg-dark text-white border-secondary">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label>Vĩ độ (Lat)</label>
                        <input type="text" name="lat" id="form_lat" class="form-control bg-dark text-white border-secondary">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label>Kinh độ (Lng)</label>
                        <input type="text" name="lng" id="form_lng" class="form-control bg-dark text-white border-secondary">
                    </div>
                    <div class="col-12 mb-3">
                        <label>Link Video (YouTube hoặc link file .mp4)</label>
                        <input type="text" name="video_url" id="form_video" class="form-control bg-dark text-white border-secondary" placeholder="https://youtube.com/watch?v=...">
                    </div>
                    <div class="col-12 mb-3">
                        <label>Upload Ảnh đại diện (PNG/JPG)</label>
                        <input type="file" name="image" class="form-control bg-dark text-white border-secondary">
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="submit" id="btnSubmit" class="btn btn-warning w-100 fw-bold rounded-pill">LƯU DỮ LIỆU</button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const detailModal = new bootstrap.Modal(document.getElementById('detailModal'));
    const adminModal = new bootstrap.Modal(document.getElementById('adminModal'));

    // Hàm hiển thị chi tiết
    function showDetail(data) {
        // --- CUỘN VÀO GIỮA ---
        const selectedCard = event.currentTarget;
        if (selectedCard) {
            // Xóa viền các card khác
            document.querySelectorAll('.dest-card').forEach(c => c.classList.remove('active-focus'));
            // Thêm viền cho card đang chọn
            selectedCard.classList.add('active-focus');
            // Cuộn mượt vào giữa tâm màn hình
            selectedCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
        // --- HẾT ĐOẠN CUỘN ---
        
        document.getElementById('det-name').innerText = data.name;
        document.getElementById('det-rate').innerText = data.rating;
        document.getElementById('det-rate-count').innerText = data.rating_count > 0 ? `(${data.rating_count})` : '';
        document.getElementById('det-addr').innerText = data.address;
        document.getElementById('det-desc').innerHTML = data.full_desc.replace(/\n/g, '<br>');
        document.getElementById('det-map').href = data.google_map_link;

        const mediaBox = document.getElementById('media-content');
        mediaBox.innerHTML = '';

        if (data.video_url && data.video_url.trim() !== '') {
            let videoHtml = '';
            // Kiểm tra YouTube
            if (data.video_url.includes('youtube.com') || data.video_url.includes('youtu.be')) {
                let videoId = data.video_url.split('v=')[1] || data.video_url.split('/').pop();
                videoHtml = `<div class="video-container"><iframe src="https://www.youtube.com/embed/${videoId}?autoplay=1" allow="autoplay; encrypted-media" allowfullscreen></iframe></div>`;
            } else {
                // Link file video trực tiếp
                videoHtml = `<div class="video-container"><video controls autoplay><source src="${data.video_url}" type="video/mp4"></video></div>`;
            }
            mediaBox.innerHTML = videoHtml;
        } else {
            // Nếu không có video thì hiện ảnh
            mediaBox.innerHTML = `<img src="../../../pictures/hospitality/dest_${data.id}.png" class="img-fluid rounded-4 shadow" onerror="this.src='https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?q=80&w=2070'">`;
        }

        detailModal.show();
    }

    // Khi đóng modal thì dừng video
    document.getElementById('detailModal').addEventListener('hidden.bs.modal', function () {
        document.getElementById('media-content').innerHTML = '';
    });

    // Admin Logic
    function showAddModal() {
        document.getElementById('admin_title').innerText = 'Thêm Địa Điểm';
        document.getElementById('form_id').value = '';
        document.getElementById('destForm').reset();
        
        document.getElementById('btnSubmit').disabled = false;
        document.getElementById('btnSubmit').innerText = 'LƯU DỮ LIỆU';
        
        adminModal.show();
    }

    function editDest(data) {
        document.getElementById('admin_title').innerText = 'Cập nhật: ' + data.name;
        document.getElementById('form_id').value = data.id;
        document.getElementById('form_name').value = data.name;
        document.getElementById('form_cat_sub').value = data.category_sub || '';
        document.getElementById('form_short').value = data.short_desc;
        document.getElementById('form_full').value = data.full_desc;
        document.getElementById('form_addr').value = data.address;
        document.getElementById('form_map').value = data.google_map_link;
        document.getElementById('form_video').value = data.video_url;
        document.getElementById('form_rate').value = data.rating;
        document.getElementById('form_rate_count').value = data.rating_count || 0;
        document.getElementById('form_lat').value = data.lat || '';
        document.getElementById('form_lng').value = data.lng || '';

        // Mở lại nút khi sửa
        document.getElementById('btnSubmit').disabled = false;
        document.getElementById('btnSubmit').innerText = 'LƯU DỮ LIỆU';
        adminModal.show();
    }
    
    // ===== KHÓA NÚT SUBMIT TRÁNH DOUBLE CLICK =====
    document.getElementById('destForm').addEventListener('submit', function() {
        const btn = document.getElementById('btnSubmit');
        btn.innerText = 'ĐANG LƯU...';
        btn.disabled = true; // Khóa nút ngay sau khi click
    }); // === HẾT KHÓA NÚT ===
    
    // ===== ĐỒNG BỘ CHÉO LAT/LNG VÀ GOOGLE MAP LINK =====
    const latInput = document.getElementById('form_lat');
    const lngInput = document.getElementById('form_lng');
    const mapInput = document.getElementById('form_map');

    //  Khi dán hoặc sửa link Google Map -> ÉP BUỘC ghi đè lại Lat/Lng mới
    function extractFromMap() {
        const mapLink = mapInput.value.trim();
        if (mapLink !== '') {
            const regex = /@(-?\d+\.\d+),(-?\d+\.\d+)|q=(-?\d+\.\d+),(-?\d+\.\d+)/;
            const match = mapLink.match(regex);
            if (match) {
                // Lấy tọa độ từ link và đè thẳng vào ô input
                latInput.value = match[1] || match[3];
                lngInput.value = match[2] || match[4];
            }
        }
    }

    //  Khi sửa Lat hoặc Lng bằng tay -> Tạo lại link Google Map mới
    function buildMapLink() {
        const lat = latInput.value.trim();
        const lng = lngInput.value.trim();
        if (lat !== '' && lng !== '') {
            // Cập nhật lại đường dẫn chuẩn của Google Maps
            mapInput.value = `https://www.google.com/maps/search/?api=1&query=${lat},${lng}`;
        }
    }

    // Tách riêng sự kiện cho ô Link Map (Dùng 'input' để nhận diện ngay khi gõ hoặc dán)
    mapInput.addEventListener('input', extractFromMap);
    mapInput.addEventListener('paste', () => setTimeout(extractFromMap, 100));

    // Tách riêng sự kiện cho ô Lat/Lng (Dùng 'change' để cập nhật sau khi nhập xong)
    latInput.addEventListener('change', buildMapLink);
    lngInput.addEventListener('change', buildMapLink);
    // ===== HẾT ĐỒNG BỘ CHÉO LAT/LNG VÀ GOOGLE MAP LINK =====
</script>

</body>
</html>