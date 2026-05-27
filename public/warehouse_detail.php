<?php
session_start();
include("../config/db.php");

if(!isset($_GET['id'])){
    header("Location: index.php");
    exit();
}

$id = intval($_GET['id']);

$sql = "
    SELECT w.*,
        CASE
            WHEN EXISTS (
                SELECT 1 FROM bookings b
                WHERE b.warehouse_id = w.warehouse_id
                  AND b.booking_status IN ('อนุมัติ','ทำสัญญาแล้ว')
            ) THEN 'ไม่ว่าง'
            ELSE 'ว่าง'
        END AS real_status
    FROM warehouses w
    WHERE w.warehouse_id = '$id'
";
$result = mysqli_query($conn, $sql);

if(mysqli_num_rows($result)==0){
    header("Location: index.php");
    exit();
}

$row = mysqli_fetch_assoc($result);
$row['status'] = $row['real_status'];

// ดึงรูปทั้งหมด — เรียงตาม sort_order
$img_sql    = "SELECT * FROM warehouse_images WHERE warehouse_id='$id' ORDER BY sort_order ASC, id ASC";
$img_result = mysqli_query($conn, $img_sql);
$images     = [];
while($img = mysqli_fetch_assoc($img_result)) $images[] = $img;
if(empty($images)) $images[] = ['image_name' => $row['image']];

