<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Chào mừng <?= htmlspecialchars($guest_name) ?> - iFIM Hospitality</title>
    <?php include_once __DIR__ .'/../../include/seo.php' ?>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Urbanist:wght@300;400;600;700&family=Poppins:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <link rel="stylesheet" href="<?= $css_path ?>?v=<?= $css_ver ?>">
    </head>
</head>
<body>

<div class="dashboard-container">
    <div id="bg-slider"></div> 
    <div class="dashboard-overlay"></div>
    
    <div class="content-wrapper">
        <div class="header">
            <div class="brand-left">
                <div class="brand-name"><?= htmlspecialchars($homestay_name) ?></div>
                <div class="brand-sub"><?= htmlspecialchars($room_name) ?></div>
            </div>
            <div class="header-right d-flex align-items-center gap-3" style="position: absolute; top: 0; right: 0; text-align: right;">
                <div class="datetime-display" id="clock">Đang cập nhật...</div>
                <?php if (!empty($show_manage_btn) && $show_manage_btn === true): ?>
                    <a href="app-manage/manage.php" 
                       id="hosp-manage-btn" 
                       class="btn btn-sm btn-warning rounded-pill px-3 fw-bold text-dark text-decoration-none" 
                       style="display: none; font-size: 0.85rem; box-shadow: 0 4px 10px rgba(249, 115, 22, 0.3);">
                       <i class="fas fa-tasks me-1"></i> Quản lý
                    </a>
                    <script>
                        // 1. Nếu là App đóng gói (isNativePlatform) + Màn hình KHÔNG CÓ CẢM ỨNG (maxTouchPoints === 0) 
                        // -> Chắc chắn 100% đây là App chạy trên TV Box / MiBox.
                        const isTVApp = window.Capacitor && window.Capacitor.isNativePlatform() && (navigator.maxTouchPoints === 0);
                        
                        // 2. Dự phòng thêm nếu duyệt bằng Trình duyệt Web của các dòng SmartTV đời mới
                        const isTVBrowser = /TV|Large Screen|GoogleTV|AndroidTV|AppleTV|SmartTV/i.test(navigator.userAgent);
                        
                        // Nếu KHÔNG PHẢI App TV và cũng KHÔNG PHẢI Trình duyệt TV thì mới cho hiện nút 
                        // (Nút sẽ hiển thị hoàn hảo trên Web PC, Web điện thoại và App di động)
                        if (!isTVApp && !isTVBrowser) {
                            document.getElementById('hosp-manage-btn').style.display = 'inline-block';
                        }
                    </script>
                <?php endif; ?>
            </div>
        </div>

        <div class="welcome-section">
            <div class="greeting">Welcome</div>
            <div class="guest-name"><?= htmlspecialchars($guest_name) ?></div>
            <div class="wish-text"><b><?= $welcome_to ?></b> <?= nl2br(htmlspecialchars($welcome_msg)) ?></div>
        </div>

        <div class="services-grid">
            <a href="/tv/" class="service-card card-red" tabindex="1">
                <i class="fa-solid fa-clapperboard"></i>
                <div class="card-text">
                    <h3>Xem review phim</h3>
                    <p>Gợi ý phim hay cho mọi tâm trạng</p>
                </div>
            </a>
            
            <a href="<?= $domain ?>/module/hospitality/destination.php?view=place&v=1" class="service-card card-green" tabindex="2">
                <i class="fa-solid fa-map-location-dot"></i>
                <div class="card-text">
                    <h3>Gợi ý điểm đến</h3>
                    <p>Khám phá những địa điểm thú vị</p>
                </div>
            </a>
            
            <a href="<?= $domain ?>/module/hospitality/destination.php?view=food" class="service-card card-orange" tabindex="3">
                <i class="fa-solid fa-utensils"></i>
                <div class="card-text">
                    <h3>Ẩm thực</h3>
                    <p>Gợi ý món ngon và quán nổi bật</p>
                </div>
            </a>
            
            <a href="<?= $domain ?>/module/hospitality/destination.php?view=others" class="service-card card-blue" tabindex="4">
                <i class="fa-solid fa-bell-concierge"></i>
                <div class="card-text">
                    <h3>Dịch vụ khác</h3>
                    <p>Di chuyển, Spa, giặt ủi và hơn thế nữa</p>
                </div>
            </a>
        </div>

        <div class="footer">
            <div class="footer-info">
                <span><i class="fa-solid fa-wifi"></i> WiFi: <?= htmlspecialchars($wifi_ssid) ?></span>
                <span><i class="fa-solid fa-key"></i> Pass: <?= htmlspecialchars($wifi_pass) ?></span>
                <span><i class="fa-solid fa-phone"></i> Hotline: <?= htmlspecialchars($hotline) ?></span>
            </div>
            <div class="footer-wish">
                Cảm ơn bạn đã lựa chọn <?= htmlspecialchars($homestay_name) ?>!<br/>
                <small style="opacity:0.5"><?= (!empty($_SESSION['tv_code'])) ? ($_SESSION['tv_code'].'<br/>') : '' ?>
                    <?= $_SESSION['visitor_email'] ?? '' ?>
                </small>
                
            </div>
        </div>
    </div>
