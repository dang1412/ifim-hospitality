<?php
error_reporting(E_ALL); ini_set('display_errors', 1);
include_once '../../include/config.php';
include_once '../../include/mysql_conn.php';
include_once '../../include/func_user.php';
include_once '../../include/login_remember.php';

$u_id = $_SESSION['visitor_id'] ?? 0;
$is_boss = (hasRight($conn,$u_id,'manager') || hasRight($conn,$u_id,'admin'));
if ($is_boss && !empty($_GET['user_id'])) $u_id=$_GET['user_id'];
$is_boss = (hasRight($conn,$u_id,'manager') || hasRight($conn,$u_id,'admin'));

// 1. Khởi tạo mặc định
$guest_name = "Quý Khách";
$homestay_name = "iFIM Homestay";
$room_name = "Đang cập nhật...";
$wifi_ssid = "Đang cập nhật...";
$wifi_pass = "Đang cập nhật...";
$hotline = "Đang cập nhật...";
$welcome_to = " đến với " . $homestay_name . ". ";
$welcome_msg = "Chúc Anh/Chị có một kỳ nghỉ thật tuyệt vời, thoải mái và tràn đầy niềm vui.";

// ================= THÊM LOGIC CHECK QUYỀN VÀO ĐÂY =================
$show_manage_btn = false;
if ($u_id > 0) {
    $is_admin = hasRight($conn, $u_id, 'admin');
    $is_manager = hasRight($conn, $u_id, 'manager') || $is_admin;
    $is_owner = hasRight($conn, $u_id, 'homestay_owner') || $is_manager;
    
    if ($is_owner) {
        $show_manage_btn = true;
    }
}
// ===================================================================

// Mặc định gọi theme art_light nếu không có DB
$theme_name = 'art_light'; 

// 2. Nhận diện TV
$tv_code = $_GET['tv_code'] ?? ($_SESSION['tv_code'] ?? '');
$is_registered = false;

if ($tv_code !== '') {
    $_SESSION['tv_code'] = $tv_code;
    
    $now_vn = now_vn();
    // BỔ SUNG: Truy vấn lấy thêm trường h.theme
    $sql = "SELECT h.id as homestay_id, r.id as room_id, h.name as homestay_name, h.welcome_msg, h.wifi_ssid, h.wifi_pass, h.hotline, h.theme,
                   b.guest_name, r.room_name
            FROM hosp_rooms r
            JOIN hosp_homestays h ON r.homestay_id = h.id
            LEFT JOIN hosp_bookings b ON r.id = b.room_id 
                  AND '$now_vn' BETWEEN b.check_in AND b.check_out
            WHERE r.tv_device_code = ? LIMIT 1";
            
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $tv_code);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $bg_slides = [];
    
    if ($data = $result->fetch_assoc()) {
        $is_registered = true;
        $homestay_name = $data['homestay_name'] ?: $homestay_name;
        $room_name = $data['room_name'] ?: '';
        $wifi_ssid = $data['wifi_ssid'] ?: $wifi_ssid;
        $wifi_pass = $data['wifi_pass'] ?: $wifi_pass;
        $hotline = $data['hotline'] ?: $hotline;
        $welcome_to = " đến với " . $homestay_name . ", ";
        if (!empty($data['welcome_msg'])) $welcome_msg = $data['welcome_msg'];
        if (!empty($data['guest_name'])) $guest_name = $data['guest_name'];
        
        // Cập nhật Theme từ Database (Nếu DB null thì giữ 'art_light')
        if (!empty($data['theme'])) $theme_name = $data['theme'];
        
        // Quét ảnh
        $hs_id = $data['homestay_id'];
        $rm_id = $data['room_id'];
        $dir = "../../pictures/hospitality/";
        
        $hs_imgs = glob($dir . "homestay_" . $hs_id . "_*.png") ?: [];
        $rm_imgs = glob($dir . "room_" . $rm_id . "_*.png") ?: [];
        $rm_imgs = array_slice($rm_imgs, 0, 2);
        
        foreach ($hs_imgs as $img) $bg_slides[] = ['url' => $img, 'time' => 15000];
        foreach ($rm_imgs as $img) $bg_slides[] = ['url' => $img, 'time' => 8000];
    } else {
        $is_registered = false;
    }
    
    if (empty($bg_slides)) {
        $bg_slides[] = ['url' => 'https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?q=80&w=2075&auto=format&fit=crop', 'time' => 15000];
    }
}

// 3. XỬ LÝ LỖI (CHƯA ĐĂNG KÝ HOẶC CHƯA CÓ MÃ)
if ($tv_code !== '' && !$is_registered) { 
    echo '<div style="background:#0f172a; height:100vh; color:white; font-family:sans-serif; display:flex; flex-direction:column; justify-content:center; align-items:center; text-align:center;">';
    echo '<h1 style="color:#f97316; margin:30px 0; font-size:3.5rem;">' . htmlspecialchars($tv_code) . '</h1>';
    echo '<h2>Thiết bị chưa được đăng ký</h2><p>Vui lòng vào trang quản lý iFIM để đăng ký mã này.</p>';
    echo '<button autofocus onclick="window.location.reload()" style="
                background: #f97316; 
                color: white; 
                border: none; 
                padding: 18px 45px; 
                border-radius: 50px; 
                font-size: 1.2rem; 
                font-weight: bold; 
                cursor: pointer; 
                transition: all 0.3s;
                box-shadow: 0 10px 25px rgba(249, 115, 22, 0.3);
                outline: none;"
                onfocus="this.style.transform=\'scale(1.1)\'; this.style.boxShadow=\'0 0 30px rgba(249, 115, 22, 0.6)\';" 
                onblur="this.style.transform=\'scale(1)\';" tabindex="0">
            <i class="fas fa-sync-alt" style="margin-right:10px;"></i> KIỂM TRA ĐĂNG KÝ
        </button>';
    echo '</div>';
    die();
}

if ($tv_code === '') { 
    ?>
    <script>
    if (window.Capacitor && window.Capacitor.isNativePlatform()) {
        Capacitor.Plugins.Device.getId().then(info => {
            window.location.replace("?tv_code=" + info.identifier);
        });
    } else {
        let fakeId = localStorage.getItem('fake_tv_id');
        if(!fakeId) {
            fakeId = 'WEB_TEST_' + Math.floor(Math.random() * 10000);
            localStorage.setItem('fake_tv_id', fakeId);
        }
        window.location.replace("?tv_code=" + fakeId);
    }
    </script>
    <?php
    die();
}

// 4. GỌI THEME (TEMPLATE) LÊN HIỂN THỊ
// Biến $theme_name quyết định thư mục nào được gọi
$template_file = "theme/{$theme_name}/index.tpl";

$css_path = 'theme/' . $theme_name . '/style.css';
$css_ver = file_exists($css_path) ? filemtime($css_path) : '1.0';

if (file_exists($template_file)) {
    include $template_file;
} else {
    // Dự phòng nếu Admin gõ nhầm tên Theme
    echo "<h2>Lỗi: Không tìm thấy giao diện '{$theme_name}'. Vui lòng kiểm tra lại cấu hình.</h2>";
}
?>