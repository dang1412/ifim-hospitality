<?php
error_reporting(E_ALL); ini_set('display_errors', 1);
ob_start();

require_once '/home/huykhoib/public_html/include/config.php';
require_once $root_dir . '/include/mysql_conn.php';
include_once $root_dir . '/include/func_user.php';
require_once $root_dir . '/module/hospitality/include/func_hospitality.php';

// Kiểm tra Sales đăng nhập
$u_id = $_SESSION['visitor_id'] ?? 0;
if ($u_id == 0) {
    die("<h3 style='text-align:center;margin-top:50px;'>Vui lòng đăng nhập bằng tài khoản Sales để đặt phòng.</h3><br/>
            <a href='".$domain."/tv/login.php?redir=".$domain."/module/hospitality/app-booking/booking.php'>ĐĂNG NHẬP</a>
        ");
}

$message = "";

// ==========================================
// 1. XỬ LÝ SUBMIT ĐẶT PHÒNG
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] == 'book_now') {
    $room_id = intval($_POST['room_id']);
    $guest_name = $_POST['guest_name'];
    $guest_phone = $_POST['guest_phone'];
    $check_in = $_POST['check_in'] . " 14:30:00"; // Mặc định check-in 14h
    $check_out = $_POST['check_out'] . " 12:00:00"; // Mặc định check-out 12h
    $adults = intval($_POST['adults']);
    $children = intval($_POST['children']);
    $total_price = intval($_POST['total_price']);
    $payment_status = $_POST['payment_status']; // paid hoặc unpaid
    $requests = $_POST['special_requests'];
    
    // Status booking phụ thuộc vào việc thanh toán chưa
    $book_status = ($payment_status == 'paid') ? 'checked_in' : 'pending';

    $stmt = $conn->prepare("INSERT INTO hosp_bookings (room_id, guest_name, guest_phone, check_in, check_out, adults, children, total_price, payment_status, status, sale_id, special_requests) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("issssiiissis", $room_id, $guest_name, $guest_phone, $check_in, $check_out, $adults, $children, $total_price, $payment_status, $book_status, $u_id, $requests);
    
    if ($stmt->execute()) {
        if ($payment_status == 'paid') {
            $message = "<script>alert('Đặt phòng THÀNH CÔNG! Đã xác nhận thanh toán.'); window.location.href='booking.php';</script>";
        } else {
            $message = "<script>alert('Giữ chỗ thành công! Vui lòng liên hệ Chủ nhà để xác nhận chuyển khoản.'); window.location.href='booking.php';</script>";
        }
    } else {
        $message = "<div class='alert alert-danger'>Lỗi: Đặt phòng thất bại.</div>";
    }
}

// ==========================================
// 2. XỬ LÝ TÌM KIẾM PHÒNG TRỐNG
// ==========================================
$search_location = $_GET['location'] ?? '';
$search_in = $_GET['checkin'] ?? date('Y-m-d');
$search_out = $_GET['checkout'] ?? date('Y-m-d', strtotime('+1 day'));
$search_guests = $_GET['guests'] ?? 2;

// Lấy danh sách phòng TRỐNG trong khoảng thời gian
$sql_search = "
    SELECT r.id as room_id, r.room_name, h.name as homestay_name, h.address, h.deposit_bank
    FROM hosp_rooms r
    JOIN hosp_homestays h ON r.homestay_id = h.id
    WHERE 1=1
";

/*/ Lọc theo location nếu có nhập
if ($search_location != '') {
    $sql_search .= " AND (h.name LIKE '%$search_location%' OR h.address LIKE '%$search_location%')";
}//*/
if ($search_location != '') {
    // 1. Chuyển từ khóa tìm kiếm (trong PHP) về dạng không dấu
    // Lưu ý: PHP cũng cần một hàm tương tự fn_utf8_to_unaccented để làm sạch $search_location trước khi gửi vào SQL
    $keyword_clean = fn_php_to_unaccented($search_location); 

    // 2. Câu lệnh SQL gọi trực tiếp các hàm MySQL
    $sql_search .= " AND (
        fn_search_vn('$keyword_clean', LOWER(fn_utf8_to_unaccented(fn_fonterror_to_utf8(h.name))), 1) = 1 
        OR 
        fn_search_vn('$keyword_clean', LOWER(fn_utf8_to_unaccented(fn_fonterror_to_utf8(h.address))), 1) = 1
    )";
}

