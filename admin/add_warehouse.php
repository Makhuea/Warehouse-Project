<?php
session_start();
include("../config/db.php");
require_once("../includes/auth.php");

/* สร้าง warehouse_code อัตโนมัติ */
$get_code = mysqli_query($conn, "SELECT warehouse_code FROM warehouses ORDER BY warehouse_code DESC LIMIT 1");
$data = mysqli_fetch_assoc($get_code);
if($data){
    $last_number = (int)substr($data['warehouse_code'], 2);
    $new_number  = $last_number + 1;
} else {
    $new_number = 1;
}
$warehouse_code = "WH" . str_pad($new_number, 3, "0", STR_PAD_LEFT);

$warehouse_types = [
    'อาคารแฝด (ผนังร่วม)',
    'อาคารเดี่ยว (2 คูหา)',
    'อาคารเดี่ยว',
    'อาคารเดี่ยว (3 คูหา)',
    'อาคารพาณิชย์-พักอาศัย (3 คูหา)',
    'ที่ดินเปล่า',
];

/* บันทึก */
if(isset($_POST['add'])){
    $name           = mysqli_real_escape_string($conn, $_POST['warehouse_name']);
    $size           = mysqli_real_escape_string($conn, $_POST['size'] ?? '');
    $area_sqwa      = !empty($_POST['area_sqwa'])  ? floatval($_POST['area_sqwa'])  : 'NULL';
    $area_sqm       = !empty($_POST['area_sqm'])   ? floatval($_POST['area_sqm'])   : 'NULL';
    $wh_type        = mysqli_real_escape_string($conn, $_POST['warehouse_type'] ?? '');
    $location       = mysqli_real_escape_string($conn, $_POST['location']);
    $price          = intval($_POST['price']);
    $status         = $_POST['status'];
    $description    = mysqli_real_escape_string($conn, $_POST['description']);
    $lat            = mysqli_real_escape_string($conn, $_POST['lat']);
    $lng            = mysqli_real_escape_string($conn, $_POST['lng']);

    $cover_name = "";
    if($_FILES['cover_image']['name'] != ""){
        $cover_name = time().'_'.$_FILES['cover_image']['name'];
        move_uploaded_file($_FILES['cover_image']['tmp_name'], "../assets/uploads/".$cover_name);
    }

    $area_sqwa_val = ($area_sqwa === 'NULL') ? 'NULL' : "'$area_sqwa'";
    $area_sqm_val  = ($area_sqm  === 'NULL') ? 'NULL' : "'$area_sqm'";

    mysqli_query($conn,"
        INSERT INTO warehouses
        (warehouse_code, warehouse_name, size, area_sqwa, area_sqm, warehouse_type,
         location, price, status, description, image, lat, lng)
        VALUES
        ('$warehouse_code','$name','$size',$area_sqwa_val,$area_sqm_val,'$wh_type',
         '$location','$price','$status','$description','$cover_name','$lat','$lng')
    ");
    $warehouse_id = mysqli_insert_id($conn);

    $files = $_FILES['gallery_images'];
    for($i=0; $i < count($files['name']); $i++){
        if($files['name'][$i] != ""){
            $image_name = time().'_'.$i.'_'.$files['name'][$i];
            move_uploaded_file($files['tmp_name'][$i], "../assets/uploads/".$image_name);
            mysqli_query($conn,"INSERT INTO warehouse_images (warehouse_id,image_name) VALUES ('$warehouse_id','$image_name')");
        }
    }

    header("Location: show_warehouse.php?added=1");
    exit();
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>เพิ่มโกดังใหม่</title>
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
body { font-family:'Sarabun',sans-serif; background:var(--bg); padding-top:70px; padding-bottom:80px; color:var(--ink); }
.add-wrap { max-width:900px; margin:0 auto; padding:0 20px 40px; }
.sec-card { background:var(--card); border-radius:var(--radius); box-shadow:var(--shadow); margin-bottom:20px; overflow:hidden; }
.sec-header { padding:16px 22px; border-bottom:1px solid var(--border); display:flex; align-items:center; gap:10px; }
.sec-icon { width:34px; height:34px; border-radius:9px; background:#fef3c7; display:flex; align-items:center; justify-content:center; color:var(--gold-d); font-size:.85rem; flex-shrink:0; }
.sec-header h6 { font-family:'Prompt',sans-serif; font-weight:700; margin:0; font-size:.97rem; }
.sec-header .sec-sub { font-size:.78rem; color:var(--muted); margin:0; margin-left:auto; }
.sec-body { padding:22px; }
.field-group { margin-bottom:16px; }
.field-group:last-child { margin-bottom:0; }
.field-label { display:block; font-size:.8rem; font-weight:600; color:var(--muted); margin-bottom:6px; text-transform:uppercase; letter-spacing:.03em; }
.field-label .req { color:var(--danger); margin-left:2px; }
.field-input { width:100%; border:1.5px solid var(--border); border-radius:10px; padding:10px 14px; font-family:'Sarabun',sans-serif; font-size:.92rem; outline:none; transition:border .2s, box-shadow .2s; color:var(--ink); background:#fff; }
.field-input:focus { border-color:var(--gold); box-shadow:0 0 0 3px rgba(244,184,96,.15); }
.field-input[readonly] { background:#f8fafc; color:var(--muted); cursor:not-allowed; font-family:monospace; }
.field-input.textarea { resize:vertical; min-height:90px; }

/* Input with unit suffix */
.input-unit-wrap { position:relative; display:flex; align-items:center; }
.input-unit-wrap .field-input { padding-right:80px; }
.input-unit { position:absolute; right:12px; font-size:.78rem; color:var(--muted); font-weight:600; white-space:nowrap; pointer-events:none; background:#fff; padding:0 4px; }

/* Area info box */
.area-info { background:#f8fafc; border:1px solid var(--border); border-radius:10px; padding:12px 16px; margin-top:14px; display:flex; gap:20px; flex-wrap:wrap; }
.area-info-item { display:flex; flex-direction:column; gap:2px; }
.area-info-item .label { font-size:.72rem; color:var(--muted); font-weight:600; text-transform:uppercase; }
.area-info-item .val { font-family:'Prompt',sans-serif; font-size:1rem; font-weight:700; color:var(--ink); }
.area-info-item .val .unit { font-size:.72rem; color:var(--muted); font-weight:400; }

/* Type dropdown */
.type-select { appearance:none; background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%2364748b' d='M6 8L1 3h10z'/%3E%3C/svg%3E"); background-repeat:no-repeat; background-position:right 14px center; padding-right:36px; cursor:pointer; }

.status-toggle { display:flex; gap:10px; }
.status-option { flex:1; }
.status-option input { display:none; }
.status-option label { display:flex; align-items:center; justify-content:center; gap:8px; padding:11px; border-radius:10px; border:2px solid var(--border); cursor:pointer; font-weight:600; font-size:.9rem; transition:.2s; color:var(--muted); }
.status-option input:checked + label.ok  { border-color:var(--ok);    background:#d1fae5; color:#065f46; }
.status-option input:checked + label.no  { border-color:var(--danger); background:#fee2e2; color:#991b1b; }
.status-option label:hover { border-color:var(--gold); }

.cover-drop { position:relative; border:2.5px dashed var(--border); border-radius:14px; overflow:hidden; cursor:pointer; transition:.2s; background:#f8fafc; min-height:220px; display:flex; align-items:center; justify-content:center; }
.cover-drop:hover { border-color:var(--gold); background:#fffbeb; }
.cover-empty { text-align:center; padding:32px 20px; pointer-events:none; }
.cover-empty i { font-size:2.5rem; color:var(--gold); margin-bottom:12px; display:block; }
.cover-empty .title { font-family:'Prompt',sans-serif; font-weight:600; font-size:.95rem; color:var(--ink); }
.cover-empty .sub   { font-size:.78rem; color:var(--muted); margin-top:4px; }
.cover-preview { position:absolute; inset:0; display:none; }
.cover-preview img { width:100%; height:100%; object-fit:cover; }
.cover-preview-overlay { position:absolute; inset:0; background:rgba(0,0,0,.4); display:flex; align-items:center; justify-content:center; color:#fff; font-size:.88rem; gap:6px; opacity:0; transition:.2s; }
.cover-drop:hover .cover-preview-overlay { opacity:1; }
.cover-drop input { display:none; }
.gallery-upload-area { border:2px dashed var(--border); border-radius:12px; padding:22px; text-align:center; cursor:pointer; transition:.2s; color:var(--muted); font-size:.85rem; margin-bottom:14px; }
.gallery-upload-area:hover { border-color:var(--gold); background:#fffbeb; color:var(--ink); }
.gallery-upload-area i { font-size:1.8rem; color:var(--gold); margin-bottom:8px; display:block; }
.gallery-upload-area input { display:none; }
.gallery-preview-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(110px,1fr)); gap:10px; }
.gallery-preview-grid .prev-item { position:relative; aspect-ratio:4/3; border-radius:10px; overflow:hidden; border:2px solid var(--border); cursor:grab; user-select:none; }
.gallery-preview-grid .prev-item img { width:100%; height:100%; object-fit:cover; pointer-events:none; }
.prev-item .prev-num { position:absolute; bottom:4px; left:6px; background:rgba(0,0,0,.5); color:#fff; font-size:.65rem; padding:1px 6px; border-radius:4px; pointer-events:none; }
.prev-item.sortable-chosen { opacity:.7; transform:scale(1.03); }
.prev-item.sortable-ghost  { opacity:.3; }
.drag-hint { font-size:.74rem; color:var(--muted); margin-bottom:8px; display:flex; align-items:center; gap:5px; }
.draft-banner { background:#fffbeb; border:1.5px solid #fde68a; border-radius:10px; padding:10px 16px; margin-bottom:16px; display:flex; align-items:center; gap:10px; font-size:.85rem; color:#92400e; }
.draft-btn-restore { background:none; border:1px solid #fde68a; border-radius:6px; color:#92400e; font-size:.78rem; padding:4px 12px; cursor:pointer; margin-left:auto; }
.draft-btn-restore:hover { background:#fef3c7; }
.draft-btn-clear { background:none; border:none; color:#b45309; font-size:.8rem; cursor:pointer; padding:4px 8px; }
.coord-grid { display:grid; grid-template-columns:1fr 1fr; gap:12px; }
.action-bar { position:fixed; bottom:0; left:0; right:0; background:var(--ink); padding:14px 24px; display:flex; align-items:center; justify-content:space-between; z-index:200; box-shadow:0 -4px 20px rgba(0,0,0,.15); }
.action-bar .hint { color:rgba(255,255,255,.4); font-size:.8rem; }
.action-bar .action-btns { display:flex; gap:10px; }
.btn-save { background:var(--gold); color:var(--ink); border:none; border-radius:10px; padding:10px 28px; font-family:'Prompt',sans-serif; font-weight:700; font-size:.92rem; cursor:pointer; display:flex; align-items:center; gap:8px; transition:.2s; }
.btn-save:hover { background:var(--gold-d); transform:translateY(-1px); }
.btn-back-bar { background:rgba(255,255,255,.1); color:rgba(255,255,255,.8); border:1px solid rgba(255,255,255,.2); border-radius:10px; padding:10px 18px; font-size:.88rem; cursor:pointer; text-decoration:none; display:flex; align-items:center; gap:6px; transition:.2s; }
.btn-back-bar:hover { background:rgba(255,255,255,.18); color:#fff; }
.code-badge { display:inline-flex; align-items:center; gap:6px; background:#fef3c7; color:var(--gold-d); border:1.5px solid #f4d48a; border-radius:8px; padding:5px 14px; font-family:monospace; font-size:.95rem; font-weight:700; }
</style>
</head>
<body>

<?php include("includes/sidebar.php"); ?>

<div class="add-wrap">

    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="fw-bold mb-1" style="font-family:'Prompt',sans-serif">
                <i class="fas fa-plus-circle text-warning me-2"></i>เพิ่มโกดังใหม่
            </h4>
            <p class="text-muted mb-0" style="font-size:.82rem">กรอกข้อมูลโกดังที่ต้องการเพิ่มเข้าระบบ</p>
        </div>
        <div class="code-badge">
            <i class="fas fa-tag" style="font-size:.8rem"></i>
            <?= $warehouse_code ?>
        </div>
    </div>

    <!-- Draft banner -->
    <div class="draft-banner" id="draftBanner" style="display:none">
        <i class="fas fa-history" style="color:#d97706"></i>
        <span>พบข้อมูลที่กรอกค้างไว้ก่อนหน้า</span>
        <button class="draft-btn-restore" onclick="restoreDraft()"><i class="fas fa-undo me-1"></i>กู้คืน Draft</button>
        <button class="draft-btn-clear" onclick="clearDraft()">✕</button>
    </div>

    <form method="POST" enctype="multipart/form-data" id="mainForm">
    <input type="hidden" name="add" value="1">
    <input type="hidden" name="new_gallery_order" id="newGalleryOrderInput" value="">

    <!-- ── ข้อมูลพื้นฐาน ── -->
    <div class="sec-card">
        <div class="sec-header">
            <div class="sec-icon"><i class="fas fa-info"></i></div>
            <h6>ข้อมูลพื้นฐาน</h6>
            <span class="sec-sub">* จำเป็นต้องกรอก</span>
        </div>
        <div class="sec-body">
            <input type="hidden" name="warehouse_code" value="<?= $warehouse_code ?>">

            <div class="row">
                <div class="col-md-8">
                    <div class="field-group">
                        <label class="field-label">ชื่อโกดัง <span class="req">*</span></label>
                        <input type="text" name="warehouse_name" class="field-input"
                               placeholder="เช่น โกดังออฟฟิศ A1" required>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="field-group">
                        <label class="field-label">ประเภทโกดัง</label>
                        <select name="warehouse_type" class="field-input type-select">
                            <option value="">— เลือกประเภท —</option>
                            <?php foreach($warehouse_types as $t): ?>
                            <option value="<?= htmlspecialchars($t) ?>"><?= htmlspecialchars($t) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <!-- พื้นที่ -->
            <div class="row">
                <div class="col-md-6">
                    <div class="field-group">
                        <label class="field-label">
                            <i class="fas fa-vector-square me-1" style="color:var(--gold-d)"></i>
                            พื้นที่โกดังทั้งหมด
                        </label>
                        <div class="input-unit-wrap">
                            <input type="number" name="area_sqwa" id="area_sqwa" class="field-input"
                                   placeholder="0.00" step="0.01" min="0"
                                   oninput="calcArea()">
                            <span class="input-unit">ตารางวา</span>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="field-group">
                        <label class="field-label">
                            <i class="fas fa-building me-1" style="color:var(--gold-d)"></i>
                            พื้นที่ใช้สร้อย
                        </label>
                        <div class="input-unit-wrap">
                            <input type="number" name="area_sqm" id="area_sqm" class="field-input"
                                   placeholder="0.00" step="0.01" min="0"
                                   oninput="calcArea()">
                            <span class="input-unit">ตารางเมตร</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Area info (live calc) -->
            <div class="area-info" id="areaInfo" style="display:none">
                <div class="area-info-item">
                    <span class="label">พื้นที่ทั้งหมด</span>
                    <span class="val" id="infoSqwa">—</span>
                </div>
                <div class="area-info-item" style="color:var(--muted)">→</div>
                <div class="area-info-item">
                    <span class="label">เท่ากับ</span>
                    <span class="val" id="infoSqm2">—</span>
                </div>
                <div style="flex:1"></div>
                <div class="area-info-item">
                    <span class="label">พื้นที่ใช้สร้อย</span>
                    <span class="val" id="infoSqm">—</span>
                </div>
            </div>

            <!-- keep old size field hidden for backward compat -->
            <input type="hidden" name="size" id="sizeHidden">

            <div class="row mt-3">
                <div class="col-md-6">
                    <div class="field-group">
                        <label class="field-label">ที่ตั้ง / โซน</label>
                        <input type="text" name="location" class="field-input"
                               placeholder="เช่น ลำลูกกาคลอง 5">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="field-group">
                        <label class="field-label">ราคา (บาท/เดือน) <span class="req">*</span></label>
                        <input type="number" name="price" class="field-input"
                               placeholder="0" min="0" required>
                    </div>
                </div>
            </div>

            <div class="field-group">
                <label class="field-label">สถานะเริ่มต้น</label>
                <div class="status-toggle">
                    <div class="status-option">
                        <input type="radio" name="status" id="s_available" value="ว่าง" checked>
                        <label for="s_available" class="ok">
                            <i class="fas fa-check-circle"></i> ว่าง
                        </label>
                    </div>
                    <div class="status-option">
                        <input type="radio" name="status" id="s_busy" value="ไม่ว่าง">
                        <label for="s_busy" class="no">
                            <i class="fas fa-times-circle"></i> ไม่ว่าง
                        </label>
                    </div>
                </div>
            </div>

            <div class="field-group">
                <label class="field-label">รายละเอียด</label>
                <textarea name="description" class="field-input textarea"
                          placeholder="อธิบายรายละเอียดโกดัง สิ่งอำนวยความสะดวก และข้อมูลอื่นๆ..."></textarea>
            </div>
        </div>
    </div>

    <!-- ── ตำแหน่ง GPS ── -->
    <div class="sec-card">
        <div class="sec-header">
            <div class="sec-icon"><i class="fas fa-map-marker-alt"></i></div>
            <h6>ตำแหน่ง GPS <span style="color:var(--muted);font-weight:400;font-size:.78rem">(ไม่บังคับ)</span></h6>
        </div>
        <div class="sec-body">
            <div class="coord-grid">
                <div class="field-group mb-0">
                    <label class="field-label">Latitude</label>
                    <input type="text" name="lat" class="field-input" placeholder="เช่น 13.8880">
                </div>
                <div class="field-group mb-0">
                    <label class="field-label">Longitude</label>
                    <input type="text" name="lng" class="field-input" placeholder="เช่น 100.7248">
                </div>
            </div>
            <p class="text-muted mt-2 mb-0" style="font-size:.76rem">
                <i class="fas fa-lightbulb me-1" style="color:var(--gold)"></i>
                หา lat/lng ได้จาก Google Maps → คลิกขวาที่ตำแหน่ง → คัดลอกพิกัด
            </p>
        </div>
    </div>

    <!-- ── รูปหน้าปก ── -->
    <div class="sec-card">
        <div class="sec-header">
            <div class="sec-icon"><i class="fas fa-image"></i></div>
            <h6>รูปหน้าปก</h6>
        </div>
        <div class="sec-body">
            <div class="cover-drop" id="coverDrop" onclick="document.getElementById('coverInput').click()">
                <div class="cover-empty" id="coverEmpty">
                    <i class="fas fa-cloud-upload-alt"></i>
                    <div class="title">คลิกเพื่ออัปโหลดรูปหน้าปก</div>
                    <div class="sub">รองรับ JPG, PNG, WebP · แนะนำขนาด 16:9</div>
                </div>
                <div class="cover-preview" id="coverPreview">
                    <img id="coverImg" src="">
                    <div class="cover-preview-overlay">
                        <i class="fas fa-camera"></i> เปลี่ยนรูป
                    </div>
                </div>
                <input type="file" id="coverInput" name="cover_image" accept="image/*"
                       onchange="previewCover(event)">
            </div>
        </div>
    </div>

    <!-- ── Gallery ── -->
    <div class="sec-card">
        <div class="sec-header">
            <div class="sec-icon"><i class="fas fa-images"></i></div>
            <h6>รูป Gallery</h6>
            <span class="sec-sub" id="galleryCount">0 รูป</span>
        </div>
        <div class="sec-body">
            <div class="gallery-upload-area" onclick="document.getElementById('galleryInput').click()">
                <i class="fas fa-plus-circle"></i>
                <strong>เลือกรูปสำหรับ Gallery</strong><br>
                <span style="font-size:.78rem">เลือกได้หลายรูปพร้อมกัน</span>
                <input type="file" id="galleryInput" name="gallery_images[]"
                       accept="image/*" multiple onchange="previewGallery(event)">
            </div>
            <div id="galleryPreviewWrap" style="display:none;margin-top:10px">
                <div class="drag-hint"><i class="fas fa-grip-vertical"></i>ลากเพื่อเรียงลำดับรูปก่อนบันทึก — รูปแรกจะแสดงก่อน</div>
                <div class="gallery-preview-grid" id="galleryGrid"></div>
            </div>
        </div>
    </div>

    </form>
</div>

<!-- Fixed Action Bar -->
<div class="action-bar">
    <span class="hint"><i class="fas fa-info-circle me-1"></i>กรอกข้อมูลให้ครบก่อนบันทึก</span>
    <div class="action-btns">
        <a href="show_warehouse.php" class="btn-back-bar">
            <i class="fas fa-arrow-left"></i> ยกเลิก
        </a>
        <button class="btn-save" onclick="document.getElementById('mainForm').requestSubmit()">
            <i class="fas fa-plus-circle"></i> เพิ่มโกดัง
        </button>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
const DRAFT_KEY = 'add_warehouse_draft';
const DRAFT_FIELDS = ['warehouse_name_input','f_warehouse_type','area_sqwa','area_sqm','f_location','f_price','f_description','f_lat','f_lng'];

/* ── ผูก id ให้ field ที่ยังไม่มี ── */
document.addEventListener('DOMContentLoaded', () => {
    const fieldMap = {
        'warehouse_name_input': 'warehouse_name',
        'f_warehouse_type': 'warehouse_type',
        'f_location': 'location',
        'f_price': 'price',
        'f_description': 'description',
        'f_lat': 'lat',
        'f_lng': 'lng',
    };
    Object.entries(fieldMap).forEach(([newId, name]) => {
        const el = document.querySelector(`[name="${name}"]`);
        if(el && !el.id) el.id = newId;
        else if(el) el.id = newId;
    });
    loadDraft();
});

/* ── Draft ── */
function saveDraft(){
    const d = {};
    DRAFT_FIELDS.forEach(id => { const el=document.getElementById(id); if(el) d[id]=el.value; });
    // เก็บ cover preview (base64)
    const coverImg = document.getElementById('coverImg');
    if(coverImg && coverImg.src && !coverImg.src.includes('no-image')) d['cover_preview'] = coverImg.src;
    localStorage.setItem(DRAFT_KEY, JSON.stringify(d));
}
function loadDraft(){
    const raw = localStorage.getItem(DRAFT_KEY);
    if(!raw) return;
    try {
        const d = JSON.parse(raw);
        const changed = DRAFT_FIELDS.some(id => { const el=document.getElementById(id); return el && d[id] && d[id].trim()!==''; });
        if(changed) document.getElementById('draftBanner').style.display = 'flex';
    } catch(e){}
}
function restoreDraft(){
    const d = JSON.parse(localStorage.getItem(DRAFT_KEY)||'{}');
    DRAFT_FIELDS.forEach(id => { const el=document.getElementById(id); if(el && d[id]!==undefined) el.value=d[id]; });
    // กู้คืน cover preview
    if(d['cover_preview']){
        document.getElementById('coverImg').src = d['cover_preview'];
        document.getElementById('coverEmpty').style.display   = 'none';
        document.getElementById('coverPreview').style.display = 'block';
    }
    calcArea();
    document.getElementById('draftBanner').style.display = 'none';
}
function clearDraft(){
    localStorage.removeItem(DRAFT_KEY);
    document.getElementById('draftBanner').style.display = 'none';
}
document.addEventListener('DOMContentLoaded', () => {
    setTimeout(() => {
        DRAFT_FIELDS.forEach(id => { const el=document.getElementById(id); if(el) el.addEventListener('input', saveDraft); });
        document.getElementById('mainForm').addEventListener('submit', () => localStorage.removeItem(DRAFT_KEY));
    }, 100);
});

/* ── Area calc ── */
function calcArea(){
    const sqwa = parseFloat(document.getElementById('area_sqwa').value)||0;
    const sqm  = parseFloat(document.getElementById('area_sqm').value)||0;
    const box  = document.getElementById('areaInfo');
    if(sqwa>0||sqm>0){
        box.style.display='flex';
        document.getElementById('infoSqwa').innerHTML = sqwa>0?`${sqwa.toLocaleString()} <span class="unit">ตร.ว</span>`:'—';
        document.getElementById('infoSqm2').innerHTML = sqwa>0?`${(sqwa*4).toLocaleString()} <span class="unit">ตร.ม</span>`:'—';
        document.getElementById('infoSqm').innerHTML  = sqm>0?`${sqm.toLocaleString()} <span class="unit">ตร.ม</span>`:'—';
        let p=[]; if(sqwa>0)p.push(sqwa+' ตร.ว'); if(sqm>0)p.push(sqm+' ตร.ม (ใช้สร้อย)');
        document.getElementById('sizeHidden').value=p.join(' / ');
    } else { box.style.display='none'; }
    saveDraft();
}

/* ── Cover preview + drag drop ── */
function previewCover(e) {
    const reader = new FileReader();
    reader.onload = () => {
        document.getElementById('coverImg').src = reader.result;
        document.getElementById('coverEmpty').style.display   = 'none';
        document.getElementById('coverPreview').style.display = 'block';
        saveDraft();
    };
    reader.readAsDataURL(e.target.files[0]);
}

const coverDrop = document.getElementById('coverDrop');
coverDrop.addEventListener('dragover', e => { e.preventDefault(); coverDrop.style.borderColor='var(--gold)'; });
coverDrop.addEventListener('dragleave', () => { coverDrop.style.borderColor=''; });
coverDrop.addEventListener('drop', e => {
    e.preventDefault(); coverDrop.style.borderColor='';
    const file = e.dataTransfer.files[0];
    if(file && file.type.startsWith('image/')){
        document.getElementById('coverInput').files = e.dataTransfer.files;
        const reader = new FileReader();
        reader.onload = () => {
            document.getElementById('coverImg').src = reader.result;
            document.getElementById('coverEmpty').style.display   = 'none';
            document.getElementById('coverPreview').style.display = 'block';
            saveDraft();
        };
        reader.readAsDataURL(file);
    }
});

/* ── Gallery preview + Sortable ── */
let gallerySortable = null;

function previewGallery(e) {
    const files = [...e.target.files];
    const grid  = document.getElementById('galleryGrid');
    const count = document.getElementById('galleryCount');
    const wrap  = document.getElementById('galleryPreviewWrap');
    grid.innerHTML = '';
    count.textContent = files.length + ' รูป';
    wrap.style.display = files.length ? 'block' : 'none';
    files.forEach((file, i) => {
        const reader = new FileReader();
        reader.onload = () => {
            const div = document.createElement('div');
            div.className = 'prev-item';
            div.dataset.idx = i;
            div.innerHTML = `<img src="${reader.result}"><span class="prev-num">${i+1}</span>`;
            grid.appendChild(div);
        };
        reader.readAsDataURL(file);
    });
    // init sortable หลังจาก render เสร็จ
    setTimeout(() => {
        if(gallerySortable) gallerySortable.destroy();
        gallerySortable = Sortable.create(grid, {
            animation: 150,
            ghostClass: 'sortable-ghost',
            chosenClass: 'sortable-chosen',
            onEnd(){
                grid.querySelectorAll('.prev-num').forEach((el,i) => el.textContent = i+1);
                // บันทึก order ใหม่ (index เดิม → order ใหม่)
                const order = [...grid.querySelectorAll('.prev-item')].map(el => el.dataset.idx);
                document.getElementById('newGalleryOrderInput').value = JSON.stringify(order);
            }
        });
    }, 200);
}
</script>
</body>
</html>