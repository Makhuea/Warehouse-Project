<?php
session_start();
include("../config/db.php");
require_once("../includes/auth.php");

if(!isset($_GET['id'])){
    header("Location: show_warehouse.php");
    exit();
}

$id = intval($_GET['id']);
$result = mysqli_query($conn, "SELECT * FROM warehouses WHERE warehouse_id='$id'");
if(mysqli_num_rows($result)==0){
    header("Location: show_warehouse.php");
    exit();
}
$row = mysqli_fetch_assoc($result);

$warehouse_types = [
    'อาคารแฝด (ผนังร่วม)',
    'อาคารเดี่ยว (2 คูหา)',
    'อาคารเดี่ยว',
    'อาคารเดี่ยว (3 คูหา)',
    'อาคารพาณิชย์-พักอาศัย (3 คูหา)',
    'ที่ดินเปล่า',
];

/* ── DELETE GALLERY IMAGE ── */
if(isset($_GET['delete_img'])){
    $img_id = intval($_GET['delete_img']);
    $img = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM warehouse_images WHERE id='$img_id'"));
    if($img){
        if(file_exists("../assets/uploads/".$img['image_name'])) unlink("../assets/uploads/".$img['image_name']);
        mysqli_query($conn, "DELETE FROM warehouse_images WHERE id='$img_id'");
    }
    header("Location: edit_warehouse.php?id=$id");
    exit();
}

/* ── REORDER GALLERY (AJAX) ── */
if(isset($_POST['reorder_gallery'])){
    $ids = json_decode($_POST['reorder_gallery'], true);
    if(is_array($ids)){
        foreach($ids as $order => $img_id){
            $img_id = intval($img_id);
            $order  = intval($order);
            mysqli_query($conn, "UPDATE warehouse_images SET sort_order='$order' WHERE id='$img_id' AND warehouse_id='$id'");
        }
    }
    echo json_encode(['ok' => true]);
    exit();
}

/* ── CANCEL BOOKING (AJAX) ── */
if(isset($_POST['cancel_booking'])){
    $b_id = intval($_POST['cancel_booking']);
    mysqli_query($conn, "UPDATE bookings SET booking_status='ยกเลิก' WHERE booking_id='$b_id' AND warehouse_id='$id'");
    echo json_encode(['ok' => true]);
    exit();
}

