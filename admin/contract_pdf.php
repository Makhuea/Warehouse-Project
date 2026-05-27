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
           b.phone AS booking_phone,
           w.warehouse_name, w.size, w.location AS warehouse_location,
           w.price AS daily_price, w.area_sqwa, w.area_sqm, w.warehouse_type
    FROM contracts c
    JOIN bookings b ON c.booking_id = b.booking_id
    JOIN warehouses w ON b.warehouse_id = w.warehouse_id
    WHERE c.contract_id = ?
");
$stmt->bind_param("i", $contract_id);
$stmt->execute();
$result = $stmt->get_result();
$contract = $result->fetch_assoc();
$stmt->close();

if (!$contract) {
    header("Location: contracts.php");
    exit();
}

/* ── helpers ── */
function thaiDate($date_str) {
    if(empty($date_str)) return '...........................';
    $months = ['','มกราคม','กุมภาพันธ์','มีนาคม','เมษายน','พฤษภาคม','มิถุนายน',
               'กรกฎาคม','สิงหาคม','กันยายน','ตุลาคม','พฤศจิกายน','ธันวาคม'];
    $ts = strtotime($date_str);
    return intval(date('d',$ts)).' '.$months[intval(date('n',$ts))].' พ.ศ. '.(date('Y',$ts)+543);
}
function thaiDateShort($date_str) {
    if(empty($date_str)) return '...........................';
    $months = ['','ม.ค.','ก.พ.','มี.ค.','เม.ย.','พ.ค.','มิ.ย.',
               'ก.ค.','ส.ค.','ก.ย.','ต.ค.','พ.ย.','ธ.ค.'];
    $ts = strtotime($date_str);
    return date('d',$ts).' '.$months[intval(date('n',$ts))].' '.(date('Y',$ts)+543);
}
function formatIdCard($id) {
    $id = preg_replace('/[^0-9]/','',$id);
    if (strlen($id) == 13) {
        return substr($id,0,1).'-'.substr($id,1,4).'-'.substr($id,5,5).'-'.substr($id,10,2).'-'.substr($id,12,1);
    }
    return $id ?: '...........................';
}
function numTh($n) {
    $ones = ['','หนึ่ง','สอง','สาม','สี่','ห้า','หก','เจ็ด','แปด','เก้า'];
    $pos  = ['','สิบ','ร้อย','พัน','หมื่น','แสน','ล้าน'];
    $n    = intval(round($n));
    if($n == 0) return 'ศูนย์บาทถ้วน';
    $result = '';
    $d = str_split(strrev((string)$n));
    foreach($d as $i => $digit) {
        if($digit == '0') continue;
        if($i == 1 && $digit == '2') $result = 'ยี่'.$pos[$i].$result;
        elseif($i == 1 && $digit == '1') $result = $pos[$i].$result;
        else $result = $ones[$digit].$pos[$i].$result;
    }
    return $result.'บาทถ้วน';
}

$start = new DateTime($contract['contract_start']);
$end   = new DateTime($contract['contract_end']);
$diff  = $start->diff($end);
$months_count = ($diff->y * 12) + $diff->m + ($diff->d > 0 ? 1 : 0);
$years_count  = $diff->y;
$is_expired   = (new DateTime()) > $end;

/* ── ข้อมูลผู้ให้เช่า (ปรับตามจริง) ── */
$LESSOR_NAME    = 'บริษัท แอสเซ็ท วัน แบงคอก จำกัด';
$LESSOR_REG     = '0105561103007';
$LESSOR_ADDR    = '27/93 หมู่ 4 ตำบลลาดสวาย อำเภอลำลูกกา จังหวัดปทุมธานี';

/* คำนวณตัวเลข */
$monthly_rent = floatval($contract['monthly_rent']);
$deposit      = floatval($contract['deposit']);
$deposit_months = $monthly_rent > 0 ? round($deposit / $monthly_rent) : 2;
$first_payment = $monthly_rent + $deposit;   /* งวดแรก (มัดจำ + ค่าเช่างวด 1) */

/* รอบที่ 2 ถึงสิ้นสุดสัญญา */
$start_next = clone $start;
$start_next->modify('+1 month');
$end_round  = clone $end;
$round2_start = thaiDateShort($start_next->format('Y-m-d'));