$isAvailable = $row['status'] === 'ว่าง';
$isLoggedIn  = isset($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= htmlspecialchars($row['warehouse_name']) ?> — Warehouse Rental</title>
<link rel="shortcut icon" href="../assets/images/LOGO LLK.png">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/@fancyapps/ui/dist/fancybox.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600&family=Prompt:wght@500;600;700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

<style>
:root {
    --primary:#0f172a; --accent:#f4b860; --accent-d:#d4952a;
    --success:#16a34a; --danger:#dc2626; --border:#e2e8f0;
    --bg:#f1f5f9; --surface:#ffffff; --muted:#64748b;
    --radius:16px; --shadow:0 4px 24px rgba(0,0,0,.08);
}
* { box-sizing:border-box; }
body { font-family:'Sarabun',sans-serif; background:var(--bg); color:var(--primary); padding-top:0; }

/* TOPBAR */
.topbar {
    background:var(--primary); padding:13px 24px;
    display:flex; align-items:center; justify-content:space-between;
    position:sticky; top:0; z-index:200; box-shadow:0 2px 16px rgba(0,0,0,.2);
}
.topbar-inner {
    max-width:1100px; margin:0 auto; width:100%;
    display:flex; align-items:center; justify-content:space-between;
}
.topbar .brand { font-family:'Prompt',sans-serif; color:var(--accent); font-weight:700; text-decoration:none; font-size:1rem; }
.topbar .nav-links { display:flex; align-items:center; gap:10px; }
.topbar .nav-links a {
    color:rgba(255,255,255,.65); font-size:.85rem; text-decoration:none;
    padding:6px 14px; border-radius:8px; border:1px solid rgba(255,255,255,.12); transition:.2s;
}
.topbar .nav-links a:hover { background:rgba(255,255,255,.1); color:#fff; }
.topbar .nav-links .btn-book-top { background:var(--accent); color:var(--primary); font-weight:700; border-color:var(--accent); }
.topbar .nav-links .btn-book-top:hover { background:var(--accent-d); }

/* BREADCRUMB */
.breadcrumb-bar {
    background:var(--surface); border-bottom:1px solid var(--border);
    padding:10px 0; font-size:.82rem; color:var(--muted);
}
.breadcrumb-bar .bc-inner {
    max-width:1100px; margin:0 auto; padding:0 24px;
}
.breadcrumb-bar a { color:var(--muted); text-decoration:none; }
.breadcrumb-bar a:hover { color:var(--primary); }
.breadcrumb-bar .sep { margin:0 6px; }

/* MAIN LAYOUT */
.detail-wrap { max-width:1100px; margin:0 auto; padding:28px 24px 60px; }
.detail-grid {
    display:grid; grid-template-columns:minmax(0,1fr) 360px;
    gap:28px; align-items:start;
}
@media(max-width:991px) { .detail-grid { grid-template-columns:1fr; } }

/* ════════════════════════════════
   GALLERY
════════════════════════════════ */
.gallery-card { background:var(--surface); border-radius:var(--radius); box-shadow:var(--shadow); overflow:hidden; }

.swiper-main-wrap {
    position:relative;
    width:100%;
    overflow:hidden;
    border-radius:var(--radius) var(--radius) 0 0;
    background:#e2e8f0;
}

.swiper-main { width:100%; }

.swiper-main .swiper-slide {
    width:100% !important;
    min-width:0;
    flex-shrink:0;
    height:420px;
    display:flex;
    align-items:center;
    justify-content:center;
    overflow:hidden;
    background:#f1f5f9;
}

/* ── แก้จุดเดียว: บังคับให้ <a> และ <img> ใน slide แสดงตามปกติ ──
   Fancybox ซ่อน <img> ที่อยู่ใน <a data-fancybox> ด้วย opacity:0
   ก่อนที่มันจะ init ทำให้รูปหายไป override กลับมาตรงนี้ */
.swiper-main .swiper-slide a[data-fancybox] {
    display:block;
    width:100%;
    height:100%;
    line-height:0;
}
.swiper-main .swiper-slide a[data-fancybox] img {
    opacity:1 !important;
    visibility:visible !important;
    width:100%;
    height:100%;
    object-fit:cover;
    object-position:center;
    display:block;
    max-width:100%;
    flex-shrink:0;
}

@media(max-width:640px) { .swiper-main .swiper-slide { height:240px; } }

.swiper-main .swiper-wrapper { align-items:stretch; }

/* pagination dots */
.swiper-pagination-bullet-active { background:var(--accent) !important; }

/* img count badge */
.img-count-badge {
    position:absolute; bottom:14px; right:14px;
    background:rgba(0,0,0,.55); color:#fff;
    font-size:.78rem; padding:4px 10px; border-radius:20px;
    backdrop-filter:blur(4px); z-index:10; pointer-events:none;
}

/* thumbnail strip */
.thumb-strip {
    display:flex; gap:8px; padding:12px 14px;
    overflow-x:auto; background:#f8fafc;
}
.thumb-strip::-webkit-scrollbar { height:4px; }
.thumb-strip::-webkit-scrollbar-thumb { background:var(--border); border-radius:2px; }
.thumb-item {
    flex-shrink:0; width:84px; height:64px;
    border-radius:8px; overflow:hidden; cursor:pointer;
    border:2.5px solid transparent; transition:all .2s;
    opacity:.55; position:relative;
}
.thumb-item:hover { opacity:.85; border-color:rgba(244,184,96,.5); transform:translateY(-2px); }
.thumb-item.active {
    border-color:var(--accent); opacity:1;
    box-shadow:0 3px 12px rgba(244,184,96,.45);
    transform:translateY(-2px);
}
.thumb-item img { width:100%; height:100%; object-fit:cover; object-position:center; display:block; }

/* INFO SECTIONS (left col) */
.info-section {
    background:var(--surface); border-radius:var(--radius);
    box-shadow:var(--shadow); overflow:hidden; margin-top:20px;
}
.info-section-header {
    padding:14px 20px; border-bottom:1px solid #f1f5f9;
    display:flex; align-items:center; gap:10px;
}
.info-section-header .sec-icon {
    width:32px; height:32px; border-radius:8px;
    background:#fef3c7; display:flex; align-items:center; justify-content:center;
    color:#d4952a; font-size:.8rem; flex-shrink:0;
}
.info-section-header h6 {
    font-family:'Prompt',sans-serif; font-weight:700;
    font-size:.95rem; margin:0; color:var(--primary);
}
.info-section-body { padding:20px; }

/* type badge */
.wh-type-badge-detail {
    display:inline-flex; align-items:center; gap:6px;
    background:#fef3c7; color:#92400e;
    border:1px solid #fde68a; border-radius:20px;
    padding:5px 14px; font-size:.8rem; font-weight:700;
    margin-bottom:14px;
}

/* area display */
.area-display {
    display:grid; grid-template-columns:1fr auto 1fr;
    gap:0; margin-bottom:0; background:#f8fafc;
    border-radius:12px; overflow:hidden; border:1px solid var(--border);
}
.area-box { padding:14px 18px; text-align:center; }
.area-box .area-num {
    font-family:'Prompt',sans-serif; font-size:1.5rem;
    font-weight:700; color:var(--primary); line-height:1;
}
.area-box .area-unit { font-size:.72rem; color:var(--muted); margin-top:4px; }
.area-box .area-label { font-size:.7rem; font-weight:700; color:var(--muted); text-transform:uppercase; letter-spacing:.05em; margin-bottom:6px; }
.area-arrow {
    display:flex; align-items:center; justify-content:center;
    background:#f1f5f9; padding:0 10px; color:var(--muted);
    font-size:.75rem; border-left:1px solid var(--border); border-right:1px solid var(--border);
}

/* description */
.desc-text { color:#4b5563; line-height:1.9; font-size:.92rem; white-space:pre-wrap; }

/* feature chips */
.feature-chips { display:flex; flex-wrap:wrap; gap:8px; }
.chip {
    display:inline-flex; align-items:center; gap:6px;
    background:#f8fafc; border:1px solid var(--border);
    border-radius:20px; padding:6px 14px;
    font-size:.8rem; color:#374151; font-weight:500;
    transition:.15s;
}
.chip:hover { background:#fef3c7; border-color:#fde68a; }
.chip i { color:var(--accent); font-size:.75rem; }

/* SIDEBAR INFO CARD */
.info-card {
    background:var(--surface); border-radius:var(--radius);
    box-shadow:var(--shadow); overflow:hidden; position:sticky; top:74px;
}
.info-card-header { background:var(--primary); padding:20px 22px; }
.info-card-header .wh-name {
    font-family:'Prompt',sans-serif; color:#fff; font-size:1.2rem;
    font-weight:700; margin:0 0 6px; line-height:1.3;
}
.status-pill {
    display:inline-flex; align-items:center; gap:5px;
    padding:4px 12px; border-radius:20px; font-size:.78rem; font-weight:700;
}
.pill-available   { background:#d1fae5; color:#065f46; }
.pill-unavailable { background:#fee2e2; color:#991b1b; }

.info-card-body { padding:20px 22px; }

.price-block {
    background:linear-gradient(135deg,#fffbeb,#fef3c7);
    border:1px solid #f4d48a; border-radius:12px; padding:16px;
    margin-bottom:18px; display:flex; justify-content:space-between; align-items:center;
}
.price-block .price-num {
    font-family:'Prompt',sans-serif; font-size:1.6rem;
    font-weight:700; color:var(--accent-d); line-height:1;
}
.price-block .price-unit { font-size:.78rem; color:var(--muted); }

.meta-list { list-style:none; padding:0; margin:0 0 18px; }
.meta-list li {
    display:flex; align-items:flex-start; gap:10px;
    padding:9px 0; border-bottom:1px solid #f1f5f9; font-size:.88rem;
}
.meta-list li:last-child { border-bottom:none; }
.meta-list .meta-icon {
    width:30px; height:30px; background:#fef3c7; border-radius:8px;
    display:flex; align-items:center; justify-content:center;
    color:var(--accent-d); font-size:.78rem; flex-shrink:0;
}
.meta-list .meta-val { line-height:1.4; }
.meta-list .meta-label { font-size:.72rem; color:var(--muted); display:block; }
.meta-list .meta-text  { font-weight:600; color:var(--primary); }

.btn-book {
    display:flex; align-items:center; justify-content:center; gap:8px;
    width:100%; padding:13px; border-radius:12px;
    font-family:'Prompt',sans-serif; font-weight:700; font-size:.97rem;
    border:none; cursor:pointer; text-decoration:none; transition:.2s; margin-bottom:8px;
}
.btn-book-primary { background:var(--accent); color:var(--primary); }
.btn-book-primary:hover { background:var(--accent-d); color:var(--primary); transform:translateY(-1px); }
.btn-book-login { background:var(--primary); color:var(--accent); }
.btn-book-login:hover { background:#1e293b; color:var(--accent); }
.btn-book-disabled { background:#e2e8f0; color:#94a3b8; cursor:not-allowed; }

.btn-share {
    width:100%; padding:10px; border-radius:12px;
    border:1.5px solid var(--border); background:var(--surface);
    color:var(--muted); font-family:'Prompt',sans-serif; font-size:.85rem;
    cursor:pointer; transition:.2s; display:flex; align-items:center; justify-content:center; gap:6px;
}
.btn-share:hover { border-color:var(--primary); color:var(--primary); }

.booking-note {
    background:#f8fafc; border-radius:10px; padding:12px 14px;
    font-size:.8rem; color:var(--muted); margin-top:8px;
    display:flex; gap:8px; align-items:flex-start;
}
.booking-note i { color:var(--accent); margin-top:2px; flex-shrink:0; }

/* SIMILAR */
.similar-section { margin-top:32px; }
.similar-section h5 {
    font-family:'Prompt',sans-serif; font-weight:700; font-size:1.05rem;
    margin-bottom:16px; display:flex; align-items:center; gap:8px;
}
.similar-section h5::before {
    content:''; display:inline-block; width:4px; height:18px;
    background:var(--accent); border-radius:2px;
}
.similar-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:14px; }
@media(max-width:640px) { .similar-grid { grid-template-columns:1fr; } }
.sim-card {
    background:var(--surface); border-radius:12px; overflow:hidden;
    box-shadow:var(--shadow); transition:.25s; border:1.5px solid var(--border);
}
.sim-card:hover { transform:translateY(-4px); box-shadow:0 8px 28px rgba(0,0,0,.1); }
.sim-card img { width:100%; height:130px; object-fit:cover; object-position:center; }
.sim-card-body { padding:12px; }
.sim-card-body h6 { font-family:'Prompt',sans-serif; font-size:.88rem; font-weight:600; margin:0 0 4px; }
.sim-card-body .sim-price { color:var(--accent-d); font-weight:700; font-size:.85rem; margin-bottom:8px; }
</style>
</head>
<body>

<!-- TOPBAR -->
<nav class="topbar">
<div class="topbar-inner">
    <a href="index.php" class="brand"><i class="fas fa-warehouse me-2"></i>Warehouse Rental</a>
    <div class="nav-links">
        <?php if($isLoggedIn): ?>
            <a href="user_bookings.php"><i class="fas fa-clipboard-list me-1"></i>คำขอของฉัน</a>
            <a href="logout.php"><i class="fas fa-sign-out-alt me-1"></i>ออกจากระบบ</a>
            <?php if($isAvailable): ?>
            <a href="booking.php?id=<?= $id ?>" class="btn-book-top">
                <i class="fas fa-paper-plane me-1"></i>จองเลย
            </a>
            <?php endif; ?>
        <?php else: ?>
            <a href="#" data-bs-toggle="modal" data-bs-target="#loginModal"><i class="fas fa-sign-in-alt me-1"></i>เข้าสู่ระบบ</a>
        <?php endif; ?>
    </div>
</div>
</nav>

<!-- BREADCRUMB -->
<div class="breadcrumb-bar">
    <div class="bc-inner">
        <a href="index.php"><i class="fas fa-home me-1"></i>หน้าแรก</a>
        <span class="sep">/</span>
        <span><?= htmlspecialchars($row['warehouse_name']) ?></span>
    </div>
</div>

<!-- MAIN -->
<div class="detail-wrap">
<div class="detail-grid">

    <!-- LEFT COLUMN -->
    <div>

        <!-- Gallery -->
        <div class="gallery-card">
            <div class="swiper-main-wrap">
                <div class="swiper mySwiper swiper-main">
                    <div class="swiper-wrapper">
                        <?php foreach($images as $img): ?>
                        <div class="swiper-slide">
                            <a href="../assets/uploads/<?= htmlspecialchars($img['image_name']) ?>"
                               data-fancybox="gallery">
                                <img src="../assets/uploads/<?= htmlspecialchars($img['image_name']) ?>"
                                     alt="<?= htmlspecialchars($row['warehouse_name']) ?>"
                                     onerror="this.src='../assets/images/no-image.jpg'">
                            </a>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="swiper-pagination"></div>
                </div>
                <?php if(count($images) > 1): ?>
                <div class="img-count-badge">
                    <i class="fas fa-images me-1"></i><?= count($images) ?> รูป
                </div>
                <?php endif; ?>
            </div>

            <!-- Thumbnail strip -->
            <?php if(count($images) > 1): ?>
            <div class="thumb-strip" id="thumbStrip">
                <?php foreach($images as $ti => $img): ?>
                <div class="thumb-item <?= $ti===0?'active':'' ?>"
                     data-index="<?= $ti ?>"
                     onclick="goSlide(<?= $ti ?>, this)">
                    <img src="../assets/uploads/<?= htmlspecialchars($img['image_name']) ?>"
                         onerror="this.src='../assets/images/no-image.jpg'">
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- ── ข้อมูลโกดัง ── -->
        <div class="info-section">
            <div class="info-section-header">
                <div class="sec-icon"><i class="fas fa-warehouse"></i></div>
                <h6>ข้อมูลโกดัง</h6>
            </div>
            <div class="info-section-body">
                <?php if(!empty($row['warehouse_type'])): ?>
                <div class="wh-type-badge-detail">
                    <i class="fas fa-building"></i>
                    <?= htmlspecialchars($row['warehouse_type']) ?>
                </div>
                <?php endif; ?>

                <?php if(!empty($row['area_sqwa']) || !empty($row['area_sqm'])): ?>
                <div class="area-display mb-3">
                    <div class="area-box">
                        <div class="area-label">พื้นที่ทั้งหมด</div>
                        <div class="area-num"><?= !empty($row['area_sqwa']) ? number_format($row['area_sqwa'],0) : '—' ?></div>
                        <div class="area-unit">ตารางวา</div>
                    </div>
                    <div class="area-arrow"><i class="fas fa-arrow-right"></i></div>
                    <div class="area-box">
                        <div class="area-label">พื้นที่ใช้สร้อย</div>
                        <div class="area-num"><?= !empty($row['area_sqm']) ? number_format($row['area_sqm'],0) : (!empty($row['area_sqwa']) ? number_format($row['area_sqwa']*4,0) : '—') ?></div>
                        <div class="area-unit">ตารางเมตร</div>
                    </div>
                </div>
                <?php elseif(!empty($row['size'])): ?>
                <p style="font-size:.9rem;color:#374151;margin-bottom:14px">
                    <i class="fas fa-expand-arrows-alt me-2" style="color:var(--accent)"></i>
                    <?= htmlspecialchars($row['size']) ?>
                </p>
                <?php endif; ?>

                <?php if(!empty($row['description'])): ?>
                <p class="desc-text"><?= htmlspecialchars($row['description']) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <!-- ── สิ่งอำนวยความสะดวก ── -->
        <div class="info-section">
            <div class="info-section-header">
                <div class="sec-icon"><i class="fas fa-star"></i></div>
                <h6>สิ่งอำนวยความสะดวก</h6>
            </div>
            <div class="info-section-body">
                <div class="feature-chips">
                    <span class="chip"><i class="fas fa-truck"></i>รถใหญ่เข้าได้ (10 ล้อ / เทรลเลอร์)</span>
                    <span class="chip"><i class="fas fa-bolt"></i>ไฟฟ้า 3 เฟส</span>
                    <span class="chip"><i class="fas fa-tint"></i>ระบบประปา</span>
                    <span class="chip"><i class="fas fa-road"></i>ถนนคอนกรีต</span>
                    <span class="chip"><i class="fas fa-shield-alt"></i>รักษาความปลอดภัย 24 ชม.</span>
                    <span class="chip"><i class="fas fa-clock"></i>บริการตลอด 24 ชม.</span>
                    <span class="chip"><i class="fas fa-certificate"></i>ขอ อย./GMP ได้</span>
                    <span class="chip"><i class="fas fa-water"></i>ระบบท่อระบายน้ำ</span>
                </div>
            </div>
        </div>

        <!-- ── ที่ตั้ง ── -->
        <?php if(!empty($row['location'])): ?>
        <div class="info-section">
            <div class="info-section-header">
                <div class="sec-icon"><i class="fas fa-map-marker-alt"></i></div>
                <h6>ที่ตั้ง</h6>
            </div>
            <div class="info-section-body" style="padding-bottom:0">
                <p style="font-size:.92rem;color:#374151;margin-bottom:<?= (!empty($row['lat']) && !empty($row['lng'])) ? '16px' : '0' ?>">
                    <i class="fas fa-map-pin me-2" style="color:var(--accent)"></i>
                    <?= htmlspecialchars($row['location']) ?>
                </p>
                <?php if(!empty($row['lat']) && !empty($row['lng'])): ?>
                <iframe src="https://maps.google.com/maps?q=<?= $row['lat'] ?>,<?= $row['lng'] ?>&z=15&output=embed"
                        style="width:100%;height:260px;border:none;border-radius:0 0 var(--radius) var(--radius)"></iframe>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Similar -->
        <?php
        $sim_result = mysqli_query($conn,
            "SELECT * FROM warehouses WHERE warehouse_id!='$id' AND is_hidden=0 ORDER BY RAND() LIMIT 3");
        $similars = mysqli_fetch_all($sim_result, MYSQLI_ASSOC);
        ?>
        <?php if(!empty($similars)): ?>
        <div class="similar-section">
            <h5>โกดังอื่นที่น่าสนใจ</h5>
            <div class="similar-grid">
                <?php foreach($similars as $s): ?>
                <div class="sim-card">
                    <img src="../assets/uploads/<?= htmlspecialchars($s['image']) ?>"
                         onerror="this.src='../assets/images/no-image.jpg'">
                    <div class="sim-card-body">
                        <h6><?= htmlspecialchars($s['warehouse_name']) ?></h6>
                        <div class="sim-price">฿<?= number_format($s['price']) ?>/เดือน</div>
                        <a href="warehouse_detail.php?id=<?= $s['warehouse_id'] ?>"
                           class="btn btn-dark btn-sm w-100">ดูรายละเอียด</a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

    </div><!-- /left -->

    <!-- RIGHT SIDEBAR -->
    <div>
        <div class="info-card">
            <div class="info-card-header">
                <p class="wh-name"><?= htmlspecialchars($row['warehouse_name']) ?></p>
                <span class="status-pill <?= $isAvailable ? 'pill-available' : 'pill-unavailable' ?>">
                    <i class="fas fa-<?= $isAvailable ? 'check-circle' : 'times-circle' ?>"></i>
                    <?= $row['status'] ?>
                </span>
            </div>
            <div class="info-card-body">
                <div class="price-block">
                    <div>
                        <div class="price-unit mb-1">ราคาเช่า</div>
                        <div class="price-num">฿<?= number_format($row['price'], 0) ?></div>
                    </div>
                    <div class="price-unit">/ เดือน</div>
                </div>

                <ul class="meta-list">
                    <?php if(!empty($row['warehouse_type'])): ?>
                    <li>
                        <div class="meta-icon"><i class="fas fa-building"></i></div>
                        <div class="meta-val">
                            <span class="meta-label">ประเภทอาคาร</span>
                            <span class="meta-text"><?= htmlspecialchars($row['warehouse_type']) ?></span>
                        </div>
                    </li>
                    <?php endif; ?>
                    <?php if(!empty($row['area_sqwa'])): ?>
                    <li>
                        <div class="meta-icon"><i class="fas fa-vector-square"></i></div>
                        <div class="meta-val">
                            <span class="meta-label">พื้นที่ทั้งหมด</span>
                            <span class="meta-text"><?= number_format($row['area_sqwa'],0) ?> ตร.ว</span>
                        </div>
                    </li>
                    <?php endif; ?>
                    <?php if(!empty($row['area_sqm'])): ?>
                    <li>
                        <div class="meta-icon"><i class="fas fa-home"></i></div>
                        <div class="meta-val">
                            <span class="meta-label">พื้นที่ใช้สร้อย</span>
                            <span class="meta-text"><?= number_format($row['area_sqm'],0) ?> ตร.ม</span>
                        </div>
                    </li>
                    <?php elseif(!empty($row['size'])): ?>
                    <li>
                        <div class="meta-icon"><i class="fas fa-expand-arrows-alt"></i></div>
                        <div class="meta-val">
                            <span class="meta-label">ขนาดพื้นที่</span>
                            <span class="meta-text"><?= htmlspecialchars($row['size']) ?></span>
                        </div>
                    </li>
                    <?php endif; ?>
                    <?php if(!empty($row['location'])): ?>
                    <li>
                        <div class="meta-icon"><i class="fas fa-map-marker-alt"></i></div>
                        <div class="meta-val">
                            <span class="meta-label">ที่ตั้ง</span>
                            <span class="meta-text"><?= htmlspecialchars($row['location']) ?></span>
                        </div>
                    </li>
                    <?php endif; ?>
                    <li>
                        <div class="meta-icon"><i class="fas fa-images"></i></div>
                        <div class="meta-val">
                            <span class="meta-label">จำนวนรูปภาพ</span>
                            <span class="meta-text"><?= count($images) ?> รูป</span>
                        </div>
                    </li>
                </ul>

                <?php if($isAvailable): ?>
                    <?php if($isLoggedIn): ?>
                    <a href="booking.php?id=<?= $id ?>" class="btn-book btn-book-primary">
                        <i class="fas fa-paper-plane"></i>ส่งคำขอเช่า
                    </a>
                    <?php else: ?>
                    <a href="#" class="btn-book btn-book-login" data-bs-toggle="modal" data-bs-target="#loginModal">
                        <i class="fas fa-sign-in-alt"></i>เข้าสู่ระบบเพื่อจอง
                    </a>
                    <?php endif; ?>
                    <div class="booking-note">
                        <i class="fas fa-info-circle"></i>
                        <span>Admin จะติดต่อกลับภายใน 24 ชั่วโมงหลังส่งคำขอ</span>
                    </div>
                <?php else: ?>
                    <button class="btn-book btn-book-disabled" disabled>
                        <i class="fas fa-times-circle"></i>โกดังไม่ว่างในขณะนี้
                    </button>
                    <div class="booking-note">
                        <i class="fas fa-bell"></i>
                        <span>ต้องการให้แจ้งเตือนเมื่อโกดังว่าง? ติดต่อทีมงานได้เลย</span>
                    </div>
                <?php endif; ?>

                <button onclick="sharePage()" class="btn-share mt-2">
                    <i class="fas fa-share-alt"></i>แชร์โกดังนี้
                </button>
            </div>
        </div>
    </div><!-- /right -->

</div><!-- /detail-grid -->
</div><!-- /detail-wrap -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@fancyapps/ui/dist/fancybox.umd.js"></script>
<script>
const swiper = new Swiper(".mySwiper", {
    slidesPerView: 1,
    spaceBetween: 0,
    loop: <?= count($images) > 1 ? 'true' : 'false' ?>,
    pagination: { el:".swiper-pagination", clickable:true },
    on: {
        realIndexChange: function() { syncThumb(this.realIndex); }
    }
});

function syncThumb(realIdx) {
    const thumbs = document.querySelectorAll('.thumb-item');
    thumbs.forEach(t => t.classList.remove('active'));
    if(thumbs[realIdx]) {
        thumbs[realIdx].classList.add('active');
        thumbs[realIdx].scrollIntoView({ behavior:'smooth', block:'nearest', inline:'center' });
    }
}

function goSlide(index) {
    if(swiper.params.loop) swiper.slideToLoop(index, 400);
    else swiper.slideTo(index, 400);
    syncThumb(index);
}

function sharePage() {
    if(navigator.share) {
        navigator.share({ title:document.title, url:window.location.href });
    } else {
        navigator.clipboard.writeText(window.location.href).then(() => alert('คัดลอกลิงก์แล้ว!'));
    }
}
</script>

<!-- LOGIN MODAL -->
<div class="modal fade" id="loginModal" tabindex="-1">
<div class="modal-dialog modal-dialog-centered" style="max-width:780px">
<div class="modal-content" style="border:none;border-radius:20px;overflow:hidden;box-shadow:0 25px 60px rgba(0,0,0,.25)">
<div class="row g-0">
    <div class="col-md-5 d-none d-md-flex" style="background:linear-gradient(145deg,#1a1a2e,#16213e);padding:40px 30px;flex-direction:column;align-items:center;justify-content:center;text-align:center;color:#fff">
        <div style="width:64px;height:64px;background:rgba(244,184,96,.15);border-radius:16px;display:flex;align-items:center;justify-content:center;font-size:1.6rem;color:#f4b860;margin-bottom:16px">
            <i class="fas fa-warehouse"></i>
        </div>
        <h5 style="font-weight:700;font-size:1.1rem;margin-bottom:6px">ยินดีต้อนรับกลับ</h5>
        <p style="font-size:.8rem;color:rgba(255,255,255,.5);margin:0">เข้าสู่ระบบเพื่อส่งคำขอเช่าโกดังได้เลย</p>
    </div>
    <div class="col-md-7" style="position:relative">
        <button type="button" class="btn-close position-absolute top-0 end-0 m-3" data-bs-dismiss="modal"></button>
        <div style="padding:36px 32px">
            <h5 style="font-weight:700;font-size:1.15rem;margin-bottom:6px;color:#1a1a2e">เข้าสู่ระบบ</h5>
            <p style="font-size:.82rem;color:#94a3b8;margin-bottom:24px">กรอกอีเมลและรหัสผ่านของคุณ</p>
            <form action="login.php" method="post">
                <div style="position:relative;margin-bottom:14px">
                    <i class="fas fa-envelope" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:#94a3b8;font-size:.85rem"></i>
                    <input type="email" name="email" placeholder="อีเมล" required
                           style="width:100%;border:1.5px solid #e2e8f0;border-radius:10px;padding:10px 14px 10px 36px;font-family:'Prompt',sans-serif;font-size:.9rem;outline:none">
                </div>
                <div style="position:relative;margin-bottom:14px">
                    <i class="fas fa-lock" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:#94a3b8;font-size:.85rem"></i>
                    <input type="password" name="password" placeholder="รหัสผ่าน" required
                           style="width:100%;border:1.5px solid #e2e8f0;border-radius:10px;padding:10px 14px 10px 36px;font-family:'Prompt',sans-serif;font-size:.9rem;outline:none">
                </div>
                <button name="login" style="width:100%;background:#f4b860;color:#1a1a2e;font-family:'Prompt',sans-serif;font-weight:700;border:none;border-radius:10px;padding:12px;font-size:.95rem;margin-top:6px;cursor:pointer">
                    <i class="fas fa-sign-in-alt me-2"></i>เข้าสู่ระบบ
                </button>
            </form>
        </div>
    </div>
</div>
</div>
</div>
</div>

</body>
</html>