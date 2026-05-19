<?php
//error_reporting(E_ALL); ini_set('display_errors', 1);
ob_start();

require_once '../../include/config.php';
require_once '../../include/mysql_conn.php';
include_once '../../include/func_user.php';
include_once '../../include/login_remember.php';
include_once '../../include/web_log.php';
require_once 'include/destination_category_sub.php';

/*/ 1. KIỂM TRA ĐĂNG NHẬP & PHÂN QUYỀN
if (!isset($_SESSION['visitor_logged_in']) || $_SESSION['visitor_logged_in'] === false ) {
    header("Location: " . $domain . "/tv/login.php?redir=" . urlencode($_SERVER['REQUEST_URI']));
    exit;
}//*/

$u_id = $_SESSION['visitor_id'];
$is_admin = hasRight($conn, $u_id, 'admin'); 
$is_manager = $is_admin || hasRight($conn, $u_id, 'manager');

$view = $_GET['view'] ?? 'place'; 
if(!in_array($view, ['food', 'place', 'others'])) $view = 'place';

$titles = [
    'food' => ['vn' => 'Ẩm Thực', 'icon' => 'fa-utensils', 'color' => '#f97316'],
    'place' => ['vn' => 'Gợi Ý Điểm Đến', 'icon' => 'fa-map-location-dot', 'color' => '#22c55e'],
    'others' => ['vn' => 'Dịch Vụ Khác', 'icon' => 'fa-bell-concierge', 'color' => '#3b82f6']
];

// 3. LẤY THÔNG TIN HOMESTAY ĐỂ LÀM NỀN & TÍNH KHOẢNG CÁCH
$tv_code = $_SESSION['tv_code'] ?? ((!empty($_GET['tv_code'])) ?? '');
$tv_code = (!empty($_GET['tv_code'])) ? $_GET['tv_code'] : $tv_code;

$homestay_lat = $homestay_lng = 0;
$bg_slides = [];
$theme_name = 'default';

if ($tv_code !== '') {
    $sql_h = "SELECT h.id, h.lat, h.lng, h.theme FROM hosp_rooms r JOIN hosp_homestays h ON r.homestay_id = h.id WHERE r.tv_device_code = ? LIMIT 1";
    $stmt_h = $conn->prepare($sql_h);
    $stmt_h->bind_param("s", $tv_code);
    $stmt_h->execute();
    $res_h = $stmt_h->get_result()->fetch_assoc();

    if ($res_h) {
        $homestay_lat = $res_h['lat'];
        $homestay_lng = $res_h['lng'];
        
        if (!empty($res_h['theme'])) $theme_name = $res_h['theme'];
        
        $dir = "../../pictures/hospitality/";
        $hs_imgs = glob($dir . "homestay_" . $res_h['id'] . "_*.png") ?: [];
        foreach ($hs_imgs as $img) $bg_slides[] = ['url' => $img, 'time' => 15000];
    }
}
if (empty($bg_slides)) $bg_slides[] = ['url' => 'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?q=80&w=2070', 'time' => 15000];

// --- PHẦN LỌC CATEGORY SUB ---
$sub_filter = $_GET['sub'] ?? ''; // Lấy sub đang lọc từ URL
$h_lat = (float)$homestay_lat;
$h_lng = (float)$homestay_lng;
$max_distance = 30;
// 1. Lấy danh sách các sub-category THỰC TẾ đang có điểm đến để hiện lên thanh TAB
// (Yêu cầu: chỉ hiện những sub nào có ít nhất 1 điểm đến và đang active)
$active_subs = [];
$sql_sub = "SELECT category_sub, COUNT(*) as total_count 
            FROM hosp_destinations 
            WHERE category = '$view' 
              AND category_sub != '' 
              AND is_active = 1
              AND ( 6371 * acos( cos( radians($h_lat) ) * cos( radians( lat ) ) 
                  * cos( radians( lng ) - radians($h_lng) ) + sin( radians($h_lat) ) 
                  * sin( radians( lat ) ) ) ) <= $max_distance
            GROUP BY category_sub";
$res_sub = $conn->query($sql_sub);
while ($srow = $res_sub->fetch_assoc()) {
    $active_subs[] = [
        'name'  => $srow['category_sub'],
        'count' => $srow['total_count']
    ];
}

// 2. Xây dựng điều kiện WHERE để truy vấn danh sách chính
$where_clause = "category = '$view' AND is_active = 1";
if (!empty($sub_filter)) {
    $where_clause .= " AND category_sub = '" . $conn->real_escape_string($sub_filter) . "'";
}

// 3. LẤY DANH SÁCH ĐỊA ĐIỂM (Đã áp dụng lọc)
$sql_query = "
        SELECT *, 
        ( 6371 * acos( cos( radians($h_lat) ) * cos( radians( lat ) ) 
        * cos( radians( lng ) - radians($h_lng) ) + sin( radians($h_lat) ) 
        * sin( radians( lat ) ) ) ) AS distance_km
        FROM hosp_destinations 
        WHERE $where_clause 
        HAVING distance_km <= $max_distance 
        ORDER BY distance_km ASC LIMIT 100
    ";
$res = $conn->query($sql_query);
$destinations = [];
while($row = $res->fetch_assoc()) {
    $row['distance'] = round($row['distance_km'], 1);

    $dir = "../../pictures/hospitality/";
    $row['media_imgs'] = glob($dir . "dest_" . $row['id'] . "_*.png") ?: [];
    if(empty($row['media_imgs']) && file_exists($dir."dest_".$row['id'].".png")) $row['media_imgs'][] = $dir."dest_".$row['id'].".png";
    $row['media_vids'] = glob($dir . "dest_video_" . $row['id'] . "_*.mp4") ?: [];
    
    $yt_links = array_filter(explode(',', $row['youtube_links'] ?? ''));
    $row['yt_ids'] = array_map(function($l){ 
        parse_str(parse_url(trim($l), PHP_URL_QUERY), $vars);
        return $vars['v'] ?? basename($l);
    }, $yt_links);
    
    $destinations[] = $row;
}

// 4. GỌI THEME
$template_file = "theme/{$theme_name}/destination.tpl";
if (file_exists($template_file)) {
    include $template_file;
} else {
    echo "<h2>Lỗi: Không tìm thấy giao diện '{$theme_name}'.</h2>";
}
?>