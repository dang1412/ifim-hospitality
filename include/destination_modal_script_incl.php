<div class="modal fade" id="galleryModal" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-centered" style="max-width: 95vw;">
        <div class="modal-content p-4">
            <div class="row g-4">
                <div class="col-12 col-sm-7">
                    <div class="media-viewer" id="mediaPlayer"></div>
                    <div id="media-nav-controls" style="display: none;">
                        <button class="nav-control-btn prev" onclick="changeMedia(-1)"><i class="fas fa-chevron-left"></i></button>
                        <button class="nav-control-btn next" onclick="changeMedia(1)"><i class="fas fa-chevron-right"></i></button>
                    </div>
                </div>
                <div class="col-12 col-sm-5 d-flex flex-column">
                    <div>
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <h2 id="m-name" class="fw-bold m-0" style="line-height: 1.2;"></h2>
                            <button type="button" class="btn-close ms-3" data-bs-dismiss="modal" id="m-close-btn" style="display: none; flex-shrink: 0;"></button>
                        </div>
                        <p id="m-short-desc" class="m-short-style fw-bold mb-2"></p>
                        <div class="badge bg-warning text-dark mb-3">
                            <i class="fas fa-star"></i> <span id="m-rate"></span> | 
                            <i class="fas fa-map-marker-alt"></i> <span id="m-dist"></span> km cách đây |
                            <a id="m-map-link" href="#" target="_blank" class="text-dark ms-2 fw-bold text-decoration-underline">
                                <i class="fas fa-directions"></i> Mở MAP
                            </a>
                        </div>
                        <p class="text-info small mb-3"></p>
                        <hr class="opacity-25">
                        <b>Đánh Giá:</b><br/>
                        <div id="m-desc" style="max-height: 250px; overflow-y: auto;" class="small opacity-75"></div>
                    </div>
                    <?php /*<div class="mt-auto pt-4">
                        <div class="nav-hint">
                            <span class="badge bg-dark">← Trái</span> <span class="badge bg-dark">Phải →</span> để chuyển ảnh/video<br>
                            <span class="badge bg-dark">Back / Esc</span> để đóng
                        </div>
                    </div>
                    //*/ ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div id="back-loading-overlay" class="loading-overlay">
    <div class="loader-content">
        <div class="spinner-border text-warning" role="status" style="width: 3rem; height: 3rem;"></div>
        <p class="mt-3 fw-bold text-white">Đang xử lý...</p>
    </div>
</div>