// Bất động sản phải KHÔNG NẰM TRONG danh sách các phòng đang bị đặt (Overlapping dates)
$sql_search .= " AND r.id NOT IN (
    SELECT room_id FROM hosp_bookings 
    WHERE status IN ('pending', 'checked_in') 
    AND (check_in < '$search_out 12:00:00' AND check_out > '$search_in 14:00:00')
)";

$result_rooms = $conn->query($sql_search);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>iFIM Booking - Hệ Thống Đặt Phòng</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --agoda-blue: #5392f9; --agoda-red: #e12d2d; --ifim-orange: #f97316; }
        body { background-color: #f5f5f5; font-family: 'Segoe UI', Roboto, sans-serif; }
        
        /* Hero Section */
        .hero-section {
            background-image: linear-gradient(rgba(0,0,0,0.4), rgba(0,0,0,0.6)), url('../../../pictures/hospitality/booking_bg.png');
            background-size: cover;
            background-position: center;
            height: 400px;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }
        
        /* Search Box Floating */
        .search-box {
            background: #fff;
            border-radius: 16px;
            padding: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
            margin-top: -80px;
            position: relative;
            z-index: 10;
        }
        .search-input-group { border: 1px solid #ddd; border-radius: 8px; overflow: hidden; display: flex; align-items: center; }
        .search-input-group i { color: #888; padding: 0 15px; }
        .search-input-group input { border: none; outline: none; box-shadow: none; padding: 15px 10px; width: 100%; font-weight: 600; }
        .btn-search { background: var(--agoda-blue); color: white; padding: 15px 30px; font-size: 1.1rem; border-radius: 8px; width: 100%; border: none; font-weight: bold; transition: 0.3s; }
        .btn-search:hover { background: #3b71ca; }

        /* Room Card */
        .room-card { background: #fff; border-radius: 12px; overflow: hidden; margin-bottom: 20px; border: 1px solid #e0e0e0; transition: 0.3s; display: flex; }
        .room-card:hover { box-shadow: 0 5px 15px rgba(0,0,0,0.08); }
        .room-img { width: 300px; background: #eee; object-fit: cover; }
        .room-content { padding: 20px; flex: 1; display: flex; flex-direction: column; justify-content: space-between; }
        .badge-tag { background: #e1f5fe; color: #1565c0; font-size: 0.8rem; padding: 4px 8px; border-radius: 4px; font-weight: 600; }
        .price-text { font-size: 1.5rem; font-weight: bold; color: var(--agoda-red); text-align: right; }
        .btn-book { background: var(--ifim-orange); color: white; font-weight: bold; border: none; padding: 10px 20px; border-radius: 6px; }
        .btn-book:hover { background: #ea580c; }
        
        @media (max-width: 768px) {
            .room-card { flex-direction: column; }
            .room-img { width: 100%; height: 200px; }
            .price-text { text-align: left; margin-top: 15px; }
        }
    </style>
</head>
<body>

<?= $message ?>

<div class="hero-section">
    <div class="text-center text-white">
        <h1 class="fw-bold" style="font-size: 3rem; text-shadow: 2px 2px 4px rgba(0,0,0,0.5);">Hệ Thống Đặt Phòng</h1>
        <p class="fs-5 text-light">Dành riêng cho hệ thống Đối tác iFIM Hospitality</p>
    </div>
</div>

<div class="container">
    <div class="search-box">
        <form method="GET" action="" class="row g-3 align-items-center">
            <div class="col-md-4">
                <div class="search-input-group">
                    <i class="fas fa-map-marker-alt"></i>
                    <input type="text" name="location" placeholder="Khu vực, Tên Homestay..." value="<?= htmlspecialchars($search_location) ?>">
                </div>
            </div>
            <div class="col-md-2">
                <div class="search-input-group">
                    <i class="far fa-calendar-check"></i>
                    <input type="date" name="checkin" value="<?= $search_in ?>" required>
                </div>
            </div>
            <div class="col-md-2">
                <div class="search-input-group">
                    <i class="far fa-calendar-times"></i>
                    <input type="date" name="checkout" value="<?= $search_out ?>" required>
                </div>
            </div>
            <div class="col-md-2">
                <div class="search-input-group">
                    <i class="fas fa-user-friends"></i>
                    <input type="number" name="guests" min="1" value="<?= $search_guests ?>" placeholder="Số khách">
                </div>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn-search">TÌM KIẾM</button>
            </div>
        </form>
    </div>
</div>

<div class="container mt-5 mb-5">
    <h4 class="fw-bold mb-4">Có <?= $result_rooms->num_rows ?> phòng trống phù hợp</h4>
    
    <?php while($room = $result_rooms->fetch_assoc()): 
        // Lấy ảnh phòng (giả lập lấy ảnh đầu tiên, nếu có hàm getHospImages thì dùng)
        $img_file = "room_" . $room['room_id'] . "_1.png";
        $img_physical = $root_dir . "/pictures/hospitality/" . $img_file;
        
        if(file_exists($img_physical)) {
            $img_url = $domain . "/pictures/hospitality/" . $img_file;
        } else {
            $img_url = "https://placehold.co/600x400/e2e8f0/475569?text=No+Image";
        }
        
        // Mô phỏng lấy giá (Thực tế sẽ query bảng hosp_price, ở đây demo hiển thị)
        $d1 = new DateTime($search_in);
        $d2 = new DateTime($search_out);
        $nights = $d2->diff($d1)->days;
        if($nights == 0) $nights = 1;

        // Lấy tổng tiền các ngày (Lưu ý: Không tính tiền ngày check_out)
        $q_price = $conn->query("SELECT SUM(current_price) as total_amount, COUNT(id) as days_set 
                                 FROM hosp_price 
                                 WHERE room_id = " . $room['room_id'] . " 
                                 AND price_date >= '$search_in' 
                                 AND price_date < '$search_out'");
        $price_data = $q_price->fetch_assoc();

        $is_price_ready = false;
        $total_price = 0;
        $avg_price = 0;

        // Nếu số ngày đã được set giá bằng đúng số đêm khách ở thì mới cho Book
        if ($price_data['days_set'] == $nights && $price_data['total_amount'] > 0) {
            $is_price_ready = true;
            $total_price = $price_data['total_amount'];
            $avg_price = $total_price / $nights;
        }
    ?>
    <div class="room-card">
        <img src="<?= $img_url ?>" class="room-img" alt="Room Image">
        <div class="room-content">
            <div>
                <span class="badge-tag mb-2 d-inline-block">Căn hộ Nguyên căn</span>
                <h4 class="fw-bold text-dark mb-1"><?= htmlspecialchars($room['room_name']) ?></h4>
                <div class="text-primary fw-semibold mb-2"><i class="fas fa-building me-1"></i> <?= htmlspecialchars($room['homestay_name']) ?></div>
                <div class="text-muted small mb-3"><i class="fas fa-map-pin me-1"></i> <?= htmlspecialchars($room['address']) ?></div>
                
                <ul class="list-unstyled d-flex flex-wrap gap-3 small text-secondary">
                    <li><i class="fas fa-wifi text-success"></i> Wifi miễn phí</li>
                    <li><i class="fas fa-snowflake text-info"></i> Điều hòa</li>
                    <li><i class="fas fa-kitchen-set text-warning"></i> Bếp</li>
                </ul>
            </div>
            
            <div class="d-flex justify-content-between align-items-end border-top pt-3 mt-2">
                <div>
                    <span class="badge bg-success"><i class="fas fa-bolt"></i> Xác nhận ngay</span>
                </div>
                <div class="text-end">
                    <?php if($is_price_ready): ?>
                        <div class="text-muted small">Giá trung bình/đêm</div>
                        <div class="price-text"><?= number_format($avg_price) ?> <small class="fs-6 text-muted">VND</small></div>
                        <button class="btn-book mt-2" onclick="openBookModal(<?= $room['room_id'] ?>, '<?= addslashes($room['room_name']) ?>', '<?= addslashes($room['homestay_name']) ?>', <?= $total_price ?>, '<?= addslashes($room['deposit_bank'] ?? '') ?>')">
                            ĐẶT PHÒNG NGAY
                        </button>
                    <?php else: ?>
                        <div class="text-muted small text-danger"><i class="fas fa-exclamation-triangle"></i> Lịch chưa cập nhật đủ giá</div>
                        <div class="price-text fs-4 text-secondary mt-1">Liên hệ</div>
                        <button class="btn btn-secondary mt-2 fw-bold" onclick="alert('Chủ nhà chưa cài đặt đủ giá cho các ngày này. Vui lòng báo chủ nhà cập nhật lịch!')">
                            <i class="fas fa-phone"></i> LIÊN HỆ CHỦ NHÀ
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endwhile; ?>
</div>

<div class="modal fade" id="bookModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <form class="modal-content" method="POST">
      <div class="modal-header bg-dark text-white">
        <h5 class="modal-title fw-bold">Chi tiết Đặt Phòng</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body bg-light">
        <input type="hidden" name="action" value="book_now">
        <input type="hidden" name="room_id" id="m_room_id">
        <input type="hidden" name="check_in" value="<?= $search_in ?>">
        <input type="hidden" name="check_out" value="<?= $search_out ?>">
        <input type="hidden" name="total_price" id="m_total_price">

        <div class="row">
            <div class="col-md-5">
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-body">
                        <h5 class="fw-bold text-primary" id="m_hs_name"></h5>
                        <h6 class="fw-bold" id="m_room_name"></h6>
                        <hr>
                        <div class="d-flex justify-content-between small mb-2">
                            <span class="text-muted">Nhận phòng:</span>
                            <strong class="text-end"><?= date('d/m/Y', strtotime($search_in)) ?><br>14:00</strong>
                        </div>
                        <div class="d-flex justify-content-between small mb-3">
                            <span class="text-muted">Trả phòng:</span>
                            <strong class="text-end"><?= date('d/m/Y', strtotime($search_out)) ?><br>12:00</strong>
                        </div>
                        <div class="bg-warning bg-opacity-25 p-3 rounded text-center">
                            <span class="text-muted small d-block">TỔNG TIỀN PHÒNG</span>
                            <h3 class="fw-bold text-danger m-0" id="m_price_display"></h3>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-7">
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-body">
                        <h6 class="fw-bold mb-3 border-bottom pb-2">Thông tin liên hệ</h6>
                        <div class="row g-2">
                            <div class="col-12 mb-2">
                                <input type="text" name="guest_name" class="form-control" placeholder="Tên khách hàng *" required>
                            </div>
                            <div class="col-12 mb-2">
                                <input type="text" name="guest_phone" class="form-control" placeholder="Số điện thoại khách *" required>
                            </div>
                            <div class="col-6 mb-2">
                                <label class="small text-muted">Người lớn</label>
                                <input type="number" name="adults" class="form-control" value="<?= $search_guests ?>" min="1" required>
                            </div>
                            <div class="col-6 mb-2">
                                <label class="small text-muted">Trẻ em</label>
                                <input type="number" name="children" class="form-control" value="0" min="0">
                            </div>
                            <div class="col-12 mb-2">
                                <textarea name="special_requests" class="form-control" rows="2" placeholder="Ghi chú thêm (VD: Giường phụ, check-in sớm...)"></textarea>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card border-0 shadow-sm border-primary">
                    <div class="card-body">
                        <h6 class="fw-bold text-primary mb-3"><i class="fas fa-credit-card me-2"></i>Thanh toán</h6>
                        <div class="alert alert-info py-2 small mb-3">
                            <b>STK Nhận:</b> <span id="m_bank_info"></span>
                        </div>
                        
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="radio" name="payment_status" id="pay1" value="paid" checked>
                            <label class="form-check-label fw-bold" for="pay1">
                                Tôi đã thanh toán (Đính kèm QR CK)
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="payment_status" id="pay2" value="unpaid">
                            <label class="form-check-label text-muted" for="pay2">
                                Thanh toán sau (Giữ phòng chờ liên hệ)
                            </label>
                        </div>
                        
                        <div class="mt-3 text-center" id="qr_box">
                            <a href="#" class="btn btn-outline-primary btn-sm rounded-pill px-3"><i class="fas fa-qrcode"></i> Lấy mã QR chuyển khoản VietQR</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
      </div>
      <div class="modal-footer bg-white border-top-0">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
        <button type="submit" class="btn btn-primary fw-bold px-4">HOÀN TẤT ĐẶT PHÒNG</button>
      </div>
    </form>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const bookModal = new bootstrap.Modal(document.getElementById('bookModal'));
    
    // Đổi tham số price thành totalPrice
    function openBookModal(roomId, roomName, hsName, totalPrice, bankInfo) {
        document.getElementById('m_room_id').value = roomId;
        document.getElementById('m_room_name').innerText = roomName;
        document.getElementById('m_hs_name').innerText = hsName;
        
        // Gán trực tiếp tổng tiền chuẩn từ Database
        document.getElementById('m_total_price').value = totalPrice;
        document.getElementById('m_price_display').innerText = new Intl.NumberFormat('vi-VN').format(totalPrice) + " đ";
        
        document.getElementById('m_bank_info').innerText = bankInfo ? bankInfo : "Chủ nhà chưa cài đặt STK";
        
        bookModal.show();
    }
</script>

</body>
</html>
<?php ob_end_flush(); ?>