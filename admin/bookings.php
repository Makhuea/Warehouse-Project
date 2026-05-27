<?php 
session_start();
include("../config/db.php");

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

$conn->query("UPDATE bookings SET booking_status='รออนุมัติ' WHERE booking_status = '' OR booking_status IS NULL");
$conn->query("UPDATE bookings SET booking_status='อนุมัติ'   WHERE booking_status IN ('อนุมัติแล้ว')");
$conn->query("UPDATE bookings SET booking_status='ยกเลิก'    WHERE booking_status IN ('ยกเลิกแล้ว')");

$filter = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';

$where  = "WHERE 1=1";
$params = [];
$types  = '';

if ($filter !== '') {
    $where   .= " AND b.booking_status = ?";
    $params[] = $filter;
    $types   .= 's';
}
if ($search !== '') {
    $where   .= " AND (u.name LIKE ? OR w.warehouse_name LIKE ? OR b.phone LIKE ?)";
    $s        = "%$search%";
    $params[] = $s; $params[] = $s; $params[] = $s;
    $types   .= 'sss';
}

$sql = "
    SELECT b.*, w.warehouse_name, w.location, u.name AS user_name
    FROM bookings b
    JOIN warehouses w ON b.warehouse_id = w.warehouse_id
    JOIN users u      ON b.user_id      = u.user_id
    $where
    ORDER BY b.created_at DESC
