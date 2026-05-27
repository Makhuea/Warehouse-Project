<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

$contract_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$contract_id) {
    header("Location: contracts.php");
    exit();
}

$stmt = $conn->prepare("
    SELECT c.*,
           b.booking_code, b.start_date AS booking_start, b.end_date AS booking_end,
           b.total_days, b.total_price, b.booking_status, b.note,
           b.appointment_date, b.phone AS booking_phone,
           b.termination_reason, b.terminated_at, b.terminated_by,
           w.warehouse_name, w.size, w.location AS warehouse_location,
           w.price AS daily_price, w.image AS warehouse_image, w.warehouse_type
    FROM contracts c
    JOIN bookings b ON c.booking_id = b.booking_id
    JOIN warehouses w ON b.warehouse_id = w.warehouse_id
    WHERE c.contract_id = ?
");
$stmt->bind_param("i", $contract_id);
$stmt->execute();
$contract = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$contract) {
    header("Location: contracts.php");
    exit();
}

// ตรวจ termination columns (อาจยังไม่มีถ้า migration ยังไม่รัน)
if (!array_key_exists('termination_reason', $contract)) {
    $contract['termination_reason'] = null;
    $contract['terminated_at']      = null;
    $contract['terminated_by']      = null;
}

$isTerminated = ($contract['booking_status'] === 'ยกเลิกระหว่างสัญญา');

// คำนวณวันที่ — MySQL DATE เก็บ ค.ศ. เสมอ
function parseDate($s) {
    if (empty($s)) return null;
    try { return new DateTime($s); } catch(Exception $e) { return null; }
}
function fmtD($dt) { return $dt ? $dt->format('d/m/Y') : '-'; }

$today        = new DateTime();
$start_dt     = parseDate($contract['contract_start']);
$end_dt       = parseDate($contract['contract_end']);
$term_dt      = !empty($contract['terminated_at']) ? parseDate($contract['terminated_at']) : null;
$ref_end      = ($isTerminated && $term_dt) ? $term_dt : $today;

$days_total   = ($start_dt && $end_dt)  ? (int)$start_dt->diff($end_dt)->days  : 0;
$days_remain  = ($end_dt && !$isTerminated && $today < $end_dt) ? (int)$today->diff($end_dt)->days : 0;
$days_used    = ($start_dt && $isTerminated && $term_dt) ? (int)$start_dt->diff($term_dt)->days : null;
$is_expired   = (!$isTerminated && $end_dt && $today > $end_dt);
$progress     = $days_total > 0
    ? min(100, round(( ($isTerminated ? ($days_used ?? 0) : ($days_total - $days_remain)) / $days_total) * 100))
    : 100;

// Thai month names
$months = ['','มกราคม','กุมภาพันธ์','มีนาคม','เมษายน','พฤษภาคม','มิถุนายน',
           'กรกฎาคม','สิงหาคม','กันยายน','ตุลาคม','พฤศจิกายน','ธันวาคม'];
