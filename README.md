# Module Hospitality (iFIM)

Module quản lý homestay / đặt phòng / màn hình TV chào khách, là một phần của site PHP-MySQL lớn hơn đặt tại `/home/huykhoib/public_html/` trên server. Toàn bộ giao diện và nội dung là **tiếng Việt**.

> **Lưu ý:** Đây không phải project độc lập. Module phụ thuộc các file dùng chung nằm ở thư mục cha (`../../include/`) và thư mục ảnh dùng chung (`../../pictures/hospitality/`). Không thể chạy nếu thiếu các file đó.

## 1. Cấu trúc thư mục

```
hospitality/
├── index.php              # Màn hình TV chào khách (kiosk)
├── destination.php        # Màn hình "Gợi ý điểm đến" trên TV
├── app-booking/           # Khu vực Sales đặt phòng
│   ├── booking.php
│   └── booking_detail.php
├── app-manage/            # Khu vực quản lý cho Owner / Manager / Admin
│   ├── manage.php             # CRUD homestay + room + upload ảnh
│   ├── destination_manage.php # CRUD điểm đến (food/place/others)
│   ├── price.php              # Xem bảng giá phòng
│   └── price_set.php          # Thiết lập bảng giá
├── include/               # Hàm dùng chung trong module này
│   ├── func_hospitality.php           # fn_php_to_unaccented() — bỏ dấu tiếng Việt
│   ├── destination_category_sub.php   # Danh sách category con
│   ├── destination_modal_script_incl.php
│   └── seo.php
├── theme/                 # Giao diện (template) cho TV
│   ├── default/
│   │   ├── index.tpl          # Template trang chào
│   │   ├── destination.tpl    # Template trang điểm đến
│   │   ├── style.css
│   │   └── preview.jpg
│   └── art_light/         # Theme thứ hai, cùng cấu trúc
└── tools/
    └── destination-export.php # Tool xuất danh sách điểm đến
```

### File dùng chung (nằm ngoài module, ở `../../include/`)

| File | Vai trò |
|---|---|
| `config.php` | Khai báo `$root_dir`, `$domain`, thông tin DB |
| `mysql_conn.php` | Tạo biến `$conn` (mysqli) |
| `func_user.php` | Hàm `hasRight($conn, $u_id, 'admin'\|'manager'\|'homestay_owner')` và session |
| `login_remember.php` | Xử lý cookie ghi nhớ đăng nhập |
| `web_log.php` | Ghi log truy cập |

## 2. Luồng request

Module có 3 entry-point độc lập:

### a) `index.php` — Màn hình TV trong phòng

1. Đọc `?tv_code=<mã thiết bị>` (lưu vào session). App Capacitor lấy mã từ `Device.getId()`; trình duyệt sinh mã giả `WEB_TEST_xxxx` lưu trong `localStorage`.
2. Tra `hosp_rooms.tv_device_code` → JOIN `hosp_homestays` → LEFT JOIN `hosp_bookings` đang trong khoảng `check_in / check_out` để lấy tên khách hiện tại.
3. Nếu mã TV chưa được đăng ký → hiển thị trang thông báo và dừng.
4. Quét ảnh nền theo quy ước file (xem mục 5) → đẩy vào `$bg_slides`.
5. Include template `theme/{$theme_name}/index.tpl`.

### b) `destination.php` — Trang gợi ý điểm đến

1. Lấy `lat/lng` của homestay từ session `tv_code`.
2. Truy vấn `hosp_destinations` với công thức Haversine (`6371 * acos(...)`), giới hạn bán kính **30 km**.
3. `?view=` chọn loại (`food` / `place` / `others`), `?sub=` lọc category con.
4. Include template `theme/{$theme_name}/destination.tpl`.

### c) `app-booking/` và `app-manage/` — Khu vực back-office

- Yêu cầu đăng nhập (`$_SESSION['visitor_id']`); chưa đăng nhập sẽ redirect sang `https://ifim.shop/tv/login.php`.
- `booking.php`: Sales tìm phòng trống và tạo booking (`hosp_bookings`).
- `manage.php`: Owner sửa thông tin homestay/phòng, upload ảnh, chọn theme.
- `destination_manage.php`: quản lý điểm đến.

> **Khác biệt quan trọng:** `app-manage/manage.php` dùng đường dẫn **tuyệt đối** `/home/huykhoib/public_html/include/...` để include, trong khi `index.php` và `destination.php` dùng đường dẫn **tương đối** `../../include/...`. Khi thêm file mới phải giữ đúng quy ước của thư mục đang làm.

## 3. Mô hình phân quyền

Ba vai trò xếp theo bậc bao gồm:

```
admin  ⊃  manager  ⊃  homestay_owner
```

Mẫu kiểm tra quyền chuẩn (xem `index.php:25-33`):

```php
$is_admin   = hasRight($conn, $u_id, 'admin');
$is_manager = hasRight($conn, $u_id, 'manager') || $is_admin;
$is_owner   = hasRight($conn, $u_id, 'homestay_owner') || $is_manager;
```

Admin/Manager có thể "đóng vai" user khác qua `?user_id=` trên `index.php`. Các câu UPDATE trong `manage.php` luôn kèm `AND user_id = ?` để giới hạn theo chủ sở hữu.

## 4. Các bảng MySQL chính (tiền tố `hosp_`)

