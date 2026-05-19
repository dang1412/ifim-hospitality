<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>iFIM Hospitality - <?= $titles[$view]['vn'] ?></title>
    <?php include_once __DIR__ .'/../../include/seo.php' ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --accent: <?= $titles[$view]['color'] ?>; }
        body { background: #fff; color: #222; font-family: 'Urbanist', sans-serif; height: 100vh; overflow: hidden; }
        
        #bg-slider { position: absolute; top:0; left:0; width:100%; height:100%; z-index:0; background:#fff; }
        .slide-item { position: absolute; width:100%; height:100%; background-size:cover; background-position:center; opacity:0; transition: opacity 2s; }
        .slide-item.active { opacity:1; }
        
        /* Tối ít ở dưới cùng để đọc được chữ (Light mode) */
        .overlay { position: absolute; width:100%; height:100%; background: linear-gradient(to top, rgba(255,255,255,0.9) 0%, rgba(255,255,255,0.2) 60%, rgba(0,0,0,0.1) 100%); z-index:1; }

        .content-container { position: relative; z-index: 2; height: 100vh; padding: 40px 60px; display: flex; flex-direction: column; }
        
        .dest-grid { display: flex; gap: 25px; overflow-x: auto; padding: 20px 0; }
        .dest-grid::-webkit-scrollbar { display: none; }
        
        /* Glass sáng màu */
        .dest-card { 
            flex: 0 0 auto !important; /* Quan trọng: Bắt buộc giữ nguyên, không dãn theo nội dung */
            width: 320px; /* Hoặc 350px tùy Khôi căn chỉnh cho vừa mắt */
            background: rgba(255, 255, 255, 0.6); backdrop-filter: blur(20px);
            border-radius: 20px; border: 1px solid rgba(255,255,255,0.8); transition: all 0.3s; cursor: pointer; position: relative;
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
            overflow: hidden; 
            display: flex; 
            flex-direction: column;
        }
        .dest-card p {
            display: -webkit-box;
            -webkit-line-clamp: 2; /* Số dòng tối đa hiển thị (ví dụ 2 dòng) */
            -webkit-box-orient: vertical;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: normal;
            /* ...các thuộc tính cũ giữ nguyên... */
        }
        .dest-card:focus, .dest-card:hover { transform: scale(1.1); border-color: var(--accent); outline: none; z-index: 10; box-shadow: 0 15px 30px rgba(0,0,0,0.2); }
        .dest-img { width:100%; height:140px; object-fit:cover; border-radius: 17px 17px 0 0; }
        .dist-tag { position: absolute; top:10px; left:10px; background: var(--accent); color:white; padding: 2px 10px; border-radius: 10px; font-weight:700; font-size:0.8rem; box-shadow: 0 2px 5px rgba(0,0,0,0.2); }
        .rating-tag { 
            position: absolute; 
            top: 10px; 
            right: 10px; /* Ghim vào góc phải */
            background: rgba(0, 0, 0, 0.6); /* Nền tối mờ để nổi bật trên mọi màu ảnh */
            backdrop-filter: blur(5px);
            color: #ffc107; /* Màu vàng sao chuẩn */
            padding: 2px 10px; 
            border-radius: 10px; 
            font-weight: 700; 
            font-size: 0.8rem; 
            box-shadow: 0 2px 5px rgba(0,0,0,0.5); 
            z-index: 2; /* Đảm bảo nằm trên ảnh */
        }
        
        /* Modal Gallery Sáng */
        .modal-content { background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(20px); border-radius: 30px; border: 1px solid rgba(0,0,0,0.1); color: #222; box-shadow: 0 20px 50px rgba(0,0,0,0.3);}
        .media-viewer { position: relative; width:100%; aspect-ratio: 16/9; background:#000; border-radius:20px; overflow:hidden; }
        .media-viewer img, .media-viewer video, .media-viewer iframe { width:100%; height:100%; object-fit: contain; }
        .nav-hint { position: absolute; bottom: 20px; right: 20px; font-size: 0.8rem; color: #666; }
        
        /* ================= RESPONSIVE CHO MOBILE (DESTINATION) ================= */
        @media (max-width: 768px) {
            body { overflow-y: auto; } /* Cho phép cuộn dọc */
            .content-container { padding: 20px 15px; height: auto; min-height: 100vh; display: block; }
            
            /* Tiêu đề dồn ra giữa */
            .d-flex.justify-content-between.align-items-center { flex-direction: column; text-align: center; gap: 10px; margin-bottom: 20px !important;}
            
            /* Bẻ Grid cuộn ngang thành Grid cuộn dọc */
            .dest-grid { flex-wrap: wrap; justify-content: center; padding: 10px 0; gap: 15px; }
            .dest-card { flex: 0 0 100%; max-width: 400px; } /* Full chiều ngang điện thoại */
            
            /* Tối ưu Modal xem chi tiết trên Mobile */
            .modal-content { padding: 15px !important; border-radius: 20px; }
            #m-name { font-size: 1.5rem; mt-3; }
            .nav-hint { position: relative; bottom: 0; right: 0; margin-top: 20px; text-align: center; }
            .media-viewer { border-radius: 10px; }
        }
        
        .loader-content {
            text-align: center;
        }
        
        /* Container chính chứa thanh lọc */
        .sub-filter-container {
            margin-bottom: 25px;
            padding: 10px 0;
            position: sticky;
            top: 0;
            z-index: 100;
            background: rgba(15, 23, 42, 0.5); /* Tiệp màu nền body */
            backdrop-filter: blur(10px);
            margin-left: -15px; /* Để thanh cuộn tràn viền trên mobile */
            margin-right: -15px;
            padding-left: 15px;
        }
        
        /* Thanh cuộn ngang */
        .sub-filter-scroll {
            display: flex;
            gap: 12px;
            overflow-x: auto;
            white-space: nowrap;
            padding: 10px 5px;
            scrollbar-width: none; /* Ẩn scrollbar Firefox */
        }
        
        .sub-filter-scroll::-webkit-scrollbar {
            display: none; /* Ẩn scrollbar Chrome/Safari */
        }
        
        /* Item từng nút lọc */
        .filter-item {
            text-decoration: none;
            color: rgba(255, 255, 255, 0.7);
            background: rgba(255, 255, 255, 0.08);
            padding: 10px 24px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 0.9rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            display: inline-block;
        }
        
        /* Hiệu ứng Hover và Focus (cho điều khiển TV) */
        .filter-item:hover, .filter-item:focus {
            background: rgba(255, 255, 255, 0.2);
            color: #fff;
            border-color: var(--accent); /* Đã sửa thành biến --accent */
            transform: translateY(-2px);
            outline: none;
        }
        
        /* Trạng thái đang được chọn (Active) */
        .filter-item.active {
            background: var(--accent); /* Đã sửa thành biến --accent */
            color: white;
            border-color: var(--accent); /* Đã sửa thành biến --accent */
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.3), 
                        0 0 15px <?= $titles[$view]['color'] ?>66; 
        }
        
        /* Khi mục lọc được focus bằng phím */
        .filter-item:focus {
            outline: none;
            background: var(--accent); /* Đã sửa thành biến --accent */
            box-shadow: 0 0 15px var(--accent); /* Đã sửa thành biến --accent */
            transform: scale(1.1);
            color: white;
        }
        
    </style>
</head>
<body>

<div id="bg-slider"></div>
<div class="overlay"></div>

<div class="content-container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="fw-bold" style="text-shadow: 1px 1px 3px rgba(255,255,255,0.8);"><i class="fas <?= $titles[$view]['icon'] ?> me-3" style="color:var(--accent)"></i><?= $titles[$view]['vn'] ?></h1>
        <div class="h4" style="text-shadow: 1px 1px 3px rgba(255,255,255,0.8);">iFIM <span style="color:var(--accent)">TV</span></div>
    </div>
    
    <div class="sub-filter-container">
        <div class="sub-filter-scroll">
            <a href="?view=<?= $view ?><?php if(!empty($_GET['tv_code'])) echo '&tv_code='.$_GET['tv_code'] ; ?>" 
               class="filter-item <?= empty($sub_filter) ? 'active' : '' ?>">
               Tất cả
            </a>
            
            <?php foreach($active_subs as $s): ?>
                <a href="?view=<?= $view ?>&sub=<?= urlencode($s['name']) ?><?php if(!empty($_GET['tv_code'])) echo '&tv_code='.$_GET['tv_code'] ; ?>" 
                   class="filter-item <?= ($sub_filter == $s['name']) ? 'active' : '' ?>"
                   tabindex="0">
                   <?= htmlspecialchars($s['name']) ?> 
                   <span class="ms-1 opacity-75">(<?= htmlspecialchars($s['count']) ?>)</span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
    
    <div class="dest-grid" id="mainGrid">
        <?php foreach($destinations as $index => $d): 
            $img = !empty($d['media_imgs']) ? $d['media_imgs'][0] : 'https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?q=80&w=2070';
        ?>
            <div class="dest-card" tabindex="0" data-index="<?= $index ?>" onclick='openGallery(<?= json_encode($d, JSON_HEX_APOS|JSON_HEX_QUOT) ?>)'>
                <div class="dist-tag"><i class="fas fa-walking"></i> <?= $d['distance'] ?> km</div>
                
                <div class="rating-tag">
                    <i class="fas fa-star"></i> <?= $d['rating'] ?> <span id="m-rate-count" class="fw-normal opacity-75" style="font-size: 0.85em;"><i class="fas fa-user-friends"></i><?= $d['rating_count'] ?></span>
                </div>
                <img src="<?= $img ?>" class="dest-img">
                
                <div class="p-3 pt-2 d-flex flex-column flex-grow-1 justify-content-between">
                    <div>
                        <h5 class="fw-bold text-truncate m-0 mb-1" style="font-size: 1.1rem;"><?= htmlspecialchars($d['name']) ?></h5>
                        <p class="small opacity-75 mb-0" style="line-height: 1.3;"><?= htmlspecialchars($d['short_desc']) ?></p>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php include 'include/destination_modal_script_incl.php'; ?>
</body>
</html>