";
$stmt = $conn->prepare($sql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$bookings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$stats = $conn->query("
    SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN booking_status = 'รออนุมัติ'           THEN 1 ELSE 0 END) AS pending,
        SUM(CASE WHEN booking_status = 'อนุมัติ'             THEN 1 ELSE 0 END) AS approved,
        SUM(CASE WHEN booking_status = 'ทำสัญญาแล้ว'         THEN 1 ELSE 0 END) AS contracted,
        SUM(CASE WHEN booking_status = 'ยกเลิก'              THEN 1 ELSE 0 END) AS cancelled,
        SUM(CASE WHEN booking_status = 'ยกเลิกระหว่างสัญญา' THEN 1 ELSE 0 END) AS term_count
    FROM bookings
")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>จัดการคำขอจอง</title>
<link rel="shortcut icon" href="../assets/images/LOGO LLK.png">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/sidebar.css">
<style>
body { background: #f4f6f9; padding-top: 70px; }

.stat-card {
    background: #fff; border-radius: 14px; padding: 18px 20px;
    box-shadow: 0 2px 12px rgba(0,0,0,.06); cursor: pointer;
    border: 2px solid transparent; transition: .2s;
}
.stat-card:hover  { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(0,0,0,.1); }
.stat-card.active { border-color: currentColor; }
.stat-num   { font-size: 1.8rem; font-weight: 700; line-height: 1; }
.stat-label { font-size: .8rem; color: #7a7e96; margin-top: 4px; }

.booking-table th {
    font-size: .82rem; background: #f8f9fc;
    color: #4b5563; font-weight: 600; border-bottom: 2px solid #e5e7eb;
}
.booking-table td { font-size: .88rem; vertical-align: middle; }

.badge-status {
    display: inline-flex; align-items: center; gap: 5px;
    padding: 4px 12px; border-radius: 20px;
    font-size: .75rem; font-weight: 600;
}
.badge-pending    { background: #fff3cd; color: #856404; }
.badge-approved   { background: #d1fae5; color: #065f46; }
.badge-contracted { background: #0f172a; color: #f4b860; }
.badge-cancelled  { background: #fee2e2; color: #991b1b; }
/* สถานะใหม่ — ยกเลิกระหว่างสัญญา */
.badge-terminated {
    background: linear-gradient(135deg, #4c1d95, #6d28d9);
    color: #ede9fe;
    border: 1px solid #7c3aed;
}

.action-btn {
    width: 30px; height: 30px; border-radius: 8px; border: none;
    display: inline-flex; align-items: center; justify-content: center;
    font-size: .8rem; cursor: pointer; transition: .15s; text-decoration: none;
}
.btn-approve      { background: #d1fae5; color: #065f46; }
.btn-approve:hover{ background: #6ee7b7; }
.btn-cancel       { background: #fee2e2; color: #991b1b; }
.btn-cancel:hover { background: #fca5a5; }
.btn-view         { background: #e0e7ff; color: #3730a3; }
.btn-view:hover   { background: #c7d2fe; }
.btn-contract     { background: #fef9c3; color: #92400e; }
.btn-contract:hover{ background: #fde68a; }
.btn-detail       { background: #f1f5f9; color: #475569; }
.btn-detail:hover { background: #e2e8f0; }
.btn-terminate    { background: #ede9fe; color: #6d28d9; border: 1.5px solid #c4b5fd; }
.btn-terminate:hover { background: #6d28d9; color: #fff; border-color: #6d28d9; }
/* ปุ่มดูรายละเอียดการยกเลิก */
.btn-termination-detail { background: #f5f3ff; color: #5b21b6; border: 1.5px solid #ddd6fe; }
.btn-termination-detail:hover { background: #5b21b6; color: #fff; border-color: #5b21b6; }

.toast-fixed { position: fixed; top: 80px; right: 20px; z-index: 9999; min-width: 300px; }
.note-box {
    background: #f8f9fc; border-radius: 8px; padding: 12px;
    font-size: .9rem; color: #4b5563; min-height: 50px;
}
.terminate-warn {
    background: #f5f3ff; border: 1.5px solid #c4b5fd; border-radius: 10px;
    padding: 12px 14px; font-size: .83rem; color: #4c1d95;
    display: flex; gap: 8px; align-items: flex-start; margin-top: 12px;
}
</style>
</head>
<body>
<?php include("includes/sidebar.php"); ?>

<!-- Toast -->
<?php if (isset($_GET['success']) || isset($_GET['error'])): ?>
<div class="toast-fixed">
    <?php if (($_GET['success'] ?? '') === 'cancelled'): ?>
    <div class="alert alert-success shadow d-flex align-items-center gap-2 mb-0">
        <i class="fas fa-check-circle"></i> ยกเลิกการจองสำเร็จแล้ว
        <button type="button" class="btn-close ms-auto" onclick="this.parentElement.remove()"></button>
    </div>
    <?php elseif (($_GET['success'] ?? '') === 'approved'): ?>
    <div class="alert alert-success shadow d-flex align-items-center gap-2 mb-0">
        <i class="fas fa-check-circle"></i> อนุมัติการจองสำเร็จแล้ว
        <button type="button" class="btn-close ms-auto" onclick="this.parentElement.remove()"></button>
    </div>
    <?php elseif (($_GET['success'] ?? '') === 'terminated'): ?>
    <div class="alert shadow d-flex align-items-center gap-2 mb-0"
         style="background:#4c1d95;color:#ede9fe;border:none">
        <i class="fas fa-file-excel"></i>
        ยกเลิกสัญญาระหว่างสัญญาเรียบร้อยแล้ว — โกดังกลับสู่สถานะว่าง
        <button type="button" class="btn-close btn-close-white ms-auto" onclick="this.parentElement.remove()"></button>
    </div>
    <?php else: ?>
    <div class="alert alert-danger shadow d-flex align-items-center gap-2 mb-0">
        <i class="fas fa-exclamation-circle"></i> เกิดข้อผิดพลาด กรุณาลองใหม่
        <button type="button" class="btn-close ms-auto" onclick="this.parentElement.remove()"></button>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<div class="container-fluid px-4">

    <div class="d-flex align-items-center justify-content-between mb-4">
        <h4 class="mb-0 fw-bold">
            <i class="fas fa-clipboard-list text-warning me-2"></i>จัดการคำขอจอง
        </h4>
        <span class="text-muted" style="font-size:.85rem">
            <i class="fas fa-clock me-1"></i>อัปเดต: <?= date('d/m/Y H:i') ?>
        </span>
    </div>

    <!-- Stats — 6 กล่อง -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-2">
            <a href="bookings.php" class="text-decoration-none">
                <div class="stat-card <?= $filter==='' ? 'active':'' ?>" style="color:#1e293b">
                    <div class="stat-num"><?= $stats['total'] ?></div>
                    <div class="stat-label">ทั้งหมด</div>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-2">
            <a href="bookings.php?status=รออนุมัติ" class="text-decoration-none">
                <div class="stat-card <?= $filter==='รออนุมัติ' ? 'active':'' ?>" style="color:#d97706">
                    <div class="stat-num" style="color:#d97706"><?= $stats['pending'] ?></div>
                    <div class="stat-label">รออนุมัติ</div>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-2">
            <a href="bookings.php?status=อนุมัติ" class="text-decoration-none">
                <div class="stat-card <?= $filter==='อนุมัติ' ? 'active':'' ?>" style="color:#16a34a">
                    <div class="stat-num" style="color:#16a34a"><?= $stats['approved'] ?></div>
                    <div class="stat-label">อนุมัติแล้วใช้งานอยู่</div>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-2">
            <a href="bookings.php?status=ทำสัญญาแล้ว" class="text-decoration-none">
                <div class="stat-card <?= $filter==='ทำสัญญาแล้ว' ? 'active':'' ?>" style="color:#92400e">
                    <div class="stat-num" style="color:#92400e"><?= $stats['contracted'] ?></div>
                    <div class="stat-label">ทำสัญญาแล้ว</div>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-2">
            <a href="bookings.php?status=ยกเลิก" class="text-decoration-none">
                <div class="stat-card <?= $filter==='ยกเลิก' ? 'active':'' ?>" style="color:#dc2626">
                    <div class="stat-num" style="color:#dc2626"><?= $stats['cancelled'] ?></div>
                    <div class="stat-label">ยกเลิก</div>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-2">
            <a href="bookings.php?status=ยกเลิกระหว่างสัญญา" class="text-decoration-none">
                <div class="stat-card <?= $filter==='ยกเลิกระหว่างสัญญา' ? 'active':'' ?>" style="color:#6d28d9">
                    <div class="stat-num" style="color:#6d28d9"><?= $stats['term_count'] ?></div>
                    <div class="stat-label">ยกเลิกระหว่างสัญญา</div>
                </div>
            </a>
        </div>
    </div>

    <!-- Filter -->
    <form method="GET" class="row g-2 mb-3 align-items-end">
        <div class="col-md-4">
            <input type="text" name="search" class="form-control form-control-sm"
                   placeholder="🔍 ค้นหาชื่อ / โกดัง / เบอร์โทร"
                   value="<?= htmlspecialchars($search) ?>">
        </div>
        <div class="col-md-3">
            <select name="status" class="form-select form-select-sm">
                <option value="">-- ทุกสถานะ --</option>
                <option value="รออนุมัติ"           <?= $filter==='รออนุมัติ'           ? 'selected':'' ?>>รออนุมัติ</option>
                <option value="อนุมัติ"             <?= $filter==='อนุมัติ'             ? 'selected':'' ?>>อนุมัติแล้ว</option>
                <option value="ทำสัญญาแล้ว"         <?= $filter==='ทำสัญญาแล้ว'         ? 'selected':'' ?>>ทำสัญญาแล้ว</option>
                <option value="ยกเลิก"              <?= $filter==='ยกเลิก'              ? 'selected':'' ?>>ยกเลิก</option>
                <option value="ยกเลิกระหว่างสัญญา" <?= $filter==='ยกเลิกระหว่างสัญญา' ? 'selected':'' ?>>ยกเลิกระหว่างสัญญา</option>
            </select>
        </div>
        <div class="col-auto">
            <button class="btn btn-dark btn-sm px-3">ค้นหา</button>
            <a href="bookings.php" class="btn btn-outline-secondary btn-sm ms-1">รีเซ็ต</a>
        </div>
    </form>

    <!-- Table -->
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
        <div class="table-responsive">
        <table class="table booking-table mb-0">
            <thead>
                <tr>
                    <th class="ps-3">#</th>
                    <th>รหัสจอง</th>
                    <th>ผู้จอง</th>
                    <th>โกดัง</th>
                    <th>เบอร์โทร</th>
                    <th>วันที่ส่ง</th>
                    <th>สถานะ</th>
                    <th class="text-center">จัดการ</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($bookings)): ?>
            <tr>
                <td colspan="8" class="text-center py-5 text-muted">
                    <i class="fas fa-inbox fa-2x mb-2 d-block"></i>ไม่พบรายการจอง
                </td>
            </tr>
            <?php else: ?>
            <?php foreach ($bookings as $b):
                $raw          = trim($b['booking_status']);
                $isCancelled  = ($raw === 'ยกเลิก');
                $isApproved   = ($raw === 'อนุมัติ');
                $isContract   = ($raw === 'ทำสัญญาแล้ว');
                $isPending    = ($raw === 'รออนุมัติ');
                $isTerminated = ($raw === 'ยกเลิกระหว่างสัญญา');

                if ($isApproved)      { $statusClass = 'badge-approved';   $statusLabel = 'อนุมัติแล้ว'; }
                elseif ($isContract)  { $statusClass = 'badge-contracted'; $statusLabel = 'ทำสัญญาแล้ว'; }
                elseif ($isCancelled) { $statusClass = 'badge-cancelled';  $statusLabel = 'ยกเลิก'; }
                elseif ($isTerminated){ $statusClass = 'badge-terminated'; $statusLabel = 'ยกเลิกระหว่างสัญญา'; }
                else                  { $statusClass = 'badge-pending';    $statusLabel = 'รออนุมัติ'; }

                $uid        = (int)$b['booking_id'];
                $uname      = htmlspecialchars($b['user_name'],      ENT_QUOTES);
                $uwarehouse = htmlspecialchars($b['warehouse_name'], ENT_QUOTES);
                $unote      = htmlspecialchars($b['note'] ?? '',     ENT_QUOTES);
            ?>
            <tr class="<?= ($isCancelled || $isTerminated) ? 'table-light text-muted' : '' ?>">
                <td class="ps-3 text-muted small"><?= $uid ?></td>
                <td>
                    <span style="font-family:monospace;font-size:.8rem;background:#f3f4f6;padding:2px 6px;border-radius:4px;">
                        <?= htmlspecialchars($b['booking_code'] ?? '-') ?>
                    </span>
                </td>
                <td>
                    <div class="fw-semibold"><?= htmlspecialchars($b['user_name']) ?></div>
                    <div class="text-muted" style="font-size:.78rem"><?= htmlspecialchars($b['nickname'] ?? '') ?></div>
                </td>
                <td>
                    <div><?= htmlspecialchars($b['warehouse_name']) ?></div>
                    <div class="text-muted" style="font-size:.78rem"><?= htmlspecialchars($b['location'] ?? '') ?></div>
                </td>
                <td><?= htmlspecialchars($b['phone'] ?? '') ?></td>
                <td style="font-size:.82rem"><?= date('d/m/Y H:i', strtotime($b['created_at'])) ?></td>
                <td>
                    <span class="badge-status <?= $statusClass ?>"><?= $statusLabel ?></span>
                    <?php if ($isTerminated && !empty($b['terminated_at'])): ?>
                    <div class="text-muted" style="font-size:.72rem;margin-top:2px">
                        <i class="fas fa-clock me-1"></i><?= date('d/m/Y', strtotime($b['terminated_at'])) ?>
                    </div>
                    <?php endif; ?>
                </td>
                <td class="text-center">
                    <div class="d-flex gap-1 justify-content-center">

                        <?php if (!empty($b['note'])): ?>
                        <button class="action-btn btn-view" title="ดูหมายเหตุ"
                                onclick="showNote('<?= $unote ?>', '<?= $uname ?>')">
                            <i class="fas fa-eye"></i>
                        </button>
                        <?php endif; ?>

                        <?php if ($isPending): ?>
                            <button class="action-btn btn-approve" title="อนุมัติ"
                                    onclick="openApprove(<?= $uid ?>, '<?= $uname ?>', '<?= $uwarehouse ?>')">
                                <i class="fas fa-check"></i>
                            </button>
                            <button class="action-btn btn-cancel" title="ยกเลิก"
                                    onclick="openCancel(<?= $uid ?>, '<?= $uname ?>', '<?= $uwarehouse ?>')">
                                <i class="fas fa-times"></i>
                            </button>

                        <?php elseif ($isApproved): ?>
                            <a href="contracts.php?booking_id=<?= $uid ?>" class="action-btn btn-contract" title="สร้างสัญญา">
                                <i class="fas fa-file-signature"></i>
                            </a>
                            <button class="action-btn btn-cancel" title="ยกเลิก"
                                    onclick="openCancel(<?= $uid ?>, '<?= $uname ?>', '<?= $uwarehouse ?>')">
                                <i class="fas fa-times"></i>
                            </button>

                        <?php elseif ($isContract): ?>
                            <?php
                            $cstmt = $conn->prepare("SELECT contract_id FROM contracts WHERE booking_id = ? LIMIT 1");
                            $cstmt->bind_param("i", $uid);
                            $cstmt->execute();
                            $crow = $cstmt->get_result()->fetch_assoc();
                            $cstmt->close();
                            ?>
                            <?php if ($crow): ?>
                            <a href="contract_detail.php?id=<?= $crow['contract_id'] ?>" class="action-btn btn-detail" title="ดูสัญญา">
                                <i class="fas fa-eye"></i>
                            </a>
                            <?php endif; ?>
                            <button class="action-btn btn-terminate" title="ยกเลิกสัญญา"
                                    onclick="openTerminate(<?= $uid ?>, '<?= $uname ?>', '<?= $uwarehouse ?>')">
                                <i class="fas fa-file-excel"></i>
                            </button>

                        <?php elseif ($isTerminated): ?>
                            <!-- ดูรายละเอียดการยกเลิก -->
                            <a href="termination_detail.php?id=<?= $uid ?>"
                               class="action-btn btn-termination-detail" title="ดูรายละเอียดการยกเลิก">
                                <i class="fas fa-search"></i>
                            </a>

                        <?php elseif ($isCancelled): ?>
                            <span class="text-muted" style="font-size:.75rem">ยกเลิกแล้ว</span>
                        <?php endif; ?>

                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
        </div>
        </div>
    </div>

</div>

<!-- Modal: อนุมัติ -->
<div class="modal fade" id="approveModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:420px">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-0 pb-0">
                <div style="width:48px;height:48px;background:#d1fae5;border-radius:12px;display:flex;align-items:center;justify-content:center;margin-right:12px">
                    <i class="fas fa-check-circle" style="color:#16a34a;font-size:1.2rem"></i>
                </div>
                <div>
                    <h6 class="modal-title fw-bold mb-0">ยืนยันอนุมัติการจอง</h6>
                    <p class="text-muted mb-0" style="font-size:.82rem">โกดังจะเปลี่ยนสถานะเป็นไม่ว่าง</p>
                </div>
            </div>
            <div class="modal-body pt-3">
                <div style="background:#f0fdf4;border-radius:10px;padding:14px;border:1px solid #bbf7d0">
                    <div style="font-size:.85rem;color:#4b5563">ผู้จอง: <strong id="approveUserName"></strong></div>
                    <div style="font-size:.85rem;color:#4b5563;margin-top:4px">โกดัง: <strong id="approveWarehouse"></strong></div>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">ยกเลิก</button>
                <a id="approveLinkBtn" href="#" class="btn btn-success btn-sm px-4">
                    <i class="fas fa-check me-1"></i>ยืนยันอนุมัติ
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Modal: ยกเลิกจอง -->
<div class="modal fade" id="cancelModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:420px">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-0 pb-0">
                <div style="width:48px;height:48px;background:#fee2e2;border-radius:12px;display:flex;align-items:center;justify-content:center;margin-right:12px">
                    <i class="fas fa-exclamation-triangle" style="color:#dc2626;font-size:1.2rem"></i>
                </div>
                <div>
                    <h6 class="modal-title fw-bold mb-0">ยืนยันยกเลิกการจอง</h6>
                    <p class="text-muted mb-0" style="font-size:.82rem">การกระทำนี้ไม่สามารถย้อนกลับได้</p>
                </div>
            </div>
            <div class="modal-body pt-3">
                <div style="background:#f8f9fc;border-radius:10px;padding:14px">
                    <div style="font-size:.85rem;color:#4b5563">ผู้จอง: <strong id="cancelUserName"></strong></div>
                    <div style="font-size:.85rem;color:#4b5563;margin-top:4px">โกดัง: <strong id="cancelWarehouse"></strong></div>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">ไม่ยกเลิก</button>
                <a id="cancelLinkBtn" href="#" class="btn btn-danger btn-sm px-4">
                    <i class="fas fa-times me-1"></i>ยืนยันยกเลิก
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Modal: ยกเลิกสัญญาระหว่างสัญญา -->
<div class="modal fade" id="terminateModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:480px">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-0 pb-0">
                <div style="width:48px;height:48px;background:#ede9fe;border-radius:12px;display:flex;align-items:center;justify-content:center;margin-right:12px;border:2px solid #c4b5fd">
                    <i class="fas fa-file-excel" style="color:#6d28d9;font-size:1.2rem"></i>
                </div>
                <div>
                    <h6 class="modal-title fw-bold mb-0" style="color:#4c1d95">ยกเลิกสัญญาระหว่างสัญญา</h6>
                    <p class="text-muted mb-0" style="font-size:.82rem">โกดังจะกลับมาเป็น "ว่าง" ทันที</p>
                </div>
                <button type="button" class="btn-close ms-auto" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body pt-3">
                <div style="background:#f5f3ff;border-radius:10px;padding:14px;border:1.5px solid #ddd6fe">
                    <div style="font-size:.85rem;color:#4b5563">ผู้เช่า: <strong id="terminateUserName"></strong></div>
                    <div style="font-size:.85rem;color:#4b5563;margin-top:4px">โกดัง: <strong id="terminateWarehouse"></strong></div>
                </div>
                <div class="terminate-warn">
                    <i class="fas fa-info-circle mt-1" style="flex-shrink:0"></i>
                    <div>
                        สถานะจะเปลี่ยนเป็น <strong>"ยกเลิกระหว่างสัญญา"</strong> (แยกจากยกเลิกปกติ)<br>
                        ข้อมูลและเหตุผลจะถูกบันทึกไว้ดูย้อนหลังได้
                    </div>
                </div>
                <!-- เหตุผล — บังคับกรอก -->
                <div class="mt-3">
                    <label style="font-size:.82rem;font-weight:700;color:#4c1d95;display:block;margin-bottom:6px">
                        <i class="fas fa-comment-alt me-1"></i>สาเหตุการยกเลิกสัญญา <span style="color:red">*</span>
                    </label>
                    <textarea id="terminateReason" rows="3"
                              style="width:100%;border:1.5px solid #c4b5fd;border-radius:8px;padding:8px 12px;font-size:.88rem;outline:none;resize:none;font-family:inherit;background:#faf9ff"
                              placeholder="เช่น ผู้เช่าแจ้งยกเลิกสัญญาก่อนกำหนด, สิ้นสุดการใช้งาน, ผิดเงื่อนไขสัญญา..."></textarea>
                    <div id="reasonError" style="color:red;font-size:.78rem;display:none;margin-top:4px">
                        <i class="fas fa-exclamation-circle me-1"></i>กรุณาระบุสาเหตุการยกเลิก
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">
                    <i class="fas fa-arrow-left me-1"></i>ย้อนกลับ
                </button>
                <button type="button" class="btn btn-sm px-4"
                        style="background:#4c1d95;color:#fff;border:none;border-radius:8px"
                        onclick="confirmTerminate()">
                    <i class="fas fa-file-excel me-1"></i>ยืนยันยกเลิกสัญญา
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal: ดู Note -->
<div class="modal fade" id="noteModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:420px">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-0">
                <h6 class="modal-title fw-bold">
                    <i class="fas fa-comment-dots text-primary me-2"></i>หมายเหตุจากผู้จอง
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="text-muted mb-1" style="font-size:.8rem" id="noteUser"></div>
                <div class="note-box" id="noteContent"></div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
let terminateBookingId = null;

function openApprove(id, name, warehouse) {
    document.getElementById('approveUserName').textContent = name;
    document.getElementById('approveWarehouse').textContent = warehouse;
    document.getElementById('approveLinkBtn').href = 'approve_booking.php?id=' + id;
    new bootstrap.Modal(document.getElementById('approveModal')).show();
}
function openCancel(id, name, warehouse) {
    document.getElementById('cancelUserName').textContent = name;
    document.getElementById('cancelWarehouse').textContent = warehouse;
    document.getElementById('cancelLinkBtn').href = 'cancel_booking.php?id=' + id;
    new bootstrap.Modal(document.getElementById('cancelModal')).show();
}
function openTerminate(id, name, warehouse) {
    terminateBookingId = id;
    document.getElementById('terminateUserName').textContent = name;
    document.getElementById('terminateWarehouse').textContent = warehouse;
    document.getElementById('terminateReason').value = '';
    document.getElementById('reasonError').style.display = 'none';
    new bootstrap.Modal(document.getElementById('terminateModal')).show();
}
function confirmTerminate() {
    const reason = document.getElementById('terminateReason').value.trim();
    if (!reason) {
        document.getElementById('reasonError').style.display = 'block';
        document.getElementById('terminateReason').focus();
        return;
    }
    window.location.href = 'terminate_contract.php?id=' + terminateBookingId
                         + '&reason=' + encodeURIComponent(reason);
}
function showNote(note, name) {
    document.getElementById('noteUser').textContent = 'จาก: ' + name;
    document.getElementById('noteContent').textContent = note;
    new bootstrap.Modal(document.getElementById('noteModal')).show();
}
setTimeout(() => {
    document.querySelectorAll('.toast-fixed .alert').forEach(el => el.remove());
}, 5000);
</script>
</body>
</html>