| Bảng | Mô tả |
|---|---|
| `hosp_homestays` | Homestay: `theme`, `lat`, `lng`, `wifi_ssid/pass`, `welcome_msg`, `commission_rate`, `deposit_bank` |
| `hosp_rooms` | Phòng thuộc homestay; cột `tv_device_code` định danh TV |
| `hosp_bookings` | Đặt phòng; `status` ∈ {`pending`, `checked_in`, ...}, `payment_status` ∈ {`paid`, `unpaid`} |
| `hosp_destinations` | Điểm đến: `lat`, `lng`, `category` (food/place/others), `category_sub`, `is_active`, `youtube_links` (CSV) |

## 5. Quy ước đặt tên file ảnh

Ảnh được lưu thẳng vào `../../pictures/hospitality/` và lấy ra bằng `glob()` — **không có bảng index**:

| Mẫu tên | Dùng cho |
|---|---|
| `homestay_<id>_<n>.png` | Ảnh nền slideshow homestay |
| `room_<id>_<n>.png` | Ảnh phòng (slideshow lấy tối đa 2 ảnh) |
| `dest_<id>_<n>.png` | Ảnh điểm đến |
| `dest_video_<id>_<n>.mp4` | Video điểm đến |

Khi thêm code upload, làm theo closure `$processUploads` trong `app-manage/manage.php:50` — đếm số file hiện có rồi tiếp tục đánh số từ `count + 1`.

## 6. Theme

- `$theme_name` đọc từ `hosp_homestays.theme`. Mặc định: `art_light` cho `index.php`, `default` cho `destination.php`.
- Thêm theme mới: tạo thư mục `theme/<ten_theme>/` chứa **`index.tpl`**, **`destination.tpl`**, **`style.css`**, **`preview.jpg`**.
- `manage.php::getAvailableThemes()` tự quét thư mục `theme/` → tên sẽ tự xuất hiện trong dropdown chọn theme ở trang quản lý.

## 7. Chạy local

Module **không có** package.json, composer.json, build script, test suite hay linter. Toàn bộ là PHP thuần chạy trên Apache/Nginx + PHP + MySQL của host.

### Yêu cầu

- PHP 7.4+ (đã dùng `?? `, prepared statement `mysqli`)
- MySQL/MariaDB với các bảng `hosp_*`
- Apache/Nginx có mod_rewrite (không bắt buộc) và cho phép upload file

### Các bước dựng môi trường dev

1. **Clone source code chính** (project cha, chứa `/include/`, `/tv/login.php`, `/pictures/`...) vào DocumentRoot, ví dụ `/var/www/html/`.

2. **Đặt module** vào đúng vị trí:
   ```
   /var/www/html/module/hospitality/   ← clone repo này vào đây
   ```

3. **Tạo file `include/config.php`** ở thư mục dùng chung, ít nhất gồm:
   ```php
   <?php
   session_start();
   $root_dir = '/var/www/html';          // hoặc đường dẫn thực tế
   $domain   = 'http://localhost';
   $db_host  = 'localhost';
   $db_user  = 'root';
   $db_pass  = '';
   $db_name  = 'ifim';
   ```

4. **Import schema** các bảng `hosp_homestays`, `hosp_rooms`, `hosp_bookings`, `hosp_destinations` cùng bảng user/quyền của hệ thống cha. (Hiện repo chưa kèm file `.sql` mẫu — xin từ admin DB.)

5. **Tạo thư mục ảnh** và cấp quyền ghi:
   ```bash
   mkdir -p /var/www/html/pictures/hospitality
   chmod 775 /var/www/html/pictures/hospitality
   ```

6. **Nếu dùng `app-manage/manage.php`**, sửa đường dẫn include tuyệt đối (`/home/huykhoib/public_html/include/config.php`) thành đường dẫn local trước khi chạy, hoặc tạo symlink:
   ```bash
   sudo mkdir -p /home/huykhoib/public_html
   sudo ln -s /var/www/html/include /home/huykhoib/public_html/include
   ```

7. **Truy cập**:
   - TV (chưa đăng ký mã): `http://localhost/module/hospitality/index.php`
     → trình duyệt sẽ tự gán `tv_code=WEB_TEST_xxxx` và reload.
   - Quản lý: `http://localhost/module/hospitality/app-manage/manage.php` (cần login).
   - Đặt phòng: `http://localhost/module/hospitality/app-booking/booking.php` (cần login Sales).

### Bật log lỗi khi dev

Các entry-point đầu file đã có sẵn:
```php
error_reporting(E_ALL); ini_set('display_errors', 1);
```
Trên production nên comment lại (`destination.php` đã comment).

## 8. Những điểm cần cẩn trọng

- **SQL injection**: `destination.php` nối chuỗi trực tiếp `$view`, `$h_lat`, `$h_lng` vào câu SQL (riêng `$sub_filter` đã `real_escape_string`). Khi viết câu mới hãy ưu tiên `prepare() + bind_param()` như các file khác.
- **Múi giờ**: dùng `now_vn()` (định nghĩa ở include dùng chung) thay vì `NOW()` / `date()` để đảm bảo giờ Việt Nam trong khoảng `check_in / check_out`.
- **Bỏ dấu tiếng Việt**: tái sử dụng `fn_php_to_unaccented()` trong `include/func_hospitality.php`, đừng viết lại.
- **Đường dẫn theme**: `index.php` & `destination.php` truy cập `theme/...` (cùng cấp); `manage.php` lại quét `../theme/` (vì ở sâu hơn một cấp).
- **Không có test**: mọi thay đổi cần chạy thử bằng tay trên trình duyệt (cả luồng TV và luồng admin).
