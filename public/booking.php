<?php
session_start();
include("../config/db.php");

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// รับ warehouse_id จาก URL
$preselect_id = intval($_GET['id'] ?? 0);

// ดึงโกดังที่ว่างทั้งหมด
$wh_result = mysqli_query($conn,"
    SELECT w.warehouse_id, w.warehouse_name, w.size, w.price
    FROM warehouses w
    WHERE NOT EXISTS (
        SELECT 1 FROM bookings b
        WHERE b.warehouse_id = w.warehouse_id
          AND b.booking_status = 'อนุมัติแล้ว'
    )
    ORDER BY w.warehouse_name ASC
");
$warehouses = [];
while($w = mysqli_fetch_assoc($wh_result)){
    $warehouses[] = $w;
}

// ดึงข้อมูล user
$user = mysqli_fetch_assoc(
    mysqli_query($conn,"SELECT * FROM users WHERE user_id='$user_id'")
);

$error = '';

// ── ฟังก์ชันส่ง LINE Messaging API ──────────────────────────
function sendLineNotify($message) {
    $token   = 'ESUdX3qnmNBRq1XBWlNcbn9zyTA5WUqVO0xRW5asOcFHszffZ9oA5dlVHLrdPUDeWtiDtOaiPemm2RLCftbBZteBwdkkPJ6e8f0qMB/BHt8P2x1sQ6U2DrrZen/JeA3Z+Qee1s8tqTfipsn2XYklPQdB04t89/1O/w1cDnyilFU=';
    $user_id = 'U43e28ee63010dcdaae04bcf3c65fba32';

    $body = json_encode([
        'to'       => $user_id,
        'messages' => [
            [
                'type' => 'text',
                'text' => $message
            ]
        ]
    ]);

    $ch = curl_init('https://api.line.me/v2/bot/message/push');
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $token,
        ],
        CURLOPT_POSTFIELDS     => $body,
        CURLOPT_TIMEOUT        => 10,
    ]);
    $response = curl_exec($ch);
    curl_close($ch);
    return $response;
}

