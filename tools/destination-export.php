<?php
//********************* LÀM VỚI OPENSTREETMAP OK **************

error_reporting(E_ALL); ini_set('display_errors', 1);

include_once '../../../include/config.php';
include_once '../../../include/mysql_conn.php';
include_once '../../../include/func_user.php';

// Kiểm tra quyền Quản trị
if (!isset($_SESSION['visitor_logged_in']) || $_SESSION['visitor_logged_in'] === false) {
    die("Vui lòng đăng nhập.");
}
$u_id = $_SESSION['visitor_id'];
$is_manager = hasRight($conn, $u_id, 'manager') || hasRight($conn, $u_id, 'admin');
if (!$is_manager) die("Bạn không có quyền truy cập công cụ này.");

$sub_categories = [
    'food' => ['Nhà hàng', 'Quán ăn vặt', 'Cafe / Trà sữa', 'Quán nhậu / Bar', 'Đặc sản địa phương'],
    'place' => ['Di tích lịch sử', 'Khu vui chơi', 'Công viên / Sân vườn', 'Bảo tàng', 'Chợ / Siêu thị'],
    'others' => ['Spa / Massage', 'Giặt ủi', 'Thuê xe', 'Nhà thuốc / Y tế', 'ATM / Ngân hàng', 'Cửa hàng tiện lợi']
];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Công cụ Tìm kiếm & Export Điểm đến</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #0f172a; color: #fff; font-family: 'Segoe UI', Tahoma, sans-serif; }
        .form-control, .form-select { background-color: #1e293b; color: white; border-color: #334155; }
        .form-control:focus, .form-select:focus { background-color: #0f172a; color: white; border-color: #f97316; box-shadow: none; }
        .table-dark { background-color: #1e293b; }
        #loading { display: none; }
    </style>
</head>
<body>

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-warning"><i class="fas fa-spider me-2"></i>TOOL CÀO DỮ LIỆU ĐỊA ĐIỂM (OVERPASS API)</h2>
        <a href="../manage.php" class="btn btn-outline-light">Quay lại Quản lý</a>
    </div>

    <div class="card bg-dark border-secondary mb-4">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label text-info">Vĩ độ (Lat) tâm tìm kiếm</label>
                    <input type="text" id="s_lat" class="form-control" value="20.566336">
                </div>
                <div class="col-md-3">
                    <label class="form-label text-info">Kinh độ (Lng) tâm tìm kiếm</label>
                    <input type="text" id="s_lng" class="form-control" value="105.9186507">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Bán kính quét (mét)</label>
                    <input type="number" id="s_radius" class="form-control" value="3000">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Loại API Tag (OSM)</label>
                    <select id="s_tag" class="form-select">
                        <option value='["amenity"~"restaurant|cafe|fast_food|bar"]'>Ẩm thực (Nhà hàng, Cafe...)</option>
                        <option value='["tourism"~"museum|attraction|viewpoint|theme_park"]'>Điểm đến (Du lịch, Bảo tàng...)</option>
                        <option value='["shop"~"supermarket|convenience|mall"]'>Cửa hàng / Siêu thị</option>
                    </select>
                </div>
                
                <hr class="border-secondary my-3">
                
                <div class="col-md-4">
                    <label class="form-label text-warning">Xếp vào Category (của iFIM)</label>
                    <select id="s_category" class="form-select" onchange="updateSubcats()">
                        <option value="food">Ẩm Thực (food)</option>
                        <option value="place">Điểm Đến (place)</option>
                        <option value="others">Khác (others)</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label text-warning">Xếp vào Sub-Category</label>
                    <select id="s_category_sub" class="form-select"></select>
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <button class="btn btn-primary w-100 fw-bold" onclick="fetchPlaces()"><i class="fas fa-search me-2"></i>QUÉT DỮ LIỆU BẢN ĐỒ</button>
                </div>
            </div>
        </div>
    </div>

    <div id="loading" class="text-center py-4 text-warning">
        <div class="spinner-border" role="status"></div>
        <div class="mt-2 fw-bold">Đang cào dữ liệu từ vệ tinh... Vui lòng đợi...</div>
    </div>

    <div id="result_area" style="display: none;">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="text-success">Kết quả: <span id="count_res">0</span> địa điểm</h4>
            <button class="btn btn-success fw-bold" onclick="exportCSV()"><i class="fas fa-file-csv me-2"></i>TẢI FILE CSV</button>
        </div>
        
        <div class="table-responsive" style="max-height: 500px; overflow-y: auto;">
            <table class="table table-dark table-hover table-bordered align-middle">
                <thead style="position: sticky; top: 0; z-index: 10;">
                    <tr class="table-secondary text-dark">
                        <th><input type="checkbox" id="checkAll" checked onchange="toggleAll(this)"></th>
                        <th>Tên Địa Điểm</th>
                        <th>Mô tả (Tags)</th>
                        <th>Địa chỉ</th>
                        <th>Lat</th>
                        <th>Lng</th>
                    </tr>
                </thead>
                <tbody id="table_body"></tbody>
            </table>
        </div>
    </div>
</div>

<script>
    const subcats = <?= json_encode($sub_categories) ?>;
    let fetchedData = [];

    function updateSubcats() {
        const cat = document.getElementById('s_category').value;
        const subSelect = document.getElementById('s_category_sub');
        subSelect.innerHTML = '<option value="">-- Trống --</option>';
        if (subcats[cat]) {
            subcats[cat].forEach(sub => {
                subSelect.innerHTML += `<option value="${sub}">${sub}</option>`;
            });
        }
    }
    updateSubcats(); // Chạy lần đầu

    function fetchPlaces() {
        const lat = document.getElementById('s_lat').value;
        const lng = document.getElementById('s_lng').value;
        const rad = document.getElementById('s_radius').value;
        const tag = document.getElementById('s_tag').value;

        const query = `
            [out:json][timeout:25];
            (
              node${tag}(around:${rad},${lat},${lng});
              way${tag}(around:${rad},${lat},${lng});
            );
            out center;
        `;

        document.getElementById('loading').style.display = 'block';
        document.getElementById('result_area').style.display = 'none';

        fetch('https://overpass-api.de/api/interpreter', {
            method: 'POST',
            body: 'data=' + encodeURIComponent(query)
        })
        .then(res => res.json())
        .then(data => {
            document.getElementById('loading').style.display = 'none';
            fetchedData = [];
            let html = '';

            data.elements.forEach((el, index) => {
                if (el.tags && el.tags.name) {
                    const latVal = el.lat || el.center.lat;
                    const lonVal = el.lon || el.center.lon;
                    const name = el.tags.name.replace(/"/g, '""');
                    const amenity = el.tags.amenity || el.tags.tourism || el.tags.shop || '';
                    const street = el.tags['addr:street'] || '';
                    const city = el.tags['addr:city'] || '';
                    const address = (street ? street + ', ' : '') + city;
                    
                    // Lọc Từ khóa (Keywords) từ dữ liệu gốc
                    const cuisine = el.tags.cuisine ? el.tags.cuisine.replace(/;/g, ', ') : '';
                    const keywords = (amenity + (cuisine ? ', ' + cuisine : '')).replace(/_/g, ' ');

                    fetchedData.push({ id: index, name, short_desc: amenity, address, lat: latVal, lng: lonVal });

                    html += `
                        <tr>
                            <td><input type="checkbox" class="row-check" value="${index}" checked></td>
                            <td class="fw-bold text-warning">${name}</td>
                            <td>
                                <input type="text" class="form-control form-control-sm inp-desc mb-1" data-id="${index}" value="Điểm đến loại: ${amenity}" placeholder="Mô tả ngắn">
                                <input type="text" class="form-control form-control-sm border-info inp-key" data-id="${index}" value="${keywords}" placeholder="Từ khóa search">
                            </td>
                            <td><input type="text" class="form-control form-control-sm inp-addr" data-id="${index}" value="${address}"></td>
                            <td>${latVal}</td>
                            <td>${lonVal}</td>
                        </tr>
                    `;
                }
            });

            document.getElementById('table_body').innerHTML = html;
            document.getElementById('count_res').innerText = fetchedData.length;
            document.getElementById('result_area').style.display = 'block';
        })
        .catch(err => {
            alert('Lỗi khi tải dữ liệu: ' + err);
            document.getElementById('loading').style.display = 'none';
        });
    }

    function exportCSV() {
        const category = document.getElementById('s_category').value;
        const sub_category = document.getElementById('s_category_sub').value;
        
        // Header CSV: Đã bỏ rating_count, chỉ thêm cột keywords
        let csvContent = "\uFEFF"; 
        csvContent += "category,category_sub,keywords,name,short_desc,full_desc,address,google_map_link,lat,lng,video_url,rating,is_active\n";

        const checkboxes = document.querySelectorAll('.row-check:checked');
        if(checkboxes.length === 0) { alert("Hãy chọn ít nhất 1 địa điểm!"); return; }

        checkboxes.forEach(cb => {
            const idx = cb.value;
            const item = fetchedData.find(d => d.id == idx);
            
            const userDesc = document.querySelector(`.inp-desc[data-id="${idx}"]`).value;
            const userKey = document.querySelector(`.inp-key[data-id="${idx}"]`).value; // Lấy dữ liệu ô Keywords
            const userAddr = document.querySelector(`.inp-addr[data-id="${idx}"]`).value;
            const gmapLink = `http://googleusercontent.com/maps.google.com/3${item.lat},${item.lng}`;

            // Gói dữ liệu
            const row = [
                `"${category}"`,
                `"${sub_category}"`,
                `"${userKey}"`,
                `"${item.name}"`,
                `"${userDesc}"`,
                `""`, 
                `"${userAddr}"`,
                `"${gmapLink}"`,
                item.lat,
                item.lng,
                `""`, 
                "5.0", // Rating mặc định cho điểm đến mới
                "1"    
            ];

            csvContent += row.join(",") + "\n";
        });

        const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement("a");
        const url = URL.createObjectURL(blob);
        link.setAttribute("href", url);
        link.setAttribute("download", `ifim_destinations_${Date.now()}.csv`);
        link.style.visibility = 'hidden';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }
</script>

</body>
</html>