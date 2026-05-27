<?php
session_start();
include("../config/db.php");
require_once("../includes/auth.php");

if($_SESSION['role'] != 'admin'){
    header("Location: ../index.php");
    exit();
}

$start = isset($_GET['start']) ? $_GET['start'] : date('Y-m-01');
$end   = isset($_GET['end'])   ? $_GET['end']   : date('Y-m-d');

// Stats
$stats = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN booking_status='รออนุมัติ'    THEN 1 ELSE 0 END) AS pending,
        SUM(CASE WHEN booking_status='อนุมัติ'      THEN 1 ELSE 0 END) AS approved,
        SUM(CASE WHEN booking_status='ทำสัญญาแล้ว' THEN 1 ELSE 0 END) AS contracted,
        SUM(CASE WHEN booking_status='ยกเลิก'       THEN 1 ELSE 0 END) AS cancelled
    FROM bookings
"));

// รายได้รวมจากโกดังที่อนุมัติแล้วในช่วงเวลา
// รายได้รายเดือน (นับทุกเดือนที่สัญญาครอบคลุม)
$monthly_income_res = mysqli_query($conn, "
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
$monthly_income_rows = mysqli_fetch_all($monthly_income_res, MYSQLI_ASSOC);

// รายได้รวม = ผลรวมทุกเดือน
$total_income   = array_sum(array_column($monthly_income_rows, 'month_income'));
$total_in_range = array_sum(array_column($monthly_income_rows, 'month_cnt'));

// ตารางรายการ
$rows_res = mysqli_query($conn, "
    SELECT b.booking_id, b.booking_code, b.booking_status,
           b.start_date, b.end_date, b.total_price,
           b.phone, b.created_at,
           w.warehouse_name, w.price AS wh_price,
           u.name AS user_name
    FROM bookings b
    JOIN warehouses w ON b.warehouse_id = w.warehouse_id
    JOIN users u      ON b.user_id      = u.user_id
    WHERE 
        b.start_date <= '$end'
        AND (b.end_date IS NULL OR b.end_date >= '$start')
    ORDER BY b.created_at DESC
");
$all_rows = mysqli_fetch_all($rows_res, MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>รายงานการจอง</title>
<link rel="shortcut icon" href="../assets/images/LOGO LLK.png">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600&family=Prompt:wght@500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.css" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/sidebar.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.js"></script>
<style>
body { background:#f4f6f9; font-family:'Sarabun',sans-serif; padding-top:70px; }

/* ── Stat Cards ── */
.stat-card {
    background:#fff;
    border-radius:14px;
    padding:20px 22px;
    box-shadow:0 2px 12px rgba(0,0,0,.06);
    display:flex;
    align-items:center;
    gap:16px;
}
.stat-icon {
    width:52px; height:52px;
    border-radius:14px;
    display:flex; align-items:center; justify-content:center;
    font-size:1.3rem;
    flex-shrink:0;
}
.stat-num   { font-family:'Prompt',sans-serif; font-size:1.8rem; font-weight:700; line-height:1; }
.stat-label { font-size:.8rem; color:#7a7e96; margin-top:3px; }

/* ── Section Cards ── */
.section-card {
    background:#fff;
    border-radius:14px;
    box-shadow:0 2px 12px rgba(0,0,0,.06);
    overflow:hidden;
}
.section-header {
    padding:16px 22px;
    border-bottom:1px solid #f1f5f9;
    display:flex;
    align-items:center;
    justify-content:space-between;
}
.section-header h6 {
    font-family:'Prompt',sans-serif;
    font-weight:700;
    margin:0;
    font-size:1rem;
}

/* ── Table ── */
.report-table th {
    background:#f8f9fc;
    font-size:.8rem;
    color:#4b5563;
    font-weight:600;
    border-bottom:2px solid #e5e7eb;
    white-space:nowrap;
}
.report-table td { font-size:.85rem; vertical-align:middle; }

/* ── Badge Status ── */
.badge-status {
    display:inline-block;
    padding:3px 10px;
    border-radius:20px;
    font-size:.72rem;
    font-weight:600;
}
.bs-pending    { background:#fff3cd; color:#856404; }
.bs-approved   { background:#d1fae5; color:#065f46; }
.bs-contracted { background:#0f172a; color:#f4b860; }
.bs-cancelled  { background:#fee2e2; color:#991b1b; }

/* ── Export Buttons ── */
.btn-export {
    display:inline-flex;
    align-items:center;
    gap:6px;
    padding:8px 18px;
    border-radius:10px;
    font-family:'Prompt',sans-serif;
    font-size:.85rem;
    font-weight:600;
    border:none;
    cursor:pointer;
    text-decoration:none;
    transition:.2s;
}
.btn-export:hover { opacity:.88; transform:translateY(-1px); }

/* ── Calendar ── */
#calendar {
    background:#fff;
    border-radius:14px;
    padding:20px;
    box-shadow:0 2px 12px rgba(0,0,0,.06);
}
.fc-toolbar-title { font-family:'Prompt',sans-serif !important; font-size:1rem !important; }
.fc-event { border-radius:6px !important; font-size:.75rem !important; }

/* ── Filter Bar ── */
.filter-bar {
    background:#fff;
    border-radius:14px;
    padding:18px 22px;
    box-shadow:0 2px 12px rgba(0,0,0,.06);
    margin-bottom:24px;
}

/* ── Monthly Summary Rows (footer ของตาราง) ── */
.monthly-summary-row td {
    background:#f5f3ff;
    font-size:.82rem;
    font-weight:600;
    color:#5b21b6;
    border-top:1px dashed #ddd6fe !important;
    padding-top:8px !important;
    padding-bottom:8px !important;
}
.monthly-summary-row:first-of-type td {
    border-top:2px solid #7c3aed !important;
}
.grand-total-row td {
    background:#ede9fe;
    font-family:'Prompt',sans-serif;
    font-size:.85rem;
    font-weight:700;
    color:#4c1d95;
    border-top:2px solid #7c3aed !important;
}
</style>
</head>
<body>

<?php include("includes/sidebar.php"); ?>

<div class="container-fluid px-4">

    <!-- Header -->
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="fw-bold mb-1" style="font-family:'Prompt',sans-serif">
                <i class="fas fa-chart-bar text-warning me-2"></i>รายงานการจอง
            </h4>
            <div class="text-muted" style="font-size:.83rem">
                <i class="fas fa-clock me-1"></i>อัปเดต: <?= date('d/m/Y H:i') ?>
            </div>
        </div>
        <div class="d-flex gap-2">
            <a href="export_excel.php?start=<?= $start ?>&end=<?= $end ?>"
               class="btn-export" style="background:#16a34a;color:#fff">
                <i class="fas fa-file-excel"></i>Excel
            </a>
            <a href="export_pdf.php?start=<?= $start ?>&end=<?= $end ?>"
               target="_blank"
               class="btn-export" style="background:#dc2626;color:#fff">
                <i class="fas fa-file-pdf"></i>PDF
            </a>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="filter-bar">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label fw-semibold" style="font-size:.83rem">จากวันที่</label>
                <input type="date" name="start" value="<?= $start ?>" class="form-control form-control-sm">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold" style="font-size:.83rem">ถึงวันที่</label>
                <input type="date" name="end" value="<?= $end ?>" class="form-control form-control-sm">
            </div>
            <div class="col-auto">
                <button class="btn btn-dark btn-sm px-4">
                    <i class="fas fa-search me-1"></i>ค้นหา
                </button>
                <a href="dashboard.php" class="btn btn-outline-secondary btn-sm ms-1">รีเซ็ต</a>
            </div>
        </form>
    </div>

    <!-- Stat Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4 col-lg-2">
            <div class="stat-card">
                <div class="stat-icon" style="background:#f1f5f9">
                    <i class="fas fa-clipboard-list" style="color:#475569"></i>
                </div>
                <div>
                    <div class="stat-num"><?= $stats['total'] ?></div>
                    <div class="stat-label">ทั้งหมด</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="stat-card">
                <div class="stat-icon" style="background:#fff3cd">
                    <i class="fas fa-clock" style="color:#d97706"></i>
                </div>
                <div>
                    <div class="stat-num" style="color:#d97706"><?= $stats['pending'] ?></div>
                    <div class="stat-label">รออนุมัติ</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="stat-card">
                <div class="stat-icon" style="background:#d1fae5">
                    <i class="fas fa-check-circle" style="color:#16a34a"></i>
                </div>
                <div>
                    <div class="stat-num" style="color:#16a34a"><?= $stats['approved'] ?></div>
                    <div class="stat-label">อนุมัติแล้ว</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="stat-card">
                <div class="stat-icon" style="background:#fef3c7">
                    <i class="fas fa-file-signature" style="color:#92400e"></i>
                </div>
                <div>
                    <div class="stat-num" style="color:#92400e"><?= $stats['contracted'] ?></div>
                    <div class="stat-label">ทำสัญญาแล้ว</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="stat-card">
                <div class="stat-icon" style="background:#fee2e2">
                    <i class="fas fa-times-circle" style="color:#dc2626"></i>
                </div>
                <div>
                    <div class="stat-num" style="color:#dc2626"><?= $stats['cancelled'] ?></div>
                    <div class="stat-label">ยกเลิก</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="stat-card">
                <div class="stat-icon" style="background:#ede9fe">
                    <i class="fas fa-baht-sign" style="color:#7c3aed"></i>
                </div>
                <div>
                    <div class="stat-num" style="color:#7c3aed;font-size:1.2rem">
                        ฿<?= number_format($total_income) ?>
                    </div>
                    <div class="stat-label">รายได้ในช่วงเวลา</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts -->
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="section-card">
                <div class="section-header">
                    <h6><i class="fas fa-chart-line text-warning me-2"></i>กราฟรายวัน</h6>
                </div>
                <div class="p-3">
                    <canvas id="dailyChart" height="120"></canvas>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="section-card">
                <div class="section-header">
                    <h6><i class="fas fa-chart-bar text-warning me-2"></i>กราฟรายเดือน</h6>
                </div>
                <div class="p-3">
                    <canvas id="monthlyChart" height="120"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Table -->
    <div class="section-card mb-4">
        <div class="section-header">
            <h6><i class="fas fa-table text-warning me-2"></i>
                รายการจอง
                <span class="badge bg-secondary ms-1" style="font-size:.7rem"><?= count($all_rows) ?> รายการ</span>
            </h6>
        </div>
        <div class="table-responsive">
            <table class="table report-table mb-0">
                <thead>
                    <tr>
                        <th class="ps-3">รหัสจอง</th>
                        <th>ผู้จอง</th>
                        <th>โกดัง</th>
                        <th>วันเริ่ม</th>
                        <th>วันสิ้นสุด</th>
                        <th>ราคา/เดือน</th>
                        <th>สถานะ</th>
                        <th>วันที่ส่ง</th>
                    </tr>
                </thead>
                <tbody>
                <?php if(empty($all_rows)): ?>
                <tr>
                    <td colspan="8" class="text-center py-5 text-muted">
                        <i class="fas fa-inbox fa-2x d-block mb-2"></i>ไม่พบรายการในช่วงเวลานี้
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach($all_rows as $r):
                    $st = $r['booking_status'];
                    if($st==='รออนุมัติ')    { $bc='bs-pending';    $bl='รออนุมัติ'; }
                    elseif($st==='อนุมัติ')  { $bc='bs-approved';   $bl='อนุมัติแล้ว'; }
                    elseif($st==='ทำสัญญาแล้ว'){ $bc='bs-contracted'; $bl='ทำสัญญาแล้ว'; }
                    else                     { $bc='bs-cancelled';  $bl='ยกเลิก'; }
                ?>
                <tr>
                    <td class="ps-3">
                        <span style="font-family:monospace;font-size:.78rem;background:#f3f4f6;padding:2px 6px;border-radius:4px">
                            <?= htmlspecialchars($r['booking_code'] ?? '-') ?>
                        </span>
                    </td>
                    <td><?= htmlspecialchars($r['user_name']) ?></td>
                    <td><?= htmlspecialchars($r['warehouse_name']) ?></td>
                    <td><?= $r['start_date'] ? date('d/m/Y', strtotime($r['start_date'])) : '-' ?></td>
                    <td><?= $r['end_date']   ? date('d/m/Y', strtotime($r['end_date']))   : '-' ?></td>
                    <td>฿<?= number_format($r['wh_price']) ?></td>
                    <td><span class="badge-status <?= $bc ?>"><?= $bl ?></span></td>
                    <td style="font-size:.78rem"><?= date('d/m/Y', strtotime($r['created_at'])) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
                </tbody>

                <!-- ══ Monthly Summary Footer ══ -->
                <?php if(!empty($monthly_income_rows)): ?>
                <tfoot>
                    <?php foreach($monthly_income_rows as $m): ?>
                    <tr class="monthly-summary-row">
                        <td colspan="5" class="ps-3">
                            <i class="fas fa-calendar-alt me-1" style="color:#7c3aed"></i>
                            ผลรวมเดือน <strong><?= htmlspecialchars($m['month_label']) ?></strong>
                        </td>
                        <td>
                            <span style="color:#7c3aed">
                                ฿<?= number_format($m['month_income']) ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge" style="background:#ede9fe;color:#7c3aed;font-size:.72rem">
                                <?= $m['month_cnt'] ?> รายการ
                            </span>
                        </td>
                        <td></td>
                    </tr>
                    <?php endforeach; ?>

                    <!-- Grand Total -->
                    <tr class="grand-total-row">
                        <td colspan="5" class="ps-3">
                            <i class="fas fa-calculator me-1 text-warning"></i>
                            รวมทั้งสิ้น (ช่วงเวลาที่เลือก)
                        </td>
                        <td>฿<?= number_format(array_sum(array_column($monthly_income_rows,'month_income'))) ?></td>
                        <td>
                            <span class="badge" style="background:#7c3aed;color:#fff;font-size:.72rem">
                                <?= array_sum(array_column($monthly_income_rows,'month_cnt')) ?> รายการ
                            </span>
                        </td>
                        <td></td>
                    </tr>
                </tfoot>
                <?php endif; ?>

            </table>
        </div>
    </div>

    <!-- Calendar -->
    <div class="mb-5">
        <div class="d-flex align-items-center gap-2 mb-3">
            <span style="width:4px;height:20px;background:#f4b860;border-radius:2px;display:inline-block"></span>
            <h6 class="fw-bold mb-0" style="font-family:'Prompt',sans-serif">ปฏิทินการจอง</h6>
        </div>
        <div id="calendar"></div>
    </div>

</div><!-- /container -->

<script>
// Charts
function loadChart(type, canvasId, color) {
    fetch("dashboard_data.php?type=" + type)
    .then(r => r.json())
    .then(data => {
        new Chart(document.getElementById(canvasId), {
            type: "bar",
            data: {
                labels: data.map(d => d.date),
                datasets: [{
                    label: "จำนวนการจอง",
                    data: data.map(d => d.total),
                    backgroundColor: color + "33",
                    borderColor: color,
                    borderWidth: 2,
                    borderRadius: 6,
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1 } }
                }
            }
        });
    });
}

loadChart("daily",   "dailyChart",   "#f4b860");
loadChart("monthly", "monthlyChart", "#3b82f6");

// Calendar
document.addEventListener('DOMContentLoaded', function() {
    var calendar = new FullCalendar.Calendar(document.getElementById('calendar'), {
        initialView: 'dayGridMonth',
        locale: 'th',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,listWeek'
        },
        events: 'calendar_data.php',
        eventColor: '#0f172a',
        eventTextColor: '#f4b860',
        eventBorderColor: '#f4b860',
    });
    calendar.render();
});
</script>
</body>
</html>