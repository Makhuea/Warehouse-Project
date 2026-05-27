<?php
session_start();
include("../config/db.php");

$start = isset($_GET['start']) ? $_GET['start'] : date('Y-m-01');
$end   = isset($_GET['end'])   ? $_GET['end']   : date('Y-m-d');

$rows_res = mysqli_query($conn, "
    SELECT b.booking_code, b.booking_status,
           b.start_date, b.end_date, b.created_at,
           w.warehouse_name, w.price AS wh_price,
           u.name AS user_name, b.phone
    FROM bookings b
    JOIN warehouses w ON b.warehouse_id = w.warehouse_id
    JOIN users u      ON b.user_id      = u.user_id
    WHERE 
        b.start_date <= '$end'
        AND (b.end_date IS NULL OR b.end_date >= '$start')
    ORDER BY b.created_at DESC
");
$all_rows = mysqli_fetch_all($rows_res, MYSQLI_ASSOC);

// Stats
$total = count($all_rows);

// รายได้รายเดือน
$monthly_res = mysqli_query($conn, "
    SELECT
        m.ym,
        m.month_label,
        SUM(w.price) AS month_income,
        COUNT(*)     AS month_cnt
    FROM (
        SELECT
            DATE_FORMAT(DATE_ADD('$start', INTERVAL seq.n MONTH), '%Y-%m') AS ym,
            DATE_FORMAT(DATE_ADD('$start', INTERVAL seq.n MONTH), '%m/%Y') AS month_label,
            DATE_ADD('$start', INTERVAL seq.n MONTH) AS month_dt
        FROM (
            SELECT 0 n UNION SELECT 1 UNION SELECT 2 UNION SELECT 3
            UNION SELECT 4 UNION SELECT 5 UNION SELECT 6 UNION SELECT 7
            UNION SELECT 8 UNION SELECT 9 UNION SELECT 10 UNION SELECT 11
            UNION SELECT 12 UNION SELECT 13 UNION SELECT 14 UNION SELECT 15
            UNION SELECT 16 UNION SELECT 17 UNION SELECT 18 UNION SELECT 19
            UNION SELECT 20 UNION SELECT 21 UNION SELECT 22 UNION SELECT 23
        ) seq
        WHERE DATE_ADD('$start', INTERVAL seq.n MONTH) <= '$end'
    ) m
    JOIN bookings b
        ON b.booking_status IN ('อนุมัติ','ทำสัญญาแล้ว')
        AND b.start_date <= '$end'
        AND (b.end_date IS NULL OR b.end_date >= '$start')
        AND DATE_FORMAT(b.start_date,'%Y-%m') <= m.ym
        AND DATE_FORMAT(
                IFNULL(b.end_date, DATE_ADD(b.start_date, INTERVAL 1 MONTH)),
                '%Y-%m'
            ) >= m.ym
    JOIN warehouses w ON b.warehouse_id = w.warehouse_id
    GROUP BY m.ym, m.month_label
    ORDER BY m.ym ASC
");
$monthly_rows = mysqli_fetch_all($monthly_res, MYSQLI_ASSOC);

// รายได้รวม
$income = array_sum(array_column($monthly_rows, 'month_income'));

function statusLabel($s){
    if($s==='รออนุมัติ') return ['รออนุมัติ','#856404','#fff3cd'];
    if($s==='อนุมัติ')   return ['อนุมัติแล้ว','#065f46','#d1fae5'];
    if($s==='ทำสัญญาแล้ว') return ['ทำสัญญาแล้ว','#f4b860','#0f172a'];
    return ['ยกเลิก','#991b1b','#fee2e2'];
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<title>รายงานการจอง <?= $start ?> ถึง <?= $end ?></title>
<link rel="shortcut icon" href="../assets/images/LOGO LLK.png">
<link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600&family=Prompt:wght@600;700&display=swap" rel="stylesheet">
<style>
* { box-sizing:border-box; margin:0; padding:0; }

body {
    font-family:'Sarabun',sans-serif;
    background:#fff;
    color:#1e293b;
    font-size:13px;
}

/* Print toolbar */
.print-toolbar {
    position:fixed;
    top:0; left:0; right:0;
    background:#0f172a;
    padding:10px 20px;
    display:flex;
    align-items:center;
    justify-content:space-between;
    z-index:999;
    box-shadow:0 2px 12px rgba(0,0,0,.3);
}
.print-toolbar .brand {
    color:#f4b860;
    font-family:'Prompt',sans-serif;
    font-weight:700;
    font-size:.95rem;
}
.print-toolbar .toolbar-actions { display:flex; gap:10px; }
.btn-print {
    background:#f4b860;
    color:#0f172a;
    border:none;
    border-radius:8px;
    padding:8px 20px;
    font-family:'Prompt',sans-serif;
    font-weight:700;
    font-size:.85rem;
    cursor:pointer;
    display:flex;
    align-items:center;
    gap:6px;
}
.btn-back {
    background:rgba(255,255,255,.1);
    color:#fff;
    border:1px solid rgba(255,255,255,.2);
    border-radius:8px;
    padding:8px 16px;
    font-size:.85rem;
    cursor:pointer;
    text-decoration:none;
    display:flex;
    align-items:center;
    gap:6px;
}

/* Document */
.doc-wrap {
    max-width:860px;
    margin:70px auto 40px;
    padding:0 20px;
}

/* Letterhead */
.letterhead {
    display:flex;
    align-items:center;
    justify-content:space-between;
    padding-bottom:16px;
    border-bottom:3px solid #0f172a;
    margin-bottom:20px;
}
.letterhead .company {
    font-family:'Prompt',sans-serif;
    font-size:1.4rem;
    font-weight:700;
    color:#0f172a;
}
.letterhead .sub {
    font-size:.82rem;
    color:#64748b;
    margin-top:2px;
}
.letterhead .report-badge {
    background:#0f172a;
    color:#f4b860;
    font-family:'Prompt',sans-serif;
    font-weight:700;
    font-size:.9rem;
    padding:8px 18px;
    border-radius:10px;
}

/* Period bar */
.period-bar {
    background:#f8fafc;
    border:1px solid #e2e8f0;
    border-radius:10px;
    padding:12px 18px;
    display:flex;
    align-items:center;
    gap:16px;
    margin-bottom:20px;
    font-size:.85rem;
    color:#4b5563;
}
.period-bar strong { color:#0f172a; }

/* Summary cards */
.summary-grid {
    display:grid;
    grid-template-columns:repeat(3,1fr);
    gap:12px;
    margin-bottom:24px;
}
.sum-card {
    border-radius:10px;
    padding:14px 16px;
    text-align:center;
}
.sum-card .num {
    font-family:'Prompt',sans-serif;
    font-size:1.6rem;
    font-weight:700;
    line-height:1;
}
.sum-card .lbl {
    font-size:.75rem;
    margin-top:4px;
    opacity:.7;
}

/* Table */
.report-table {
    width:100%;
    border-collapse:collapse;
    margin-bottom:24px;
}
.report-table thead th {
    background:#0f172a;
    color:#f4b860;
    font-family:'Prompt',sans-serif;
    font-size:.78rem;
    font-weight:700;
    padding:10px 12px;
    text-align:left;
    white-space:nowrap;
}
.report-table tbody tr:nth-child(even) { background:#f8fafc; }
.report-table tbody td {
    padding:9px 12px;
    border-bottom:1px solid #f1f5f9;
    font-size:.82rem;
}
.status-badge {
    display:inline-block;
    padding:2px 8px;
    border-radius:12px;
    font-size:.72rem;
    font-weight:700;
}

/* Monthly summary rows */
.monthly-summary-row td {
    background:#f5f3ff;
    padding:8px 12px;
    font-size:.8rem;
    font-weight:600;
    color:#5b21b6;
    border-top:1px dashed #ddd6fe;
}
.monthly-summary-row:first-of-type td {
    border-top:2px solid #7c3aed;
}
.grand-total-row td {
    background:#ede9fe;
    padding:10px 12px;
    font-family:'Prompt',sans-serif;
    font-size:.83rem;
    font-weight:700;
    color:#4c1d95;
    border-top:2px solid #7c3aed;
}

/* Footer */
.doc-footer {
    text-align:center;
    font-size:.75rem;
    color:#94a3b8;
    padding-top:16px;
    border-top:1px solid #e2e8f0;
}

/* Print styles */
@media print {
    .print-toolbar { display:none !important; }
    .doc-wrap { margin-top:0; }
    body { -webkit-print-color-adjust:exact; print-color-adjust:exact; }
    @page { size:A4; margin:15mm; }
}
</style>
</head>
<body>

<!-- Toolbar -->
<div class="print-toolbar">
    <span class="brand">📄 รายงานการจอง — ส่งออก PDF</span>
    <div class="toolbar-actions">
        <a href="../admin/dashboard.php" class="btn-back">← กลับ</a>
        <button class="btn-print" onclick="window.print()">🖨️ พิมพ์ / บันทึก PDF</button>
    </div>
</div>

<div class="doc-wrap">

    <!-- Letterhead -->
    <div class="letterhead">
        <div>
            <div class="company">🏭 Commercial Estate</div>
            <div class="sub">รายงานการจองโกดัง / Warehouse Booking Report</div>
        </div>
        <div class="report-badge">📊 รายงานสรุป</div>
    </div>

    <!-- Period -->
    <div class="period-bar">
        <span>📅 ช่วงเวลา: <strong><?= date('d/m/Y', strtotime($start)) ?> — <?= date('d/m/Y', strtotime($end)) ?></strong></span>
        <span>🕐 สร้างเมื่อ: <strong><?= date('d/m/Y H:i') ?></strong></span>
    </div>

    <!-- Summary -->
    <div class="summary-grid">
        <div class="sum-card" style="background:#f1f5f9;color:#1e293b">
            <div class="num"><?= $total ?></div>
            <div class="lbl">รายการทั้งหมด</div>
        </div>
        <div class="sum-card" style="background:#d1fae5;color:#065f46">
            <div class="num">
                <?= count(array_filter($all_rows, fn($r) => in_array($r['booking_status'],['อนุมัติ','ทำสัญญาแล้ว']))) ?>
            </div>
            <div class="lbl">อนุมัติ / ทำสัญญาแล้ว</div>
        </div>
        <div class="sum-card" style="background:#ede9fe;color:#5b21b6">
            <div class="num">฿<?= number_format($income) ?></div>
            <div class="lbl">รายได้รวม (ช่วงเวลา)</div>
        </div>
    </div>

    <!-- Table -->
    <table class="report-table">
        <thead>
            <tr>
                <th>#</th>
                <th>รหัสจอง</th>
                <th>ผู้จอง</th>
                <th>โกดัง</th>
                <th>วันเริ่ม</th>
                <th>วันสิ้นสุด</th>
                <th>ราคา/เดือน</th>
                <th>สถานะ</th>
            </tr>
        </thead>
        <tbody>
        <?php if(empty($all_rows)): ?>
        <tr>
            <td colspan="8" style="text-align:center;padding:30px;color:#94a3b8">
                ไม่พบรายการในช่วงเวลานี้
            </td>
        </tr>
        <?php else: ?>
        <?php foreach($all_rows as $i => $r):
            [$label,$color,$bg] = statusLabel($r['booking_status']);
        ?>
        <tr>
            <td style="color:#94a3b8"><?= $i+1 ?></td>
            <td style="font-family:monospace;font-size:.75rem"><?= htmlspecialchars($r['booking_code'] ?? '-') ?></td>
            <td><?= htmlspecialchars($r['user_name']) ?></td>
            <td><?= htmlspecialchars($r['warehouse_name']) ?></td>
            <td><?= $r['start_date'] ? date('d/m/Y', strtotime($r['start_date'])) : '-' ?></td>
            <td><?= $r['end_date']   ? date('d/m/Y', strtotime($r['end_date']))   : '-' ?></td>
            <td>฿<?= number_format($r['wh_price']) ?></td>
            <td>
                <span class="status-badge" style="color:<?= $color ?>;background:<?= $bg ?>">
                    <?= $label ?>
                </span>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
        </tbody>

        <!-- ══ Monthly Summary Footer ══ -->
        <?php if(!empty($monthly_rows)): ?>
        <tfoot>
            <?php foreach($monthly_rows as $m): ?>
            <tr class="monthly-summary-row">
                <td colspan="6">
                    📅 ผลรวมเดือน <strong><?= htmlspecialchars($m['month_label']) ?></strong>
                </td>
                <td>฿<?= number_format($m['month_income']) ?></td>
                <td><?= $m['month_cnt'] ?> รายการ</td>
            </tr>
            <?php endforeach; ?>

            <!-- Grand Total -->
            <tr class="grand-total-row">
                <td colspan="6">
                    🧮 รวมทั้งสิ้น (ช่วงเวลาที่เลือก)
                </td>
                <td>฿<?= number_format(array_sum(array_column($monthly_rows,'month_income'))) ?></td>
                <td><?= array_sum(array_column($monthly_rows,'month_cnt')) ?> รายการ</td>
            </tr>
        </tfoot>
        <?php endif; ?>

    </table>

    <!-- Footer -->
    <div class="doc-footer">
        พิมพ์โดยระบบ Commercial Estate Warehouse Rental &nbsp;|&nbsp;
        วันที่พิมพ์: <?= date('d/m/Y H:i:s') ?>
    </div>

</div>
</body>
</html>