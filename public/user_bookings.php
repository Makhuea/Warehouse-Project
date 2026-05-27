<?php
session_start();
include("../config/db.php");

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

$sql = "
    SELECT b.*,
           w.warehouse_name, w.size, w.price, w.location, w.image
    FROM bookings b
    JOIN warehouses w ON b.warehouse_id = w.warehouse_id
    WHERE b.user_id = '$user_id'
    ORDER BY b.booking_id DESC
";
$result = mysqli_query($conn, $sql);
$bookings = [];
while($row = mysqli_fetch_assoc($result)) $bookings[] = $row;

// ── helper: จัดกลุ่ม booking_status → statusKey ──────────
function getStatusKey(string $st): string {
    return match(true) {
        in_array($st, ['อนุมัติ','ทำสัญญาแล้ว'])       => 'approved',
        in_array($st, ['ยกเลิก','ยกเลิกระหว่างสัญญา']) => 'cancelled',
        default => 'pending', // รออนุมัติ + อื่นๆ
    };
}

// ── นับสถิติ (ครอบคลุมทุก status) ──────────────────────
$total     = count($bookings);
$pending   = count(array_filter($bookings, fn($b) => getStatusKey($b['booking_status']) === 'pending'));
$approved  = count(array_filter($bookings, fn($b) => getStatusKey($b['booking_status']) === 'approved'));
$cancelled = count(array_filter($bookings, fn($b) => getStatusKey($b['booking_status']) === 'cancelled'));
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>คำขอเช่าของฉัน</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&family=Prompt:wght@500;600;700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<style>
:root {
    --primary: #0f172a;
    --accent:  #f59e0b;
    --accent2: #fcd34d;
    --success: #10b981;
    --danger:  #ef4444;
    --muted:   #64748b;
    --border:  #e2e8f0;
    --surface: #ffffff;
    --bg:      #f1f5f9;
    --purple:  #4c1d95;
    --purple-l:#ede9fe;
}
* { box-sizing: border-box; }
body { font-family: 'Sarabun', sans-serif; background: var(--bg); min-height: 100vh; color: var(--primary); }

