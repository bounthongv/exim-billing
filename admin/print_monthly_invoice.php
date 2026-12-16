<?php
include("init.php");

// ===== 1. ຮັບຄ່າຈາກ URL / รับค่าจาก URL =====
function get_date($name)
{
    $value = isset($_GET[$name]) ? $_GET[$name] : '';
    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : date("Y-m-d");
}

function show_date($value)
{
    return $value ? date("d/m/Y", strtotime($value)) : '';
}

$from_date     = get_date('from_date');
$to_date       = get_date('to_date');
$customer_name = isset($_GET['customer_name']) ? $_GET['customer_name'] : '';
$cutoff        = date("Y-m-d", strtotime("$to_date -30 days"));

// ===== 2. ตั้งค่าแต่ละหมวด (sign: 1 = เพิ่มหนี้, -1 = หักหนี้) =====
$sections = array(
    array(
        'title' => 'YO:ລາຍການມູນຄ່າຊື້ເບຍ',
        'sum'   => 'ລວມມູນຄ່າຊື້ເບຍ',
        'sign'  => 1,
        'sql'   => "SELECT o.`No`, o.`Date` AS doc_date, SUM(ABS(o.Quantity*o.Unit_Price))+sum(o.Empties) AS amount
                    FROM Purchase_order o
                    LEFT JOIN products p ON o.Product_ID = p.Product_ID
                    WHERE o.`Date` <= '$to_date'
                    GROUP BY o.`No`, o.`Date`",
    ),
    array(
        'title' => 'YE:ລາຍການສົ່ງແກ້ວ&ລັງເປົ່າ',
        'sum'   => 'ລວມສົ່ງແກ້ວ&ລັງເປົ່າ',
        'sign'  => -1,
        'sql'   => "SELECT e.`No`, e.Order_Date AS doc_date, i.amount
                    FROM empty_return e
                    LEFT JOIN (
                        SELECT s.`No`, SUM(ABS(p.crate_price)) AS amount
                        FROM empty_return_s_1 s
                        LEFT JOIN products p ON s.Product_ID = p.Product_ID
                        GROUP BY s.`No`
                    ) i ON i.`No` = e.`No`
                    WHERE e.Order_Date <= '$to_date'",
    ),
    array(
        'title' => 'YR:ລາຍການຫັກເບຍຢືມ&ເຄຣມ',
        'sum'   => 'ລວມຫັກເບຍຢືມ&ເຄຣມ',
        'sign'  => -1,
        'sql'   => "SELECT `No`, `date` AS doc_date, detailed_content, cost AS amount
                    FROM tb_PDRECB WHERE `date` <= '$to_date'",
    ),
    array(
        'title' => 'RC:ລາຍການຈ່າຍເງິນຄ່າເບຍ',
        'sum'   => 'ລວມຈ່າຍເງິນຄ່າເບຍ',
        'sign'  => -1,
        'sql'   => "SELECT `No`, `date` AS doc_date, detailed_content, cost AS amount
                    FROM tb_Beer_Payment WHERE `date` <= '$to_date'",
    ),
);

// ===== 3. ดึงข้อมูลและคำนวณ =====
$opening  = 0;   // ยอดยกมาก่อนเดือน
$movement = 0;   // ยอดเคลื่อนไหวในเดือน
$old_debt = 0;   // หนี้ที่เก่ากว่า 30 วัน
$credits  = 0;   // ยอดหักทั้งหมด

foreach ($sections as $key => $section) {
    $result = mysqli_query($con, $section['sql']);
    if (!$result) {
        die("SQL error: " . htmlspecialchars(mysqli_error($con)));
    }

    $sections[$key]['rows']  = array();
    $sections[$key]['total'] = 0;

    while ($row = mysqli_fetch_assoc($result)) {
        $amount = $section['sign'] * abs((float) $row['amount']);
        $row['amount'] = $amount;

        if ($amount < 0) {
            $credits -= $amount;
        } elseif ($row['doc_date'] < $cutoff) {
            $old_debt += $amount;
        }

        if ($row['doc_date'] < $from_date) {
            $opening += $amount;
        } else {
            $sections[$key]['rows'][] = $row;
            $sections[$key]['total'] += $amount;
            $movement += $amount;
        }
    }
}

