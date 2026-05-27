<?php
session_start();
include("../config/db.php");

if($_SESSION['role'] != 'admin'){
    header("Location: ../index.php");
    exit();
}

/* ── ซ่อน / แสดงโกดัง ── */
if(isset($_GET['toggle_hide'])){
    $toggle_id = intval($_GET['toggle_hide']);
    $cur = mysqli_fetch_assoc(mysqli_query($conn, "SELECT is_hidden FROM warehouses WHERE warehouse_id='$toggle_id'"));
    $new_val = ($cur['is_hidden'] == 1) ? 0 : 1;
    mysqli_query($conn, "UPDATE warehouses SET is_hidden='$new_val' WHERE warehouse_id='$toggle_id'");
    header("Location: show_warehouse.php?filter=" . ($_GET['filter'] ?? 'all') . "&q=" . urlencode($_GET['q'] ?? ''));
    exit();
}

// ── ดึงโกดังทั้งหมด พร้อมคำนวณ real_status จาก bookings จริง ──
$sql_all = "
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
    ORDER BY w.warehouse_id DESC
";
$all_rows = mysqli_fetch_all(mysqli_query($conn, $sql_all), MYSQLI_ASSOC);

// Stats จาก real_status
$stat_total     = count(array_filter($all_rows, fn($w) => $w['is_hidden'] == 0));
$stat_hidden    = count(array_filter($all_rows, fn($w) => $w['is_hidden'] == 1));
$stat_available = count(array_filter($all_rows, fn($w) => $w['is_hidden'] == 0 && $w['real_status'] === 'ว่าง'));
$stat_busy      = count(array_filter($all_rows, fn($w) => $w['is_hidden'] == 0 && $w['real_status'] === 'ไม่ว่าง'));
$stat_income    = array_sum(array_map(fn($w) => $w['is_hidden'] == 0 ? floatval($w['price']) : 0, $all_rows));

// Search + Filter
$search = isset($_GET['q']) ? trim($_GET['q']) : '';
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';

// กรองจาก PHP แทน SQL
$warehouses = array_filter($all_rows, function($w) use ($search, $filter) {
    // filter tab
    if($filter === 'available')   { if($w['is_hidden'] != 0 || $w['real_status'] !== 'ว่าง')    return false; }
    elseif($filter === 'unavailable'){ if($w['is_hidden'] != 0 || $w['real_status'] !== 'ไม่ว่าง') return false; }
    elseif($filter === 'hidden')  { if($w['is_hidden'] != 1) return false; }
    else                          { if($w['is_hidden'] != 0) return false; }
    // search
    if($search !== '') {
        $hay = strtolower($w['warehouse_name'] . ' ' . ($w['location'] ?? ''));
        if(strpos($hay, strtolower($search)) === false) return false;
    }
    return true;
});
$warehouses = array_values($warehouses);
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>จัดการโกดัง</title>
<link rel="shortcut icon" href="../assets/images/LOGO LLK.png">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600&family=Prompt:wght@500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/sidebar.css">
<style>
:root {
    --ink:    #0f172a;
    --gold:   #f4b860;
    --gold-d: #d4952a;
    --ok:     #16a34a;
    --danger: #dc2626;
    --muted:  #64748b;
    --bg:     #f4f6f9;
    --card:   #ffffff;
    --border: #e2e8f0;
    --radius: 14px;
    --shadow: 0 2px 14px rgba(0,0,0,.07);
}
* { box-sizing:border-box; }
body { font-family:'Sarabun',sans-serif; background:var(--bg); padding-top:70px; color:var(--ink); }

.stat-row { display:grid; grid-template-columns:repeat(5,1fr); gap:16px; margin-bottom:28px; }
@media(max-width:900px){ .stat-row { grid-template-columns:repeat(2,1fr); } }
.stat-card { background:var(--card); border-radius:var(--radius); padding:18px 20px; box-shadow:var(--shadow); display:flex; align-items:center; gap:14px; transition:.2s; }
.stat-card:hover { transform:translateY(-2px); box-shadow:0 6px 24px rgba(0,0,0,.1); }
.stat-icon { width:48px; height:48px; border-radius:13px; display:flex; align-items:center; justify-content:center; font-size:1.15rem; flex-shrink:0; }
.stat-num   { font-family:'Prompt',sans-serif; font-size:1.7rem; font-weight:700; line-height:1; }
.stat-label { font-size:.76rem; color:var(--muted); margin-top:3px; }