/* ── UPDATE ── */
if(isset($_POST['update'])){
    $name        = mysqli_real_escape_string($conn, $_POST['warehouse_name']);
    $size        = mysqli_real_escape_string($conn, $_POST['size'] ?? '');
    $area_sqwa   = !empty($_POST['area_sqwa']) ? floatval($_POST['area_sqwa']) : null;
    $area_sqm    = !empty($_POST['area_sqm'])  ? floatval($_POST['area_sqm'])  : null;
    $wh_type     = mysqli_real_escape_string($conn, $_POST['warehouse_type'] ?? '');
    $location    = mysqli_real_escape_string($conn, $_POST['location']);
    $price       = intval($_POST['price']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $lat         = mysqli_real_escape_string($conn, $_POST['lat']);
    $lng         = mysqli_real_escape_string($conn, $_POST['lng']);

    $area_sqwa_val = ($area_sqwa === null) ? 'NULL' : "'$area_sqwa'";
    $area_sqm_val  = ($area_sqm  === null) ? 'NULL' : "'$area_sqm'";

    $cover_name = $row['image'];
    if($_FILES['cover_image']['name'] != ""){
        if($cover_name != "" && file_exists("../assets/uploads/".$cover_name))
            unlink("../assets/uploads/".$cover_name);
        $cover_name = time().'_'.$_FILES['cover_image']['name'];
        move_uploaded_file($_FILES['cover_image']['tmp_name'], "../assets/uploads/".$cover_name);
    }

    mysqli_query($conn,"
        UPDATE warehouses SET
        warehouse_name='$name', size='$size',
        area_sqwa=$area_sqwa_val, area_sqm=$area_sqm_val,
        warehouse_type='$wh_type',
        location='$location', price='$price',
        description='$description', image='$cover_name', lat='$lat', lng='$lng'
        WHERE warehouse_id='$id'
    ");

    /* อัปโหลด gallery ใหม่ — เรียง sort_order ต่อจากรูปเดิม */
    $max_order_res = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COALESCE(MAX(sort_order),0)+1 AS next_order FROM warehouse_images WHERE warehouse_id='$id'"));
    $max_order = intval($max_order_res['next_order']);
    $files = $_FILES['gallery_images'];
    for($i=0; $i < count($files['name']); $i++){
        if($files['name'][$i] != ""){
            $image_name = time().'_'.$i.'_'.$files['name'][$i];
            move_uploaded_file($files['tmp_name'][$i], "../assets/uploads/".$image_name);
            $so = $max_order + $i;
            mysqli_query($conn,"INSERT INTO warehouse_images (warehouse_id,image_name,sort_order) VALUES ('$id','$image_name','$so')");
        }
    }

    /* อัปเดต sort_order จาก drag-drop */
    if(!empty($_POST['gallery_order'])){
        $ids = json_decode($_POST['gallery_order'], true);
        if(is_array($ids)){
            foreach($ids as $order => $img_id){
                $img_id = intval($img_id);
                mysqli_query($conn, "UPDATE warehouse_images SET sort_order='$order' WHERE id='$img_id' AND warehouse_id='$id'");
            }
        }
    }

    $success = true;
    $row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM warehouses WHERE warehouse_id='$id'"));
}

$gallery_imgs = mysqli_fetch_all(mysqli_query($conn,
    "SELECT * FROM warehouse_images WHERE warehouse_id='$id' ORDER BY sort_order ASC, id ASC"
), MYSQLI_ASSOC);

/* ── Real-time status ── */
$active_bookings = mysqli_fetch_all(mysqli_query($conn,"
    SELECT b.*,
           COALESCE(b.nickname, u.name, 'ไม่ระบุชื่อ') as renter_name,
           b.phone as renter_phone
    FROM bookings b
    LEFT JOIN users u ON b.user_id = u.user_id
    WHERE b.warehouse_id = '$id'
      AND b.booking_status IN ('อนุมัติ','ทำสัญญาแล้ว','รออนุมัติ')
    ORDER BY b.booking_id DESC
"), MYSQLI_ASSOC);

$real_status = 'ว่าง';
foreach($active_bookings as $ab){
    if(in_array($ab['booking_status'], ['อนุมัติ','ทำสัญญาแล้ว'])){
        $real_status = 'ไม่ว่าง'; break;
    }
}
$draft_key = "edit_draft_wh_$id";
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>แก้ไขโกดัง — <?= htmlspecialchars($row['warehouse_name']) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600&family=Prompt:wght@500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/sidebar.css">
<style>
:root{--ink:#0f172a;--gold:#f4b860;--gold-d:#d4952a;--ok:#16a34a;--danger:#dc2626;--muted:#64748b;--bg:#f4f6f9;--card:#ffffff;--border:#e2e8f0;--radius:14px;--shadow:0 2px 14px rgba(0,0,0,.07);}
*{box-sizing:border-box;}
body{font-family:'Sarabun',sans-serif;background:var(--bg);padding-top:70px;padding-bottom:80px;color:var(--ink);}
.edit-wrap{max-width:900px;margin:0 auto;padding:0 20px 40px;}
.sec-card{background:var(--card);border-radius:var(--radius);box-shadow:var(--shadow);margin-bottom:20px;overflow:hidden;}
.sec-header{padding:16px 22px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:10px;}
.sec-header .sec-icon{width:34px;height:34px;border-radius:9px;background:#fef3c7;display:flex;align-items:center;justify-content:center;color:var(--gold-d);font-size:.85rem;}
.sec-header h6{font-family:'Prompt',sans-serif;font-weight:700;margin:0;font-size:.97rem;}
.sec-body{padding:22px;}
.field-group{margin-bottom:16px;}
.field-label{display:block;font-size:.82rem;font-weight:600;color:var(--muted);margin-bottom:6px;text-transform:uppercase;letter-spacing:.03em;}
.field-input{width:100%;border:1.5px solid var(--border);border-radius:10px;padding:10px 14px;font-family:'Sarabun',sans-serif;font-size:.92rem;outline:none;transition:border .2s,box-shadow .2s;color:var(--ink);background:#fff;}
.field-input:focus{border-color:var(--gold);box-shadow:0 0 0 3px rgba(244,184,96,.15);}
.field-input[readonly]{background:#f8fafc;color:var(--muted);cursor:not-allowed;}
.input-unit-wrap{position:relative;display:flex;align-items:center;}
.input-unit-wrap .field-input{padding-right:80px;}
.input-unit{position:absolute;right:12px;font-size:.78rem;color:var(--muted);font-weight:600;white-space:nowrap;pointer-events:none;}
.area-info{background:#f8fafc;border:1px solid var(--border);border-radius:10px;padding:12px 16px;margin-top:14px;display:flex;gap:20px;flex-wrap:wrap;align-items:center;}
.area-info-item{display:flex;flex-direction:column;gap:2px;}
.area-info-item .label{font-size:.72rem;color:var(--muted);font-weight:600;text-transform:uppercase;}
.area-info-item .val{font-family:'Prompt',sans-serif;font-size:1rem;font-weight:700;color:var(--ink);}
.area-info-item .val .unit{font-size:.72rem;color:var(--muted);font-weight:400;}
.type-select{appearance:none;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%2364748b' d='M6 8L1 3h10z'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right 14px center;padding-right:36px;cursor:pointer;}
.cover-preview-wrap{position:relative;height:200px;border-radius:12px;overflow:hidden;background:#f1f5f9;border:2px dashed var(--border);margin-bottom:12px;cursor:pointer;transition:border .2s;}
.cover-preview-wrap:hover{border-color:var(--gold);}
.cover-preview-wrap img{width:100%;height:100%;object-fit:cover;}
.cover-preview-overlay{position:absolute;inset:0;background:rgba(0,0,0,.4);display:flex;align-items:center;justify-content:center;opacity:0;transition:.2s;color:#fff;font-size:.88rem;gap:6px;}
.cover-preview-wrap:hover .cover-preview-overlay{opacity:1;}
.gallery-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(120px,1fr));gap:10px;margin-bottom:14px;}
.gallery-item{position:relative;border-radius:10px;overflow:hidden;aspect-ratio:4/3;border:2px solid var(--border);cursor:grab;user-select:none;transition:transform .15s,box-shadow .15s;}
.gallery-item.sortable-chosen{opacity:.7;transform:scale(1.03);box-shadow:0 8px 24px rgba(0,0,0,.18);}
.gallery-item.sortable-ghost{opacity:.3;}
.gallery-item img{width:100%;height:100%;object-fit:cover;pointer-events:none;}
.gallery-order-badge{position:absolute;top:5px;left:6px;background:rgba(0,0,0,.6);color:#fff;font-size:.62rem;font-weight:700;padding:2px 7px;border-radius:4px;pointer-events:none;}
.gallery-del{position:absolute;top:5px;right:5px;width:24px;height:24px;background:rgba(220,38,38,.9);color:#fff;border:none;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:.72rem;cursor:pointer;opacity:0;transition:.15s;text-decoration:none;}
.gallery-item:hover .gallery-del{opacity:1;}
.drag-hint{font-size:.74rem;color:var(--muted);margin-bottom:10px;display:flex;align-items:center;gap:5px;}
.upload-area{border:2px dashed var(--border);border-radius:12px;padding:24px;text-align:center;cursor:pointer;transition:.2s;color:var(--muted);font-size:.85rem;}
.upload-area:hover{border-color:var(--gold);color:var(--ink);background:#fffbeb;}
.upload-area i{font-size:1.8rem;margin-bottom:8px;display:block;color:var(--gold);}
.upload-area input{display:none;}
.gallery-new-preview{display:grid;grid-template-columns:repeat(auto-fill,minmax(100px,1fr));gap:8px;margin-top:8px;}
.prev-item{position:relative;aspect-ratio:4/3;border-radius:8px;overflow:hidden;border:2px solid var(--border);cursor:grab;user-select:none;}
.prev-item img{width:100%;height:100%;object-fit:cover;pointer-events:none;}
.prev-item .prev-num{position:absolute;bottom:4px;left:5px;background:rgba(0,0,0,.5);color:#fff;font-size:.62rem;padding:1px 6px;border-radius:4px;pointer-events:none;}
.prev-item.sortable-ghost{opacity:.3;}
.prev-item.sortable-chosen{opacity:.7;transform:scale(1.03);}
.coord-row{display:grid;grid-template-columns:1fr 1fr;gap:12px;}
.action-bar{position:fixed;bottom:0;left:0;right:0;background:var(--ink);padding:14px 24px;display:flex;align-items:center;justify-content:space-between;z-index:200;box-shadow:0 -4px 20px rgba(0,0,0,.15);}
.action-bar .save-info{color:rgba(255,255,255,.5);font-size:.82rem;}
.action-bar .action-btns{display:flex;gap:10px;}
.btn-save{background:var(--gold);color:var(--ink);border:none;border-radius:10px;padding:10px 26px;font-family:'Prompt',sans-serif;font-weight:700;font-size:.9rem;cursor:pointer;display:flex;align-items:center;gap:8px;transition:.2s;}
.btn-save:hover{background:var(--gold-d);transform:translateY(-1px);}
.btn-back-bar{background:rgba(255,255,255,.1);color:#fff;border:1px solid rgba(255,255,255,.2);border-radius:10px;padding:10px 20px;font-family:'Sarabun',sans-serif;font-size:.88rem;cursor:pointer;text-decoration:none;display:flex;align-items:center;gap:6px;transition:.2s;}
.btn-back-bar:hover{background:rgba(255,255,255,.15);color:#fff;}
.draft-banner{background:#fffbeb;border:1.5px solid #fde68a;border-radius:10px;padding:10px 16px;margin-bottom:16px;display:flex;align-items:center;gap:10px;font-size:.85rem;color:#92400e;}
.draft-btn-restore{background:none;border:1px solid #fde68a;border-radius:6px;color:#92400e;font-size:.78rem;padding:4px 12px;cursor:pointer;margin-left:auto;}
.draft-btn-restore:hover{background:#fef3c7;}
.draft-btn-clear{background:none;border:none;color:#b45309;font-size:.8rem;cursor:pointer;padding:4px 8px;}
.toast-wrap{position:fixed;top:80px;right:20px;z-index:9999;}
.toast-msg{background:#0f172a;color:#fff;padding:12px 20px;border-radius:12px;display:flex;align-items:center;gap:10px;font-size:.88rem;box-shadow:0 8px 24px rgba(0,0,0,.2);animation:slideIn .3s ease;}
.toast-msg i{color:var(--gold);}
@keyframes slideIn{from{transform:translateX(30px);opacity:0;}to{transform:translateX(0);opacity:1;}}
.real-status-box{display:flex;align-items:center;gap:12px;padding:14px 18px;border-radius:12px;border:2px solid;margin-bottom:0;}
.real-status-box.status-ok{background:#f0fdf4;border-color:#86efac;}
.real-status-box.status-no{background:#fff1f2;border-color:#fca5a5;}
.real-status-icon{width:38px;height:38px;border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:1rem;}
.status-ok .real-status-icon{background:#dcfce7;color:#16a34a;}
.status-no .real-status-icon{background:#fee2e2;color:#dc2626;}
.real-status-text .label{font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--muted);}
.real-status-text .val{font-family:'Prompt',sans-serif;font-weight:700;font-size:1.05rem;}
.status-ok .real-status-text .val{color:#15803d;}
.status-no .real-status-text .val{color:#b91c1c;}
.booking-card{background:#fff;border:1.5px solid var(--border);border-radius:12px;padding:14px 16px;display:flex;align-items:center;gap:14px;margin-top:10px;}
.booking-card.booking-active{border-color:#fca5a5;background:#fff9f9;}
.booking-card.booking-pending{border-color:#fde68a;background:#fffdf0;}
.booking-avatar{width:40px;height:40px;border-radius:50%;background:var(--gold);color:var(--ink);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.95rem;flex-shrink:0;}
.booking-info{flex:1;min-width:0;}
.booking-info .bname{font-weight:700;font-size:.9rem;}
.booking-info .bmeta{font-size:.77rem;color:var(--muted);margin-top:2px;}
.booking-badge{padding:3px 10px;border-radius:20px;font-size:.72rem;font-weight:700;}
.b-approved{background:#fee2e2;color:#b91c1c;border:1px solid #fca5a5;}
.b-contract{background:#dcfce7;color:#15803d;border:1px solid #86efac;}
.b-pending{background:#fef9c3;color:#854d0e;border:1px solid #fde047;}
.btn-cancel-booking{background:#fee2e2;color:#dc2626;border:1.5px solid #fca5a5;border-radius:8px;padding:6px 14px;font-size:.78rem;font-weight:600;cursor:pointer;transition:.15s;white-space:nowrap;font-family:'Sarabun',sans-serif;}
.btn-cancel-booking:hover{background:#dc2626;color:#fff;border-color:#dc2626;}
.btn-view-booking{background:#f1f5f9;color:#475569;border:1.5px solid #e2e8f0;border-radius:8px;padding:6px 14px;font-size:.78rem;font-weight:600;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:4px;transition:.15s;white-space:nowrap;}
.btn-view-booking:hover{background:#e2e8f0;color:#0f172a;}
</style>
</head>
<body>

<?php include("includes/sidebar.php"); ?>

<?php if(isset($success)): ?>
<div class="toast-wrap" id="toastWrap">
    <div class="toast-msg"><i class="fas fa-check-circle"></i>บันทึกข้อมูลโกดังสำเร็จแล้ว</div>
</div>
<script>setTimeout(()=>{ document.getElementById('toastWrap')?.remove(); }, 3000);</script>
<?php endif; ?>

<div class="toast-wrap" id="toastCancel" style="display:none">
    <div class="toast-msg" style="background:#dc2626"><i class="fas fa-ban"></i>ยกเลิกการจองเรียบร้อยแล้ว</div>
</div>

<div class="edit-wrap">
    <div class="d-flex align-items-center gap-3 mb-3">
        <a href="show_warehouse.php" style="color:var(--muted);text-decoration:none;font-size:.85rem">
            <i class="fas fa-arrow-left me-1"></i>กลับ
        </a>
        <div>
            <h4 class="fw-bold mb-0" style="font-family:'Prompt',sans-serif">แก้ไขโกดัง</h4>
            <div class="text-muted" style="font-size:.8rem">
                <?= htmlspecialchars($row['warehouse_name']) ?>
                <?php if(!empty($row['warehouse_code'])): ?>· <span style="font-family:monospace"><?= $row['warehouse_code'] ?></span><?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Draft banner -->
    <div class="draft-banner" id="draftBanner" style="display:none">
        <i class="fas fa-history" style="color:#d97706"></i>
        <span>พบข้อมูลที่กรอกค้างไว้ก่อนหน้า</span>
        <button class="draft-btn-restore" onclick="restoreDraft()"><i class="fas fa-undo me-1"></i>กู้คืน Draft</button>
        <button class="draft-btn-clear" onclick="clearDraft()">✕</button>
    </div>

    <form method="POST" enctype="multipart/form-data" id="editForm">
    <input type="hidden" name="update" value="1">
    <input type="hidden" name="gallery_order" id="galleryOrderInput" value="">

    <!-- ── ข้อมูลพื้นฐาน ── -->
    <div class="sec-card">
        <div class="sec-header">
            <div class="sec-icon"><i class="fas fa-info"></i></div>
            <h6>ข้อมูลพื้นฐาน</h6>
        </div>
        <div class="sec-body">
            <?php if(!empty($row['warehouse_code'])): ?>
            <div class="field-group">
                <label class="field-label">รหัสโกดัง</label>
                <input type="text" class="field-input" value="<?= htmlspecialchars($row['warehouse_code']) ?>" readonly>
            </div>
            <?php endif; ?>
            <div class="row">
                <div class="col-md-8">
                    <div class="field-group">
                        <label class="field-label">ชื่อโกดัง <span style="color:red">*</span></label>
                        <input type="text" name="warehouse_name" id="f_warehouse_name" class="field-input"
                               value="<?= htmlspecialchars($row['warehouse_name']) ?>" required>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="field-group">
                        <label class="field-label">ประเภทโกดัง</label>
                        <select name="warehouse_type" id="f_warehouse_type" class="field-input type-select">
                            <option value="">— เลือกประเภท —</option>
                            <?php foreach($warehouse_types as $t): ?>
                            <option value="<?= htmlspecialchars($t) ?>" <?= ($row['warehouse_type'] ?? '') === $t ? 'selected' : '' ?>><?= htmlspecialchars($t) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-6">
                    <div class="field-group">
                        <label class="field-label"><i class="fas fa-vector-square me-1" style="color:var(--gold-d)"></i>พื้นที่โกดังทั้งหมด</label>
                        <div class="input-unit-wrap">
                            <input type="number" name="area_sqwa" id="area_sqwa" class="field-input"
                                   value="<?= !empty($row['area_sqwa']) ? $row['area_sqwa'] : '' ?>"
                                   placeholder="0.00" step="0.01" min="0" oninput="calcArea()">
                            <span class="input-unit">ตารางวา</span>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="field-group">
                        <label class="field-label"><i class="fas fa-building me-1" style="color:var(--gold-d)"></i>พื้นที่ใช้สร้อย</label>
                        <div class="input-unit-wrap">
                            <input type="number" name="area_sqm" id="area_sqm" class="field-input"
                                   value="<?= !empty($row['area_sqm']) ? $row['area_sqm'] : '' ?>"
                                   placeholder="0.00" step="0.01" min="0" oninput="calcArea()">
                            <span class="input-unit">ตารางเมตร</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="area-info" id="areaInfo" style="display:<?= (!empty($row['area_sqwa']) || !empty($row['area_sqm'])) ? 'flex' : 'none' ?>">
                <div class="area-info-item">
                    <span class="label">พื้นที่ทั้งหมด</span>
                    <span class="val" id="infoSqwa"><?= !empty($row['area_sqwa']) ? number_format($row['area_sqwa'],2).' <span class="unit">ตร.ว</span>' : '—' ?></span>
                </div>
                <div class="area-info-item" style="color:var(--muted)">→</div>
                <div class="area-info-item">
                    <span class="label">เท่ากับ</span>
                    <span class="val" id="infoSqm2"><?= !empty($row['area_sqwa']) ? number_format($row['area_sqwa']*4,2).' <span class="unit">ตร.ม</span>' : '—' ?></span>
                </div>
                <div style="flex:1"></div>
                <div class="area-info-item">
                    <span class="label">พื้นที่ใช้สร้อย</span>
                    <span class="val" id="infoSqm"><?= !empty($row['area_sqm']) ? number_format($row['area_sqm'],2).' <span class="unit">ตร.ม</span>' : '—' ?></span>
                </div>
            </div>
            <input type="hidden" name="size" id="sizeHidden" value="<?= htmlspecialchars($row['size'] ?? '') ?>">
            <div class="row mt-3">
                <div class="col-md-6">
                    <div class="field-group">
                        <label class="field-label">ที่ตั้ง / โซน</label>
                        <input type="text" name="location" id="f_location" class="field-input"
                               value="<?= htmlspecialchars($row['location'] ?? '') ?>" placeholder="เช่น ลำลูกกาคลอง 5">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="field-group">
                        <label class="field-label">ราคา (บาท/เดือน) <span style="color:red">*</span></label>
                        <input type="number" name="price" id="f_price" class="field-input"
                               value="<?= $row['price'] ?>" required min="0">
                    </div>
                </div>
            </div>
            <!-- Real status -->
            <div class="field-group">
                <label class="field-label"><i class="fas fa-circle me-1" style="color:var(--gold-d)"></i>สถานะปัจจุบัน (real-time)</label>
                <div class="real-status-box <?= $real_status === 'ว่าง' ? 'status-ok' : 'status-no' ?>">
                    <div class="real-status-icon"><i class="fas fa-<?= $real_status === 'ว่าง' ? 'check-circle' : 'times-circle' ?>"></i></div>
                    <div class="real-status-text">
                        <div class="label">สถานะโกดัง</div>
                        <div class="val"><?= $real_status === 'ว่าง' ? '✓ ว่าง — พร้อมรับผู้เช่า' : '✗ ไม่ว่าง — มีผู้เช่าอยู่' ?></div>
                    </div>
                    <div style="margin-left:auto;font-size:.75rem;color:var(--muted);text-align:right;line-height:1.5">คำนวณจาก<br>การจองจริง</div>
                </div>
                <?php if(!empty($active_bookings)): ?>
                <div style="margin-top:14px">
                    <div style="font-size:.75rem;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.05em;margin-bottom:6px">
                        <i class="fas fa-clipboard-list me-1"></i>การจองที่เกี่ยวข้อง (<?= count($active_bookings) ?> รายการ)
                    </div>
                    <?php foreach($active_bookings as $ab):
                        $initial    = mb_substr($ab['renter_name'] ?? 'U', 0, 1);
                        $b_class    = in_array($ab['booking_status'],['อนุมัติ','ทำสัญญาแล้ว']) ? 'booking-active' : 'booking-pending';
                        $badge_class = match($ab['booking_status']){'อนุมัติ'=>'b-approved','ทำสัญญาแล้ว'=>'b-contract',default=>'b-pending'};
                    ?>
                    <div class="booking-card <?= $b_class ?>" id="bcard-<?= $ab['booking_id'] ?>">
                        <div class="booking-avatar"><?= htmlspecialchars($initial) ?></div>
                        <div class="booking-info">
                            <div class="bname"><?= htmlspecialchars($ab['renter_name'] ?? 'ไม่ระบุชื่อ') ?></div>
                            <div class="bmeta">
                                <?php if(!empty($ab['renter_phone'])): ?><i class="fas fa-phone me-1"></i><?= htmlspecialchars($ab['renter_phone']) ?> &nbsp;·&nbsp; <?php endif; ?>
                                <i class="fas fa-calendar me-1"></i><?= date('d/m/Y', strtotime($ab['start_date'] ?? 'now')) ?>
                                <?php if(!empty($ab['end_date'])): ?> – <?= date('d/m/Y', strtotime($ab['end_date'])) ?><?php endif; ?>
                            </div>
                        </div>
                        <span class="booking-badge <?= $badge_class ?>"><?= $ab['booking_status'] ?></span>
                        <div style="display:flex;gap:6px;margin-left:8px">
                            <a href="bookings.php" class="btn-view-booking"><i class="fas fa-eye"></i> ดู</a>
                            <?php if(in_array($ab['booking_status'], ['อนุมัติ','ทำสัญญาแล้ว','รออนุมัติ'])): ?>
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
            <div class="field-group">
                <label class="field-label">รายละเอียด</label>
                <textarea name="description" id="f_description" class="field-input" rows="3"
                          placeholder="รายละเอียดเพิ่มเติม..."><?= htmlspecialchars($row['description'] ?? '') ?></textarea>
            </div>
        </div>
    </div>

    <!-- ── GPS ── -->
    <div class="sec-card">
        <div class="sec-header"><div class="sec-icon"><i class="fas fa-map-marker-alt"></i></div><h6>ตำแหน่ง GPS</h6></div>
        <div class="sec-body">
            <div class="coord-row">
                <div class="field-group mb-0">
                    <label class="field-label">Latitude</label>
                    <input type="text" name="lat" id="f_lat" class="field-input" value="<?= htmlspecialchars($row['lat'] ?? '') ?>" placeholder="เช่น 13.8880">
                </div>
                <div class="field-group mb-0">
                    <label class="field-label">Longitude</label>
                    <input type="text" name="lng" id="f_lng" class="field-input" value="<?= htmlspecialchars($row['lng'] ?? '') ?>" placeholder="เช่น 100.7248">
                </div>
            </div>
            <p class="text-muted mt-2" style="font-size:.78rem"><i class="fas fa-info-circle me-1"></i>หา lat/lng จาก Google Maps → คลิกขวา → "What's here?"</p>
        </div>
    </div>

    <!-- ── รูปหน้าปก ── -->
    <div class="sec-card">
        <div class="sec-header"><div class="sec-icon"><i class="fas fa-image"></i></div><h6>รูปหน้าปก</h6></div>
        <div class="sec-body">
            <div class="cover-preview-wrap" onclick="document.getElementById('coverInput').click()">
                <img id="coverImg"
                     src="<?= !empty($row['image']) ? '../assets/uploads/'.htmlspecialchars($row['image']) : '../assets/images/no-image.jpg' ?>"
                     onerror="this.src='../assets/images/no-image.jpg'">
                <div class="cover-preview-overlay"><i class="fas fa-camera"></i> เปลี่ยนรูป</div>
            </div>
            <input type="file" id="coverInput" name="cover_image" accept="image/*" onchange="previewCover(event)" style="display:none">
            <p class="text-muted" style="font-size:.78rem"><i class="fas fa-info-circle me-1"></i>คลิกที่รูปเพื่อเปลี่ยน รองรับ JPG, PNG, WebP</p>
        </div>
    </div>

    <!-- ── Gallery + Sort ── -->
    <div class="sec-card">
        <div class="sec-header">
            <div class="sec-icon"><i class="fas fa-images"></i></div>
            <h6>รูป Gallery <span class="badge bg-secondary ms-2" style="font-size:.7rem" id="galleryCount"><?= count($gallery_imgs) ?> รูป</span></h6>
        </div>
        <div class="sec-body">
            <?php if(!empty($gallery_imgs)): ?>
            <div class="drag-hint"><i class="fas fa-grip-vertical"></i>ลากเพื่อเรียงลำดับรูป — รูปแรกจะแสดงก่อนในหน้ารายละเอียด</div>
            <div class="gallery-grid" id="gallerySort">
                <?php foreach($gallery_imgs as $idx => $gi): ?>
                <div class="gallery-item" data-id="<?= $gi['id'] ?>">
                    <img src="../assets/uploads/<?= htmlspecialchars($gi['image_name']) ?>" onerror="this.src='../assets/images/no-image.jpg'">
                    <div class="gallery-order-badge" id="badge-<?= $gi['id'] ?>"><?= $idx + 1 ?></div>
                    <a href="?id=<?= $id ?>&delete_img=<?= $gi['id'] ?>" class="gallery-del" onclick="return confirm('ลบรูปนี้?')"><i class="fas fa-times"></i></a>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            <div class="upload-area" onclick="document.getElementById('galleryInput').click()">
                <i class="fas fa-cloud-upload-alt"></i>
                <strong>คลิกเพื่ออัปโหลดรูปใหม่</strong><br>
                <span style="font-size:.78rem">เลือกได้หลายรูปพร้อมกัน</span>
                <input type="file" id="galleryInput" name="gallery_images[]" accept="image/*" multiple onchange="previewGallery(event)">
            </div>
            <div id="newGalleryWrap" style="display:none;margin-top:14px">
                <div class="drag-hint"><i class="fas fa-grip-vertical"></i>ลากเพื่อเรียงลำดับรูปใหม่ก่อนบันทึก</div>
                <div class="gallery-new-preview" id="galleryNewPreview"></div>
            </div>
        </div>
    </div>

    <!-- Action Bar -->
    <div class="action-bar">
        <span class="save-info"><i class="fas fa-info-circle me-1"></i>แก้ไขแล้วกด "บันทึก"</span>
        <div class="action-btns">
            <a href="../public/warehouse_detail.php?id=<?= $id ?>" target="_blank" class="btn-back-bar"><i class="fas fa-eye"></i> ดูหน้าเว็บ</a>
            <a href="show_warehouse.php" class="btn-back-bar"><i class="fas fa-arrow-left"></i> กลับ</a>
            <button type="submit" class="btn-save"><i class="fas fa-save"></i> บันทึกการแก้ไข</button>
        </div>
    </div>
    </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
const DRAFT_KEY = '<?= $draft_key ?>';
const DRAFT_FIELDS = ['f_warehouse_name','f_warehouse_type','area_sqwa','area_sqm','f_location','f_price','f_description','f_lat','f_lng'];

/* ── Draft ── */
function saveDraft(){
    const d = {};
    DRAFT_FIELDS.forEach(id => { const el = document.getElementById(id); if(el) d[id] = el.value; });
    localStorage.setItem(DRAFT_KEY, JSON.stringify(d));
}
function loadDraft(){
    const raw = localStorage.getItem(DRAFT_KEY);
    if(!raw) return;
    try {
        const d = JSON.parse(raw);
        const changed = DRAFT_FIELDS.some(id => { const el=document.getElementById(id); return el && d[id]!==undefined && d[id]!==el.value; });
        if(changed) document.getElementById('draftBanner').style.display = 'flex';
    } catch(e){}
}
function restoreDraft(){
    const d = JSON.parse(localStorage.getItem(DRAFT_KEY)||'{}');
    DRAFT_FIELDS.forEach(id => { const el=document.getElementById(id); if(el && d[id]!==undefined) el.value=d[id]; });
    calcArea();
    document.getElementById('draftBanner').style.display = 'none';
}
function clearDraft(){
    localStorage.removeItem(DRAFT_KEY);
    document.getElementById('draftBanner').style.display = 'none';
}
DRAFT_FIELDS.forEach(id => { const el=document.getElementById(id); if(el) el.addEventListener('input', saveDraft); });
document.getElementById('editForm').addEventListener('submit', () => localStorage.removeItem(DRAFT_KEY));

/* ── Sortable: gallery เดิม ── */
const gallerySortEl = document.getElementById('gallerySort');
if(gallerySortEl){
    Sortable.create(gallerySortEl, {
        animation: 150,
        ghostClass: 'sortable-ghost',
        chosenClass: 'sortable-chosen',
        onEnd(){
            const ids = [...gallerySortEl.querySelectorAll('.gallery-item')].map(el => el.dataset.id);
            ids.forEach((imgId, i) => { const b=document.getElementById('badge-'+imgId); if(b) b.textContent=i+1; });
            document.getElementById('galleryOrderInput').value = JSON.stringify(ids);
        }
    });
}

/* ── Sortable: รูปใหม่ ── */
let newSortable = null;
function previewGallery(e){
    const files = [...e.target.files];
    const wrap = document.getElementById('galleryNewPreview');
    wrap.innerHTML = '';
    document.getElementById('newGalleryWrap').style.display = files.length ? 'block' : 'none';
    document.getElementById('galleryCount').textContent = (<?= count($gallery_imgs) ?> + files.length) + ' รูป';
    files.forEach((file, i) => {
        const reader = new FileReader();
        reader.onload = () => {
            const div = document.createElement('div');
            div.className = 'prev-item';
            div.dataset.idx = i;
            div.innerHTML = `<img src="${reader.result}"><span class="prev-num">${i+1}</span>`;
            wrap.appendChild(div);
        };
        reader.readAsDataURL(file);
    });
    setTimeout(() => {
        if(newSortable) newSortable.destroy();
        newSortable = Sortable.create(wrap, {
            animation: 150,
            ghostClass: 'sortable-ghost',
            chosenClass: 'sortable-chosen',
            onEnd(){
                wrap.querySelectorAll('.prev-num').forEach((el,i) => el.textContent = i+1);
            }
        });
    }, 200);
}

/* ── Cover preview ── */
function previewCover(e){
    const reader = new FileReader();
    reader.onload = () => { document.getElementById('coverImg').src = reader.result; saveDraft(); };
    reader.readAsDataURL(e.target.files[0]);
}

/* ── Area calc ── */
function calcArea(){
    const sqwa = parseFloat(document.getElementById('area_sqwa').value)||0;
    const sqm  = parseFloat(document.getElementById('area_sqm').value)||0;
    const box  = document.getElementById('areaInfo');
    if(sqwa>0||sqm>0){
        box.style.display='flex';
        document.getElementById('infoSqwa').innerHTML  = sqwa>0?`${sqwa.toLocaleString()} <span class="unit">ตร.ว</span>`:'—';
        document.getElementById('infoSqm2').innerHTML  = sqwa>0?`${(sqwa*4).toLocaleString()} <span class="unit">ตร.ม</span>`:'—';
        document.getElementById('infoSqm').innerHTML   = sqm>0?`${sqm.toLocaleString()} <span class="unit">ตร.ม</span>`:'—';
        let p=[]; if(sqwa>0)p.push(sqwa+' ตร.ว'); if(sqm>0)p.push(sqm+' ตร.ม (ใช้สร้อย)');
        document.getElementById('sizeHidden').value=p.join(' / ');
    } else { box.style.display='none'; }
    saveDraft();
}

/* ── Cancel booking ── */
function cancelBooking(bookingId, renterName, btn){
    if(!confirm(`ยืนยันยกเลิกการจองของ "${renterName}"?`)) return;
    btn.disabled=true; btn.innerHTML='<i class="fas fa-spinner fa-spin me-1"></i>กำลังยกเลิก...';
    const fd=new FormData(); fd.append('cancel_booking',bookingId);
    fetch('edit_warehouse.php?id=<?= $id ?>',{method:'POST',body:fd})
        .then(r=>r.json()).then(data=>{
            if(data.ok){
                const card=document.getElementById('bcard-'+bookingId);
                if(card) card.style.cssText='opacity:0;transform:translateX(20px);transition:.3s';
                setTimeout(()=>card?.remove(),350);
                const t=document.getElementById('toastCancel');
                t.style.display='block'; setTimeout(()=>t.style.display='none',4000);
            }
        }).catch(()=>{ btn.disabled=false; btn.innerHTML='<i class="fas fa-ban me-1"></i>ยกเลิก'; alert('เกิดข้อผิดพลาด'); });
}

document.addEventListener('DOMContentLoaded', ()=>{ loadDraft(); calcArea(); });
</script>
</body>
</html>