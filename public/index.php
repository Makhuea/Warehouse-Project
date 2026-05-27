<?php
session_start();
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<link rel="shortcut icon" href="../assets/images/LOGO LLK.png">
<title>Warehouse Rental</title>
<link rel="stylesheet" href="../assets/css/style.css">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://unpkg.com/aos@2.3.4/dist/aos.css" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/sidebar.css">
<style>
body { padding-top: 0 !important; }

.hero {
    background: linear-gradient(rgba(0,0,0,0.75), rgba(0,0,0,0.75)),
    url('../assets/images/warehousebackground.jpg') center center / cover no-repeat;
}

/* ── NAVBAR SCROLL BEHAVIOUR ────────────────────────────── */
.navbar {
    background: transparent !important;
    transition: background .35s ease, backdrop-filter .35s ease;
}
.navbar.scrolled {
    background: rgba(15, 23, 42, 0.80) !important;
    backdrop-filter: blur(8px);
    -webkit-backdrop-filter: blur(8px);
}
/* ─────────────────────────────────────────────────────── */

.wh-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(270px, 1fr));
    gap: 24px;
}
.wh-filter-bar {
    background: rgba(255,255,255,.06);
    border: 1px solid rgba(255,255,255,.1);
    border-radius: 16px;
    padding: 18px 20px;
    margin-bottom: 24px;
    display: flex;
    flex-wrap: wrap;
    gap: 14px;
    align-items: flex-end;
}
.wh-field { display: flex; flex-direction: column; gap: 6px; flex: 1; min-width: 180px; }
.wh-field.field-search { flex: 2; min-width: 220px; }
.wh-field-label { font-size: .7rem; font-weight: 700; color: rgba(255,255,255,.4); text-transform: uppercase; letter-spacing: .08em; display: flex; align-items: center; gap: 5px; }
.wh-field-label i { font-size: .65rem; }
.wh-search-input { background: rgba(255,255,255,.1); border: 1.5px solid rgba(255,255,255,.18); border-radius: 10px; padding: 10px 14px 10px 38px; color: #fff; font-family: 'Prompt', sans-serif; font-size: .88rem; outline: none; transition: .2s; width: 100%; }
.wh-search-input::placeholder { color: rgba(255,255,255,.3); }
.wh-search-input:focus { border-color: #f4b860; background: rgba(255,255,255,.13); }
.wh-search-wrap { position: relative; }
.wh-search-wrap .search-icon { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: rgba(255,255,255,.35); font-size: .82rem; pointer-events: none; }
.wh-select { background: rgba(255,255,255,.1); border: 1.5px solid rgba(255,255,255,.18); border-radius: 10px; padding: 10px 36px 10px 14px; color: #fff; font-family: 'Prompt', sans-serif; font-size: .88rem; outline: none; transition: .2s; width: 100%; cursor: pointer; appearance: none; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='10' viewBox='0 0 10 10'%3E%3Cpath fill='rgba(255,255,255,0.4)' d='M5 7L0 2h10z'/%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right 13px center; }
.wh-select:focus { border-color: #f4b860; background-color: rgba(255,255,255,.13); }
.wh-select option { background: #1e293b; color: #fff; }
.wh-status-pills { display: flex; gap: 6px; }
.wh-pill { flex: 1; padding: 9px 10px; border-radius: 10px; border: 1.5px solid rgba(255,255,255,.18); background: rgba(255,255,255,.07); color: rgba(255,255,255,.55); font-family: 'Prompt', sans-serif; font-size: .78rem; font-weight: 600; cursor: pointer; transition: .2s; text-align: center; white-space: nowrap; }
.wh-pill:hover { border-color: rgba(244,184,96,.5); color: #fff; }
.wh-pill.active-all  { background: #f4b860; color: #111; border-color: #f4b860; }
.wh-pill.active-ok   { background: #16a34a; color: #fff; border-color: #16a34a; }
.wh-pill.active-no   { background: #dc2626; color: #fff; border-color: #dc2626; }
.wh-reset-btn { background: rgba(255,255,255,.08); border: 1.5px solid rgba(255,255,255,.15); border-radius: 10px; color: rgba(255,255,255,.5); font-family: 'Prompt', sans-serif; font-size: .78rem; padding: 9px 14px; cursor: pointer; transition: .2s; white-space: nowrap; align-self: flex-end; }
.wh-reset-btn:hover { background: rgba(255,255,255,.14); color: #fff; }
.wh-filter-summary { display: flex; align-items: center; gap: 8px; margin-bottom: 14px; flex-wrap: wrap; }
.wh-result-count { color: rgba(255,255,255,.45); font-size: .82rem; }
.wh-active-tag { display: inline-flex; align-items: center; gap: 5px; background: rgba(244,184,96,.12); border: 1px solid rgba(244,184,96,.3); color: #f4b860; border-radius: 20px; padding: 3px 10px; font-size: .72rem; }
.wh-pagination { display: flex; justify-content: center; gap: 6px; margin-top: 36px; flex-wrap: wrap; }
.wh-page-btn { width: 36px; height: 36px; border-radius: 8px; border: 1.5px solid rgba(255,255,255,.2); background: rgba(255,255,255,.08); color: rgba(255,255,255,.7); font-size: .85rem; cursor: pointer; transition: .15s; display: flex; align-items: center; justify-content: center; }
.wh-page-btn:hover, .wh-page-btn.active { background: #f4b860; color: #111; border-color: #f4b860; font-weight: 700; }
.warehouse-card { cursor: pointer; }
.warehouse-card .wh-overlay { position: absolute; inset: 0; background: linear-gradient(to top, rgba(0,0,0,.6) 0%, transparent 55%); opacity: 0; transition: .3s; border-radius: 10px; }
.warehouse-card:hover .wh-overlay { opacity: 1; }
.warehouse-card .img-wrap { position: relative; }
.wh-type-badge { position: absolute; top: 10px; right: 10px; background: rgba(15,23,42,.8); color: #f4b860; font-size: .67rem; font-weight: 700; padding: 3px 10px; border-radius: 20px; backdrop-filter: blur(8px); border: 1px solid rgba(244,184,96,.35); max-width: 165px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; display: flex; align-items: center; gap: 4px; }
.wh-live-badge { display: inline-flex; align-items: center; gap: 7px; padding: 5px 13px; border-radius: 20px; font-size: .78rem; font-weight: 700; margin-bottom: 8px; }
.badge-live-ok { background: #dcfce7; color: #15803d; border: 1.5px solid #86efac; }
.badge-live-no { background: #fee2e2; color: #b91c1c; border: 1.5px solid #fca5a5; }
.wh-live-dot { width: 8px; height: 8px; border-radius: 50%; flex-shrink: 0; display: inline-block; }
.badge-live-ok .wh-live-dot { background: #16a34a; animation: livePulse 1.4s ease-in-out infinite; }
.badge-live-no .wh-live-dot { background: #dc2626; }
@keyframes livePulse { 0% { box-shadow: 0 0 0 0 rgba(22,163,74,.6); } 70% { box-shadow: 0 0 0 7px rgba(22,163,74,0); } 100% { box-shadow: 0 0 0 0 rgba(22,163,74,0); } }
.wh-card-type { display: inline-flex; align-items: center; gap: 5px; background: rgba(244,184,96,.1); border: 1px solid rgba(244,184,96,.2); border-radius: 6px; padding: 3px 10px; font-size: .73rem; color: #363636; font-weight: 600; margin-bottom: 8px; }
.wh-card-type i { font-size: .65rem; }
.wh-area-chips { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 8px; }
.wh-area-chip { display: inline-flex; align-items: center; gap: 5px; background: rgba(255,255,255,.06); border: 1px solid rgba(255,255,255,.12); border-radius: 6px; padding: 3px 9px; font-size: .72rem; color: rgba(29,29,29,0.7); }
.wh-area-chip i { color: #f4b860; font-size: .63rem; }
.wh-area-chip .chip-val { font-weight: 700; color: #202020; }
.modal-content { border: none; border-radius: 20px; overflow: hidden; box-shadow: 0 25px 60px rgba(0,0,0,.25); }
.modal-side-art { background: linear-gradient(145deg, #1a1a2e, #16213e); padding: 40px 30px; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; color: #fff; }
.modal-side-art .art-icon { width: 64px; height: 64px; background: rgba(244,184,96,.15); border-radius: 16px; display: flex; align-items: center; justify-content: center; font-size: 1.6rem; color: #f4b860; margin-bottom: 16px; }
.modal-side-art h5 { font-weight: 700; font-size: 1.1rem; margin-bottom: 6px; }
.modal-side-art p { font-size: .8rem; color: rgba(255,255,255,.5); margin: 0; }
.modal-form-area { padding: 36px 32px; }
.modal-form-area h5 { font-weight: 700; font-size: 1.15rem; margin-bottom: 6px; color: #1a1a2e; }
.modal-form-area .sub { font-size: .82rem; color: #94a3b8; margin-bottom: 24px; }
.modal-input-wrap { position: relative; margin-bottom: 14px; }
.modal-input-wrap .inp-icon { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #94a3b8; font-size: .85rem; }
.modal-input-wrap input { width: 100%; border: 1.5px solid #e2e8f0; border-radius: 10px; padding: 10px 14px 10px 36px; font-family: 'Prompt', sans-serif; font-size: .9rem; outline: none; transition: border .2s; }
.modal-input-wrap input:focus { border-color: #f4b860; }
.btn-modal-submit { width: 100%; background: #f4b860; color: #1a1a2e; font-family: 'Prompt', sans-serif; font-weight: 700; border: none; border-radius: 10px; padding: 12px; font-size: .95rem; transition: .2s; margin-top: 6px; }
.btn-modal-submit:hover { background: #d4952a; }
.modal-switch { text-align: center; margin-top: 16px; font-size: .83rem; color: #64748b; }
.modal-switch a { color: #f4b860; font-weight: 600; text-decoration: none; cursor: pointer; }
</style>
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-dark fixed-top" id="mainNavbar">
<div class="container">
    <a class="navbar-brand" href="#">Commercial Estate</a>
    <div class="ms-auto d-flex align-items-center gap-2">
        <?php if(!isset($_SESSION['user_id'])): ?>
            <button class="btn btn-outline-light btn-sm" data-bs-toggle="modal" data-bs-target="#loginModal">Login</button>
            <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#registerModal">Sign up</button>
        <?php elseif(($_SESSION['role'] ?? $_SESSION['user_role'] ?? '') === 'admin'): ?>
            <a href="../admin/dashboard.php" class="btn btn-warning btn-sm">
                <i class="fas fa-tachometer-alt me-1"></i>Admin Panel
            </a>
            <a href="user_bookings.php" class="btn btn-outline-warning btn-sm">
                <i class="fas fa-clipboard-list me-1"></i>คำขอของฉัน
            </a>
            <span class="text-white small">สวัสดี <?= htmlspecialchars($_SESSION['name'] ?? $_SESSION['user_name'] ?? '') ?></span>
            <a href="logout.php" class="btn btn-outline-light btn-sm">
                <i class="fas fa-sign-out-alt me-1"></i>ออกจากระบบ
            </a>
        <?php else: ?>
            <a href="user_bookings.php" class="btn btn-outline-warning btn-sm">
                <i class="fas fa-clipboard-list me-1"></i>คำขอของฉัน
            </a>
            <span class="text-white small">สวัสดี <?= htmlspecialchars($_SESSION['name'] ?? $_SESSION['user_name'] ?? '') ?></span>
            <a href="logout.php" class="btn btn-outline-light btn-sm">
                <i class="fas fa-sign-out-alt me-1"></i>ออกจากระบบ
            </a>
        <?php endif; ?>
    </div>
</div>
</nav>

<!-- HERO -->
<section class="hero">
    <div class="container-fluid p-0 text-center">
        <img src="../assets/images/LOGO LLK.png" class="hero-logo" data-aos="fade-down" data-aos-duration="900">
        <h1 data-aos="fade-up" data-aos-delay="200" data-aos-duration="900">Commercial Estate</h1>
        <h4 class="mt-3" data-aos="fade-up" data-aos-delay="400" data-aos-duration="900">OFFICER WAREHOUSE</h4>
        <p class="mt-4" data-aos="fade-up" data-aos-delay="600" data-aos-duration="900">สำหรับธุรกิจ SME ขนาดเล็ก – กลาง</p>
    </div>
</section>

<!-- FEATURE -->
<section class="feature-section container">
<div class="row text-center g-4">
    <div class="col-md-4" data-aos="fade-up" data-aos-delay="200">
        <div class="feature-card">
            <div class="feature-icon"><i class="fa-regular fa-clock"></i></div>
            <h5 class="mt-4 fw-bold">บริการตลอด 24 ชั่วโมง</h5>
            <p class="mt-3">เรามีทีมงานและฝ่ายติดต่อประสานงาน<br>บริการให้ตลอด 24 ชั่วโมง</p>
        </div>
    </div>
    <div class="col-md-4" data-aos="fade-up" data-aos-delay="400">
        <div class="feature-card">
            <div class="feature-icon"><i class="fa-regular fa-lightbulb"></i></div>
            <h5 class="mt-4 fw-bold">ทำเลทอง เดินทางสะดวก</h5>
            <p class="mt-3">ใกล้ทางด่วนและถนนสายหลัก เดินทางง่าย<br>สะดวกทุกการขนส่ง</p>
        </div>
    </div>
    <div class="col-md-4" data-aos="fade-up" data-aos-delay="600">
        <div class="feature-card dark">
            <div class="feature-icon"><i class="fa-solid fa-screwdriver-wrench"></i></div>
            <h5 class="mt-4 fw-bold">ดีไซน์ทันสมัย</h5>
            <p class="mt-3">โกดังให้เช่าดีไซน์ทันสมัย พร้อมระบบจัดเก็บ<br>ที่ตอบโจทย์ธุรกิจทุกประเภท</p>
        </div>
    </div>
</div>
</section>

<!-- SERVICES -->
<section class="services-wrapper">
<div class="container">
    <div class="services-box" data-aos="fade-up" data-aos-duration="800">
        <h3 data-aos="fade-right" data-aos-delay="100">SERVICES บริการของเรา</h3>
        <h2 class="mt-3" data-aos="fade-right" data-aos-delay="200">WHAT WE OFFER</h2>
        <p class="mt-4" data-aos="fade-up" data-aos-delay="300">
            อาคารพาณิชย์-ที่พักอาศัย / อาคารสำนักงาน / มินิแฟคทอรี่ / โรงงาน<br>
            ในทำเลศักยภาพที่เหมาะสมกับการประกอบกิจการของ SME
        </p>
        <div class="mt-4" data-aos="fade-up" data-aos-delay="400">
            <p>✓ โซน ลำลูกกาคลองสี่ ตำบลลาดสวาย อำเภอลำลูกกา จังหวัดปทุมธานี</p>
            <p>✓ มีสาธารณูปโภคครบครัน : ระบบไฟฟ้า 3 เฟส , ระบบประปา , ระบบท่อระบายน้ำ</p>
            <p>✓ ถนนคอนกรีต : รถใหญ่เข้าได้ : รถ 10 ล้อ , รถเทรลเลอร์ เข้าได้</p>
        </div>
    </div>
</div>
</section>

<!-- WHY CHOOSE -->
<section class="why-section">
<div class="container">
    <div class="row align-items-center">
        <div class="col-md-6" data-aos="fade-right" data-aos-duration="900">
            <h3 data-aos="fade-right" data-aos-delay="100">WHY CHOOSE US</h3>
            <h4 data-aos="fade-right" data-aos-delay="200">BECAUSE ทำเลทอง</h4>
            <p data-aos="fade-up" data-aos-delay="300">เป็นโซนลำเลที่สามารถหาบุคลากร ทีมงาน ช่าง ได้อย่างสะดวก
            เพราะในพื้นที่มีสถานที่จัดอบรมฝีมือแรงงาน โรงเรียนเทคนิคช่าง
            มหาวิทยาลัย ฯลฯ โลเคชั่นแวดล้อมด้วยสิ่งอำนวยความสะดวกมากมาย
            อาทิ เช่น ธนาคาร , ร้านอาหาร , ตลาดเอซีคลองสี่ ,
            ตลาดกลางลาดสวาย(ใหญ่มาก), รพ.สินแพทย์,
            BigC , Makro , Homepro, Market Village ,
            โรงเรียนหลักสูตรนานาชาติ ฯลฯ การเดินทางที่สะดวกสบาย</p>
        </div>
        <div class="col-md-6 why-image" data-aos="fade-left" data-aos-delay="200" data-aos-duration="900">
            <img src="../assets/images/Night_4.jpg" alt="">
        </div>
    </div>
</div>
</section>

<!-- WAREHOUSE STATUS -->
<section class="warehouse-section">
<div class="container">

    <h3 class="text-warning mb-2" data-aos="fade-up">WAREHOUSE STATUS</h3>
    <h2 class="mb-4" data-aos="fade-up" data-aos-delay="150">ดูสถานะโกดังของเรา</h2>

    <?php
    include("../config/db.php");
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
        WHERE w.is_hidden = 0
        ORDER BY w.warehouse_id ASC
    ";
    $result = mysqli_query($conn, $sql);
    $all_warehouses = [];
    while($row = mysqli_fetch_assoc($result)){
        $row['status'] = $row['real_status'];
        $all_warehouses[] = $row;
    }
    $total_wh    = count($all_warehouses);
    $avail_count = count(array_filter($all_warehouses, fn($w) => $w['status'] === 'ว่าง'));
    $items_per_page = 8;
    $all_types = array_unique(array_filter(array_column($all_warehouses, 'warehouse_type')));
    sort($all_types);
    ?>

    <div class="wh-filter-bar" data-aos="fade-up" data-aos-delay="200">
        <div class="wh-field field-search">
            <div class="wh-field-label"><i class="fas fa-search"></i> ค้นหา</div>
            <div class="wh-search-wrap">
                <i class="fas fa-search search-icon"></i>
                <input type="text" id="whSearch" class="wh-search-input" placeholder="ชื่อโกดัง หรือ ที่ตั้ง...">
            </div>
        </div>
        <div class="wh-field">
            <div class="wh-field-label"><i class="fas fa-building"></i> ประเภทอาคาร</div>
            <select id="typeSelect" class="wh-select" onchange="render()">
                <option value="">— ทุกประเภท —</option>
                <?php foreach($all_types as $t): ?>
                <option value="<?= htmlspecialchars($t) ?>"><?= htmlspecialchars($t) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="wh-field">
            <div class="wh-field-label"><i class="fas fa-circle"></i> สถานะ</div>
            <div class="wh-status-pills">
                <button class="wh-pill active-all" id="pill-all" onclick="setStatus('all',this)">
                    ทั้งหมด<br><span style="font-size:.68rem;opacity:.7">(<?= $total_wh ?>)</span>
                </button>
                <button class="wh-pill" id="pill-ok" onclick="setStatus('ว่าง',this)">
                    ✓ ว่าง<br><span style="font-size:.68rem;opacity:.7">(<?= $avail_count ?>)</span>
                </button>
                <button class="wh-pill" id="pill-no" onclick="setStatus('ไม่ว่าง',this)">
                    ✗ ไม่ว่าง<br><span style="font-size:.68rem;opacity:.7">(<?= $total_wh - $avail_count ?>)</span>
                </button>
            </div>
        </div>
        <button class="wh-reset-btn" onclick="resetFilters()">
            <i class="fas fa-redo-alt me-1"></i>รีเซ็ต
        </button>
    </div>

    <div class="wh-filter-summary">
        <span class="wh-result-count" id="whCount">
            แสดง <?= min($items_per_page, $total_wh) ?> จาก <?= $total_wh ?> โกดัง
        </span>
        <span id="typeTag" style="display:none" class="wh-active-tag">
            <i class="fas fa-building" style="font-size:.65rem"></i>
            <span id="typeTagText"></span>
        </span>
    </div>

    <div class="wh-grid" id="whGrid">
        <?php foreach($all_warehouses as $i => $row): 
              $delay = (($i % 4) + 1) * 100;
        ?>
        <div class="warehouse-card wh-item"
             data-aos="zoom-in"
             data-aos-delay="<?= $delay ?>"
             data-aos-duration="600"
             data-status="<?= $row['status'] ?>"
             data-name="<?= strtolower(htmlspecialchars($row['warehouse_name'])) ?>"
             data-location="<?= strtolower(htmlspecialchars($row['location'] ?? '')) ?>"
             data-type="<?= htmlspecialchars($row['warehouse_type'] ?? '') ?>"
             style="display:<?= $i < $items_per_page ? 'block' : 'none' ?>">
            <div class="img-wrap">
                <img src="../assets/uploads/<?= htmlspecialchars($row['image']) ?>"
                     onerror="this.src='../assets/images/no-image.jpg'">
                <div class="wh-overlay"></div>
                <?php if(!empty($row['warehouse_type'])): ?>
                <div class="wh-type-badge">
                    <i class="fas fa-building"></i>
                    <?= htmlspecialchars($row['warehouse_type']) ?>
                </div>
                <?php endif; ?>
            </div>
            <div class="warehouse-card-body">
                <h5 class="warehouse-title"><?= htmlspecialchars($row['warehouse_name']) ?></h5>
                <?php if(!empty($row['warehouse_type'])): ?>
                <div class="wh-card-type"><i class="fas fa-tag"></i><?= htmlspecialchars($row['warehouse_type']) ?></div>
                <?php endif; ?>
                <div class="wh-live-badge <?= $row['status']==='ว่าง' ? 'badge-live-ok' : 'badge-live-no' ?>">
                    <span class="wh-live-dot"></span>
                    <?= $row['status']==='ว่าง' ? 'ว่าง — พร้อมเช่า' : 'ไม่ว่าง — มีผู้เช่าแล้ว' ?>
                </div>
                <?php if(!empty($row['location'])): ?>
                <p class="warehouse-size mb-1">
                    <i class="fas fa-map-marker-alt me-1" style="color:#f4b860"></i>
                    <?= htmlspecialchars($row['location']) ?>
                </p>
                <?php endif; ?>
                <?php if(!empty($row['area_sqwa']) || !empty($row['area_sqm'])): ?>
                <div class="wh-area-chips">
                    <?php if(!empty($row['area_sqwa'])): ?>
                    <div class="wh-area-chip">
                        <i class="fas fa-vector-square"></i>
                        <span class="chip-val"><?= number_format($row['area_sqwa'], 0) ?></span>
                        <span>ตร.ว</span>
                    </div>
                    <?php endif; ?>
                    <?php if(!empty($row['area_sqm'])): ?>
                    <div class="wh-area-chip">
                        <i class="fas fa-home"></i>
                        <span class="chip-val"><?= number_format($row['area_sqm'], 0) ?></span>
                        <span>ตร.ม ใช้สร้อย</span>
                    </div>
                    <?php endif; ?>
                </div>
                <?php elseif(!empty($row['size'])): ?>
                <p class="warehouse-size mb-1">
                    <i class="fas fa-expand-arrows-alt me-1" style="color:#f4b860"></i>
                    <?= htmlspecialchars($row['size']) ?>
                </p>
                <?php endif; ?>
                <p class="warehouse-price">฿<?= number_format($row['price']) ?> / เดือน</p>
                <?php if($row['status'] === 'ว่าง'): ?>
                <a href="warehouse_detail.php?id=<?= $row['warehouse_id'] ?>" class="btn btn-dark w-100 fw-semibold">
                    <i class="fas fa-eye me-1"></i>ดูรายละเอียด
                </a>
                <?php else: ?>
                <a href="warehouse_detail.php?id=<?= $row['warehouse_id'] ?>"
                   class="btn w-100 fw-semibold"
                   style="background:#fee2e2;color:#b91c1c;border:1.5px solid #fca5a5;cursor:not-allowed">
                    <i class="fas fa-times-circle me-1"></i>ไม่ว่าง
                </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>

        <div id="noResult" style="display:none; grid-column:1/-1; text-align:center; padding:60px 0; color:rgba(255,255,255,.4)">
            <i class="fas fa-search fa-3x mb-3 d-block" style="opacity:.2"></i>
            <div style="font-size:1rem; font-weight:600; margin-bottom:6px">ไม่พบโกดัง</div>
            <div style="font-size:.83rem">ลองเปลี่ยนเงื่อนไขการค้นหา</div>
        </div>
    </div>

    <div class="wh-pagination" id="whPagination"></div>

</div>
</section>

<!-- HYBRID -->
<section class="hybrid-section">
    <div class="hybrid-overlay"></div>
    <div class="container position-relative">
        <div class="row align-items-center">
            <div class="col-md-6 text-white hybrid-left" data-aos="fade-right" data-aos-duration="900">
                <h2 class="hybrid-title" data-aos="fade-right" data-aos-delay="100"><span>OFFICER WAREHOUSE <br>ของเรา</span></h2>
                <h2 class="mt-4 hybrid-title" data-aos="fade-right" data-aos-delay="200">เหมาะสำหรับใครบ้าง?</h2>
                <p class="mt-3 hybrid-text" data-aos="fade-up" data-aos-delay="300">เหมาะสำหรับเจ้าของกิจการผู้มีวิสัยทัศน์<br>ที่มองหาสถานที่จัดตั้งเพื่อประกอบกิจการ</p>
            </div>
            <div class="col-md-6" data-aos="fade-left" data-aos-delay="200" data-aos-duration="900">
                <div class="hybrid-card">
                    <h4 class="mb-4 text-center">เหมาะกับธุรกิจไหนบ้าง ?</h4>
                    <ul class="hybrid-list">
                        <li data-aos="fade-left" data-aos-delay="300">✔ ใช้เป็น Office Showroom</li>
                        <li data-aos="fade-left" data-aos-delay="380">✔ ใช้เป็นโกดังเก็บสินค้า</li>
                        <li data-aos="fade-left" data-aos-delay="460">✔ ใช้เป็น HUB กระจายสินค้า</li>
                        <li data-aos="fade-left" data-aos-delay="540">✔ ใช้ผลิตสินค้า (ขอ อย./GMP ได้)</li>
                        <li data-aos="fade-left" data-aos-delay="620">✔ ใช้ประกอบกิจการอุตสาหกรรม</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- FOOTER -->
<footer class="footer-section">
    <div class="container">
        <div class="row">
            <div class="col-lg-4 col-md-6 mb-5" data-aos="fade-up" data-aos-delay="100">
                <h5 class="footer-logo">CommercialEstate</h5>
                <p class="footer-text">โกดังและอาคารสำนักงานคุณภาพ รองรับธุรกิจ SME พร้อมทำเลศักยภาพสูง ใกล้แหล่งธุรกิจสำคัญ</p>
                <div class="footer-social mt-3">
                    <a href="#">Facebook</a><a href="#">Line</a><a href="#">Instagram</a>
                </div>
            </div>
            <div class="col-lg-2 col-md-6 mb-5" data-aos="fade-up" data-aos-delay="200">
                <h6 class="footer-title">เมนู</h6>
                <ul class="footer-links">
                    <li><a href="#">หน้าแรก</a></li><li><a href="#">โกดัง</a></li>
                    <li><a href="#">บริการ</a></li><li><a href="#">ติดต่อเรา</a></li>
                </ul>
            </div>
            <div class="col-lg-3 col-md-6 mb-5" data-aos="fade-up" data-aos-delay="300">
                <h6 class="footer-title">ติดต่อ</h6>
                <p>📞 091-424-9464</p>
                <p>📍 ลำลูกกา คลอง 5 ปทุมธานี</p>
                <p>✉ info@warehouse.com</p>
            </div>
            <div class="col-lg-3 col-md-6 mb-5" data-aos="fade-up" data-aos-delay="400">
                <h6 class="footer-title">แผนที่</h6>
                <iframe src="https://maps.google.com/maps?q=Pathum%20Thani&t=&z=13&ie=UTF8&iwloc=&output=embed"
                    frameborder="0" class="footer-map"></iframe>
                <h6 class="footer-title mt-4">สมัครรับข่าวสาร</h6>
                <form class="newsletter-form">
                    <input type="email" placeholder="กรอกอีเมลของคุณ">
                    <button type="submit">สมัคร</button>
                </form>
            </div>
        </div>
        <hr class="footer-divider">
        <div class="footer-bottom d-flex justify-content-between flex-wrap">
            <div>© <?php echo date("Y"); ?> CommercialEstate. All Rights Reserved.</div>
            <div class="footer-legal"><a href="#">Privacy Policy</a><a href="#">Terms & Conditions</a></div>
        </div>
    </div>
</footer>

<button id="scrollTopBtn">↑</button>

<!-- LOGIN MODAL -->
<div class="modal fade" id="loginModal" tabindex="-1">
<div class="modal-dialog modal-dialog-centered" style="max-width:780px">
<div class="modal-content"><div class="row g-0">
    <div class="col-md-5 modal-side-art d-none d-md-flex">
        <div>
            <div class="art-icon mx-auto"><i class="fas fa-warehouse"></i></div>
            <h5>ยินดีต้อนรับกลับ</h5>
            <p>เข้าสู่ระบบเพื่อจัดการคำขอเช่าและติดตามสถานะโกดังของคุณ</p>
            <div style="margin-top:24px;padding-top:20px;border-top:1px solid rgba(255,255,255,.1)">
                <p style="font-size:.78rem;color:rgba(255,255,255,.35)">ยังไม่มีบัญชี?</p>
                <button class="btn btn-outline-warning btn-sm mt-1 w-100"
                        onclick="switchModal('loginModal','registerModal')">สมัครสมาชิกฟรี</button>
            </div>
        </div>
    </div>
    <div class="col-md-7">
        <button type="button" class="btn-close position-absolute top-0 end-0 m-3" data-bs-dismiss="modal"></button>
        <div class="modal-form-area">
            <h5>เข้าสู่ระบบ</h5><p class="sub">กรอกอีเมลและรหัสผ่านของคุณ</p>
            <form action="login.php" method="post">
                <div class="modal-input-wrap"><i class="fas fa-envelope inp-icon"></i>
                    <input type="email" name="email" placeholder="อีเมล" required></div>
                <div class="modal-input-wrap"><i class="fas fa-lock inp-icon"></i>
                    <input type="password" name="password" placeholder="รหัสผ่าน" required></div>
                <button name="login" class="btn-modal-submit"><i class="fas fa-sign-in-alt me-2"></i>เข้าสู่ระบบ</button>
            </form>
            <p class="modal-switch d-md-none mt-3">ยังไม่มีบัญชี?
                <a onclick="switchModal('loginModal','registerModal')">สมัครสมาชิก</a></p>
        </div>
    </div>
</div></div></div></div>

<!-- REGISTER MODAL -->
<div class="modal fade" id="registerModal" tabindex="-1">
<div class="modal-dialog modal-dialog-centered" style="max-width:780px">
<div class="modal-content"><div class="row g-0">
    <div class="col-md-5 modal-side-art d-none d-md-flex">
        <div>
            <div class="art-icon mx-auto"><i class="fas fa-user-plus"></i></div>
            <h5>เริ่มต้นวันนี้</h5>
            <p>สมัครสมาชิกฟรีเพื่อเข้าถึงโกดังทั้งหมด และส่งคำขอเช่าได้ทันที</p>
            <div style="margin-top:24px;padding-top:20px;border-top:1px solid rgba(255,255,255,.1)">
                <p style="font-size:.78rem;color:rgba(255,255,255,.35)">มีบัญชีแล้ว?</p>
                <button class="btn btn-outline-warning btn-sm mt-1 w-100"
                        onclick="switchModal('registerModal','loginModal')">เข้าสู่ระบบ</button>
            </div>
        </div>
    </div>
    <div class="col-md-7">
        <button type="button" class="btn-close position-absolute top-0 end-0 m-3" data-bs-dismiss="modal"></button>
        <div class="modal-form-area">
            <h5>สมัครสมาชิก</h5><p class="sub">สร้างบัญชีใหม่ ใช้เวลาไม่ถึง 1 นาที</p>
            <form action="register.php" method="post">
                <div class="modal-input-wrap"><i class="fas fa-user inp-icon"></i>
                    <input type="text" name="name" placeholder="ชื่อ-นามสกุล" required></div>
                <div class="modal-input-wrap"><i class="fas fa-envelope inp-icon"></i>
                    <input type="email" name="email" placeholder="อีเมล" required></div>
                <div class="modal-input-wrap"><i class="fas fa-lock inp-icon"></i>
                    <input type="password" name="password" placeholder="รหัสผ่าน" required></div>
                <button name="register" class="btn-modal-submit" style="background:#1a1a2e;color:#f4b860">
                    <i class="fas fa-user-plus me-2"></i>สมัครสมาชิก</button>
            </form>
            <p class="modal-switch d-md-none mt-3">มีบัญชีแล้ว?
                <a onclick="switchModal('registerModal','loginModal')">เข้าสู่ระบบ</a></p>
        </div>
    </div>
</div></div></div></div>

<!-- LOGIN ERROR MODAL -->
<div class="modal fade" id="errorModal" tabindex="-1">
<div class="modal-dialog modal-dialog-centered" style="max-width:380px">
<div class="modal-content text-center"><div class="modal-body p-4">
    <div style="width:56px;height:56px;background:#fee2e2;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 16px">
        <i class="fas fa-exclamation-circle" style="color:#ef4444;font-size:1.4rem"></i>
    </div>
    <h5 style="font-weight:700;margin-bottom:8px">เข้าสู่ระบบไม่สำเร็จ</h5>
    <p style="color:#64748b;font-size:.9rem">
        <?php if(isset($_SESSION['login_error'])) echo htmlspecialchars($_SESSION['login_error']); ?>
    </p>
    <button class="btn btn-danger w-100 mt-2" onclick="
        bootstrap.Modal.getInstance(document.getElementById('errorModal'))?.hide();
        setTimeout(()=> new bootstrap.Modal(document.getElementById('loginModal')).show(), 300);
    ">ลองใหม่</button>
</div></div></div></div>

<!-- REGISTER ERROR MODAL -->
<div class="modal fade" id="registerErrorModal" tabindex="-1">
<div class="modal-dialog modal-dialog-centered" style="max-width:380px">
<div class="modal-content text-center"><div class="modal-body p-4">
    <div style="width:56px;height:56px;background:#fee2e2;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 16px">
        <i class="fas fa-exclamation-circle" style="color:#ef4444;font-size:1.4rem"></i>
    </div>
    <h5 style="font-weight:700;margin-bottom:8px">สมัครสมาชิกไม่สำเร็จ</h5>
    <p style="color:#64748b;font-size:.9rem">
        <?php if(isset($_SESSION['register_error'])) echo htmlspecialchars($_SESSION['register_error']); ?>
    </p>
    <button class="btn btn-danger w-100 mt-2" onclick="
        bootstrap.Modal.getInstance(document.getElementById('registerErrorModal'))?.hide();
        setTimeout(()=> new bootstrap.Modal(document.getElementById('registerModal')).show(), 300);
    ">ลองใหม่</button>
</div></div></div></div>

<!-- REGISTER SUCCESS TOAST -->
<div id="registerToast" style="display:none;position:fixed;top:24px;right:24px;z-index:9999;
     background:#d1fae5;border:1px solid #6ee7b7;border-radius:12px;padding:16px 20px;
     box-shadow:0 4px 24px rgba(0,0,0,.1);min-width:280px;max-width:360px">
    <div style="display:flex;align-items:center;gap:10px">
        <i class="fas fa-check-circle" style="color:#059669;font-size:1.2rem"></i>
        <span style="color:#065f46;font-size:.9rem;font-weight:500">
            <?php if(isset($_SESSION['register_success'])) echo htmlspecialchars($_SESSION['register_success']); ?>
        </span>
        <button onclick="document.getElementById('registerToast').style.display='none'"
                style="margin-left:auto;background:none;border:none;color:#059669;cursor:pointer;font-size:1rem">&times;</button>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<?php if(isset($_SESSION['login_error'])): ?>
<script>
document.addEventListener("DOMContentLoaded",function(){
    new bootstrap.Modal(document.getElementById('errorModal')).show();
});
</script>
<?php unset($_SESSION['login_error']); endif; ?>

<?php if(isset($_SESSION['register_error'])): ?>
<script>
document.addEventListener("DOMContentLoaded",function(){
    new bootstrap.Modal(document.getElementById('registerErrorModal')).show();
});
</script>
<?php unset($_SESSION['register_error']); endif; ?>

<?php if(isset($_SESSION['register_success'])): ?>
<script>
document.addEventListener("DOMContentLoaded",function(){
    const t = document.getElementById('registerToast');
    t.style.display = 'block';
    setTimeout(()=> t.style.display='none', 5000);
});
</script>
<?php unset($_SESSION['register_success']); endif; ?>

<script src="https://unpkg.com/aos@2.3.4/dist/aos.js"></script>
<script>
AOS.init({ duration:800, once:true, offset:60, easing:'ease-out-cubic' });

/* ── NAVBAR SCROLL ── */
window.addEventListener('scroll', function () {
    const nav = document.getElementById('mainNavbar');
    nav.classList.toggle('scrolled', window.scrollY > 10);
});

function switchModal(hideId, showId) {
    bootstrap.Modal.getInstance(document.getElementById(hideId))?.hide();
    setTimeout(() => new bootstrap.Modal(document.getElementById(showId)).show(), 300);
}

/* ── FILTER ENGINE ── */
const ITEMS_PER_PAGE = 8;
let currentStatus = 'all';
let currentPage   = 1;

function getItems() {
    const q    = document.getElementById('whSearch').value.toLowerCase().trim();
    const type = document.getElementById('typeSelect').value;
    return [...document.querySelectorAll('.wh-item')].filter(el => {
        const matchStatus = currentStatus === 'all' || el.dataset.status === currentStatus;
        const matchType   = !type || el.dataset.type === type;
        const matchSearch = !q || el.dataset.name.includes(q) || el.dataset.location.includes(q);
        return matchStatus && matchType && matchSearch;
    });
}

function render() {
    const items = getItems();
    const total = items.length;
    const start = (currentPage - 1) * ITEMS_PER_PAGE;
    document.querySelectorAll('.wh-item').forEach(el => el.style.display = 'none');
    items.forEach((el, i) => {
        el.style.display = (i >= start && i < start + ITEMS_PER_PAGE) ? 'block' : 'none';
    });
    document.getElementById('noResult').style.display = total === 0 ? 'block' : 'none';
    document.getElementById('whCount').textContent =
        total > 0
        ? `แสดง ${start + 1}–${Math.min(start + ITEMS_PER_PAGE, total)} จาก ${total} โกดัง`
        : 'ไม่พบโกดัง';
    const type = document.getElementById('typeSelect').value;
    const tag  = document.getElementById('typeTag');
    if(type){ tag.style.display='inline-flex'; document.getElementById('typeTagText').textContent = type; }
    else tag.style.display = 'none';
    const pagination = document.getElementById('whPagination');
    const totalPages = Math.max(1, Math.ceil(total / ITEMS_PER_PAGE));
    pagination.innerHTML = '';
    if(totalPages > 1){
        for(let p = 1; p <= totalPages; p++){
            const btn = document.createElement('button');
            btn.className = 'wh-page-btn' + (p === currentPage ? ' active' : '');
            btn.textContent = p;
            btn.onclick = () => goPage(p);
            pagination.appendChild(btn);
        }
    }
}

function setStatus(s, el) {
    currentStatus = s; currentPage = 1;
    document.querySelectorAll('.wh-pill').forEach(b => b.className = 'wh-pill');
    if(s === 'all')       el.classList.add('active-all');
    else if(s === 'ว่าง') el.classList.add('active-ok');
    else                  el.classList.add('active-no');
    render();
}

function resetFilters() {
    currentStatus = 'all'; currentPage = 1;
    document.getElementById('whSearch').value   = '';
    document.getElementById('typeSelect').value = '';
    document.querySelectorAll('.wh-pill').forEach(b => b.className = 'wh-pill');
    document.getElementById('pill-all').classList.add('active-all');
    render();
}

function goPage(p) {
    currentPage = p;
    render();
    document.querySelector('.warehouse-section').scrollIntoView({ behavior:'smooth', block:'start' });
}

document.getElementById('whSearch').addEventListener('input', () => { currentPage = 1; render(); });
render();
</script>
</body>
</html>