/* TOPBAR */
.topbar { background: var(--primary); padding: 14px 24px; display: flex; align-items: center; justify-content: space-between; position: sticky; top: 0; z-index: 100; box-shadow: 0 2px 12px rgba(0,0,0,.2); }
.topbar .brand { font-family: 'Prompt', sans-serif; color: var(--accent); font-size: 1rem; font-weight: 700; text-decoration: none; }
.topbar .user-info { display: flex; align-items: center; gap: 10px; color: rgba(255,255,255,.7); font-size: .85rem; }
.topbar .btn-back { background: rgba(255,255,255,.08); color: rgba(255,255,255,.7); border: 1px solid rgba(255,255,255,.12); border-radius: 8px; padding: 6px 14px; font-size: .82rem; text-decoration: none; transition: .2s; }
.topbar .btn-back:hover { background: rgba(255,255,255,.15); color: #fff; }

/* HERO */
.page-hero { background: linear-gradient(135deg, var(--primary) 0%, #1e293b 100%); padding: 36px 24px 52px; position: relative; overflow: hidden; }
.page-hero::after { content: ''; position: absolute; right: -60px; top: -60px; width: 280px; height: 280px; border-radius: 50%; background: rgba(245,158,11,.06); }
.page-hero h1 { font-family: 'Prompt', sans-serif; color: #fff; font-size: clamp(1.4rem, 4vw, 1.8rem); font-weight: 700; margin: 0 0 4px; }
.page-hero p { color: rgba(255,255,255,.5); font-size: .9rem; margin: 0; }

/* STATS */
.stats-row { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-top: -28px; padding: 0 20px; position: relative; z-index: 2; }
@media(max-width:640px) { .stats-row { grid-template-columns: repeat(2,1fr); } }
.stat-card { background: var(--surface); border-radius: 14px; padding: 16px; box-shadow: 0 4px 16px rgba(0,0,0,.07); text-align: center; cursor: pointer; border: 2px solid transparent; transition: .2s; }
.stat-card:hover { transform: translateY(-2px); }
.stat-card.active { border-color: var(--accent); }
.stat-card .num { font-family: 'Prompt', sans-serif; font-size: 1.6rem; font-weight: 700; line-height: 1; }
.stat-card .lbl { font-size: .75rem; color: var(--muted); margin-top: 4px; }

/* MAIN */
.main-wrap { padding: 24px 20px 60px; max-width: 780px; margin: 0 auto; }

/* FILTER TAB */
.filter-tabs { display: flex; gap: 6px; margin-bottom: 20px; flex-wrap: wrap; }
.filter-tab { padding: 6px 16px; border-radius: 20px; font-size: .82rem; font-weight: 600; cursor: pointer; border: 1.5px solid var(--border); background: var(--surface); color: var(--muted); transition: .15s; }
.filter-tab.active, .filter-tab:hover { border-color: var(--accent); background: #fef3c7; color: #92400e; }

/* BOOKING CARD */
.booking-card { background: var(--surface); border-radius: 16px; box-shadow: 0 2px 12px rgba(0,0,0,.06); margin-bottom: 16px; overflow: hidden; border: 1.5px solid var(--border); transition: box-shadow .2s, transform .2s; animation: slideUp .4s ease both; }
.booking-card:hover { box-shadow: 0 8px 28px rgba(0,0,0,.1); transform: translateY(-2px); }
@keyframes slideUp { from{opacity:0;transform:translateY(14px)} to{opacity:1;transform:translateY(0)} }
.booking-card.status-pending   { border-top: 3px solid var(--accent); }
.booking-card.status-approved  { border-top: 3px solid var(--success); }
.booking-card.status-cancelled { border-top: 3px solid #cbd5e1; }
.card-inner { display: flex; }
.card-thumb { width: 110px; flex-shrink: 0; }
.card-thumb img { width: 100%; height: 100%; object-fit: cover; min-height: 130px; }
@media(max-width:500px) { .card-thumb { display: none; } }
.card-body-custom { flex: 1; padding: 16px 18px; }
.card-top { display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; margin-bottom: 10px; }
.wh-name { font-family: 'Prompt', sans-serif; font-size: 1rem; font-weight: 600; margin: 0; line-height: 1.3; }
.booking-code { font-family: monospace; font-size: .72rem; background: #f1f5f9; color: var(--muted); padding: 2px 8px; border-radius: 6px; white-space: nowrap; }

/* STATUS BADGES */
.status-badge { display: inline-flex; align-items: center; gap: 5px; padding: 4px 12px; border-radius: 20px; font-size: .75rem; font-weight: 700; white-space: nowrap; }
.badge-pending    { background: #fef3c7; color: #92400e; }
.badge-approved   { background: #d1fae5; color: #065f46; }
.badge-contracted { background: #dbeafe; color: #1e40af; }
.badge-cancelled  { background: #f1f5f9; color: #64748b; }
.badge-terminated { background: var(--purple-l); color: var(--purple); }

/* META */
.meta-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 6px 12px; }
@media(max-width:400px) { .meta-grid { grid-template-columns: 1fr; } }
.meta-item { display: flex; align-items: flex-start; gap: 6px; font-size: .82rem; color: #374151; }
.meta-item .icon { width: 16px; text-align: center; color: var(--accent); margin-top: 1px; flex-shrink: 0; font-size: .78rem; }
.meta-item .val { line-height: 1.4; }
.meta-item .lbl { font-size: .72rem; color: var(--muted); display: block; }

/* CARD FOOTER */
.card-footer-custom { border-top: 1px solid var(--border); padding: 10px 18px; display: flex; justify-content: space-between; align-items: center; background: #fafafa; }
.card-footer-custom .date-sent { font-size: .76rem; color: var(--muted); display: flex; align-items: center; gap: 5px; }
.btn-book-again { font-size: .78rem; padding: 5px 14px; border-radius: 8px; background: var(--accent); color: var(--primary); font-weight: 700; border: none; text-decoration: none; transition: .15s; }
.btn-book-again:hover { background: #d97706; color: var(--primary); }

/* EMPTY */
.empty-state { text-align: center; padding: 64px 20px; }
.empty-icon { width: 80px; height: 80px; background: #fef3c7; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 2rem; color: var(--accent); margin: 0 auto 20px; }
.empty-state h5 { font-family: 'Prompt', sans-serif; font-weight: 600; margin-bottom: 6px; }
.empty-state p { color: var(--muted); font-size: .9rem; }

/* NEW BOOKING BTN */
.btn-new { background: var(--accent); color: var(--primary); font-family: 'Prompt', sans-serif; font-weight: 700; border: none; border-radius: 12px; padding: 10px 22px; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; font-size: .9rem; transition: .2s; }
.btn-new:hover { background: #d97706; color: var(--primary); transform: translateY(-1px); }

/* TOAST */
.toast-wrap { position: fixed; top: 70px; right: 20px; z-index: 999; }
.toast-msg { background: #d1fae5; border: 1px solid #6ee7b7; border-radius: 12px; padding: 12px 18px; font-size: .88rem; color: #065f46; display: flex; align-items: center; gap: 8px; box-shadow: 0 4px 16px rgba(0,0,0,.1); animation: fadeIn .3s ease; }
@keyframes fadeIn { from{opacity:0;transform:translateY(-8px)} to{opacity:1;transform:translateY(0)} }
</style>
</head>
<body>

<!-- TOPBAR -->
<div class="topbar">
    <a href="index.php" class="brand"><i class="fas fa-warehouse me-2"></i>Warehouse Rental</a>
    <div class="user-info">
        <i class="fas fa-user-circle"></i>
        <span><?= htmlspecialchars($_SESSION['name'] ?? '') ?></span>
        <a href="logout.php" class="btn-back ms-2"><i class="fas fa-sign-out-alt me-1"></i>ออกจากระบบ</a>
    </div>
</div>

<!-- HERO -->
<div class="page-hero">
    <div style="max-width:780px;margin:0 auto;padding:0 4px">
        <h1><i class="fas fa-clipboard-list me-2" style="color:var(--accent)"></i>คำขอเช่าของฉัน</h1>
        <p>ติดตามสถานะคำขอเช่าโกดังทั้งหมดของคุณ</p>
    </div>
</div>

<!-- STATS (คลิกได้เพื่อ filter) -->
<div style="max-width:780px;margin:0 auto;">
<div class="stats-row">
    <div class="stat-card active" id="stat-all" onclick="filterCards('all',this,'stat')">
        <div class="num"><?= $total ?></div>
        <div class="lbl">ทั้งหมด</div>
    </div>
    <div class="stat-card" id="stat-pending" onclick="filterCards('pending',this,'stat')">
        <div class="num" style="color:var(--accent)"><?= $pending ?></div>
        <div class="lbl">รอดำเนินการ</div>
    </div>
    <div class="stat-card" id="stat-approved" onclick="filterCards('approved',this,'stat')">
        <div class="num" style="color:var(--success)"><?= $approved ?></div>
        <div class="lbl">อนุมัติ/ทำสัญญา</div>
    </div>
    <div class="stat-card" id="stat-cancelled" onclick="filterCards('cancelled',this,'stat')">
        <div class="num" style="color:#94a3b8"><?= $cancelled ?></div>
        <div class="lbl">ยกเลิก</div>
    </div>
</div>
</div>

<!-- MAIN -->
<div class="main-wrap">
    <div class="d-flex justify-content-between align-items-center mb-3 mt-2">
        <div class="filter-tabs" id="filterTabs">
            <div class="filter-tab active" data-filter="all"       onclick="filterCards('all',this,'tab')">ทั้งหมด</div>
            <div class="filter-tab"        data-filter="pending"   onclick="filterCards('pending',this,'tab')">รอดำเนินการ</div>
            <div class="filter-tab"        data-filter="approved"  onclick="filterCards('approved',this,'tab')">อนุมัติ/ทำสัญญา</div>
            <div class="filter-tab"        data-filter="cancelled" onclick="filterCards('cancelled',this,'tab')">ยกเลิก</div>
        </div>
        <a href="index.php" class="btn-new">
            <i class="fas fa-plus"></i>จองใหม่
        </a>
    </div>

    <div id="cardList">
    <?php if(empty($bookings)): ?>
    <div class="empty-state">
        <div class="empty-icon"><i class="fas fa-box-open"></i></div>
        <h5>ยังไม่มีคำขอเช่า</h5>
        <p>เริ่มต้นส่งคำขอเช่าโกดังแรกของคุณได้เลย</p>
        <a href="index.php" class="btn-new mt-3"><i class="fas fa-plus"></i>ส่งคำขอแรก</a>
    </div>
    <?php else: ?>

    <?php foreach($bookings as $i => $b):
        $st        = $b['booking_status'];
        $statusKey = getStatusKey($st);

        // badge แยกตาม status จริง (ละเอียดกว่า key)
        [$badgeClass, $badgeIcon, $statusLabel] = match($st) {
            'รออนุมัติ'
                => ['badge-pending',    'fas fa-clock',          'รออนุมัติ'],
            'อนุมัติ'
                => ['badge-approved',   'fas fa-check-circle',   'อนุมัติแล้ว'],
            'ทำสัญญาแล้ว'
                => ['badge-contracted', 'fas fa-file-contract',  'ทำสัญญาแล้ว'],
            'ยกเลิกระหว่างสัญญา'
                => ['badge-terminated', 'fas fa-file-excel',     'ยกเลิกระหว่างสัญญา'],
            'ยกเลิก'
                => ['badge-cancelled',  'fas fa-times-circle',   'ยกเลิกแล้ว'],
            default
                => ['badge-pending',    'fas fa-clock',           $st],
        };

        $imgSrc = !empty($b['image'])
            ? "../assets/uploads/" . htmlspecialchars($b['image'])
            : "../assets/images/no-image.jpg";
        $delay = $i * 0.07;
    ?>
    <div class="booking-card status-<?= $statusKey ?>"
         data-status="<?= $statusKey ?>"
         style="animation-delay:<?= $delay ?>s">

        <div class="card-inner">
            <div class="card-thumb">
                <img src="<?= $imgSrc ?>" onerror="this.src='../assets/images/no-image.jpg'">
            </div>
            <div class="card-body-custom">
                <div class="card-top">
                    <div>
                        <p class="wh-name"><?= htmlspecialchars($b['warehouse_name']) ?></p>
                        <?php if(!empty($b['booking_code'])): ?>
                        <span class="booking-code"><?= htmlspecialchars($b['booking_code']) ?></span>
                        <?php endif; ?>
                    </div>
                    <span class="status-badge <?= $badgeClass ?>">
                        <i class="<?= $badgeIcon ?>"></i>
                        <?= $statusLabel ?>
                    </span>
                </div>
                <div class="meta-grid">
                    <div class="meta-item">
                        <i class="fas fa-user icon"></i>
                        <div class="val">
                            <span class="lbl">ชื่อผู้จอง</span>
                            <?= htmlspecialchars($b['nickname'] ?: ($b['name'] ?? '-')) ?>
                        </div>
                    </div>
                    <div class="meta-item">
                        <i class="fas fa-phone icon"></i>
                        <div class="val">
                            <span class="lbl">เบอร์โทร</span>
                            <?= htmlspecialchars($b['phone'] ?? '-') ?>
                        </div>
                    </div>
                    <?php if(!empty($b['location'])): ?>
                    <div class="meta-item">
                        <i class="fas fa-map-marker-alt icon"></i>
                        <div class="val">
                            <span class="lbl">ที่ตั้ง</span>
                            <?= htmlspecialchars($b['location']) ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    <?php if(!empty($b['price'])): ?>
                    <div class="meta-item">
                        <i class="fas fa-tag icon"></i>
                        <div class="val">
                            <span class="lbl">ราคา/เดือน</span>
                            ฿<?= number_format($b['price'], 0) ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    <?php if(!empty($b['appointment_date'])): ?>
                    <div class="meta-item" style="grid-column:1/-1">
                        <i class="fas fa-calendar-check icon"></i>
                        <div class="val">
                            <span class="lbl">นัดดูสถานที่</span>
                            <?= htmlspecialchars($b['appointment_date']) ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    <?php if(!empty($b['note'])): ?>
                    <div class="meta-item" style="grid-column:1/-1">
                        <i class="fas fa-comment-dots icon"></i>
                        <div class="val">
                            <span class="lbl">หมายเหตุ</span>
                            <?= nl2br(htmlspecialchars($b['note'])) ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="card-footer-custom">
            <span class="date-sent">
                <i class="fas fa-clock"></i>
                ส่งเมื่อ <?= date('d/m/Y H:i', strtotime($b['created_at'])) ?>
            </span>
            <?php if($statusKey === 'cancelled'): ?>
            <a href="warehouse_detail.php?id=<?= $b['warehouse_id'] ?>" class="btn-book-again">
                จองใหม่อีกครั้ง
            </a>
            <?php endif; ?>
        </div>

    </div>
    <?php endforeach; ?>
    <?php endif; ?>
    </div>
</div>

<?php if(isset($_GET['success'])): ?>
<div class="toast-wrap" id="toastWrap">
    <div class="toast-msg">
        <i class="fas fa-check-circle"></i>
        ส่งคำขอเช่าเรียบร้อยแล้ว! ทีมงานจะติดต่อกลับเร็วๆ นี้
    </div>
</div>
<?php endif; ?>

<script>
// syncMap: filter key → [stat-card-id, tab data-filter]
const statIds = { all:'stat-all', pending:'stat-pending', approved:'stat-approved', cancelled:'stat-cancelled' };

function filterCards(status, el, source) {
    // sync stat cards
    document.querySelectorAll('.stat-card').forEach(c => c.classList.remove('active'));
    document.getElementById(statIds[status])?.classList.add('active');

    // sync tabs
    document.querySelectorAll('.filter-tab').forEach(t => {
        t.classList.toggle('active', t.dataset.filter === status);
    });

    // show/hide cards
    document.querySelectorAll('.booking-card').forEach(card => {
        card.style.display = (status === 'all' || card.dataset.status === status) ? '' : 'none';
    });
}

setTimeout(() => { document.getElementById('toastWrap')?.remove(); }, 4000);
</script>
</body>
</html>