/* วันนัดทำสัญญา */
$sign_date_str = !empty($contract['created_at']) ? $contract['created_at'] : date('Y-m-d');
$sign_year_be  = date('Y', strtotime($sign_date_str)) + 543;
$sign_date_th  = thaiDate($sign_date_str);
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>สัญญาเช่าอาคาร — <?= htmlspecialchars($contract['contract_code']) ?></title>
<link rel="shortcut icon" href="../assets/images/LOGO LLK.png">
<link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
* { margin:0; padding:0; box-sizing:border-box; }

body {
    font-family: 'Sarabun', 'TH SarabunNew', serif;
    font-size: 16px;
    line-height: 1.9;
    color: #1a1a1a;
    background: #e8e8e8;
}

/* ── TOOLBAR ── */
.toolbar {
    position: fixed; top: 0; left: 0; right: 0; z-index: 999;
    background: #0f172a; padding: 10px 24px;
    display: flex; align-items: center; justify-content: space-between;
    box-shadow: 0 2px 12px rgba(0,0,0,.4);
}
.toolbar-title { color: #f4b860; font-weight: 700; font-size: 15px; font-family: 'Sarabun', sans-serif; }
.toolbar-btns  { display: flex; gap: 10px; }
.btn-print {
    background: #f4b860; color: #0f172a; border: none; border-radius: 8px;
    padding: 8px 22px; font-weight: 700; font-size: 14px; cursor: pointer;
    font-family: 'Sarabun', sans-serif; display: flex; align-items: center; gap: 6px;
    transition: .2s;
}
.btn-print:hover { background: #d4952a; }
.btn-back {
    background: transparent; color: #94a3b8; border: 1px solid #334155;
    border-radius: 8px; padding: 8px 16px; font-size: 14px; cursor: pointer;
    font-family: 'Sarabun', sans-serif; text-decoration: none;
    display: flex; align-items: center; gap: 6px; transition: .2s;
}
.btn-back:hover { background: #1e293b; color: #fff; }

/* ── PAGE ── */
.page-wrap {
    max-width: 794px; /* A4 width */
    margin: 80px auto 40px;
    background: #fff;
    padding: 72px 80px 80px;
    box-shadow: 0 4px 40px rgba(0,0,0,.15);
    border-radius: 2px;
}

/* ── HEADER ── */
.doc-header { text-align: center; margin-bottom: 32px; }
.doc-header .doc-title {
    font-size: 22px; font-weight: 700; letter-spacing: 2px;
    margin-bottom: 8px;
}
.doc-header .doc-subtitle {
    font-size: 15px; color: #333;
    margin-bottom: 16px;
}
.doc-header .doc-date {
    font-size: 15px; margin-bottom: 6px;
}
.stamp-bar {
    display: flex; justify-content: flex-end; margin-bottom: -20px;
}
.status-stamp {
    border: 3px solid; border-radius: 6px;
    padding: 4px 14px; font-weight: 700; font-size: 15px;
    letter-spacing: 2px; transform: rotate(-8deg); opacity: .75;
    display: inline-block;
}
.stamp-active  { border-color: #16a34a; color: #16a34a; }
.stamp-expired { border-color: #dc2626; color: #dc2626; }

/* ── BODY TEXT ── */
.para {
    text-indent: 2.5em;
    text-align: justify;
    margin-bottom: 14px;
    font-size: 15px;
    line-height: 2;
}
.para.no-indent { text-indent: 0; }
.para.center    { text-align: center; text-indent: 0; }

b, strong { font-weight: 700; }

/* ── SECTION HEADING ── */
.clause-title {
    font-weight: 700;
    font-size: 15px;
    margin-top: 20px;
    margin-bottom: 6px;
}

/* ── NUMBERED TERMS ── */
.terms-ol {
    padding-left: 2em;
    margin: 8px 0 14px;
}
.terms-ol li {
    line-height: 2;
    font-size: 15px;
    margin-bottom: 4px;
    text-align: justify;
}

/* ── INDENTED ITEMS (1.1, 1.2, 1.3) ── */
.sub-items { margin-left: 2.5em; margin-bottom: 10px; }
.sub-item { margin-bottom: 6px; font-size: 15px; line-height: 2; text-align: justify; }

/* ── FINANCIAL TABLE ── */
.fin-table {
    width: 100%; border-collapse: collapse;
    margin: 14px 0; font-size: 14px;
}
.fin-table th {
    background: #0f172a; color: #f4b860;
    padding: 8px 12px; font-weight: 700; text-align: left; border: 1px solid #0f172a;
}
.fin-table th.right, .fin-table td.right { text-align: right; }
.fin-table td { padding: 7px 12px; border: 1px solid #d1d5db; }
.fin-table tr:nth-child(even) td { background: #f9fafb; }
.fin-table .total-row td {
    background: #0f172a; color: #f4b860;
    font-weight: 700; font-size: 15px;
}

/* ── DIVIDER ── */
.divider { border: none; border-top: 1px solid #ccc; margin: 22px 0; }
.divider-double { border: none; border-top: 3px double #555; margin: 28px 0; }

.stamp-bar { display: none; }

/* ── SIGNATURE ── */
.sig-section { margin-top: 48px; }
.sig-grid {
    display: grid; grid-template-columns: 1fr 1fr;
    gap: 48px 60px;
}
.sig-box { text-align: center; padding: 0 10px; }
.sig-space { height: 70px; }
.sig-line { border-bottom: 1.5px solid #333; margin: 0 16px 8px; }
.sig-label { font-size: 14px; color: #555; margin-bottom: 4px; }
.sig-name  { font-size: 15px; font-weight: 700; margin-top: 4px; color: #1a1a1a; }
.sig-detail { font-size: 13px; color: #666; margin-top: 3px; }
.sig-date   { font-size: 14px; margin-top: 10px; color: #444; }

/* เส้นแบ่งแถว signature */
.sig-row-divider { margin: 32px 0 0; border-top: 1px dashed #e5e7eb; }

/* ── FOOTER ── */
.doc-footer {
    margin-top: 48px; padding-top: 14px;
    border-top: 1px dashed #bbb;
    text-align: center; font-size: 12px; color: #94a3b8;
}

/* ── PRINT ── */
/* บังคับ browser ลบ header/footer ทุก engine — ต้องอยู่นอก @media print ด้วย */
@page        { margin: 0; }
@page :first { margin: 0; }
@page :left  { margin: 0; }
@page :right { margin: 0; }

@media print {
    body   { background: #fff; font-size: 14.5px; }
    .toolbar { display: none !important; }
    .stamp-bar { display: none !important; }
    /* Word Normal margins: บน/ล่าง 2.54cm, ซ้าย/ขวา 3.18cm */
    .page-wrap {
        margin: 0;
        padding: 2.54cm 3.18cm;
        box-shadow: none;
        max-width: 100%;
    }
    @page        { size: A4; margin: 0; }
    @page :first { size: A4; margin: 0; }
    @page :left  { size: A4; margin: 0; }
    @page :right { size: A4; margin: 0; }
    html { -webkit-print-color-adjust: exact; print-color-adjust: exact; }

    .sig-section { page-break-inside: avoid; break-inside: avoid; }
    .sig-grid     { page-break-inside: avoid; break-inside: avoid; }
    .sig-box      { page-break-inside: avoid; break-inside: avoid; }
    .sub-items    { page-break-inside: avoid; break-inside: avoid; }
    .doc-footer   { page-break-inside: avoid; break-inside: avoid; }
}
</style>
</head>
<body>

<!-- toolbar -->
<div class="toolbar">
    <span class="toolbar-title">สัญญาเช่าอาคาร — <?= htmlspecialchars($contract['contract_code']) ?></span>
    <div class="toolbar-btns">
        <a href="contract_detail.php?id=<?= $contract_id ?>" class="btn-back">← กลับ</a>
        <button class="btn-print" onclick="window.print()">🖨 พิมพ์ / บันทึก PDF</button>
    </div>
</div>

<div class="page-wrap">

    <!-- stamp (ซ่อนแล้ว) -->

    <!-- header -->
    <div class="doc-header">
        <div class="doc-title">สัญญาเช่าอาคาร</div>
        <div class="doc-subtitle">
            ทำขึ้น ณ <?= htmlspecialchars($LESSOR_ADDR) ?>
        </div>
        <div class="doc-date">
            วันที่ <?= $sign_date_th ?> (พ.ศ.<?= $sign_year_be ?>)
        </div>
    </div>

    <hr class="divider-double">

    <!-- คู่สัญญา -->
    <p class="para">
        สัญญาฉบับนี้ทำขึ้นระหว่าง <strong><?= htmlspecialchars($LESSOR_NAME) ?></strong>
        ทะเบียนนิติบุคคลเลขที่ <?= htmlspecialchars($LESSOR_REG) ?>
        สำนักงานใหญ่ตั้งอยู่เลขที่ <?= htmlspecialchars($LESSOR_ADDR) ?>
        ซึ่งต่อไปในสัญญานี้เรียกว่า <strong>"ผู้ให้เช่า"</strong> ฝ่ายหนึ่ง
    </p>
    <p class="para">
        กับ <strong><?= htmlspecialchars($contract['tenant_name']) ?></strong>
        บัตรประจำตัวประชาชนเลขที่ <?= formatIdCard($contract['tenant_id_card']) ?>
        <?php if(!empty($contract['tenant_address'])): ?>
        ที่อยู่ตามบัตรประจำตัวประชาชนเลขที่ <?= htmlspecialchars($contract['tenant_address']) ?>
        <?php endif; ?>
        ซึ่งต่อไปในสัญญานี้เรียกว่า <strong>"ผู้เช่า"</strong> อีกฝ่ายหนึ่ง
    </p>
    <p class="para">
        ทั้งสองฝ่ายตกลงทำสัญญากันโดยมีข้อความดังต่อไปนี้
    </p>

    <hr class="divider">

    <!-- ข้อ 1 -->
    <p class="para no-indent">
        <strong>ข้อ 1</strong> <strong>"ผู้ให้เช่า"</strong> และ <strong>"ผู้เช่า"</strong>
        ตกลงเช่า<?php if(!empty($contract['warehouse_type'])): ?> <strong><?= htmlspecialchars($contract['warehouse_type']) ?></strong><?php endif; ?>
        เพื่อการดำเนินธุรกิจ ตั้งอยู่ <?= htmlspecialchars($contract['warehouse_location'] ?: $contract['warehouse_name']) ?>
        ซึ่งต่อไปในสัญญาฉบับนี้เรียกว่า <strong>"สถานที่เช่า"</strong>
        โดยมีกำหนดระยะเวลาเช่า <strong><?= $years_count > 0 ? $years_count.' ปี' : $months_count.' เดือน' ?></strong>
        เริ่มตั้งแต่วันที่ <strong><?= thaiDate($contract['contract_start']) ?></strong>
        ถึงวันที่ <strong><?= thaiDate($contract['contract_end']) ?></strong>
    </p>

    <div class="sub-items">
        <div class="sub-item">
            <strong>1.1</strong> <strong>"ผู้เช่า"</strong> วางเงินประกันมัดจำ เป็นจำนวน
            <strong><?= number_format($deposit, 0) ?> บาท</strong>
            ล่วงหน้า <?= $deposit_months ?> เดือน
            (<strong><?= number_format($monthly_rent, 0) ?> บาท</strong> × <?= $deposit_months ?>)
        </div>
        <div class="sub-item">
            <strong>1.2</strong> <strong>"ผู้เช่า"</strong> ชำระค่าเช่าเดือนแรก เป็นเงิน
            <strong><?= number_format($monthly_rent, 0) ?> บาท</strong>
            ถือเป็นค่าเช่ารอบที่ 1 ในวันทำสัญญา
            <br>
            &emsp;&emsp;(ซึ่งคือค่าเช่า <strong>"สถานที่เช่า"</strong>
            ระหว่างวันที่ <?= thaiDate($contract['contract_start']) ?> – <?= thaiDate((clone $start)->modify('+1 month -1 day')->format('Y-m-d')) ?>)
            รวมเป็นเงิน <strong><?= number_format($first_payment, 0) ?> บาท</strong> ในวันทำสัญญา
        </div>
        <div class="sub-item">
            <strong>1.3</strong> <strong>"ผู้เช่า"</strong> ชำระค่าเช่ารายเดือน เดือนละ
            <strong><?= number_format($monthly_rent, 0) ?> บาท</strong>
            ตั้งแต่รอบ <?= $round2_start ?> (รอบที่ 2) ถึงรอบ <?= thaiDateShort($contract['contract_end']) ?>
            (รอบที่ <?= $months_count ?>) โดยกำหนดชำระค่าเช่าภายในวันที่ 10 ของทุกเดือน
        </div>
    </div>

    <!-- ข้อ 2 -->
    <p class="para no-indent">
        <strong>ข้อ 2</strong> ในส่วนเงินประกันมัดจำนี้ (ข้อ 1.1) <strong>"ผู้ให้เช่า"</strong>
        จะถือไว้ตลอดอายุสัญญาการเช่า เพื่อเป็นหลักประกันความเสียหายต่างๆ ที่อาจเกิดขึ้น
        อาทิเช่น ค่าน้ำประปา, ค่าไฟฟ้า, ค่าอินเตอร์เน็ต, ค่าใช้จ่ายสาธารณูปโภคใดๆ
        ที่อาจเกิดยอดคงค้างชำระ (ของการเช่าเดือนสุดท้าย)
        โดย <strong>"ผู้ให้เช่า"</strong> จะคืนเงินประกันนี้ให้แก่ <strong>"ผู้เช่า"</strong>
        ภายใน 30 วัน เมื่อสัญญาเช่านี้สิ้นสุดลง และจะหักเงินประกันนี้หากในกรณีที่เกิดความเสียหายใดๆ
        อันเกิดขึ้นแก่ <strong>"สถานที่เช่า"</strong> โดยที่มิได้เกิดจากการสึกหรอหรือการเสื่อมสภาพ
        ตามปกติของการใช้งาน ทั้งนี้เงินประกันนี้จะไม่สามารถใช้หักเป็นชำระค่าเช่าระหว่างสัญญาได้
    </p>

    <!-- ข้อ 3 -->
    <p class="para no-indent"><strong>ข้อ 3</strong> เรื่องการใช้สถานที่ สองฝ่ายคู่สัญญาตกลงตามรายละเอียดดังต่อไปนี้</p>
    <ol class="terms-ol">
        <li><strong>"ผู้ให้เช่า"</strong> เป็นฝ่ายรับผิดชอบในภาษีที่ดินและสิ่งปลูกสร้าง ส่วน <strong>"ผู้เช่า"</strong> เป็นฝ่ายรับผิดชอบในค่าอากรแสตมป์ธุรกรรมสัญญาเช่า (ถ้ามี)</li>
        <li>
            <strong>"ผู้เช่า"</strong> จะต้องชำระค่าเช่าภายในวันที่ 10 ของทุกเดือน หากมีเหตุสุดวิสัย
            <strong>"ผู้เช่า"</strong> สามารถชำระล่าช้าได้ไม่เกิน 5 วันนับจากวันที่กำหนด
            โดย <strong>"ผู้ให้เช่า"</strong> ยังไม่เรียกเก็บค่าปรับ
            <br>แต่หาก <strong>"ผู้เช่า"</strong> ชำระค่าเช่าล่าช้าเกินกว่า 5 วัน
            <strong>"ผู้เช่า"</strong> จะต้องเสียค่าปรับ วันละ 500 บาท (ห้าร้อยบาท) โดยเริ่มนับตั้งแต่วันที่กำหนด
            <br>และหาก <strong>"ผู้เช่า"</strong> ขาดชำระค่าเช่าเกินกว่า 15 วัน
            <strong>"ผู้ให้เช่า"</strong> มีสิทธิบอกเลิกสัญญา ริบเงินประกัน
            และเข้าครอบครอง <strong>"สถานที่เช่า"</strong> กลับมาเป็นกรรมสิทธิ์ของตนได้ในทันที
            โดยถือว่าสัญญาเช่าฉบับนี้เป็นอันสิ้นสุดลง
        </li>
        <li>ในกรณีที่ <strong>"ผู้เช่า"</strong> มีความประสงค์จะย้ายออกก่อนครบกำหนดอายุสัญญาเช่าฉบับนี้ <strong>"ผู้ให้เช่า"</strong> สงวนสิทธิไม่คืนเงินประกันให้แก่ <strong>"ผู้เช่า"</strong> เว้นแต่กรณีเหตุสุดวิสัย หรือได้รับความยินยอมจากทั้งสองฝ่ายคู่สัญญา โดยต้องมีบันทึกเป็นลายลักษณ์อักษร</li>
        <li><strong>"ผู้เช่า"</strong> จะต้องเป็นผู้ชำระค่าไฟฟ้า ค่าประปา ค่าสาธารณูปโภค ค่าอินเทอร์เน็ต และค่าใช้จ่ายใดๆ อันเกิดจากการใช้งานของ <strong>"ผู้เช่า"</strong> ใน <strong>"สถานที่เช่า"</strong> นี้ เมื่อมีการเรียกเก็บค่าบริการจากหน่วยงานราชการหรือผู้ให้บริการต่างๆ ตามค่าใช้จ่ายที่เกิดขึ้นจริง</li>
        <li>เมื่อ <strong>"ผู้เช่า"</strong> มีความประสงค์จะดัดแปลงหรือต่อเติม <strong>"สถานที่เช่า"</strong> นี้ สามารถกระทำได้โดยต้องแจ้ง <strong>"ผู้ให้เช่า"</strong> เป็นลายลักษณ์อักษร พร้อมแบบแปลนรายละเอียด และต้องได้รับอนุญาตเป็นลายลักษณ์อักษรจาก <strong>"ผู้ให้เช่า"</strong> ก่อน</li>
        <li><strong>"ผู้เช่า"</strong> ยินยอมให้ <strong>"ผู้ให้เช่า"</strong> หรือตัวแทนของ <strong>"ผู้ให้เช่า"</strong> เข้าตรวจสอบ <strong>"สถานที่เช่า"</strong> ได้เสมอ โดยต้องมีการแจ้งล่วงหน้าเป็นลายลักษณ์อักษร</li>
        <li>หาก <strong>"ผู้เช่า"</strong> ประสงค์จะทำประกันอัคคีภัยหรือประกันใดๆ ใน <strong>"สถานที่เช่า"</strong> สามารถกระทำได้โดยต้องได้รับความยินยอมจาก <strong>"ผู้ให้เช่า"</strong> เป็นลายลักษณ์อักษรก่อน</li>
        <li><strong>"ผู้เช่า"</strong> จะสงวนบำรุงรักษาอาคารและส่วนประกอบรวมทั้งอุปกรณ์เครื่องตกแต่งอาคารทั้งหลายของ <strong>"สถานที่เช่า"</strong> ให้อยู่ในสภาพดีตามสมควรแก่สภาพของสิ่งของนั้นๆ และจะทำการซ่อมแซมให้คงสภาพเดิมตามที่ได้รับมอบมา เมื่อครบกำหนดอายุของสัญญา</li>
        <li><strong>"ผู้เช่า"</strong> ตกลงจะไม่ละทิ้ง <strong>"สถานที่เช่า"</strong> หรือให้บุคคลอื่นใดทำการเช่าช่วงหรือโอนกรรมสิทธิ์การเช่าของตนให้ผู้อื่น ไม่ว่าจะทั้งหมดหรือบางส่วนของ <strong>"สถานที่เช่า"</strong></li>
        <li><strong>"ผู้เช่า"</strong> จะไม่ประพฤติและกระทำการอย่างหนึ่งอย่างใดเป็นที่รำคาญหรือเป็นการรบกวนแก่เพื่อนบ้านใกล้เคียง หรือกระทำสิ่งใดที่อาจจะก่อให้เกิดอันตรายแก่ <strong>"สถานที่เช่า"</strong> หรือทรัพย์สินหรือบุคคลที่อยู่ในสถานที่ใกล้เคียง และจะไม่กระทำการใดๆ ที่ผิดกฎหมายใน <strong>"สถานที่เช่า"</strong> นี้</li>
        <li><strong>"ผู้เช่า"</strong> จะต้องแจ้งความเสียหายความบกพร่องที่เกิดขึ้นกับ <strong>"สถานที่เช่า"</strong> ให้กับ <strong>"ผู้ให้เช่า"</strong> ทราบในทันทีที่พบความเสียหายหรือความบกพร่องดังกล่าวเกิดขึ้น เพื่อให้ <strong>"ผู้ให้เช่า"</strong> พิจารณาหาแนวทางแก้ไข</li>
        <li><strong>"ผู้เช่า"</strong> จะเป็นผู้รับผิดในบรรดาความเสียหายหรือบุบสลายใดๆ อันเกิดขึ้นแก่ <strong>"สถานที่เช่า"</strong> อันเกิดจากความผิดพลาดของ <strong>"ผู้เช่า"</strong> หรือบุคลากรของผู้เช่า</li>
    </ol>

    <!-- ข้อ 4 -->
    <p class="para no-indent">
        <strong>ข้อ 4</strong> ในกรณีที่ <strong>"ผู้เช่า"</strong> ผิดเงื่อนไขการชำระค่าเช่าตามวันที่กำหนด
        หรือผิดเงื่อนไขข้ออื่นข้อใดตามสัญญาฉบับนี้ โดย <strong>"ผู้ให้เช่า"</strong> ได้ตักเตือนเป็นลายลักษณ์อักษรก็แล้วแต่
        <strong>"ผู้เช่า"</strong> หรือบุคลากรของผู้เช่าไม่สามารถปฏิบัติตามได้
        <strong>"ผู้ให้เช่า"</strong> มีสิทธิ์ที่จะยกเลิกสัญญาเช่าโดยกระทำเป็นลายลักษณ์อักษร
        และ <strong>"ผู้เช่า"</strong> รับทราบพร้อมส่งมอบคืน <strong>"สถานที่เช่า"</strong>
        เมื่อครบกำหนดระยะเวลา 30 วัน หลังจากที่ได้รับแจ้งยกเลิกสัญญาเช่า
        โดย <strong>"ผู้ให้เช่า"</strong> สงวนสิทธิ์ไม่คืนเงินประกันให้แก่ <strong>"ผู้เช่า"</strong>
        (เว้นแต่ด้วยความยินยอมของทั้ง 2 ฝ่าย โดยมีบันทึกเป็นลายลักษณ์อักษร)
        ในกรณีที่ครบกำหนดระยะเวลา 30 วัน หลังจากที่ <strong>"ผู้ให้เช่า"</strong> ได้แจ้งยกเลิกสัญญาเช่าโดยกระทำเป็นลายลักษณ์อักษรแล้ว
        <strong>"ผู้ให้เช่า"</strong> สงวนสิทธิ์ที่จะทำการระงับน้ำประปา, ระงับไฟฟ้า รวมถึงทำการปิดล็อค <strong>"สถานที่เช่า"</strong>
        ได้ โดยถือว่ากรรมสิทธิ์ <strong>"สถานที่เช่า"</strong> ได้กลับมาเป็นของ <strong>"ผู้ให้เช่า"</strong> แล้วโดยสมบูรณ์
    </p>

    <!-- ข้อ 5 -->
    <p class="para no-indent">
        <strong>ข้อ 5</strong> ในกรณีที่กิจการของ <strong>"ผู้เช่า"</strong> มีความต้องการใช้สาธารณูปโภคพื้นฐาน
        เช่น การใช้ไฟฟ้า การใช้น้ำประปา หรือระบบบำบัดน้ำมากกว่าที่ <strong>"สถานที่เช่า"</strong> จัดเตรียมให้ไว้
        <strong>"ผู้ให้เช่า"</strong> สามารถดัดแปลงแก้ไขหรือจัดเตรียมให้ได้ โดยค่าใช้จ่ายส่วนเพิ่มเติมจากการดัดแปลงแก้ไขนี้
        <strong>"ผู้เช่า"</strong> เป็นผู้รับผิดชอบ
    </p>

    <!-- ข้อ 6 -->
    <p class="para no-indent">
        <strong>ข้อ 6</strong> ในกรณีที่ <strong>"สถานที่เช่า"</strong> หรือสิ่งอำนวยความสะดวกที่ติดตั้งมาพร้อม
        และเป็นส่วนหนึ่งของ <strong>"สถานที่เช่า"</strong> เกิดปัญหาใดๆ อาทิเช่น ปั๊มน้ำชำรุด, เครื่องปรับอากาศชำรุด,
        ระบบสุขาภิบาลชำรุด, น้ำรั่วซึม <strong>"ผู้เช่า"</strong> สามารถแจ้ง <strong>"ผู้ให้เช่า"</strong> ให้เข้าทำการตรวจสอบแก้ไขได้
        โดยหากปัญหาที่เกิดขึ้นเกิดจากความเสื่อมสภาพตามกาลเวลาหรือเป็นเหตุสุดวิสัย
        โดยมิได้เกิดจากการใช้งานผิดวัตถุประสงค์ <strong>"ผู้ให้เช่า"</strong> จะดำเนินการแก้ไขให้โดยมิได้คิดค่าใช้จ่ายใดๆ
    </p>

    <?php if (!empty($contract['special_terms'])): ?>
    <!-- เงื่อนไขพิเศษ -->
    <p class="para no-indent"><strong>ข้อ 7 เงื่อนไขพิเศษเพิ่มเติม</strong></p>
    <p class="para no-indent" style="background:#fffbeb;border-left:3px solid #f4b860;padding:10px 16px;margin-left:1em">
        <?= nl2br(htmlspecialchars($contract['special_terms'])) ?>
    </p>
    <?php endif; ?>

    <hr class="divider">

    <!-- ปิดท้าย -->
    <p class="para">
        สัญญาฉบับนี้ทำขึ้นเป็นสองฉบับ มีข้อความถูกต้องตรงกัน คู่สัญญาได้อ่านและเข้าใจข้อความ
        ในสัญญาโดยตลอดแล้ว จึงได้ลงลายมือชื่อไว้เป็นสำคัญต่อหน้าพยาน
    </p>

    <!-- ลายเซ็น -->
    <div class="sig-section">
        <!-- แถวที่ 1: ผู้ให้เช่า + ผู้เช่า -->
        <div class="sig-grid">
            <div class="sig-box">
                <div class="sig-space"></div>
                <div class="sig-line"></div>
                <div class="sig-label">ผู้ให้เช่า</div>
                <div class="sig-name"><?= htmlspecialchars($LESSOR_NAME) ?></div>
                <div class="sig-date">วันที่ ................................</div>
            </div>
            <div class="sig-box">
                <div class="sig-space"></div>
                <div class="sig-line"></div>
                <div class="sig-label">ผู้เช่า</div>
                <div class="sig-name"><?= htmlspecialchars($contract['tenant_name']) ?></div>
                <?php if(!empty($contract['tenant_id_card'])): ?>
                <div class="sig-detail">บัตร <?= formatIdCard($contract['tenant_id_card']) ?></div>
                <?php endif; ?>
                <div class="sig-date">วันที่ ................................</div>
            </div>
        </div>

        <!-- เส้นแบ่ง -->
        <div class="sig-row-divider"></div>

        <!-- แถวที่ 2: พยาน -->
        <div class="sig-grid" style="margin-top:32px">
            <div class="sig-box">
                <div class="sig-space"></div>
                <div class="sig-line"></div>
                <div class="sig-label">พยาน</div>
                <div class="sig-name">............................................</div>
                <div class="sig-date">วันที่ ................................</div>
            </div>
            <div class="sig-box">
                <div class="sig-space"></div>
                <div class="sig-line"></div>
                <div class="sig-label">พยาน</div>
                <div class="sig-name">............................................</div>
                <div class="sig-date">วันที่ ................................</div>
            </div>
        </div>
    </div>

    <div class="doc-footer">
        เอกสารนี้สร้างโดยระบบอัตโนมัติเมื่อวันที่ <?= date('d/m/Y H:i') ?>
        &nbsp;|&nbsp; รหัสสัญญา: <?= htmlspecialchars($contract['contract_code']) ?>
        &nbsp;|&nbsp; รหัสคำขอ: <?= htmlspecialchars($contract['booking_code']) ?>
    </div>

</div>
</body>
</html>