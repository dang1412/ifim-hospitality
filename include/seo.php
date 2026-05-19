<?php
// Đảm bảo không lỗi nếu thiếu hàm h()
if (!function_exists('h')) {
    function h($s) { return htmlspecialchars((string)($s ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
}

// 1. THIẾT LẬP GIÁ TRỊ MẶC ĐỊNH
$seo_title  = "iFIM hospitality";
$seo_desc  = "iFIM hospitality - nơi nghỉ dưỡng giá trị với không gian sang trọng, dịch vụ tận tâm và tiện nghi hiện đại. Điểm đến hoàn hảo cho kỳ nghỉ trọn vẹn!";
$seo_img   = $domain . "/pictures/iFimlogo.jpg"; 
$seo_url   = $domain . ($_SERVER['REQUEST_URI'] ?? '/');

// 3. KIỂM TRA ADMIN QUA COOKIE
$is_admin = isset($_COOKIE['is_admin_ifim']) && $_COOKIE['is_admin_ifim'] === 'true';
?>

<meta name="description" content="<?= h($seo_desc) ?>">
<meta name="robots" content="index, follow">
<link rel="canonical" href="<?= h($seo_url) ?>">

<meta property="og:site_name" content="ifim.shop">
<meta property="og:title" content="<?= h($seo_title) ?>">
<meta property="og:description" content="<?= h($seo_desc) ?>">
<meta property="og:type" content="website">
<meta property="og:url" content="<?= h($seo_url) ?>">
<meta property="og:image" content="<?= h($seo_img) ?>">
<meta property="og:image:alt" content="<?= h($seo_title) ?>">

<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= h($seo_title) ?>">
<meta name="twitter:description" content="<?= h($seo_desc) ?>">
<meta name="twitter:image" content="<?= h($seo_img) ?>">

<meta name="google-adsense-account" content="ca-pub-9249768896905035">

<?php if (!$is_admin): ?>
    <script async src="https://www.googletagmanager.com/gtag/js?id=G-3V1E9GWT7H"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', 'G-3V1E9GWT7H');
    </script>
<?php else: ?>
    <script>console.log("iFim Admin Mode: GA4 is disabled.");</script>
<?php endif; ?>

<?php if (isset($schema_data)): ?>
<script type="application/ld+json">
<?= json_encode($schema_data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT); ?>
</script>
<?php endif; ?>