</div>

<script>
    // --- 1. Đồng hồ ---
    function updateClock() {
        const now = new Date();
        const tempTheme = '<?= $theme_name ?>';
        // Art Theme cần hiển thị thứ, ngày tháng năm | giờ : phút (VD: Thứ 7, 24/05/2025 | 14:30)
        const days = ['Chủ Nhật', 'Thứ 2', 'Thứ 3', 'Thứ 4', 'Thứ 5', 'Thứ 6', 'Thứ 7'];
        
        const dayName = days[now.getDay()];
        const date = String(now.getDate()).padStart(2, '0');
        const month = String(now.getMonth() + 1).padStart(2, '0');
        const year = now.getFullYear();
        
        const hours = String(now.getHours()).padStart(2, '0');
        const minutes = String(now.getMinutes()).padStart(2, '0');
        
        document.getElementById('clock').textContent = `☀ 28°C | ${dayName}, ${date}/${month}/${year} | ${hours}:${minutes}`;
    }
    setInterval(updateClock, 1000); updateClock();

    // --- 2. Điều khiển Remote TV ---
    document.addEventListener('keydown', function(e) {
        if (!document.activeElement || document.activeElement === document.body) {
            document.querySelector('.service-card').focus();
            return;
        }

        const active = document.activeElement;
        const currentIndex = parseInt(active.getAttribute('tabindex'));
        
        if (e.keyCode === 37 && currentIndex > 1) { // Left
            e.preventDefault();
            document.querySelector(`.service-card[tabindex="${currentIndex - 1}"]`).focus();
        }
        
        if (e.keyCode === 39 && currentIndex < 4) { // Right
            e.preventDefault();
            document.querySelector(`.service-card[tabindex="${currentIndex + 1}"]`).focus();
        }

        // Nếu nhấn phím Back (mã 8) hoặc Escape (mã 27)
        if (e.keyCode === 8 || e.key === "Escape" || e.keyCode === 27) {
            e.preventDefault(); // Chặn hành vi back lùi trang mặc định của trình duyệt
            if (window.Capacitor && window.Capacitor.isNativePlatform()) {
                const confirmExit = confirm("Bạn có chắc chắn muốn thoát ứng dụng không?");
                if (confirmExit) {
                    Capacitor.Plugins.App.exitApp();
                }
            } else {
                // Nếu đang test trên web máy tính thì lùi lại trang trước
                window.history.back();
            }
        }
    });

    //window.onload = () => setTimeout(() => { const fc = document.querySelector('.service-card'); if (fc) fc.focus(); }, 500);

    // --- 3. Trình chiếu Nền ---
    const slidesData = <?= json_encode($bg_slides, JSON_HEX_APOS|JSON_HEX_QUOT) ?>;
    const bgSlider = document.getElementById('bg-slider');
    let currentSlide = 0;

    if (slidesData && slidesData.length > 0) {
        slidesData.forEach((slide, index) => {
            const div = document.createElement('div');
            div.className = 'slide-item' + (index === 0 ? ' active' : '');
            div.style.backgroundImage = `url('${slide.url}')`;
            div.id = 'slide_' + index;
            bgSlider.appendChild(div);
        });

        function playNextSlide() {
            if (slidesData.length <= 1) return;
            const prevSlide = currentSlide;
            currentSlide = (currentSlide + 1) % slidesData.length;
            document.getElementById('slide_' + prevSlide).classList.remove('active');
            document.getElementById('slide_' + currentSlide).classList.add('active');
            setTimeout(playNextSlide, slidesData[currentSlide].time);
        }
        if (slidesData.length > 1) setTimeout(playNextSlide, slidesData[0].time);
    }
    
    // --- LẮNG NGHE PHÍM BACK VẬT LÝ CỦA ANDROID / TV ---
    if (window.Capacitor && window.Capacitor.isNativePlatform()) {
        Capacitor.Plugins.App.addListener('backButton', () => {
            const confirmExit = confirm("Bạn có chắc chắn muốn thoát ứng dụng không?");
            if (confirmExit) {
                Capacitor.Plugins.App.exitApp();
            }
        });
    }
</script>
</body>
</html>