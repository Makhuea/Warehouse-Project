<?php
session_start();
include("../config/db.php");

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// ── POST: สร้างสัญญาใหม่ ──────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_contract'])) {
    $booking_id     = intval($_POST['booking_id']);
    $contract_start = $_POST['contract_start'];
    $contract_end   = $_POST['contract_end'];
    $monthly_rent   = floatval($_POST['monthly_rent']);
    $deposit        = floatval($_POST['deposit']);
    $other_fees     = floatval($_POST['other_fees'] ?? 0);
    $other_fees_note= $conn->real_escape_string($_POST['other_fees_note'] ?? '');
    $special_terms  = $conn->real_escape_string($_POST['special_terms'] ?? '');
    $tenant_name    = $conn->real_escape_string($_POST['tenant_name']);
    $tenant_phone   = $conn->real_escape_string($_POST['tenant_phone']);
    $tenant_email   = $conn->real_escape_string($_POST['tenant_email']);
    $tenant_address = $conn->real_escape_string($_POST['tenant_address'] ?? '');
    $tenant_id_card = $conn->real_escape_string($_POST['tenant_id_card'] ?? '');

    $d1 = new DateTime($contract_start);
    $d2 = new DateTime($contract_end);
    $months = ($d2->format('Y') - $d1->format('Y')) * 12 + ($d2->format('m') - $d1->format('m'));
    $months = max(1, $months);
    $total_amount = ($monthly_rent * $months) + $deposit + $other_fees;

    $contract_code = 'CT' . time();

    $sql = "INSERT INTO contracts
        (contract_code, booking_id, tenant_name, tenant_phone, tenant_email,
         tenant_address, tenant_id_card, contract_start, contract_end,
         monthly_rent, deposit, other_fees, other_fees_note,
         special_terms, total_amount, contract_status)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,'ใช้งาน')";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param('sisssssssdddssd',
        $contract_code, $booking_id,
        $tenant_name, $tenant_phone, $tenant_email,
        $tenant_address, $tenant_id_card,
        $contract_start, $contract_end,
        $monthly_rent, $deposit, $other_fees, $other_fees_note,
        $special_terms, $total_amount
    );

    if ($stmt->execute()) {
        $new_contract_id = $conn->insert_id;
        $conn->query("UPDATE bookings SET booking_status='ทำสัญญาแล้ว',
            start_date='$contract_start', end_date='$contract_end'
            WHERE booking_id=$booking_id");
        $conn->query("UPDATE warehouses w
            JOIN bookings b ON b.warehouse_id=w.warehouse_id
            SET w.status='ไม่ว่าง'
            WHERE b.booking_id=$booking_id");
        header("Location: contracts.php?success=created&cid=$new_contract_id");
        exit();
    }
}

// ── ดึง bookings ที่อนุมัติแล้ว (ยังไม่มีสัญญา) ──
$approved = $conn->query("
    SELECT b.*, w.warehouse_name, w.size, w.location, w.price,
           u.name AS user_name, u.email AS user_email
    FROM bookings b
    JOIN warehouses w ON b.warehouse_id = w.warehouse_id
    JOIN users u      ON b.user_id      = u.user_id
    WHERE b.booking_status = 'อนุมัติ'
    ORDER BY b.created_at DESC
")->fetch_all(MYSQLI_ASSOC);

// ── ดึงสัญญาทั้งหมด พร้อม booking_status เพื่อคำนวณ real status ──
$contracts = $conn->query("
    SELECT c.*, w.warehouse_name, w.location,
           b.booking_status,
           b.termination_reason, b.terminated_at, b.terminated_by
    FROM contracts c
    JOIN bookings b   ON c.booking_id  = b.booking_id
    JOIN warehouses w ON b.warehouse_id = w.warehouse_id
    ORDER BY c.created_at DESC
")->fetch_all(MYSQLI_ASSOC);

// ── นับ stats ──
$today = date('Y-m-d');
$stat_active     = 0;
$stat_expired    = 0;
$stat_terminated = 0;
foreach ($contracts as $c) {
    $bs = $c['booking_status'];
    if ($bs === 'ยกเลิกระหว่างสัญญา') {
        $stat_terminated++;
    } elseif ($c['contract_end'] < $today) {
        $stat_expired++;
    } else {
        $stat_active++;
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>จัดการสัญญาเช่า</title>
<link rel="shortcut icon" href="../assets/images/LOGO LLK.png">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/sidebar.css">
<style>
:root {
    --primary:#0f172a; --accent:#f4b860; --accent-d:#d4952a;
    --green:#16a34a; --red:#dc2626; --border:#e2e8f0;
    --bg:#f4f6f9; --surface:#fff; --muted:#64748b;
    --radius:14px; --shadow:0 2px 16px rgba(0,0,0,.07);
    --purple:#4c1d95; --purple-l:#ede9fe; --purple-b:#c4b5fd;
}
body { background:var(--bg); padding-top:70px; font-family:'Prompt',sans-serif; }

/* Stat cards */
.stat-card {
    background:var(--surface); border-radius:14px; padding:18px 20px;
    box-shadow:0 2px 12px rgba(0,0,0,.06); cursor:pointer;
    border:2px solid transparent; transition:.2s;
}
.stat-card:hover  { transform:translateY(-2px); box-shadow:0 6px 20px rgba(0,0,0,.1); }
.stat-card.active { border-color:currentColor; }
.stat-num   { font-size:1.8rem; font-weight:700; line-height:1; }
.stat-label { font-size:.8rem; color:#7a7e96; margin-top:4px; }

/* Section cards */
.section-card {
    background:var(--surface); border-radius:var(--radius);
    box-shadow:var(--shadow); border:1px solid var(--border);
    margin-bottom:20px; overflow:hidden;
}
.section-card .card-head {
    background:var(--primary); color:#fff; padding:13px 20px;
    display:flex; align-items:center; gap:10px;
    font-weight:600; font-size:.92rem;
}
.section-card .card-head i { color:var(--accent); }
.section-card .card-body-inner { padding:20px; }

/* Form */
.form-label { font-size:.82rem; font-weight:600; color:#374151; margin-bottom:4px; }
.form-control, .form-select {
    border:1.5px solid var(--border); border-radius:10px; font-size:.88rem;
    padding:9px 12px; font-family:'Prompt',sans-serif; transition:border .2s;
}
.form-control:focus, .form-select:focus {
    border-color:var(--accent); box-shadow:0 0 0 3px rgba(244,184,96,.15);
}

/* Warehouse preview */
.wh-preview {
    background:linear-gradient(135deg,#1a1a2e,#16213e); border-radius:12px;
    padding:18px; color:#fff; display:none; margin-top:12px;
}
.wh-preview.show  { display:block; }
.wh-preview .wh-name  { font-size:1.1rem; font-weight:700; color:var(--accent); }
.wh-preview .wh-meta  { font-size:.82rem; color:rgba(255,255,255,.6); margin-top:4px; }
.wh-preview .wh-price { font-size:1.3rem; font-weight:700; color:var(--accent); margin-top:8px; }

/* Total box */
.total-box {
    background:linear-gradient(135deg,#fffbeb,#fef3c7);
    border:1.5px solid #f4d48a; border-radius:12px; padding:18px 20px;
}
.total-box .total-row {
    display:flex; justify-content:space-between; font-size:.88rem;
    padding:5px 0; border-bottom:1px dashed #f4d48a;
}
.total-box .total-row:last-child { border-bottom:none; }
.total-box .grand-total {
    font-size:1.2rem; font-weight:700; color:var(--accent-d);
    margin-top:8px; padding-top:8px; border-top:2px solid var(--accent-d);
    display:flex; justify-content:space-between;
}

/* Submit */
.btn-create {
    background:var(--green); color:#fff; border:none; border-radius:12px;
    padding:13px 28px; font-family:'Prompt',sans-serif; font-weight:700;
    font-size:.95rem; cursor:pointer; transition:.2s;
    display:flex; align-items:center; gap:8px;
}
.btn-create:hover { background:#15803d; transform:translateY(-1px); }

/* Table */
.ct-table th { background:#f8f9fc; font-size:.8rem; font-weight:600; color:#4b5563; border-bottom:2px solid var(--border); }
.ct-table td { font-size:.85rem; vertical-align:middle; }

/* Status badges */
.badge-status {
    display:inline-flex; align-items:center; gap:4px;
    padding:3px 10px; border-radius:20px; font-size:.75rem; font-weight:600;
}
.badge-active     { background:#d1fae5; color:#065f46; }
.badge-expired    { background:#fee2e2; color:#991b1b; }
.badge-terminated { background:var(--purple-l); color:var(--purple); border:1px solid var(--purple-b); }

/* Action buttons */
.action-btn {
    width:30px; height:30px; border-radius:8px; border:none;
    display:inline-flex; align-items:center; justify-content:center;
    font-size:.8rem; cursor:pointer; transition:.15s; text-decoration:none;
}
.btn-pdf       { background:#fee2e2; color:#dc2626; }
.btn-pdf:hover { background:#fca5a5; color:#7f1d1d; }
.btn-view       { background:#e0e7ff; color:#3730a3; }
.btn-view:hover { background:#c7d2fe; }
.btn-terminate-view       { background:var(--purple-l); color:var(--purple); border:1px solid var(--purple-b); }
.btn-terminate-view:hover { background:var(--purple); color:#fff; }

.empty-state { text-align:center; padding:50px 20px; color:var(--muted); }
.empty-state i { font-size:2.5rem; margin-bottom:12px; display:block; color:#cbd5e1; }
.toast-fixed { position:fixed; top:80px; right:20px; z-index:9999; min-width:280px; }

/* Tabs */
.page-tabs {
    display:flex; gap:8px; margin-bottom:24px;
    background:var(--surface); border-radius:12px; padding:6px;
    box-shadow:var(--shadow); border:1px solid var(--border); width:fit-content;
}
.page-tab {
    padding:8px 20px; border-radius:8px; border:none; background:transparent;
    font-family:'Prompt',sans-serif; font-size:.88rem; color:var(--muted); cursor:pointer; transition:.2s;
}
.page-tab.active { background:var(--primary); color:#fff; font-weight:600; }

/* Filter pills */
.filter-pill {
    padding:5px 14px; border-radius:20px; border:1.5px solid var(--border);
    background:var(--surface); font-size:.8rem; cursor:pointer; transition:.2s;
    font-family:'Prompt',sans-serif; color:var(--muted);
}
.filter-pill:hover  { border-color:#94a3b8; }
.filter-pill.active { background:var(--primary); color:#fff; border-color:var(--primary); }
</style>
</head>
<body>
<?php include("includes/sidebar.php"); ?>

<!-- Toast -->
<?php if (isset($_GET['success'])): ?>
<div class="toast-fixed">
    <div class="alert alert-success shadow d-flex align-items-center gap-2 mb-0">
        <i class="fas fa-check-circle"></i>
        <?= $_GET['success'] === 'created' ? 'สร้างสัญญาสำเร็จแล้ว!' : 'ดำเนินการสำเร็จ' ?>
        <button class="btn-close ms-auto" onclick="this.parentElement.remove()"></button>
    </div>
</div>
<?php endif; ?>

<div class="container-fluid px-4">

    <!-- Header -->
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h4 class="mb-0 fw-bold">
            <i class="fas fa-file-contract text-warning me-2"></i>จัดการสัญญาเช่า
        </h4>
        <span class="text-muted" style="font-size:.85rem">
            <i class="fas fa-clock me-1"></i><?= date('d/m/Y H:i') ?>
        </span>
    </div>

    <!-- Stat cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="stat-card active" id="stat-all" style="color:#1e293b" onclick="filterTable('all', this)">
                <div class="stat-num"><?= count($contracts) ?></div>
                <div class="stat-label">สัญญาทั้งหมด</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card" id="stat-active" style="color:#16a34a" onclick="filterTable('active', this)">
                <div class="stat-num" style="color:#16a34a"><?= $stat_active ?></div>
                <div class="stat-label">ใช้งานอยู่</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card" id="stat-expired" style="color:#dc2626" onclick="filterTable('expired', this)">
                <div class="stat-num" style="color:#dc2626"><?= $stat_expired ?></div>
                <div class="stat-label">หมดอายุ</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card" id="stat-terminated" style="color:#4c1d95" onclick="filterTable('terminated', this)">
                <div class="stat-num" style="color:#4c1d95"><?= $stat_terminated ?></div>
                <div class="stat-label">ยกเลิกระหว่างสัญญา</div>
            </div>
        </div>
    </div>

    <!-- Tabs -->
    <div class="page-tabs">
        <button class="page-tab active" onclick="switchTab('create', this)">
            <i class="fas fa-plus me-1"></i>สร้างสัญญาใหม่
        </button>
        <button class="page-tab" onclick="switchTab('list', this)">
            <i class="fas fa-list me-1"></i>รายการสัญญา
            <span style="background:#e2e8f0;border-radius:20px;padding:1px 8px;font-size:.75rem;margin-left:4px">
                <?= count($contracts) ?>
            </span>
        </button>
    </div>

    <!-- ═══ TAB 1: สร้างสัญญา ═══ -->
    <div id="tab-create">
    <?php if (empty($approved)): ?>
    <div class="section-card">
        <div class="empty-state">
            <i class="fas fa-clipboard-check"></i>
            <p class="fw-semibold">ไม่มีคำขอที่อนุมัติแล้วรอสร้างสัญญา</p>
            <p style="font-size:.85rem">อนุมัติคำขอจองในหน้า <a href="bookings.php">จัดการคำขอจอง</a> ก่อน</p>
        </div>
    </div>
    <?php else: ?>

    <form method="POST">
    <input type="hidden" name="create_contract">

    <!-- เลือก Booking -->
    <div class="section-card">
        <div class="card-head"><i class="fas fa-warehouse"></i>เลือกคำขอจองที่อนุมัติแล้ว</div>
        <div class="card-body-inner">
            <label class="form-label">คำขอจอง <span class="text-danger">*</span></label>
            <select name="booking_id" id="bookingSelect" class="form-select" required onchange="loadBookingData(this)">
                <option value="">-- เลือกคำขอจอง --</option>
                <?php foreach ($approved as $b): ?>
                <option value="<?= $b['booking_id'] ?>"
                    data-name="<?= htmlspecialchars($b['user_name'],ENT_QUOTES) ?>"
                    data-phone="<?= htmlspecialchars($b['phone'],ENT_QUOTES) ?>"
                    data-email="<?= htmlspecialchars($b['user_email'],ENT_QUOTES) ?>"
                    data-wh="<?= htmlspecialchars($b['warehouse_name'],ENT_QUOTES) ?>"
                    data-size="<?= htmlspecialchars($b['size'],ENT_QUOTES) ?>"
                    data-loc="<?= htmlspecialchars($b['location'],ENT_QUOTES) ?>"
                    data-price="<?= $b['price'] ?>">
                    <?= htmlspecialchars($b['booking_code'] ?? 'BK'.$b['booking_id']) ?>
                    — <?= htmlspecialchars($b['user_name']) ?>
                    (<?= htmlspecialchars($b['warehouse_name']) ?>)
                </option>
                <?php endforeach; ?>
            </select>
            <div class="wh-preview" id="whPreview">
                <div class="wh-name" id="pvWh"></div>
                <div class="wh-meta" id="pvMeta"></div>
                <div class="wh-price" id="pvPrice"></div>
            </div>
        </div>
    </div>

    <div class="row g-3">
    <div class="col-lg-8">

        <!-- ส่วนที่ 1: ข้อมูลผู้เช่า -->
        <div class="section-card">
            <div class="card-head"><i class="fas fa-user"></i>ส่วนที่ 1 — ข้อมูลผู้เช่า</div>
            <div class="card-body-inner">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">ชื่อผู้เช่า <span class="text-danger">*</span></label>
                        <input type="text" name="tenant_name" id="f_name" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">เบอร์โทรศัพท์ <span class="text-danger">*</span></label>
                        <input type="text" name="tenant_phone" id="f_phone" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">อีเมล</label>
                        <input type="email" name="tenant_email" id="f_email" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">เลขบัตรประชาชน</label>
                        <input type="text" name="tenant_id_card" class="form-control" placeholder="1-xxxx-xxxxx-xx-x" maxlength="17">
                    </div>
                    <div class="col-12">
                        <label class="form-label">ที่อยู่</label>
                        <textarea name="tenant_address" class="form-control" rows="2" placeholder="ที่อยู่ปัจจุบัน"></textarea>
                    </div>
                </div>
            </div>
        </div>

        <!-- ส่วนที่ 2: ข้อมูลโกดัง -->
        <div class="section-card">
            <div class="card-head"><i class="fas fa-warehouse"></i>ส่วนที่ 2 — ข้อมูลโกดัง</div>
            <div class="card-body-inner">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">ชื่อโกดัง</label>
                        <input type="text" id="f_wh_name" class="form-control" readonly style="background:#f8fafc">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">ขนาด</label>
                        <input type="text" id="f_wh_size" class="form-control" readonly style="background:#f8fafc">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">ราคา/เดือน</label>
                        <input type="text" id="f_wh_price" class="form-control" readonly style="background:#f8fafc">
                    </div>
                    <div class="col-12">
                        <label class="form-label">ที่ตั้ง</label>
                        <input type="text" id="f_wh_loc" class="form-control" readonly style="background:#f8fafc">
                    </div>
                </div>
            </div>
        </div>

        <!-- ส่วนที่ 3: รายละเอียดสัญญา -->
        <div class="section-card">
            <div class="card-head"><i class="fas fa-file-alt"></i>ส่วนที่ 3 — รายละเอียดสัญญา</div>
            <div class="card-body-inner">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">📅 วันที่เริ่มสัญญา <span class="text-danger">*</span></label>
                        <input type="date" name="contract_start" id="f_start" class="form-control" required onchange="calcTotal()">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">📅 วันที่สิ้นสุดสัญญา <span class="text-danger">*</span></label>
                        <input type="date" name="contract_end" id="f_end" class="form-control" required onchange="calcTotal()">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">💰 ค่าเช่าต่อเดือน (บาท) <span class="text-danger">*</span></label>
                        <input type="number" name="monthly_rent" id="f_rent" class="form-control" required min="0" onchange="calcTotal()">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">💰 เงินประกัน (บาท)</label>
                        <input type="number" name="deposit" id="f_deposit" class="form-control" min="0" value="0" onchange="calcTotal()">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">💰 ค่าใช้จ่ายอื่นๆ (บาท)</label>
                        <input type="number" name="other_fees" id="f_other" class="form-control" min="0" value="0" onchange="calcTotal()">
                    </div>
                    <div class="col-12">
                        <label class="form-label">รายละเอียดค่าใช้จ่ายอื่นๆ</label>
                        <input type="text" name="other_fees_note" class="form-control" placeholder="เช่น ค่าน้ำ ค่าไฟ ฯลฯ">
                    </div>
                    <div class="col-12">
                        <label class="form-label">📌 เงื่อนไขพิเศษ</label>
                        <textarea name="special_terms" class="form-control" rows="3"
                            placeholder="ระบุเงื่อนไขพิเศษ เช่น ห้ามเก็บสารเคมี, ต้องทำความสะอาดก่อนออก ฯลฯ"></textarea>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- RIGHT: สรุป -->
    <div class="col-lg-4">
        <div class="section-card" style="position:sticky;top:80px">
            <div class="card-head"><i class="fas fa-calculator"></i>สรุปค่าใช้จ่าย</div>
            <div class="card-body-inner">
                <div class="total-box mb-4">
                    <div class="total-row">
                        <span>ระยะเวลาสัญญา</span>
                        <strong id="sum_months">— เดือน</strong>
                    </div>
                    <div class="total-row">
                        <span>ค่าเช่ารวม</span>
                        <strong id="sum_rent">฿0</strong>
                    </div>
                    <div class="total-row">
                        <span>เงินประกัน</span>
                        <strong id="sum_deposit">฿0</strong>
                    </div>
                    <div class="total-row">
                        <span>ค่าอื่นๆ</span>
                        <strong id="sum_other">฿0</strong>
                    </div>
                    <div class="grand-total">
                        <span>รวมทั้งหมด</span>
                        <span id="sum_total">฿0</span>
                    </div>
                </div>
                <button type="submit" class="btn-create w-100 justify-content-center">
                    <i class="fas fa-file-signature"></i>สร้างสัญญา
                </button>
                <div style="background:#f0fdf4;border-radius:10px;padding:12px;margin-top:12px;font-size:.78rem;color:#065f46">
                    <i class="fas fa-info-circle me-1"></i>
                    หลังสร้างสัญญา สถานะคำขอจองจะเปลี่ยนเป็น "ทำสัญญาแล้ว" อัตโนมัติ
                </div>
            </div>
        </div>
    </div>
    </div><!-- /row -->
    </form>

    <?php endif; ?>
    </div><!-- /tab-create -->

    <!-- ═══ TAB 2: รายการสัญญา ═══ -->
    <div id="tab-list" style="display:none">
        <div class="section-card">
            <div class="card-head">
                <i class="fas fa-list"></i>รายการสัญญาทั้งหมด (<?= count($contracts) ?>)
            </div>
            <div class="card-body-inner p-0">
            <?php if (empty($contracts)): ?>
            <div class="empty-state">
                <i class="fas fa-file-contract"></i>
                <p>ยังไม่มีสัญญา</p>
            </div>
            <?php else: ?>
            <div class="table-responsive">
            <table class="table ct-table mb-0" id="contractTable">
                <thead>
                    <tr>
                        <th class="ps-3">รหัสสัญญา</th>
                        <th>ผู้เช่า</th>
                        <th>โกดัง</th>
                        <th>เริ่ม</th>
                        <th>สิ้นสุด</th>
                        <th>ค่าเช่า/เดือน</th>
                        <th>รวม</th>
                        <th>สถานะ</th>
                        <th class="text-center">จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($contracts as $c):
                    $bs = $c['booking_status'];
                    // คำนวณ real status จาก booking_status + วันที่
                    if ($bs === 'ยกเลิกระหว่างสัญญา') {
                        $statusKey   = 'terminated';
                        $badgeClass  = 'badge-terminated';
                        $statusLabel = 'ยกเลิกระหว่างสัญญา';
                        $statusIcon  = 'fa-file-excel';
                    } elseif ($c['contract_end'] < $today) {
                        $statusKey   = 'expired';
                        $badgeClass  = 'badge-expired';
                        $statusLabel = 'หมดอายุ';
                        $statusIcon  = 'fa-clock';
                    } else {
                        $statusKey   = 'active';
                        $badgeClass  = 'badge-active';
                        $statusLabel = 'ใช้งานอยู่';
                        $statusIcon  = 'fa-check-circle';
                    }
                ?>
                <tr data-status="<?= $statusKey ?>">
                    <td class="ps-3">
                        <span style="font-family:monospace;font-size:.8rem;background:#f3f4f6;padding:2px 7px;border-radius:4px">
                            <?= htmlspecialchars($c['contract_code']) ?>
                        </span>
                    </td>
                    <td>
                        <div class="fw-semibold"><?= htmlspecialchars($c['tenant_name']) ?></div>
                        <div class="text-muted" style="font-size:.78rem"><?= htmlspecialchars($c['tenant_phone']) ?></div>
                    </td>
                    <td>
                        <div><?= htmlspecialchars($c['warehouse_name']) ?></div>
                        <div class="text-muted" style="font-size:.78rem"><?= htmlspecialchars($c['location'] ?? '') ?></div>
                    </td>
                    <td style="font-size:.83rem"><?= date('d/m/Y', strtotime($c['contract_start'])) ?></td>
                    <td style="font-size:.83rem">
                        <?= date('d/m/Y', strtotime($c['contract_end'])) ?>
                        <?php if($statusKey === 'terminated' && !empty($c['terminated_at'])): ?>
                        <div style="font-size:.72rem;color:#6d28d9;margin-top:2px">
                            <i class="fas fa-times-circle me-1"></i>ยกเลิก <?= date('d/m/Y', strtotime($c['terminated_at'])) ?>
                        </div>
                        <?php endif; ?>
                    </td>
                    <td>฿<?= number_format($c['monthly_rent'], 0) ?></td>
                    <td class="fw-semibold" style="color:#d97706">฿<?= number_format($c['total_amount'], 0) ?></td>
                    <td>
                        <span class="badge-status <?= $badgeClass ?>">
                            <i class="fas <?= $statusIcon ?>"></i>
                            <?= $statusLabel ?>
                        </span>
                    </td>
                    <td class="text-center">
                        <div class="d-flex gap-1 justify-content-center">
                            <a href="contract_detail.php?id=<?= $c['contract_id'] ?>"
                               class="action-btn <?= $statusKey==='terminated' ? 'btn-terminate-view' : 'btn-view' ?>"
                               title="ดูรายละเอียด">
                                <i class="fas fa-eye"></i>
                            </a>
                            <a href="contract_pdf.php?id=<?= $c['contract_id'] ?>"
                               class="action-btn btn-pdf" title="ดาวน์โหลด PDF" target="_blank">
                                <i class="fas fa-file-pdf"></i>
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
            <?php endif; ?>
            </div>
        </div>
    </div>

</div><!-- /container -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// ── Tab switcher ──
function switchTab(tab, el) {
    document.getElementById('tab-create').style.display = tab === 'create' ? 'block' : 'none';
    document.getElementById('tab-list').style.display   = tab === 'list'   ? 'block' : 'none';
    document.querySelectorAll('.page-tab').forEach(b => b.classList.remove('active'));
    el.classList.add('active');
}

// ── Filter table by status ──
function filterTable(status, el) {
    document.querySelectorAll('.stat-card').forEach(c => c.classList.remove('active'));
    el.classList.add('active');

    document.querySelectorAll('#contractTable tbody tr').forEach(row => {
        const show = (status === 'all') || (row.dataset.status === status);
        row.style.display = show ? '' : 'none';
    });

    // auto switch to list tab
    const listTab = document.querySelectorAll('.page-tab')[1];
    switchTab('list', listTab);
}

// ── Load booking data ──
function loadBookingData(sel) {
    const opt = sel.options[sel.selectedIndex];
    if (!opt.value) {
        document.getElementById('whPreview').classList.remove('show');
        return;
    }
    document.getElementById('f_name').value  = opt.dataset.name  || '';
    document.getElementById('f_phone').value = opt.dataset.phone || '';
    document.getElementById('f_email').value = opt.dataset.email || '';
    document.getElementById('f_wh_name').value  = opt.dataset.wh    || '';
    document.getElementById('f_wh_size').value  = opt.dataset.size  || '';
    document.getElementById('f_wh_loc').value   = opt.dataset.loc   || '';
    document.getElementById('f_wh_price').value = '฿' + Number(opt.dataset.price).toLocaleString() + ' / เดือน';
    document.getElementById('f_rent').value    = opt.dataset.price || 0;
    document.getElementById('f_deposit').value = (opt.dataset.price * 2) || 0;
    document.getElementById('pvWh').textContent    = opt.dataset.wh;
    document.getElementById('pvMeta').textContent  = opt.dataset.size + ' | ' + opt.dataset.loc;
    document.getElementById('pvPrice').textContent = '฿' + Number(opt.dataset.price).toLocaleString() + ' / เดือน';
    document.getElementById('whPreview').classList.add('show');
    calcTotal();
}

// ── คำนวณยอดรวม ──
function calcTotal() {
    const start   = document.getElementById('f_start').value;
    const end     = document.getElementById('f_end').value;
    const rent    = parseFloat(document.getElementById('f_rent').value)    || 0;
    const deposit = parseFloat(document.getElementById('f_deposit').value) || 0;
    const other   = parseFloat(document.getElementById('f_other').value)   || 0;
    let months = 0;
    if (start && end) {
        const d1 = new Date(start), d2 = new Date(end);
        months = (d2.getFullYear() - d1.getFullYear()) * 12 + (d2.getMonth() - d1.getMonth());
        months = Math.max(1, months);
    }
    const rentTotal = rent * months;
    const grand     = rentTotal + deposit + other;
    const fmt = n => '฿' + n.toLocaleString('th-TH', {minimumFractionDigits:0});
    document.getElementById('sum_months').textContent  = months ? months + ' เดือน' : '— เดือน';
    document.getElementById('sum_rent').textContent    = fmt(rentTotal);
    document.getElementById('sum_deposit').textContent = fmt(deposit);
    document.getElementById('sum_other').textContent   = fmt(other);
    document.getElementById('sum_total').textContent   = fmt(grand);
}

setTimeout(() => {
    document.querySelectorAll('.toast-fixed .alert').forEach(el => el.remove());
}, 4000);

<?php if (isset($_GET['cid'])): ?>
switchTab('list', document.querySelectorAll('.page-tab')[1]);
<?php endif; ?>
</script>
</body>
</html>