if(isset($_POST['submit'])){
    $warehouse_id = intval($_POST['warehouse_id']);
    $name         = trim($_POST['name']);
    $phone        = trim($_POST['phone']);
    $appt_date    = $_POST['appointment_date'];
    $appt_time    = $_POST['appointment_time'];

    // Validate
    if(!$warehouse_id)        $error = 'กรุณาเลือกโกดัง';
    elseif(empty($name))      $error = 'กรุณากรอกชื่อ';
    elseif(empty($phone))     $error = 'กรุณากรอกเบอร์โทร';
    elseif(empty($appt_date)) $error = 'กรุณาเลือกวันนัดหมาย';
    elseif(empty($appt_time)) $error = 'กรุณาเลือกเวลานัดหมาย';
    else {
        // ตรวจจองซ้ำ
        $dup = mysqli_fetch_assoc(mysqli_query($conn,"
            SELECT booking_id FROM bookings
            WHERE user_id='$user_id' AND warehouse_id='$warehouse_id'
              AND booking_status NOT IN ('ยกเลิก')
        "));
        if($dup){
            $error = 'คุณมีคำขอสำหรับโกดังนี้อยู่แล้ว';
        } else {
            // ดึงชื่อโกดัง
            $wh_info = mysqli_fetch_assoc(mysqli_query($conn,
                "SELECT warehouse_name, price FROM warehouses WHERE warehouse_id='$warehouse_id'"
            ));
            $wh_name = $wh_info['warehouse_name'] ?? '-';
            $wh_price = number_format($wh_info['price'] ?? 0, 0);

            $code = "RQ".time();
            $appt = $appt_date.' '.$appt_time;
            $name_esc  = mysqli_real_escape_string($conn, $name);
            $phone_esc = mysqli_real_escape_string($conn, $phone);

            mysqli_query($conn,"
                INSERT INTO bookings
                (booking_code, user_id, warehouse_id, nickname, phone, appointment_date, booking_status)
                VALUES
                ('$code','$user_id','$warehouse_id',
                 '$name_esc','$phone_esc','$appt','รอติดต่อกลับ')
            ");

            // ── ส่งแจ้งเตือน LINE ──────────────────────────
            $appt_thai = date('d/m/Y', strtotime($appt_date)) . ' เวลา ' . $appt_time . ' น.';
            $msg  = "🏭 มีคำขอเช่าโกดังใหม่!\n";
            $msg .= "────────────────────\n";
            $msg .= "📦 โกดัง: {$wh_name}\n";
            $msg .= "💰 ราคา: ฿{$wh_price}/เดือน\n";
            $msg .= "────────────────────\n";
            $msg .= "👤 ชื่อ: {$name}\n";
            $msg .= "📞 เบอร์: {$phone}\n";
            $msg .= "📅 นัดดูสถานที่: {$appt_thai}\n";
            $msg .= "────────────────────\n";
            $msg .= "🔖 รหัสคำขอ: {$code}";
            sendLineNotify($msg);
            // ────────────────────────────────────────────────

            header("Location: user_bookings.php?success=1");
            exit();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>ส่งคำขอเช่าโกดัง</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<style>
body { background: #f4f6f9; font-family: 'Sarabun', sans-serif; }
.booking-wrap { max-width: 560px; margin: 60px auto; padding: 0 16px 60px; }
.booking-card { background: #fff; border-radius: 18px; box-shadow: 0 4px 24px rgba(0,0,0,.08); overflow: hidden; }
.booking-header { background: #1a1a2e; padding: 24px 28px; display: flex; align-items: center; gap: 14px; }
.booking-header .icon-wrap {
    width: 44px; height: 44px; background: rgba(244,184,96,.15);
    border-radius: 12px; display: flex; align-items: center; justify-content: center;
    color: #f4b860; font-size: 1.1rem;
}
.booking-header h5 { color: #fff; margin: 0; font-size: 1.1rem; font-weight: 600; }
.booking-header p  { color: rgba(255,255,255,.5); margin: 0; font-size: .8rem; }
.booking-body { padding: 28px; }
.form-label { font-size: .85rem; font-weight: 600; color: #374151; margin-bottom: 6px; }
.form-label .req { color: #ef4444; }
.form-control, .form-select {
    border: 1.5px solid #e5e7eb; border-radius: 10px;
    padding: 10px 14px; font-size: .93rem;
    transition: border-color .2s, box-shadow .2s;
}
.form-control:focus, .form-select:focus {
    border-color: #f4b860; box-shadow: 0 0 0 3px rgba(244,184,96,.15);
}
.warehouse-preview {
    background: #fffbf0; border: 1.5px solid #f4d48a;
    border-radius: 10px; padding: 12px 14px; margin-top: 8px;
    font-size: .85rem; color: #92400e; display: none;
}
.warehouse-preview.show { display: flex; gap: 16px; }
.warehouse-preview .wh-detail span { display: block; }
.warehouse-preview .wh-name { font-weight: 700; font-size: .95rem; color: #1a1a2e; }
.datetime-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
.btn-submit {
    background: #f4b860; color: #1a1a2e; font-weight: 700;
    font-size: .97rem; border: none; border-radius: 12px;
    padding: 13px; width: 100%; transition: all .2s;
}
.btn-submit:hover { background: #d4952a; transform: translateY(-1px); }
.back-link {
    display: inline-flex; align-items: center; gap: 6px;
    color: #6b7280; text-decoration: none; font-size: .85rem; margin-bottom: 16px;
}
.back-link:hover { color: #1a1a2e; }
.alert-error {
    background: #fee2e2; border: 1px solid #fca5a5; border-radius: 10px;
    padding: 12px 14px; font-size: .88rem; color: #991b1b; margin-bottom: 18px;
    display: flex; align-items: center; gap: 8px;
}
</style>
</head>
<body>
<div class="booking-wrap">

    <?php if($preselect_id): ?>
    <a href="warehouse_detail.php?id=<?= $preselect_id ?>" class="back-link">
        <i class="fas fa-arrow-left"></i> กลับหน้ารายละเอียด
    </a>
    <?php else: ?>
    <a href="index.php" class="back-link">
        <i class="fas fa-arrow-left"></i> กลับหน้าแรก
    </a>
    <?php endif; ?>

    <div class="booking-card">
        <div class="booking-header">
            <div class="icon-wrap"><i class="fas fa-file-signature"></i></div>
            <div>
                <h5>ส่งคำขอเช่าโกดัง</h5>
                <p>กรอกข้อมูลเพื่อให้ทีมงานติดต่อกลับ</p>
            </div>
        </div>

        <div class="booking-body">
            <?php if($error): ?>
            <div class="alert-error">
                <i class="fas fa-exclamation-circle"></i><?= $error ?>
            </div>
            <?php endif; ?>

            <form method="POST">
                <!-- โกดัง -->
                <div class="mb-3">
                    <label class="form-label">โกดังที่ต้องการ <span class="req">*</span></label>
                    <select name="warehouse_id" class="form-select" id="whSelect" required onchange="updatePreview(this)">
                        <option value="">-- เลือกโกดัง --</option>
                        <?php foreach($warehouses as $w): ?>
                        <option value="<?= $w['warehouse_id'] ?>"
                                data-size="<?= htmlspecialchars($w['size']) ?>"
                                data-price="<?= number_format($w['price'],0) ?>"
                                data-name="<?= htmlspecialchars($w['warehouse_name']) ?>"
                                <?= ($preselect_id == $w['warehouse_id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($w['warehouse_name']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="warehouse-preview" id="whPreview">
                        <i class="fas fa-warehouse" style="color:#f4b860;margin-top:2px"></i>
                        <div class="wh-detail">
                            <span class="wh-name" id="prevName"></span>
                            <span style="color:#6b7280">ขนาด: <span id="prevSize"></span></span>
                            <span style="color:#16a34a;font-weight:600">฿<span id="prevPrice"></span>/เดือน</span>
                        </div>
                    </div>
                </div>

                <!-- ชื่อ -->
                <div class="mb-3">
                    <label class="form-label">ชื่อ-นามสกุล <span class="req">*</span></label>
                    <input type="text" name="name" class="form-control"
                           placeholder="กรอกชื่อ-นามสกุล"
                           value="<?= htmlspecialchars($user['name'] ?? '') ?>"
                           required>
                </div>

                <!-- เบอร์ -->
                <div class="mb-3">
                    <label class="form-label">เบอร์โทรศัพท์ <span class="req">*</span></label>
                    <input type="tel" name="phone" class="form-control"
                           placeholder="เช่น 081-234-5678"
                           value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>"
                           required>
                </div>

                <!-- วันเวลา -->
                <div class="mb-4">
                    <label class="form-label">วันเวลาที่อยากนัดดูสถานที่ <span class="req">*</span></label>
                    <div class="datetime-row">
                        <input type="date" name="appointment_date" class="form-control"
                               min="<?= date('Y-m-d', strtotime('+1 day')) ?>"
                               value="<?= htmlspecialchars($_POST['appointment_date'] ?? '') ?>"
                               required>
                        <input type="time" name="appointment_time" class="form-control"
                               value="<?= htmlspecialchars($_POST['appointment_time'] ?? '09:00') ?>"
                               required>
                    </div>
                </div>

                <button type="submit" name="submit" class="btn-submit">
                    <i class="fas fa-paper-plane me-2"></i>ส่งคำขอเช่า
                </button>
            </form>
        </div>
    </div>
</div>

<script>
function updatePreview(sel) {
    const opt = sel.options[sel.selectedIndex];
    const preview = document.getElementById('whPreview');
    if (!sel.value) { preview.classList.remove('show'); return; }
    document.getElementById('prevName').textContent  = opt.dataset.name;
    document.getElementById('prevSize').textContent  = opt.dataset.size;
    document.getElementById('prevPrice').textContent = opt.dataset.price;
    preview.classList.add('show');
}
window.addEventListener('DOMContentLoaded', () => {
    const sel = document.getElementById('whSelect');
    if (sel.value) updatePreview(sel);
});
</script>
</body>
</html>