function thaiDate($dt, $months) {
    if (!$dt) return '-';
    return $dt->format('d') . ' ' . $months[(int)$dt->format('n')] . ' พ.ศ. ' . ($dt->format('Y') + 543);
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>สัญญา <?= htmlspecialchars($contract['contract_code']) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&family=Sarabun:wght@300;400;500;600&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/sidebar.css">
<style>
:root {
    --primary:#0f172a; --accent:#f4b860; --accent-d:#d4952a;
    --success:#16a34a; --danger:#dc2626; --warning:#d97706;
    --border:#e2e8f0; --bg:#f1f5f9; --surface:#fff; --muted:#64748b;
    --purple:#4c1d95; --purple-l:#ede9fe; --purple-b:#c4b5fd;
}
* { font-family:'Sarabun',sans-serif; }
h1,h2,h3,h4,h5,h6,.font-prompt { font-family:'Prompt',sans-serif; }
body { background:var(--bg); }

/* Page header */
.page-header {
    color:#fff; padding:2rem 2rem 1.5rem; border-radius:16px;
    margin-bottom:1.5rem; position:relative; overflow:hidden;
}
.page-header.active-header   { background:linear-gradient(135deg,var(--primary) 0%,#1e293b 100%); }
.page-header.expired-header  { background:linear-gradient(135deg,#1e293b 0%,#374151 100%); }
.page-header.term-header     { background:linear-gradient(135deg,#2d1b69 0%,#4c1d95 100%); }
.page-header::before {
    content:''; position:absolute; top:-40px; right:-40px;
    width:200px; height:200px; background:rgba(244,184,96,.08); border-radius:50%;
}
.contract-code-badge {
    background:var(--accent); color:var(--primary);
    font-family:'Prompt',sans-serif; font-weight:700; font-size:1.1rem;
    padding:.4rem 1.2rem; border-radius:30px; display:inline-block; margin-bottom:.75rem;
}
.status-badge {
    display:inline-flex; align-items:center; gap:.4rem;
    padding:.35rem 1rem; border-radius:30px;
    font-family:'Prompt',sans-serif; font-weight:600; font-size:.85rem;
}
.status-active     { background:#dcfce7; color:var(--success); }
.status-expired    { background:#fee2e2; color:var(--danger); }
.status-terminated { background:#ede9fe; color:#4c1d95; border:1px solid #c4b5fd; }

/* Termination reason box */
.reason-box {
    background:#faf5ff; border:2px solid #c4b5fd;
    border-left:5px solid #6d28d9; border-radius:12px; padding:20px 22px;
    margin-bottom:1rem;
}
.reason-box .reason-title {
    font-family:'Prompt',sans-serif; font-weight:700;
    color:#4c1d95; font-size:1rem; margin-bottom:10px;
    display:flex; align-items:center; gap:8px;
}
.reason-box .reason-text {
    font-size:.95rem; color:#1e1b4b; line-height:1.8;
    background:#fff; border-radius:8px; padding:12px 16px; border:1px solid #ddd6fe;
}
.reason-meta {
    display:flex; gap:20px; flex-wrap:wrap;
    margin-top:12px; font-size:.8rem; color:#6d28d9;
}
.reason-meta span { display:flex; align-items:center; gap:5px; }

/* Cards */
.info-card {
    background:var(--surface); border-radius:14px; border:1px solid var(--border);
    overflow:hidden; height:100%; box-shadow:0 1px 6px rgba(0,0,0,.05); transition:box-shadow .2s;
}
.info-card:hover { box-shadow:0 4px 18px rgba(0,0,0,.09); }
.card-header-custom {
    background:var(--bg); border-bottom:1px solid var(--border);
    padding:1rem 1.4rem; display:flex; align-items:center; gap:.6rem;
}
.card-header-custom .icon-wrap {
    width:36px; height:36px; background:var(--primary); color:var(--accent);
    border-radius:9px; display:flex; align-items:center; justify-content:center;
    font-size:.9rem; flex-shrink:0;
}
.card-header-custom .icon-wrap.purple { background:var(--purple); color:#ede9fe; }
.card-header-custom h6 { margin:0; font-family:'Prompt',sans-serif; font-weight:600; font-size:.95rem; color:var(--primary); }
.card-body-custom { padding:1.25rem 1.4rem; }

/* Info rows */
.info-row {
    display:flex; align-items:flex-start; padding:.55rem 0;
    border-bottom:1px dashed var(--border); gap:1rem;
}
.info-row:last-child { border-bottom:none; }
.info-label { width:140px; flex-shrink:0; font-size:.82rem; color:var(--muted); font-weight:500; }
.info-value { flex:1; font-size:.9rem; color:var(--primary); font-weight:500; }

/* Progress */
.contract-progress-wrap { padding:1.25rem 1.4rem; }
.progress-label { display:flex; justify-content:space-between; font-size:.82rem; color:var(--muted); margin-bottom:.5rem; }
.progress-track { height:10px; border-radius:30px; background:var(--bg); overflow:hidden; }
.progress-bar-gold   { height:100%; border-radius:30px; background:linear-gradient(90deg,var(--accent),var(--accent-d)); transition:width .8s ease; }
.progress-bar-purple { height:100%; border-radius:30px; background:linear-gradient(90deg,#7c3aed,#4c1d95); transition:width .8s ease; }
.progress-bar-grey   { height:100%; border-radius:30px; background:#94a3b8; transition:width .8s ease; }

/* Summary boxes */
.summary-box { background:var(--bg); border-radius:12px; padding:1rem 1.2rem; border:1px solid var(--border); text-align:center; }
.summary-box .amount { font-family:'Prompt',sans-serif; font-size:1.4rem; font-weight:700; color:var(--primary); }
.summary-box .label  { font-size:.78rem; color:var(--muted); margin-top:.1rem; }
.summary-box.highlight          { background:var(--primary); border-color:var(--primary); }
.summary-box.highlight .amount  { color:var(--accent); }
.summary-box.highlight .label   { color:rgba(255,255,255,.6); }
.summary-box.terminated-box     { background:linear-gradient(135deg,#2d1b69,#4c1d95); border-color:#6d28d9; }
.summary-box.terminated-box .amount { color:#ede9fe; }
.summary-box.terminated-box .label  { color:rgba(237,233,254,.6); }

/* Warehouse */
.warehouse-preview { border-radius:12px; overflow:hidden; border:1px solid var(--border); }
.warehouse-preview img { width:100%; height:160px; object-fit:cover; }
.wh-badge { display:inline-block; background:#fef9c3; color:#92400e; font-size:.75rem; font-weight:600; padding:.2rem .6rem; border-radius:20px; margin-bottom:.4rem; }

/* Timeline */
.timeline { position:relative; padding-left:2rem; }
.timeline::before { content:''; position:absolute; left:.6rem; top:0; bottom:0; width:2px; background:var(--border); }
.tl-item { position:relative; margin-bottom:1.2rem; }
.tl-dot { position:absolute; left:-1.5rem; top:.25rem; width:14px; height:14px; border-radius:50%; border:2px solid var(--accent); background:var(--surface); }
.tl-dot.filled     { background:var(--accent); }
.tl-dot.terminated { border-color:#6d28d9; background:#6d28d9; }
.tl-title { font-weight:600; font-size:.88rem; color:var(--primary); }
.tl-date  { font-size:.78rem; color:var(--muted); }

/* Action buttons */
.btn-action { border-radius:10px; padding:.55rem 1.2rem; font-family:'Prompt',sans-serif; font-weight:500; font-size:.88rem; display:inline-flex; align-items:center; gap:.5rem; transition:all .2s; }
.btn-pdf  { background:var(--danger); color:#fff; border:none; }
.btn-pdf:hover  { background:#b91c1c; color:#fff; transform:translateY(-1px); }
.btn-back { background:var(--bg); color:var(--primary); border:1px solid var(--border); }
.btn-back:hover { background:var(--border); }
.btn-edit { background:var(--primary); color:var(--accent); border:none; }
.btn-edit:hover { background:#1e293b; color:var(--accent); transform:translateY(-1px); }

.terms-box { background:#fffbeb; border:1px solid #fde68a; border-radius:10px; padding:1rem 1.2rem; font-size:.88rem; color:#78350f; line-height:1.7; }
.id-card-display { font-family:monospace; font-size:1rem; letter-spacing:2px; color:var(--primary); font-weight:600; }
</style>
</head>
<body>
<div class="wrapper d-flex">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main-content flex-grow-1 p-4">

        <!-- Page Header -->
        <div class="page-header <?= $isTerminated ? 'term-header' : ($is_expired ? 'expired-header' : 'active-header') ?>">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                <div>
                    <div class="contract-code-badge">
                        <i class="fas fa-file-contract me-1"></i>
                        <?= htmlspecialchars($contract['contract_code']) ?>
                    </div>
                    <h4 class="font-prompt mb-1 text-white">รายละเอียดสัญญาเช่าโกดัง</h4>
                    <p class="mb-0 text-white-50 small">
                        <i class="fas fa-building me-1"></i>
                        <?= htmlspecialchars($contract['warehouse_name']) ?> &nbsp;|&nbsp;
                        <i class="fas fa-clock me-1"></i>
                        สร้างเมื่อ <?= date('d/m/Y H:i', strtotime($contract['created_at'])) ?>
                        <?php if($isTerminated && !empty($contract['terminated_at'])): ?>
                        &nbsp;|&nbsp;<i class="fas fa-times-circle me-1"></i>
                        ยกเลิกเมื่อ <?= date('d/m/Y H:i', strtotime($contract['terminated_at'])) ?>
                        <?php endif; ?>
                    </p>
                </div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <?php if($isTerminated): ?>
                    <span class="status-badge status-terminated">
                        <i class="fas fa-file-excel"></i> ยกเลิกระหว่างสัญญา
                    </span>
                    <?php elseif($is_expired): ?>
                    <span class="status-badge status-expired">
                        <i class="fas fa-times-circle"></i> หมดอายุ
                    </span>
                    <?php else: ?>
                    <span class="status-badge status-active">
                        <i class="fas fa-check-circle"></i> ใช้งานอยู่
                    </span>
                    <?php endif; ?>
                    <a href="contracts.php" class="btn btn-action btn-back">
                        <i class="fas fa-arrow-left"></i> กลับ
                    </a>
                    <a href="contract_pdf.php?id=<?= $contract_id ?>" target="_blank" class="btn btn-action btn-pdf">
                        <i class="fas fa-file-pdf"></i> Export PDF
                    </a>
                </div>
            </div>
        </div>

        <?php if($isTerminated): ?>
        <!-- ═══ REASON BOX ═══ -->
        <div class="reason-box">
            <div class="reason-title">
                <i class="fas fa-exclamation-circle" style="color:#6d28d9"></i>
                สาเหตุการยกเลิกสัญญา
            </div>
            <div class="reason-text">
                <?= !empty($contract['termination_reason'])
                    ? nl2br(htmlspecialchars($contract['termination_reason']))
                    : '<span style="color:#9ca3af;font-style:italic">ไม่ได้ระบุสาเหตุ</span>' ?>
            </div>
            <div class="reason-meta">
                <?php if(!empty($contract['terminated_by'])): ?>
                <span><i class="fas fa-user-shield"></i> ดำเนินการโดย: <strong><?= htmlspecialchars($contract['terminated_by']) ?></strong></span>
                <?php endif; ?>
                <?php if(!empty($contract['terminated_at'])): ?>
                <span><i class="fas fa-calendar-times"></i> วันที่ยกเลิก: <strong><?= date('d/m/Y เวลา H:i น.', strtotime($contract['terminated_at'])) ?></strong></span>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Progress Bar -->
        <div class="info-card mb-3">
            <div class="contract-progress-wrap">
                <div class="progress-label">
                    <span class="fw-600">
                        <i class="fas fa-calendar-alt me-1" style="color:<?= $isTerminated ? '#6d28d9' : 'var(--accent)' ?>"></i>
                        <?= $isTerminated ? 'ระยะสัญญาที่ใช้ไปก่อนยกเลิก' : 'ระยะเวลาสัญญา' ?>
                    </span>
                    <span>
                        <?php if($isTerminated): ?>
                            ใช้ไป <strong><?= number_format($days_used ?? 0) ?></strong> จาก <?= number_format($days_total) ?> วัน (<?= $progress ?>%)
                        <?php elseif($is_expired): ?>
                            <span class="text-danger fw-bold">หมดอายุแล้ว</span>
                        <?php else: ?>
                            เหลือ <strong><?= number_format($days_remain) ?></strong> วัน จากทั้งหมด <?= number_format($days_total) ?> วัน
                        <?php endif; ?>
                    </span>
                </div>
                <div class="progress-track">
                    <div class="<?= $isTerminated ? 'progress-bar-purple' : ($is_expired ? 'progress-bar-grey' : 'progress-bar-gold') ?>" style="width:<?= $progress ?>%"></div>
                </div>
                <div class="d-flex justify-content-between mt-2" style="font-size:.8rem;color:var(--muted)">
                    <span><i class="fas fa-play me-1"></i><?= fmtD($start_dt) ?></span>
                    <?php if($isTerminated && $term_dt): ?>
                    <span style="color:#6d28d9;font-weight:600"><i class="fas fa-times-circle me-1"></i>ยกเลิก <?= fmtD($term_dt) ?></span>
                    <?php else: ?>
                    <span><?= $progress ?>% ผ่านไปแล้ว</span>
                    <?php endif; ?>
                    <span><?= fmtD($end_dt) ?><i class="fas fa-flag ms-1"></i></span>
                </div>
            </div>
        </div>

        <!-- Summary Boxes -->
        <div class="row g-3 mb-3">
            <div class="col-6 col-md-3">
                <div class="summary-box">
                    <div class="amount"><?= number_format($contract['monthly_rent'], 0) ?></div>
                    <div class="label">ค่าเช่า/เดือน (บาท)</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="summary-box">
                    <div class="amount"><?= number_format($contract['deposit'], 0) ?></div>
                    <div class="label">เงินมัดจำ (บาท)</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="summary-box">
                    <div class="amount"><?= $isTerminated ? number_format($days_used ?? 0) : number_format($contract['other_fees'], 0) ?></div>
                    <div class="label"><?= $isTerminated ? 'วันที่ใช้จริง' : 'ค่าใช้จ่ายอื่น (บาท)' ?></div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="summary-box <?= $isTerminated ? 'terminated-box' : 'highlight' ?>">
                    <div class="amount"><?= number_format($contract['total_amount'], 0) ?></div>
                    <div class="label">ยอดรวมทั้งหมด (บาท)</div>
                </div>
            </div>
        </div>

        <div class="row g-3">
            <!-- ข้อมูลผู้เช่า -->
            <div class="col-lg-6">
                <div class="info-card">
                    <div class="card-header-custom">
                        <div class="icon-wrap"><i class="fas fa-user"></i></div>
                        <h6>ข้อมูลผู้เช่า</h6>
                    </div>
                    <div class="card-body-custom">
                        <div class="info-row">
                            <div class="info-label">ชื่อ-นามสกุล</div>
                            <div class="info-value"><?= htmlspecialchars($contract['tenant_name']) ?></div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">เลขบัตรประชาชน</div>
                            <div class="info-value">
                                <span class="id-card-display">
                                    <?php
                                    $id = $contract['tenant_id_card'];
                                    if (strlen($id) == 13)
                                        echo substr($id,0,1).'-'.substr($id,1,4).'-'.substr($id,5,5).'-'.substr($id,10,2).'-'.substr($id,12,1);
                                    else echo htmlspecialchars($id);
                                    ?>
                                </span>
                            </div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">เบอร์โทรศัพท์</div>
                            <div class="info-value">
                                <i class="fas fa-phone me-1" style="color:var(--muted);font-size:.8rem"></i>
                                <?= htmlspecialchars($contract['tenant_phone']) ?>
                            </div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">อีเมล</div>
                            <div class="info-value">
                                <i class="fas fa-envelope me-1" style="color:var(--muted);font-size:.8rem"></i>
                                <?= htmlspecialchars($contract['tenant_email']) ?>
                            </div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">ที่อยู่</div>
                            <div class="info-value" style="line-height:1.6"><?= nl2br(htmlspecialchars($contract['tenant_address'])) ?></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ข้อมูลสัญญา -->
            <div class="col-lg-6">
                <div class="info-card">
                    <div class="card-header-custom">
                        <div class="icon-wrap <?= $isTerminated ? 'purple' : '' ?>">
                            <i class="fas fa-file-contract"></i>
                        </div>
                        <h6>ข้อมูลสัญญา</h6>
                    </div>
                    <div class="card-body-custom">
                        <div class="info-row">
                            <div class="info-label">รหัสสัญญา</div>
                            <div class="info-value"><strong><?= htmlspecialchars($contract['contract_code']) ?></strong></div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">รหัสคำขอ</div>
                            <div class="info-value">
                                <span style="background:var(--bg);padding:.2rem .6rem;border-radius:6px;font-size:.85rem">
                                    <?= htmlspecialchars($contract['booking_code']) ?>
                                </span>
                            </div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">วันที่เริ่มสัญญา</div>
                            <div class="info-value">
                                <i class="fas fa-calendar-plus me-1 text-success" style="font-size:.8rem"></i>
                                <?= thaiDate($start_dt, $months) ?>
                            </div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">วันที่สิ้นสุด</div>
                            <div class="info-value">
                                <i class="fas fa-calendar-minus me-1 text-danger" style="font-size:.8rem"></i>
                                <?= thaiDate($end_dt, $months) ?>
                            </div>
                        </div>
                        <?php if($isTerminated && $term_dt): ?>
                        <div class="info-row">
                            <div class="info-label">วันที่ยกเลิก</div>
                            <div class="info-value" style="color:#6d28d9;font-weight:700">
                                <i class="fas fa-calendar-times me-1"></i>
                                <?= date('d/m/Y H:i', strtotime($contract['terminated_at'])) ?>
                            </div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">ดำเนินการโดย</div>
                            <div class="info-value">
                                <i class="fas fa-user-shield me-1 text-muted" style="font-size:.8rem"></i>
                                <?= htmlspecialchars($contract['terminated_by'] ?? 'Admin') ?>
                            </div>
                        </div>
                        <?php endif; ?>
                        <div class="info-row">
                            <div class="info-label">ระยะสัญญา</div>
                            <div class="info-value"><strong><?= number_format($days_total) ?></strong> วัน</div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">สถานะสัญญา</div>
                            <div class="info-value">
                                <?php if($isTerminated): ?>
                                <span class="status-badge status-terminated" style="font-size:.8rem;padding:.2rem .7rem">ยกเลิกระหว่างสัญญา</span>
                                <?php elseif($is_expired): ?>
                                <span class="status-badge status-expired" style="font-size:.8rem;padding:.2rem .7rem">หมดอายุ</span>
                                <?php else: ?>
                                <span class="status-badge status-active" style="font-size:.8rem;padding:.2rem .7rem">ใช้งานอยู่</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- โกดัง -->
            <div class="col-lg-4">
                <div class="info-card">
                    <div class="card-header-custom">
                        <div class="icon-wrap"><i class="fas fa-warehouse"></i></div>
                        <h6>โกดังที่เช่า</h6>
                    </div>
                    <div class="warehouse-preview" style="position:relative">
                        <?php if(!empty($contract['warehouse_image'])): ?>
                        <img src="../assets/uploads/<?= htmlspecialchars($contract['warehouse_image']) ?>"
                             alt="<?= htmlspecialchars($contract['warehouse_name']) ?>"
                             onerror="this.src='../assets/images/warehouse-placeholder.jpg'">
                        <?php else: ?>
                        <div style="height:160px;background:var(--bg);display:flex;align-items:center;justify-content:center;color:var(--muted)">
                            <i class="fas fa-warehouse fa-2x"></i>
                        </div>
                        <?php endif; ?>
                        <?php if($isTerminated): ?>
                        <div style="position:absolute;top:10px;left:10px;background:#dcfce7;color:#15803d;border:1.5px solid #86efac;border-radius:20px;padding:3px 12px;font-size:.75rem;font-weight:700">
                            <span style="width:7px;height:7px;background:#16a34a;border-radius:50%;display:inline-block;margin-right:5px;animation:pulse 1.5s infinite"></span>
                            ว่าง — พร้อมเช่าใหม่
                        </div>
                        <?php endif; ?>
                        <div class="wh-info" style="padding:1rem">
                            <?php if(!empty($contract['warehouse_type'])): ?>
                            <div class="wh-badge"><i class="fas fa-tag me-1"></i><?= htmlspecialchars($contract['warehouse_type']) ?></div>
                            <?php else: ?>
                            <div class="wh-badge"><i class="fas fa-tag me-1"></i><?= htmlspecialchars($contract['size']) ?></div>
                            <?php endif; ?>
                            <div class="fw-bold" style="font-family:'Prompt',sans-serif"><?= htmlspecialchars($contract['warehouse_name']) ?></div>
                            <div class="text-muted small mt-1">
                                <i class="fas fa-map-marker-alt me-1"></i><?= htmlspecialchars($contract['warehouse_location']) ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- การเงิน -->
            <div class="col-lg-4">
                <div class="info-card">
                    <div class="card-header-custom">
                        <div class="icon-wrap"><i class="fas fa-coins"></i></div>
                        <h6>รายละเอียดการเงิน</h6>
                    </div>
                    <div class="card-body-custom">
                        <div class="info-row">
                            <div class="info-label">ค่าเช่ารายเดือน</div>
                            <div class="info-value fw-bold"><?= number_format($contract['monthly_rent'], 2) ?> บาท</div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">เงินมัดจำ</div>
                            <div class="info-value"><?= number_format($contract['deposit'], 2) ?> บาท</div>
                        </div>
                        <?php if($contract['other_fees'] > 0): ?>
                        <div class="info-row">
                            <div class="info-label">ค่าใช้จ่ายอื่น</div>
                            <div class="info-value">
                                <?= number_format($contract['other_fees'], 2) ?> บาท
                                <?php if(!empty($contract['other_fees_note'])): ?>
                                <div class="text-muted" style="font-size:.78rem">(<?= htmlspecialchars($contract['other_fees_note']) ?>)</div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                        <div class="info-row" style="border-top:2px solid var(--accent);margin-top:.3rem;padding-top:.7rem">
                            <div class="info-label" style="color:var(--primary);font-weight:700">ยอดรวม</div>
                            <div class="info-value" style="color:var(--primary);font-size:1.1rem;font-weight:700;font-family:'Prompt',sans-serif">
                                <?= number_format($contract['total_amount'], 2) ?> บาท
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Timeline -->
            <div class="col-lg-4">
                <div class="info-card">
                    <div class="card-header-custom">
                        <div class="icon-wrap"><i class="fas fa-history"></i></div>
                        <h6>ไทม์ไลน์</h6>
                    </div>
                    <div class="card-body-custom">
                        <div class="timeline">
                            <div class="tl-item">
                                <div class="tl-dot filled"></div>
                                <div class="tl-title">ส่งคำขอเช่า</div>
                                <div class="tl-date"><?= date('d/m/Y', strtotime($contract['created_at'])) ?></div>
                            </div>
                            <div class="tl-item">
                                <div class="tl-dot filled"></div>
                                <div class="tl-title">อนุมัติคำขอ</div>
                                <div class="tl-date">รหัส: <?= htmlspecialchars($contract['booking_code']) ?></div>
                            </div>
                            <div class="tl-item">
                                <div class="tl-dot filled"></div>
                                <div class="tl-title">ทำสัญญาแล้ว</div>
                                <div class="tl-date">
                                    <?= htmlspecialchars($contract['contract_code']) ?><br>
                                    <?= fmtD($start_dt) ?> – <?= fmtD($end_dt) ?>
                                </div>
                            </div>
                            <?php if($isTerminated && $term_dt): ?>
                            <div class="tl-item">
                                <div class="tl-dot terminated"></div>
                                <div class="tl-title" style="color:#6d28d9">
                                    <i class="fas fa-times-circle me-1"></i>ยกเลิกสัญญา
                                </div>
                                <div class="tl-date" style="color:#6d28d9;font-weight:600">
                                    <?= date('d/m/Y H:i', strtotime($contract['terminated_at'])) ?>
                                </div>
                            </div>
                            <?php else: ?>
                            <div class="tl-item">
                                <div class="tl-dot <?= $is_expired ? 'filled' : '' ?>"></div>
                                <div class="tl-title" style="color:<?= $is_expired ? 'var(--danger)' : 'var(--muted)' ?>">
                                    <?= $is_expired ? 'สัญญาหมดอายุ' : 'สัญญาสิ้นสุด (กำหนด)' ?>
                                </div>
                                <div class="tl-date"><?= fmtD($end_dt) ?></div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- เงื่อนไขพิเศษ -->
            <?php if(!empty($contract['special_terms'])): ?>
            <div class="col-12">
                <div class="info-card">
                    <div class="card-header-custom">
                        <div class="icon-wrap"><i class="fas fa-clipboard-list"></i></div>
                        <h6>เงื่อนไขพิเศษ</h6>
                    </div>
                    <div class="card-body-custom">
                        <div class="terms-box">
                            <i class="fas fa-exclamation-triangle me-2" style="color:var(--warning)"></i>
                            <?= nl2br(htmlspecialchars($contract['special_terms'])) ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

        </div><!-- end row -->

        <!-- Bottom actions -->
        <div class="d-flex gap-2 mt-4 flex-wrap">
            <a href="contracts.php" class="btn btn-action btn-back">
                <i class="fas fa-arrow-left"></i> กลับรายการสัญญา
            </a>
            <a href="contract_pdf.php?id=<?= $contract_id ?>" target="_blank" class="btn btn-action btn-pdf">
                <i class="fas fa-file-pdf"></i> Export PDF
            </a>
            <a href="bookings.php" class="btn btn-action btn-edit">
                <i class="fas fa-list"></i> ดูรายการจอง
            </a>
        </div>

    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<style>
@keyframes pulse { 0%,100%{opacity:1} 50%{opacity:.4} }
</style>
</body>
</html>