.toolbar { background:var(--card); border-radius:var(--radius); padding:16px 20px; box-shadow:var(--shadow); margin-bottom:24px; display:flex; flex-wrap:wrap; gap:12px; align-items:center; justify-content:space-between; }
.search-wrap { position:relative; flex:1; min-width:220px; max-width:340px; }
.search-wrap i { position:absolute; left:12px; top:50%; transform:translateY(-50%); color:var(--muted); font-size:.85rem; }
.search-input { width:100%; padding:9px 14px 9px 36px; border:1.5px solid var(--border); border-radius:10px; font-family:'Sarabun',sans-serif; font-size:.9rem; outline:none; transition:.2s; }
.search-input:focus { border-color:var(--gold); }
.filter-tabs { display:flex; gap:6px; flex-wrap:wrap; }
.filter-tab { padding:7px 14px; border-radius:8px; border:1.5px solid var(--border); background:transparent; font-family:'Sarabun',sans-serif; font-size:.82rem; cursor:pointer; color:var(--muted); transition:.15s; text-decoration:none; white-space:nowrap; }
.filter-tab:hover { border-color:var(--gold); color:var(--ink); }
.filter-tab.active { background:var(--ink); color:#fff; border-color:var(--ink); }
.filter-tab.tab-hidden.active { background:#64748b; border-color:#64748b; color:#fff; }
.btn-add { background:var(--gold); color:var(--ink); border:none; border-radius:10px; padding:9px 20px; font-family:'Prompt',sans-serif; font-weight:700; font-size:.88rem; cursor:pointer; display:flex; align-items:center; gap:8px; text-decoration:none; transition:.2s; white-space:nowrap; }
.btn-add:hover { background:var(--gold-d); color:var(--ink); transform:translateY(-1px); }

.result-info { font-size:.82rem; color:var(--muted); margin-bottom:16px; display:flex; align-items:center; gap:10px; }

.wh-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(300px, 1fr)); gap:20px; }
.wh-card { background:var(--card); border-radius:var(--radius); box-shadow:var(--shadow); overflow:hidden; transition:.25s; border:1.5px solid var(--border); display:flex; flex-direction:column; }
.wh-card:hover { transform:translateY(-4px); box-shadow:0 8px 32px rgba(0,0,0,.1); border-color:var(--gold); }
.wh-card.is-hidden { opacity:.55; filter:grayscale(.4); border-style:dashed; border-color:#cbd5e1; }
.wh-card.is-hidden:hover { border-color:#94a3b8; transform:translateY(-2px); }

.wh-img-wrap { position:relative; height:200px; overflow:hidden; background:#f1f5f9; }
.wh-img-wrap img { width:100%; height:100%; object-fit:cover; object-position:center; transition:.4s; }
.wh-card:hover .wh-img-wrap img { transform:scale(1.04); }
.wh-status-badge { position:absolute; top:12px; left:12px; padding:4px 12px; border-radius:20px; font-size:.72rem; font-weight:700; backdrop-filter:blur(8px); }
.badge-ok     { background:rgba(22,163,74,.9);   color:#fff; }
.badge-no     { background:rgba(220,38,38,.9);   color:#fff; }
.badge-hidden { background:rgba(100,116,139,.85); color:#fff; }
.wh-img-id { position:absolute; bottom:10px; right:10px; background:rgba(0,0,0,.5); color:#fff; font-size:.7rem; padding:3px 8px; border-radius:6px; }

.hidden-overlay { position:absolute; inset:0; background:rgba(15,23,42,.3); display:flex; align-items:center; justify-content:center; }
.hidden-overlay span { background:rgba(0,0,0,.55); color:#fff; padding:6px 14px; border-radius:20px; font-size:.78rem; font-weight:600; display:flex; align-items:center; gap:6px; }

.wh-body { padding:16px 18px; flex:1; display:flex; flex-direction:column; }
.wh-name { font-family:'Prompt',sans-serif; font-size:1rem; font-weight:700; margin:0 0 6px; color:var(--ink); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.wh-meta { display:flex; flex-direction:column; gap:4px; margin-bottom:14px; flex:1; }
.wh-meta-row { display:flex; align-items:center; gap:8px; font-size:.82rem; color:var(--muted); }
.wh-meta-row i { width:14px; color:var(--gold-d); font-size:.75rem; }
.wh-price { font-family:'Prompt',sans-serif; font-size:1.15rem; font-weight:700; color:var(--gold-d); margin-bottom:14px; }
.wh-price span { font-size:.72rem; color:var(--muted); font-weight:400; }

.wh-actions { display:flex; gap:8px; }
.btn-action { flex:1; padding:8px 0; border-radius:9px; border:none; font-family:'Prompt',sans-serif; font-weight:600; font-size:.82rem; cursor:pointer; text-align:center; text-decoration:none; transition:.15s; display:flex; align-items:center; justify-content:center; gap:6px; }
.btn-edit { background:#fef3c7; color:#92400e; }
.btn-edit:hover { background:#fde68a; color:#92400e; }
.btn-view { background:#e0e7ff; color:#3730a3; }
.btn-view:hover { background:#c7d2fe; color:#3730a3; }
.btn-hide { background:#f1f5f9; color:#475569; }
.btn-hide:hover { background:#e2e8f0; color:#1e293b; }
.btn-show { background:#d1fae5; color:#065f46; }
.btn-show:hover { background:#a7f3d0; color:#065f46; }

.empty-state { grid-column:1/-1; text-align:center; padding:60px 20px; color:var(--muted); }
.empty-state i { font-size:3rem; margin-bottom:16px; display:block; opacity:.3; }
</style>
</head>
<body>

<?php include("includes/sidebar.php"); ?>

<div class="container-fluid px-4">

    <!-- Header -->
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="fw-bold mb-1" style="font-family:'Prompt',sans-serif">
                <i class="fas fa-warehouse text-warning me-2"></i>จัดการโกดัง
            </h4>
            <p class="text-muted mb-0" style="font-size:.83rem">
                แสดงอยู่ <?= $stat_total ?> โกดัง
                <?php if($stat_hidden > 0): ?>
                · <span style="color:#94a3b8">ซ่อนอยู่ <?= $stat_hidden ?></span>
                <?php endif; ?>
            </p>
        </div>
    </div>

    <!-- Stats -->
    <div class="stat-row">
        <div class="stat-card">
            <div class="stat-icon" style="background:#e0e7ff">
                <i class="fas fa-warehouse" style="color:#3730a3"></i>
            </div>
            <div>
                <div class="stat-num"><?= $stat_total ?></div>
                <div class="stat-label">ทั้งหมด (แสดง)</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background:#d1fae5">
                <i class="fas fa-check-circle" style="color:var(--ok)"></i>
            </div>
            <div>
                <div class="stat-num" style="color:var(--ok)"><?= $stat_available ?></div>
                <div class="stat-label">ว่าง</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background:#fee2e2">
                <i class="fas fa-times-circle" style="color:var(--danger)"></i>
            </div>
            <div>
                <div class="stat-num" style="color:var(--danger)"><?= $stat_busy ?></div>
                <div class="stat-label">ไม่ว่าง</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background:#f1f5f9">
                <i class="fas fa-eye-slash" style="color:#64748b"></i>
            </div>
            <div>
                <div class="stat-num" style="color:#64748b"><?= $stat_hidden ?></div>
                <div class="stat-label">ซ่อนอยู่</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background:#fef3c7">
                <i class="fas fa-coins" style="color:var(--gold-d)"></i>
            </div>
            <div>
                <div class="stat-num" style="color:var(--gold-d);font-size:1.2rem">฿<?= number_format($stat_income) ?></div>
                <div class="stat-label">รายได้รวม/เดือน</div>
            </div>
        </div>
    </div>

    <!-- Toolbar -->
    <div class="toolbar">
        <form method="GET" class="d-flex gap-2 flex-wrap align-items-center" style="flex:1">
            <div class="search-wrap">
                <i class="fas fa-search"></i>
                <input type="text" name="q" class="search-input"
                       placeholder="ค้นหาชื่อ / ที่ตั้ง..."
                       value="<?= htmlspecialchars($search) ?>">
            </div>
            <input type="hidden" name="filter" value="<?= $filter ?>">
            <button type="submit" class="btn btn-dark btn-sm px-3">ค้นหา</button>
        </form>

        <div class="filter-tabs">
            <a href="?filter=all&q=<?= urlencode($search) ?>"
               class="filter-tab <?= $filter==='all'?'active':'' ?>">ทั้งหมด (<?= $stat_total ?>)</a>
            <a href="?filter=available&q=<?= urlencode($search) ?>"
               class="filter-tab <?= $filter==='available'?'active':'' ?>">ว่าง (<?= $stat_available ?>)</a>
            <a href="?filter=unavailable&q=<?= urlencode($search) ?>"
               class="filter-tab <?= $filter==='unavailable'?'active':'' ?>">ไม่ว่าง (<?= $stat_busy ?>)</a>
            <a href="?filter=hidden&q=<?= urlencode($search) ?>"
               class="filter-tab tab-hidden <?= $filter==='hidden'?'active':'' ?>">
               <i class="fas fa-eye-slash me-1"></i>ซ่อน (<?= $stat_hidden ?>)
            </a>
        </div>

        <a href="add_warehouse.php" class="btn-add">
            <i class="fas fa-plus"></i>เพิ่มโกดัง
        </a>
    </div>

    <!-- Result info -->
    <div class="result-info">
        <span>แสดง <strong><?= count($warehouses) ?></strong> โกดัง <?= $search ? 'ที่ค้นหา "'.htmlspecialchars($search).'"' : '' ?></span>
        <?php if($filter === 'hidden'): ?>
        <span style="background:#f1f5f9;color:#64748b;padding:3px 10px;border-radius:20px;font-size:.75rem">
            <i class="fas fa-eye-slash me-1"></i>กำลังดูโกดังที่ซ่อนอยู่
        </span>
        <?php endif; ?>
    </div>

    <!-- Grid -->
    <div class="wh-grid mb-5">
        <?php if(empty($warehouses)): ?>
        <div class="empty-state">
            <i class="fas fa-<?= $filter==='hidden' ? 'eye-slash' : 'warehouse' ?>"></i>
            <div class="fw-semibold mb-1">
                <?= $filter==='hidden' ? 'ไม่มีโกดังที่ซ่อนอยู่' : 'ไม่พบโกดัง' ?>
            </div>
            <div style="font-size:.85rem">
                <a href="add_warehouse.php" class="text-warning">เพิ่มโกดังใหม่</a>
            </div>
        </div>
        <?php else: ?>
        <?php foreach($warehouses as $w):
            $hidden = ($w['is_hidden'] == 1);
        ?>
        <div class="wh-card <?= $hidden ? 'is-hidden' : '' ?>">
            <div class="wh-img-wrap">
                <img src="../assets/uploads/<?= htmlspecialchars($w['image']) ?>"
                     onerror="this.src='../assets/images/no-image.jpg'">

                <?php if($hidden): ?>
                <div class="hidden-overlay">
                    <span><i class="fas fa-eye-slash"></i> ซ่อนจากผู้ใช้</span>
                </div>
                <?php endif; ?>

                <span class="wh-status-badge <?= $hidden ? 'badge-hidden' : ($w['real_status']==='ว่าง' ? 'badge-ok' : 'badge-no') ?>">
                    <i class="fas fa-<?= $hidden ? 'eye-slash' : ($w['real_status']==='ว่าง' ? 'check' : 'times') ?> me-1"></i>
                    <?= $hidden ? 'ซ่อนอยู่' : $w['real_status'] ?>
                </span>
                <div class="wh-img-id"># <?= $w['warehouse_id'] ?></div>
            </div>
            <div class="wh-body">
                <div class="wh-name"><?= htmlspecialchars($w['warehouse_name']) ?></div>
                <div class="wh-meta">
                    <?php if(!empty($w['location'])): ?>
                    <div class="wh-meta-row">
                        <i class="fas fa-map-marker-alt"></i>
                        <?= htmlspecialchars($w['location']) ?>
                    </div>
                    <?php endif; ?>
                    <?php if(!empty($w['size'])): ?>
                    <div class="wh-meta-row">
                        <i class="fas fa-expand-arrows-alt"></i>
                        <?= htmlspecialchars($w['size']) ?>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="wh-price">
                    ฿<?= number_format($w['price']) ?>
                    <span>/ เดือน</span>
                </div>
                <div class="wh-actions">
                    <a href="edit_warehouse.php?id=<?= $w['warehouse_id'] ?>" class="btn-action btn-edit">
                        <i class="fas fa-pen"></i>แก้ไข
                    </a>
                    <a href="../public/warehouse_detail.php?id=<?= $w['warehouse_id'] ?>"
                       target="_blank" class="btn-action btn-view">
                        <i class="fas fa-eye"></i>ดู
                    </a>
                    <?php if($hidden): ?>
                    <button class="btn-action btn-show"
                            onclick="confirmToggle(<?= $w['warehouse_id'] ?>, '<?= htmlspecialchars($w['warehouse_name'], ENT_QUOTES) ?>', false)">
                        <i class="fas fa-eye"></i>แสดง
                    </button>
                    <?php else: ?>
                    <button class="btn-action btn-hide"
                            onclick="confirmToggle(<?= $w['warehouse_id'] ?>, '<?= htmlspecialchars($w['warehouse_name'], ENT_QUOTES) ?>', true)">
                        <i class="fas fa-eye-slash"></i>ซ่อน
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>

</div>

<!-- Modal: ยืนยันซ่อน / แสดง -->
<div class="modal fade" id="toggleModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:400px">
        <div class="modal-content shadow" style="border:none;border-radius:20px">
            <div class="modal-body p-4 text-center">
                <div id="modalIcon" style="width:56px;height:56px;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 16px"></div>
                <h5 class="fw-bold mb-1" id="modalTitle"></h5>
                <p class="text-muted mb-3" id="modalDesc" style="font-size:.88rem"></p>
                <div class="d-flex gap-2">
                    <button class="btn btn-outline-secondary flex-1" data-bs-dismiss="modal">ยกเลิก</button>
                    <a id="toggleConfirmBtn" href="#" class="btn flex-1 fw-semibold"></a>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
function confirmToggle(id, name, willHide) {
    const icon  = document.getElementById('modalIcon');
    const title = document.getElementById('modalTitle');
    const desc  = document.getElementById('modalDesc');
    const btn   = document.getElementById('toggleConfirmBtn');

    if(willHide){
        icon.style.background = '#f1f5f9';
        icon.innerHTML = '<i class="fas fa-eye-slash" style="color:#64748b;font-size:1.3rem"></i>';
        title.textContent = 'ซ่อนโกดัง';
        desc.textContent  = '"' + name + '" จะไม่แสดงในหน้าเว็บสำหรับผู้ใช้ แต่ยังคงอยู่ในระบบและแก้ไขได้ตามปกติ';
        btn.textContent   = 'ยืนยัน ซ่อนโกดัง';
        btn.className     = 'btn flex-1 fw-semibold btn-secondary';
    } else {
        icon.style.background = '#d1fae5';
        icon.innerHTML = '<i class="fas fa-eye" style="color:#16a34a;font-size:1.3rem"></i>';
        title.textContent = 'แสดงโกดัง';
        desc.textContent  = '"' + name + '" จะกลับมาแสดงในหน้าเว็บสำหรับผู้ใช้อีกครั้ง';
        btn.textContent   = 'ยืนยัน แสดงโกดัง';
        btn.className     = 'btn flex-1 fw-semibold btn-success';
    }

    btn.href = '?toggle_hide=' + id + '&filter=<?= $filter ?>&q=<?= urlencode($search) ?>';
    new bootstrap.Modal(document.getElementById('toggleModal')).show();
}
</script>
</body>
</html>