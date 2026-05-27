<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

$booking_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$booking_id) {
    header("Location: bookings.php");
    exit();
}

// ดึงข้อมูล booking + contract + warehouse + user
// ไม่กรอง booking_status เพื่อรองรับทั้ง enum เก่าและใหม่
$stmt = $conn->prepare("
    SELECT b.*,
           u.name AS user_name, u.email AS user_email,
           w.warehouse_name, w.location AS warehouse_location,
           w.size AS warehouse_size, w.price AS warehouse_price,
           w.image AS warehouse_image, w.warehouse_type,
           c.contract_id, c.contract_code, c.contract_start, c.contract_end,
           c.monthly_rent, c.deposit, c.other_fees, c.total_amount,
           c.tenant_name, c.tenant_phone, c.tenant_address
    FROM bookings b
    JOIN warehouses w ON b.warehouse_id = w.warehouse_id
    JOIN users u      ON b.user_id      = u.user_id
    LEFT JOIN contracts c ON c.booking_id = b.booking_id
    WHERE b.booking_id = ?
    LIMIT 1
");
$stmt->bind_param("i", $booking_id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$data) {
    header("Location: bookings.php");
    exit();
}

// ถ้า column termination_reason / terminated_at ยังไม่มีใน DB (migration ยังไม่รัน)
// ให้ fallback ไปใช้ note แทน
if (!array_key_exists('termination_reason', $data)) {
    $data['termination_reason'] = $data['note'] ?? null;
    $data['terminated_at']      = $data['created_at'] ?? null;
    $data['terminated_by']      = null;
}

// คำนวณระยะเวลาสัญญาที่ใช้ไป
// contract_start/end ใน DB เป็น ค.ศ. (MySQL DATE เก็บ ค.ศ. เสมอ)
// ที่แสดง พ.ศ. คือแค่การ format display เท่านั้น ไม่ใช่ค่าใน DB
function parseDbDate($dateStr) {
    if (empty($dateStr)) return null;
    try {
        return new DateTime($dateStr); // MySQL DATE เป็น ค.ศ. เสมอ
    } catch (Exception $e) { return null; }
}

$terminated_at  = !empty($data['terminated_at'])  ? new DateTime($data['terminated_at']) : new DateTime();
$contract_start = parseDbDate($data['contract_start'] ?? null);
$contract_end   = parseDbDate($data['contract_end']   ?? null);

$days_used  = $contract_start ? (int)$contract_start->diff($terminated_at)->days : null;
$days_total = ($contract_start && $contract_end) ? (int)$contract_start->diff($contract_end)->days : null;
$progress   = ($days_total && $days_used !== null && $days_total > 0)
              ? min(100, round(($days_used / $days_total) * 100)) : 0;

// helper แสดงวันที่แบบ dd/mm/YYYY (ค.ศ.) — ไม่บวก 543
function fmtDate($dt) {
    return $dt ? $dt->format('d/m/Y') : '-';
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>รายละเอียดการยกเลิกสัญญา #<?= $booking_id ?></title>
<link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&family=Sarabun:wght@300;400;500;600&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/sidebar.css">
<style>
:root {
    --primary:#0f172a; --accent:#f4b860; --accent-d:#d4952a;
    --border:#e2e8f0; --bg:#f1f5f9; --surface:#fff; --muted:#64748b;
    --purple:#4c1d95; --purple-l:#ede9fe; --purple-b:#c4b5fd;
}
* { font-family:'Sarabun',sans-serif; }
h1,h2,h3,h4,h5,h6,.font-prompt { font-family:'Prompt',sans-serif; }
body { background:var(--bg); }

/* Page header — สีม่วงบอกสถานะยกเลิก */
.page-header {
    background: linear-gradient(135deg, #2d1b69 0%, #4c1d95 100%);
    color: #fff; padding: 2rem 2rem 1.5rem; border-radius: 16px;
    margin-bottom: 1.5rem; position: relative; overflow: hidden;
}
.page-header::before {
    content:''; position:absolute; top:-40px; right:-40px;
    width:220px; height:220px; background:rgba(255,255,255,.05); border-radius:50%;
}
.terminated-badge {
    background: #ede9fe; color: #4c1d95;
    font-family:'Prompt',sans-serif; font-weight:700; font-size:1rem;
    padding:.4rem 1.2rem; border-radius:30px; display:inline-block; margin-bottom:.75rem;
    border: 1.5px solid #c4b5fd;
}

/* Reason box — ไฮไลต์หลัก */
.reason-box {
    background: #faf5ff;
    border: 2px solid #c4b5fd;
    border-left: 5px solid #6d28d9;
    border-radius: 12px;
    padding: 20px 22px;
}
.reason-box .reason-title {
    font-family:'Prompt',sans-serif; font-weight:700;
    color: #4c1d95; font-size:1rem; margin-bottom:10px;
    display:flex; align-items:center; gap:8px;
}
.reason-box .reason-text {
    font-size:.95rem; color:#1e1b4b; line-height:1.8;
    background:#fff; border-radius:8px; padding:12px 16px;
    border:1px solid #ddd6fe;
}
.reason-meta {
    display:flex; gap:20px; flex-wrap:wrap;
    margin-top:12px; font-size:.8rem; color:#6d28d9;
}
.reason-meta span { display:flex; align-items:center; gap:5px; }

/* Cards */
.info-card { background:var(--surface); border-radius:14px; border:1px solid var(--border); overflow:hidden; box-shadow:0 1px 6px rgba(0,0,0,.05); }
.card-header-custom { background:var(--bg); border-bottom:1px solid var(--border); padding:1rem 1.4rem; display:flex; align-items:center; gap:.6rem; }
.card-header-custom .icon-wrap { width:36px; height:36px; background:var(--primary); color:var(--accent); border-radius:9px; display:flex; align-items:center; justify-content:center; font-size:.9rem; flex-shrink:0; }
.card-header-custom .icon-wrap.purple { background:var(--purple); color:#ede9fe; }
.card-header-custom h6 { margin:0; font-family:'Prompt',sans-serif; font-weight:600; font-size:.95rem; color:var(--primary); }
.card-body-custom { padding:1.25rem 1.4rem; }

.info-row { display:flex; align-items:flex-start; padding:.55rem 0; border-bottom:1px dashed var(--border); gap:1rem; }
.info-row:last-child { border-bottom:none; }
.info-label { width:140px; flex-shrink:0; font-size:.82rem; color:var(--muted); font-weight:500; }
.info-value { flex:1; font-size:.9rem; color:var(--primary); font-weight:500; }

/* Progress bar สีม่วง */
.progress-bar-purple { height:100%; border-radius:30px; background:linear-gradient(90deg,#7c3aed,#4c1d95); transition:width .8s ease; }

/* Summary boxes */
.summary-box { background:var(--bg); border-radius:12px; padding:1rem 1.2rem; border:1px solid var(--border); text-align:center; }
.summary-box .amount { font-family:'Prompt',sans-serif; font-size:1.3rem; font-weight:700; color:var(--primary); }
.summary-box .label { font-size:.78rem; color:var(--muted); margin-top:.1rem; }
.summary-box.terminated-box { background:linear-gradient(135deg,#2d1b69,#4c1d95); border-color:#6d28d9; }
.summary-box.terminated-box .amount { color:#ede9fe; }
.summary-box.terminated-box .label  { color:rgba(237,233,254,.6); }

/* Timeline */
.timeline { position:relative; padding-left:2rem; }
.timeline::before { content:''; position:absolute; left:.6rem; top:0; bottom:0; width:2px; background:var(--border); }
.tl-item { position:relative; margin-bottom:1.2rem; }
.tl-dot { position:absolute; left:-1.5rem; top:.25rem; width:14px; height:14px; border-radius:50%; border:2px solid var(--accent); background:var(--surface); }
.tl-dot.filled { background:var(--accent); }
.tl-dot.terminated { border-color:#6d28d9; background:#6d28d9; }
.tl-title { font-weight:600; font-size:.88rem; color:var(--primary); }
.tl-date  { font-size:.78rem; color:var(--muted); }

/* Action buttons */
.btn-action { border-radius:10px; padding:.55rem 1.2rem; font-family:'Prompt',sans-serif; font-weight:500; font-size:.88rem; display:inline-flex; align-items:center; gap:.5rem; transition:all .2s; }
.btn-back { background:var(--bg); color:var(--primary); border:1px solid var(--border); }
.btn-back:hover { background:var(--border); }
.btn-pdf { background:#dc2626; color:#fff; border:none; }
.btn-pdf:hover { background:#b91c1c; color:#fff; }
</style>
</head>
<body>
<div class="wrapper d-flex">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main-content flex-grow-1 p-4">

        <!-- Page Header -->
        <div class="page-header">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                <div>
                    <div class="terminated-badge">
                        <i class="fas fa-file-excel me-1"></i>
                        ยกเลิกระหว่างสัญญา
                    </div>
                    <h4 class="font-prompt mb-1 text-white">รายละเอียดการยกเลิกสัญญาเช่า</h4>
                    <p class="mb-0 text-white-50 small">
                        <i class="fas fa-building me-1"></i>
                        <?= htmlspecialchars($data['warehouse_name']) ?>
                        &nbsp;|&nbsp;
                        <i class="fas fa-hashtag me-1"></i>
                        <?= htmlspecialchars($data['booking_code'] ?? "BK$booking_id") ?>
                        &nbsp;|&nbsp;
                        <i class="fas fa-clock me-1"></i>
                        ยกเลิกเมื่อ <?= !empty($data['terminated_at']) ? date('d/m/Y H:i', strtotime($data['terminated_at'])) : '-' ?>
                    </p>
                </div>
                <div class="d-flex gap-2 flex-wrap">
                    <a href="bookings.php?status=ยกเลิกระหว่างสัญญา" class="btn btn-action btn-back">
                        <i class="fas fa-arrow-left"></i> กลับ
                    </a>
                    <?php if(!empty($data['contract_id'])): ?>
                    <a href="contract_pdf.php?id=<?= $data['contract_id'] ?>" target="_blank" class="btn btn-action btn-pdf">
                        <i class="fas fa-file-pdf"></i> Export PDF สัญญา
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- ═══ REASON BOX — ไฮไลต์หลัก ═══ -->
        <div class="reason-box mb-3">
            <div class="reason-title">
                <i class="fas fa-exclamation-circle" style="color:#6d28d9"></i>
                สาเหตุการยกเลิกสัญญา
            </div>
            <div class="reason-text">
                <?= !empty($data['termination_reason'])
                    ? nl2br(htmlspecialchars($data['termination_reason']))
                    : '<span style="color:#9ca3af;font-style:italic">ไม่ได้ระบุสาเหตุ</span>' ?>
            </div>
            <div class="reason-meta">
                <?php if(!empty($data['terminated_by'])): ?>
                <span><i class="fas fa-user-shield"></i> ดำเนินการโดย: <strong><?= htmlspecialchars($data['terminated_by']) ?></strong></span>
                <?php endif; ?>
                <?php if(!empty($data['terminated_at'])): ?>
                <span><i class="fas fa-calendar-times"></i> วันที่ยกเลิก: <strong><?= date('d/m/Y เวลา H:i น.', strtotime($data['terminated_at'])) ?></strong></span>
                <?php endif; ?>
            </div>
        </div>

        <!-- Progress (ระยะสัญญาที่ใช้ไป) -->
        <?php if($contract_start && $days_total): ?>
        <div class="info-card mb-3">
            <div class="card-body-custom">
                <div style="display:flex;justify-content:space-between;font-size:.82rem;color:var(--muted);margin-bottom:.5rem">
                    <span><i class="fas fa-calendar-alt me-1" style="color:#6d28d9"></i>ระยะสัญญาที่ใช้ไปก่อนยกเลิก</span>
                    <span>ใช้ไป <strong><?= number_format($days_used) ?></strong> จาก <?= number_format($days_total) ?> วัน
                    (<?= $progress ?>%)
                    </span>
                </div>
                <div style="height:10px;border-radius:30px;background:#f1f5f9;overflow:hidden">
                    <div class="progress-bar-purple" style="width:<?= $progress ?>%"></div>
                </div>
                <div style="display:flex;justify-content:space-between;font-size:.78rem;color:var(--muted);margin-top:6px">
                    <span>เริ่ม <?= fmtDate($contract_start) ?></span>
                    <span style="color:#6d28d9;font-weight:600">ยกเลิก <?= fmtDate($terminated_at) ?></span>
                    <span>กำหนดสิ้นสุด <?= fmtDate($contract_end) ?></span>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Summary boxes -->
        <?php if(!empty($data['contract_id'])): ?>
        <div class="row g-3 mb-3">
            <div class="col-6 col-md-3">
                <div class="summary-box">
                    <div class="amount"><?= number_format($data['monthly_rent'] ?? 0) ?></div>
                    <div class="label">ค่าเช่า/เดือน (บาท)</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="summary-box">
                    <div class="amount"><?= number_format($data['deposit'] ?? 0) ?></div>
                    <div class="label">เงินมัดจำ (บาท)</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="summary-box">
                    <div class="amount"><?= $days_used ?? '-' ?></div>
                    <div class="label">วันที่ใช้จริง</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="summary-box terminated-box">
                    <div class="amount"><?= number_format($data['total_amount'] ?? 0) ?></div>
                    <div class="label">มูลค่าสัญญาทั้งหมด (บาท)</div>
                </div>
            </div>
        </div>
        <?php endif; ?>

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
                            <div class="info-label">ชื่อในระบบ</div>
                            <div class="info-value"><?= htmlspecialchars($data['user_name']) ?></div>
                        </div>
                        <?php if(!empty($data['tenant_name'])): ?>
                        <div class="info-row">
                            <div class="info-label">ชื่อในสัญญา</div>
                            <div class="info-value"><?= htmlspecialchars($data['tenant_name']) ?></div>
                        </div>
                        <?php endif; ?>
                        <div class="info-row">
                            <div class="info-label">เบอร์โทร</div>
                            <div class="info-value">
                                <i class="fas fa-phone me-1 text-muted" style="font-size:.8rem"></i>
                                <?= htmlspecialchars($data['phone'] ?? ($data['tenant_phone'] ?? '-')) ?>
                            </div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">อีเมล</div>
                            <div class="info-value"><?= htmlspecialchars($data['user_email'] ?? '-') ?></div>
                        </div>
                        <?php if(!empty($data['nickname'])): ?>
                        <div class="info-row">
                            <div class="info-label">ชื่อเล่น/ชื่อบริษัท</div>
                            <div class="info-value"><?= htmlspecialchars($data['nickname']) ?></div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- ข้อมูลการจอง -->
            <div class="col-lg-6">
                <div class="info-card">
                    <div class="card-header-custom">
                        <div class="icon-wrap purple"><i class="fas fa-file-excel"></i></div>
                        <h6 style="color:#4c1d95">ข้อมูลการจองและสัญญา</h6>
                    </div>
                    <div class="card-body-custom">
                        <div class="info-row">
                            <div class="info-label">รหัสจอง</div>
                            <div class="info-value">
                                <span style="font-family:monospace;background:#f3f4f6;padding:2px 8px;border-radius:4px;font-size:.85rem">
                                    <?= htmlspecialchars($data['booking_code'] ?? '-') ?>
                                </span>
                            </div>
                        </div>
                        <?php if(!empty($data['contract_code'])): ?>
                        <div class="info-row">
                            <div class="info-label">รหัสสัญญา</div>
                            <div class="info-value">
                                <span style="font-family:monospace;background:#f3f4f6;padding:2px 8px;border-radius:4px;font-size:.85rem">
                                    <?= htmlspecialchars($data['contract_code']) ?>
                                </span>
                            </div>
                        </div>
                        <?php endif; ?>
                        <div class="info-row">
                            <div class="info-label">วันที่เริ่มสัญญา</div>
                            <div class="info-value">
                                <?= $contract_start ? date('d/m/Y', $contract_start->getTimestamp()) : '-' ?>
                            </div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">กำหนดสิ้นสุด</div>
                            <div class="info-value">
                                <?= $contract_end ? date('d/m/Y', $contract_end->getTimestamp()) : '-' ?>
                            </div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">วันที่ยกเลิก</div>
                            <div class="info-value" style="color:#6d28d9;font-weight:700">
                                <i class="fas fa-calendar-times me-1"></i>
                                <?= !empty($data['terminated_at']) ? date('d/m/Y H:i', strtotime($data['terminated_at'])) : '-' ?>
                            </div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">ดำเนินการโดย</div>
                            <div class="info-value">
                                <i class="fas fa-user-shield me-1 text-muted" style="font-size:.8rem"></i>
                                <?= htmlspecialchars($data['terminated_by'] ?? 'Admin') ?>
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
                    <div style="position:relative">
                        <?php if(!empty($data['warehouse_image'])): ?>
                        <img src="../assets/uploads/<?= htmlspecialchars($data['warehouse_image']) ?>"
                             style="width:100%;height:160px;object-fit:cover"
                             onerror="this.src='../assets/images/no-image.jpg'">
                        <?php else: ?>
                        <div style="height:160px;background:#f1f5f9;display:flex;align-items:center;justify-content:center;color:#94a3b8">
                            <i class="fas fa-warehouse fa-2x"></i>
                        </div>
                        <?php endif; ?>
                        <!-- overlay ว่าง -->
                        <div style="position:absolute;top:10px;left:10px;background:#dcfce7;color:#15803d;border:1.5px solid #86efac;border-radius:20px;padding:3px 12px;font-size:.75rem;font-weight:700">
                            <span style="width:7px;height:7px;background:#16a34a;border-radius:50%;display:inline-block;margin-right:5px"></span>
                            ว่าง — พร้อมเช่าใหม่
                        </div>
                    </div>
                    <div style="padding:1rem">
                        <?php if(!empty($data['warehouse_type'])): ?>
                        <span style="background:#fef9c3;color:#92400e;font-size:.73rem;font-weight:600;padding:2px 8px;border-radius:20px;display:inline-block;margin-bottom:6px">
                            <?= htmlspecialchars($data['warehouse_type']) ?>
                        </span>
                        <?php endif; ?>
                        <div class="fw-bold" style="font-family:'Prompt',sans-serif"><?= htmlspecialchars($data['warehouse_name']) ?></div>
                        <div class="text-muted small mt-1">
                            <i class="fas fa-map-marker-alt me-1"></i><?= htmlspecialchars($data['warehouse_location'] ?? '-') ?>
                        </div>
                        <div class="text-muted small mt-1">
                            <i class="fas fa-expand-arrows-alt me-1"></i><?= htmlspecialchars($data['warehouse_size'] ?? '-') ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Timeline -->
            <div class="col-lg-4">
                <div class="info-card">
                    <div class="card-header-custom">
                        <div class="icon-wrap"><i class="fas fa-history"></i></div>
                        <h6>ไทม์ไลน์สัญญา</h6>
                    </div>
                    <div class="card-body-custom">
                        <div class="timeline">
                            <div class="tl-item">
                                <div class="tl-dot filled"></div>
                                <div class="tl-title">ส่งคำขอเช่า</div>
                                <div class="tl-date"><?= date('d/m/Y', strtotime($data['created_at'])) ?></div>
                            </div>
                            <div class="tl-item">
                                <div class="tl-dot filled"></div>
                                <div class="tl-title">อนุมัติคำขอ</div>
                                <div class="tl-date"><?= htmlspecialchars($data['booking_code'] ?? '') ?></div>
                            </div>
                            <?php if(!empty($data['contract_code'])): ?>
                            <div class="tl-item">
                                <div class="tl-dot filled"></div>
                                <div class="tl-title">ทำสัญญาแล้ว</div>
                                <div class="tl-date">
                                    <?= htmlspecialchars($data['contract_code']) ?><br>
                                    <?= $contract_start ? date('d/m/Y', $contract_start->getTimestamp()) : '' ?>
                                    <?= $contract_end   ? '– '.date('d/m/Y', $contract_end->getTimestamp()) : '' ?>
                                </div>
                            </div>
                            <?php endif; ?>
                            <div class="tl-item">
                                <div class="tl-dot terminated"></div>
                                <div class="tl-title" style="color:#6d28d9">
                                    <i class="fas fa-times-circle me-1"></i>ยกเลิกสัญญา
                                </div>
                                <div class="tl-date" style="color:#6d28d9;font-weight:600">
                                    <?= !empty($data['terminated_at']) ? date('d/m/Y H:i', strtotime($data['terminated_at'])) : '-' ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- หมายเหตุเพิ่มเติม -->
            <?php if(!empty($data['note'])): ?>
            <div class="col-lg-4">
                <div class="info-card">
                    <div class="card-header-custom">
                        <div class="icon-wrap"><i class="fas fa-comment-alt"></i></div>
                        <h6>หมายเหตุเพิ่มเติม</h6>
                    </div>
                    <div class="card-body-custom">
                        <div style="background:#fffbeb;border:1px solid #fde68a;border-radius:8px;padding:12px 14px;font-size:.88rem;color:#78350f;line-height:1.7">
                            <?= nl2br(htmlspecialchars($data['note'])) ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

        </div><!-- end row -->

        <!-- Bottom actions -->
        <div class="d-flex gap-2 mt-4 flex-wrap">
            <a href="bookings.php?status=ยกเลิกระหว่างสัญญา" class="btn btn-action btn-back">
                <i class="fas fa-arrow-left"></i> กลับรายการ
            </a>
            <a href="bookings.php" class="btn btn-action" style="background:#0f172a;color:#f4b860;border:none">
                <i class="fas fa-list"></i> ดูการจองทั้งหมด
            </a>
            <?php if(!empty($data['contract_id'])): ?>
            <a href="contract_detail.php?id=<?= $data['contract_id'] ?>" class="btn btn-action" style="background:#f1f5f9;color:#475569;border:1px solid #e2e8f0">
                <i class="fas fa-file-contract"></i> ดูสัญญาเดิม
            </a>
            <?php endif; ?>
        </div>

    </div><!-- main-content -->
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>