<style>
    /* Nút điều hướng Media */
    .nav-control-btn {
        position: absolute;
        top: 50%;
        transform: translateY(-50%);
        background: rgba(0, 0, 0, 0.4);
        color: white;
        border: none;
        width: 50px;
        height: 50px;
        border-radius: 50%;
        font-size: 1.5rem;
        cursor: pointer;
        transition: all 0.3s;
        z-index: 10;
    }
    .nav-control-btn:hover {
        background: rgba(249, 115, 22, 0.8); /* Màu cam thương hiệu */
        transform: translateY(-50%) scale(1.1);
    }
    .nav-control-btn.prev { left: 20px; }
    .nav-control-btn.next { right: 20px; }
    
    /* Màu chữ mô tả ngắn (Nền tối) */
    .m-short-style {
        color: var(--accent) !important; /* Tự động đổi Cam/Xanh lá/Xanh dương theo Chuyên mục */
        font-size: 1.1rem;
        text-shadow: 0 2px 4px rgba(0, 0, 0, 0.5); /* Đổ bóng cho chữ nổi lên hẳn */
    }
    
    /* Đảm bảo khung chứa media có vị trí tương đối */
    .media-viewer {
        position: relative;
        background: #000;
        border-radius: 20px;
        overflow: hidden;
        min-height: 400px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    /** ĐANG XỬ LÝ... (quay về trang chủ) **/
    .loading-overlay {
        display: none; /* Mặc định ẩn */
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(15, 23, 42, 0.9); /* Màu tối mờ */
        z-index: 9999;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        backdrop-filter: blur(10px);
    }
    
    /* ================= FIXED RIÊNG CHO SMARTPHONE VÀO ĐÂY ================= */
    @media (max-width: 576px) {
        .media-viewer {
            min-height: 220px !important; /* Hạ thấp chiều cao tối thiểu trên điện thoại dọc để nhường chỗ cho chữ */
            border-radius: 12px;
        }
        .modal-content {
            padding: 15px !important; /* Thu nhỏ lề modal trên điện thoại cho rộng rãi */
        }
    }
    /* ============================================================================== */
</style>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // --- 1. SLIDESHOW NỀN CHUNG ---
    const bgData = <?= json_encode($bg_slides ?? [], JSON_HEX_APOS|JSON_HEX_QUOT) ?>;
    const bgSlider = document.getElementById('bg-slider');
    
    if (bgData.length > 0 && bgSlider) {
        bgData.forEach((s, i) => {
            const div = document.createElement('div');
            div.className = 'slide-item' + (i === 0 ? ' active' : '');
            div.style.backgroundImage = `url('${s.url}')`;
            div.id = 'bg_slide_' + i;
            bgSlider.appendChild(div);
        });
        
        let curBg = 0;
        setInterval(() => {
            if (bgData.length > 1) {
                document.getElementById('bg_slide_' + curBg).classList.remove('active');
                curBg = (curBg + 1) % bgData.length;
                document.getElementById('bg_slide_' + curBg).classList.add('active');
            }
        }, 15000);
    }

    // --- 2. LOGIC GALLERY (MỞ CHI TIẾT & CHUYỂN MEDIA) ---
    let currentMedia = [];
    let mediaIdx = 0;
    const gModalEl = document.getElementById('galleryModal');
    let gModal = null;
    if(gModalEl) gModal = new bootstrap.Modal(gModalEl);
    
    // ================= HIỂN THỊ NÚT ĐÓNG nếu dùng SMARTPHONE hoặc WEB =================
    if (gModalEl) {
        const isTVApp = window.Capacitor && window.Capacitor.isNativePlatform() && (navigator.maxTouchPoints === 0);
        const isTVBrowser = /TV|Large Screen|GoogleTV|AndroidTV|AppleTV|SmartTV/i.test(navigator.userAgent);
        
        // Nếu không phải App TV và không phải Trình duyệt TV -> Hiện nút X lên
        if (!isTVApp && !isTVBrowser) {
            const closeBtn = document.getElementById('m-close-btn');
            if (closeBtn) closeBtn.style.display = 'block';
        }
    }
    // =====================================================================

    function openGallery(data) {
        currentMedia = [];
        mediaIdx = 0;
        
        // 1. Kiểm tra video_url chính (Ưu tiên đưa vào đầu danh sách media)
        if (data.video_url && data.video_url.trim() !== '') {
            const url = data.video_url.trim();
            
            // Kiểm tra xem có phải link YouTube không
            if (url.includes('youtube.com') || url.includes('youtu.be')) {
                let videoId = '';
                if (url.includes('v=')) {
                    videoId = url.split('v=')[1].split('&')[0];
                } else {
                    // Thêm .split('?')[0] để cắt bỏ các tham số thừa ở đuôi link rút gọn
                    videoId = url.split('/').pop().split('?')[0]; 
                }
                currentMedia.push({ type: 'youtube', url: videoId });
            } else {
                // Nếu là link video trực tiếp (.mp4, .m3u8...)
                currentMedia.push({ type: 'video', url: url });
            }
        }
        
        // 2. Gộp thêm các media phụ từ các cột khác (nếu có)
        if (data.media_vids) data.media_vids.forEach(v => currentMedia.push({ type: 'video', url: v }));
        if (data.yt_ids) data.yt_ids.forEach(y => currentMedia.push({ type: 'youtube', url: y }));
        if (data.media_imgs) data.media_imgs.forEach(i => currentMedia.push({ type: 'image', url: i }));

        document.getElementById('m-name').innerText = data.name;
        document.getElementById('m-short-desc').innerText = data.short_desc || '';
        document.getElementById('m-rate').innerText = data.rating;
        document.getElementById('m-dist').innerText = data.distance;
        document.getElementById('m-map-link').href = data.google_map_link || '#';
        document.getElementById('m-desc').innerHTML = data.full_desc ? data.full_desc.replace(/\n/g, '<br>') : '';
        
        /*/ Hiển thị hoặc ẩn nút điều hướng
        const navControls = document.getElementById('media-nav-controls');
        if (navControls) {
            navControls.style.display = (currentMedia.length > 1) ? 'block' : 'none';
        }//*/
        
        renderMedia();
        if(gModal) gModal.show();
    }

    function renderMedia() {
        const player = document.getElementById('mediaPlayer');
        const item = currentMedia[mediaIdx];
        if(!item) return;

        if (item.type === 'video') {
            player.innerHTML = `<video controls autoplay><source src="${item.url}" type="video/mp4"></video>`;
        } else if (item.type === 'youtube') {
            player.innerHTML = `<iframe src="https://www.youtube.com/embed/${item.url}?autoplay=1&rel=0" 
                allow="autoplay; encrypted-media" allowfullscreen 
                style="width: 100%; height: 100%; border: none;"></iframe>`;
        } else {
            player.innerHTML = `<img src="${item.url}">`;
        }
    }
    
    function changeMedia(direction) {
        if (currentMedia.length <= 1) return;
        
        if (direction === 1) {
            mediaIdx = (mediaIdx + 1) % currentMedia.length;
        } else {
            mediaIdx = (mediaIdx > 0) ? mediaIdx - 1 : currentMedia.length - 1;
        }
        renderMedia();
    }

    // Dừng video khi đóng modal
    if(gModalEl) {
        gModalEl.addEventListener('hidden.bs.modal', function () {
            document.getElementById('mediaPlayer').innerHTML = '';
        });
    }

    // --- 3. REMOTE CONTROL & BÀN PHÍM (ĐIỀU HƯỚNG) ---
    document.addEventListener('keydown', function(e) {
        const isModalOpen = document.querySelector('.modal.show, .modal[style*="display: block"]');
        const active = document.activeElement;
    
        if (isModalOpen) {
            if (isModalOpen.id === 'galleryModal' && currentMedia.length > 1) {
                if (e.key === "ArrowLeft") {
                    e.preventDefault();
                    changeMedia(-1); 
                } else if (e.key === "ArrowRight") {
                    e.preventDefault();
                    changeMedia(1); 
                }
            }
            
            if (e.key === "Escape" || e.keyCode === 8) { 
                if (active.tagName === 'INPUT' || active.tagName === 'TEXTAREA') return;
                e.preventDefault();
                if(typeof gModal !== 'undefined' && isModalOpen.id === 'galleryModal') gModal.hide();
                if(typeof adminModal !== 'undefined' && isModalOpen.id === 'adminModal') adminModal.hide();
            }
            return;
        }
    
        // --- ĐIỀU HƯỚNG BÊN NGOÀI ---
        if (active.classList.contains('filter-item')) {
            if (e.key === "ArrowLeft") {
                const prev = active.previousElementSibling;
                if (prev && prev.classList.contains('filter-item')) prev.focus();
            } 
            else if (e.key === "ArrowRight") {
                const next = active.nextElementSibling;
                if (next && next.classList.contains('filter-item')) next.focus();
            } 
            else if (e.key === "ArrowDown") {
                e.preventDefault();
                const firstCard = document.querySelector('.dest-card');
                if (firstCard) firstCard.focus();
            } 
            else if (e.key === "Enter") {
                active.click(); 
            }
        } 
        else if (active.classList.contains('dest-card')) {
            const allCards = Array.from(document.querySelectorAll('.dest-card'));
            const idx = allCards.indexOf(active);
            let nextTarget = null; // Biến lưu card tiếp theo được chọn
    
            if (e.key === "ArrowLeft") {
                e.preventDefault();
                if (idx > 0) nextTarget = allCards[idx - 1];
            } 
            else if (e.key === "ArrowRight") {
                e.preventDefault();
                if (idx < allCards.length - 1) nextTarget = allCards[idx + 1];
            } 
            else if (e.key === "ArrowUp") {
                e.preventDefault();
                // Trước khi bay lên thanh Tab, xóa class phóng to của card hiện tại đi
                active.classList.remove('focused');
                const currentSub = document.querySelector('.filter-item.active') || document.querySelector('.filter-item');
                if (currentSub) currentSub.focus();
            } 
            else if (e.key === "Enter") {
                active.click(); 
            }

            // NẾU CÓ THẺ TIẾP THEO: Xử lý bật tắt class phóng to chuẩn chỉnh
            if (nextTarget) {
                // 1. Xóa class phóng to ở TẤT CẢ các card cũ để dọn sạch focus ảo
                allCards.forEach(c => c.classList.remove('focused'));
                
                // 2. Thêm class phóng to cho card mới
                nextTarget.classList.add('focused');
                
                // 3. Thực hiện chuyển focus hệ thống sang card đó
                nextTarget.focus();
            }
        }
    
        if (e.key === "Escape" || e.keyCode === 8) {
            if (active.tagName !== 'INPUT' && active.tagName !== 'TEXTAREA') {
                e.preventDefault();
                if (typeof showExitLoading === 'function') showExitLoading();
                window.location.href = 'index.php';
            }
        }
    });
    
    // --- CUỘN MƯỢT KHI FOCUS ---
    // Lắng nghe sự kiện focus trên toàn bộ document
    // --- CUỘN MƯỢT KHI FOCUS VÀ ĐỒNG BỘ CLASS PHÓNG TO ---
    document.addEventListener('focusin', function(e) {
        if (e.target.classList.contains('dest-card')) {
            // Xóa sạch class focused ở các card khác
            document.querySelectorAll('.dest-card').forEach(c => c.classList.remove('focused'));
            // Thêm class focused cho card vừa nhận tiêu điểm
            //e.target.classList.add('focused');

            e.target.scrollIntoView({
                behavior: 'smooth',
                block: 'center',
                inline: 'center'
            });
        }
    });
    
    // --- TỰ ĐỘNG FOCUS KHI LOAD TRANG ---
    window.addEventListener('load', () => {
        setTimeout(() => {
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.has('sub')) {
                const firstCard = document.querySelector('.dest-card');
                if (firstCard) firstCard.focus();
            } else {
                const allTab = document.querySelector('.filter-item.active') || document.querySelector('.filter-item');
                if (allTab) allTab.focus();
            }
        }, 400);
    });
    
    // Hàm hiển thị lớp phủ loading khi thoát trang
    function showExitLoading() {
        const overlay = document.getElementById('back-loading-overlay');
        if (overlay) {
            overlay.style.display = 'flex'; // Hiện lớp phủ
            document.body.style.overflow = 'hidden'; // Khóa cuộn trang
        }
    }
    
    // --- 4. XỬ LÝ PHÍM BACK VẬT LÝ TRÊN ĐIỀU KHIỂN TV (CAPACITOR) ---
    if (window.Capacitor && window.Capacitor.isNativePlatform()) {
        Capacitor.Plugins.App.addListener('backButton', () => {
            // Kiểm tra xem có Modal nào đang hiển thị trên màn hình không
            const isModalOpen = document.querySelector('.modal.show, .modal[style*="display: block"]');
            
            if (isModalOpen) {
                // NẾU ĐANG MỞ MODAL: Chỉ thực hiện ẩn Modal đi
                if (typeof gModal !== 'undefined' && isModalOpen.id === 'galleryModal') {
                    gModal.hide();
                }
                // Nếu sau này Khôi có thêm Modal nào khác (VD: adminModal) thì copy dòng trên sửa id là xong
            } else {
                // NẾU KHÔNG CÓ MODAL NÀO MỞ: Hiển thị hiệu ứng loading và lùi về trang chủ
                if (typeof showExitLoading === 'function') showExitLoading();
                window.location.href = 'index.php';
            }
        });
    }
    
</script>