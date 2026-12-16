<?php
include_once("init.php");
mysqli_report(MYSQLI_REPORT_OFF);   // ให้ข้อความ SQL error แสดงบนจอ

// ===== 1. รับช่วงวันที่ (จากปุ่มค้นหา ถ้าไม่มีให้ใช้วันนี้) =====
function get_date($name)
{
    $value = isset($_POST[$name]) ? $_POST[$name] : '';
    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : date("Y-m-d");
}

$from_date = get_date('from_date');
$to_date   = get_date('to_date');
$cutoff    = date("Y-m-d", strtotime("$to_date -30 days"));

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

        if ($row['doc_date'] < $from_date) {
            $opening += $amount;
        } else {
            $sections[$key]['rows'][] = $row;
            $sections[$key]['total'] += $amount;
            $movement += $amount;
        }
    }
}

?>
<div class="tableFixHead">
<table border="1" cellpadding="7" cellspacing="0" width="100%">
    <colgroup><col width="25%"><col width="11%"><col width="13%"><col width="32%"><col width="19%"></colgroup>
    <thead>
        <tr>
            <th>ປະເພດ</th>
            <th>ເລກທີ</th>
            <th>ວັນທີ</th>
            <th>ເນື້ອໃນລະອຽດ</th>
            <th>ມູນຄ່າ (ກີບ)</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td><strong><u>ຍອດໜີ້ຍົກມາຕົ້ນເດືອນ</u></strong></td>
            <td colspan="3"></td>
            <td align="right"><strong><u><?php echo number_format($opening); ?></u></strong></td>
        </tr>
    <?php foreach ($sections as $section) {
        // ถ้าไม่มีรายการ ให้แสดงชื่อหมวดหนึ่งแถว
        $rows = $section['rows'] ? $section['rows'] : array(null);
        foreach ($rows as $i => $row) { ?>
        <tr>
            <td><?php echo $i == 0 ? htmlspecialchars($section['title']) : ''; ?></td>
            <td><?php echo $row ? htmlspecialchars($row['No']) : ''; ?></td>
            <td><?php echo $row ? date("d/m/Y", strtotime($row['doc_date'])) : ''; ?></td>
            <td><?php echo isset($row['detailed_content']) ? htmlspecialchars($row['detailed_content']) : ''; ?></td>
            <td align="right"><?php echo $row ? number_format($row['amount']) : ''; ?></td>
        </tr>
        <?php } ?>
        <tr>
            <td><strong><u><?php echo htmlspecialchars($section['sum']); ?></u></strong></td>
            <td colspan="3"></td>
            <td align="right"><strong><u><?php echo number_format($section['total']); ?></u></strong></td>
        </tr>
    <?php } ?>
        <tr>
            <td><strong><u>ລວມມູນຄ່າເຄື່ອນໄຫວໃນເດືອນ</u></strong></td>
            <td colspan="3"></td>
            <td align="right"><strong><u><?php echo number_format($movement); ?></u></strong></td>
        </tr>
        <tr>
            <td><strong><u>ລວມໜີ້ທັງໝົດ</u></strong></td>
            <td colspan="3"></td>
            <td align="right"><strong><u><?php echo number_format($opening + $movement); ?></u></strong></td>
        </tr>
    </tbody>
</table>
</div>