$total   = $opening + $movement;
$over30  = max(0, $old_debt - $credits);   // ยอดหักตัดหนี้เก่าก่อน
$under30 = $total - $over30;

// ===== 4. ช่วงวันที่ภาษาลาว =====
$months = array(1 => 'ມັງກອນ', 'ກຸມພາ', 'ມີນາ', 'ເມສາ', 'ພຶດສະພາ', 'ມິຖຸນາ',
    'ກໍລະກົດ', 'ສິງຫາ', 'ກັນຍາ', 'ຕຸລາ', 'ພະຈິກ', 'ທັນວາ');

if (substr($from_date, 0, 7) == substr($to_date, 0, 7)) {
    $period = "ວັນທີ " . substr($from_date, 8) . "-" . substr($to_date, 8)
        . " " . $months[(int) substr($to_date, 5, 2)] . " ປີ " . substr($to_date, 0, 4);
} else {
    $period = "ວັນທີ " . show_date($from_date) . " - " . show_date($to_date);
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link href="css/bootstrap.css" rel="stylesheet" type="text/css" />
    <link rel="stylesheet" href="css/flexslider.css" type="text/css" media="screen" />
    <link href="css/style.css" rel="stylesheet" type="text/css" />
    <link href="css/fontawesome-all.css" rel="stylesheet">
    <script type="text/javascript" src="js/jquery-2.2.3.min.js"></script>
    <script type="text/javascript" src="js/bootstrap.min.js"></script>

    <style>
        body { font-family: "Phetsarath OT"; font-size: 11px; }
        h2, h3, h4, h5 { font-family: "Phetsarath OT"; }
        a, a:link, a:hover { text-decoration: none; color: #000; }
        .ff { font-family: "Times New Roman", Times, serif; }
        .print_size { width: 3in; }
        table.head, table.sign, table.items { width: 760px; margin: 0 auto; border-collapse: collapse; table-layout: fixed; }
        .head td { padding: 3px 4px; height: 25px; font-size: 13px; }
        .title { font-size: 19px; font-weight: bold; text-decoration: underline; }
        .label { text-align: right; white-space: nowrap; }
        .value { font-weight: bold; text-decoration: underline; }
        .head td.box { border: 1px solid #000; text-align: right; }
        .head td.box-title { text-align: center; font-weight: bold; }
        table.sign { margin-top: 36px; }
        .sign td { padding: 3px 4px; font-size: 13px; }
        .line { display: inline-block; width: 160px; border-bottom: 2px solid #000; }
        .items th, .items td { padding: 2px 4px; font-size: 12px; }
        .items th { border: 1px solid #000; background: #ccffcc; text-align: center; font-weight: normal; height: 26px; }
        .items td.num { text-align: right; }
        .items td.black { background: #111; color: #fff; font-weight: bold; font-style: italic; text-decoration: underline; border-bottom: 2px solid #fff; white-space: nowrap; }
        .items td.section { font-size: 13px; }
        .items td.strong { font-weight: bold; text-decoration: underline; }
        .items td.double { text-decoration-style: double; }
        body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }

        @media print {
            @page { margin-top: 0; }
            thead { display: table-header-group; }
            tr { page-break-inside: avoid; }
        }
    </style>
</head>

<body>

<table class="head">
    <colgroup><col width="190"><col width="325"><col width="90"><col width="145"></colgroup>
    <tr>
        <td rowspan="2"><img src="heineken-logos.png" width="128"></td>
        <td rowspan="2" align="center" valign="top"><div class="title">ໃບແຈ້ງໜີ້ປະຈຳເດືອນ</div></td>
        <td></td>
        <td class="box box-title">ໜີ້ຄ້າງ (ກີບ)</td>
    </tr>
    <tr>
        <td class="label">ລວມໜີ້ທັງໝົດ:</td>
        <td class="box"><?php echo number_format($total); ?></td>
    </tr>
    <tr>
        <td class="label">ຊື່ລູກຄ້າ:</td>
        <td class="value"><?php echo htmlspecialchars($customer_name); ?></td>
        <td class="label">ໜີ້&lt;30ວັນ:</td>
        <td class="box"><?php echo number_format($under30); ?></td>
    </tr>
    <tr>
        <td class="label">ຊ່ວງໄລຍະໜີ້:</td>
        <td class="value"><?php echo $period; ?></td>
        <td class="label">ໜີ້&gt;30ວັນ:</td>
        <td class="box"><?php echo number_format($over30); ?></td>
    </tr>
</table>

<table class="sign">
    <tr>
        <td><strong>ຕົວແທນເຊັນ ແລະ ຈ້ຳກາ:</strong><span class="line"></span></td>
        <td><strong>ອຳນວຍການຝ່າຍການເງິນ:</strong><span class="line"></span></td>
    </tr>
    <tr>
        <td colspan="2">ຖ້າຂໍ້ມູນໃບແຈ້ງໜີ້ບໍ່ຖືກຕ້ອງກະລຸນນາແຈ້ງພາຍໃນ14ວັນ, ຫຼັງຈາກ14ວັນໃບແຈ້ງໜີ້ສະບັບນີ້ຖືວ່າຕົວແທນຮັບຮອງຖືກຕ້ອງແລ້ວ</td>
    </tr>
</table>

<table class="items">
    <colgroup><col width="189"><col width="87"><col width="94"><col width="247"><col width="133"></colgroup>
    <thead>
        <tr>
            <th>ປະເພດ</th>
            <th>ເລກທີ່</th>
            <th>ວັນທີ</th>
            <th>ເນື້ອໃນລະອຽດ</th>
            <th>ມູນຄ່າ (ກີບ)</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td class="black">ຍອດໜີ້ຍົກມາຕົ້ນເດືອນ</td>
            <td colspan="3"></td>
            <td class="num strong"><?php echo number_format($opening); ?></td>
        </tr>
    <?php foreach ($sections as $section) { ?>
        <tr>
            <td colspan="5" class="section"><?php echo htmlspecialchars($section['title']); ?></td>
        </tr>
        <?php foreach ($section['rows'] as $row) { ?>
        <tr>
            <td></td>
            <td><?php echo htmlspecialchars($row['No']); ?></td>
            <td><?php echo show_date($row['doc_date']); ?></td>
            <td><?php echo isset($row['detailed_content']) ? htmlspecialchars($row['detailed_content']) : ''; ?></td>
            <td class="num"><?php echo number_format($row['amount']); ?></td>
        </tr>
        <?php } ?>
        <tr>
            <td class="black"><?php echo htmlspecialchars($section['sum']); ?></td>
            <td colspan="3"></td>
            <td class="num strong"><?php echo number_format($section['total']); ?></td>
        </tr>
    <?php } ?>
        <tr>
            <td class="black">ລວມມູນຄ່າເຄື່ອນໄຫວໃນເດືອນ</td>
            <td colspan="3"></td>
            <td class="num strong double"><?php echo number_format($movement); ?></td>
        </tr>
    </tbody>
</table>
<br>
<table width="700" border="0" align="center">
    <tr>
        <td colspan="2"><strong><u>Remark:</u></strong> ບໍ່ລວມເບຍແຖມ ແລະ ລັງເປົ່າ</td>
    </tr>
    <tr align="center">
        <td width="50%"><strong><br>ຜູ້ຈ່າຍເງິນ<br>Payer</strong></td>
        <td width="50%"><strong><br>ຜູ້ຮັບເງິນ<br>Payee</strong></td>
    </tr>
</table>

<script>
window.onload = function () {
    window.print();
};
</script>
</body>
</html>