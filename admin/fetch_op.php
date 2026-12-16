<?php
include("init.php");

// ---- ເປີດ debug ຊົ່ວຄາວ (ເອົາ // ອອກເມື່ອຕ້ອງການເບິ່ງ error ຈິງ, ແລ້ວປິດຄືນຫຼັງແກ້ແລ້ວ) ----
// ini_set('display_errors', 1);
// error_reporting(E_ALL);
// mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// ຟັງຊັນ escape HTML (ຖ້າ init.php ມີຢູ່ແລ້ວຈະບໍ່ຖືກນິຍາມຊ້ຳ)
if (!function_exists('e')) {
    function e($v) {
        return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
    }
}

$from_date = isset($_POST['from_date']) ? mysqli_real_escape_string($con, $_POST['from_date']) : '';
$to_date   = isset($_POST['to_date'])   ? mysqli_real_escape_string($con, $_POST['to_date'])   : '';
$today     = date("Y-m-d");

if ($from_date == '' or $to_date == '') {
    $btw = "AND po.Date='$today'";
} else {
    $btw = "AND po.Date BETWEEN '$from_date' AND '$to_date'";
}

// ຟັງຊັນຈັດຮູບແບບວັນທີ (ປ້ອງກັນ error ເມື່ອຄ່າເປັນ NULL / 0000-00-00)
function fmt_date($d) {
    if (empty($d) || $d == '0000-00-00') return '';
    $dt = date_create($d);
    return $dt ? date_format($dt, "d/m/Y") : '';
}
?>

<table border="1" cellpadding="6" cellspacing="0" width="100%">
    <tr>
        <th></th>
                <th>No.</th>
                <th>Date</th>
                <th>Delivery Date</th>
                <th>ມູນຄ່າ</th>
                <th>Empties</th>
                <th></th>
                <th>ແກ້ໄຂ</th>
                <th>ພິມ</th>
                <th>ລຶບ</th>
    </tr>

    <?php
    // ແຖວຫົວ: 1 ແຖວຕໍ່ 1 ເລກ PO — ໃຊ້ GROUP BY ຢ່າງຖືກຕ້ອງ (ໃຊ້ໄດ້ກັບ ONLY_FULL_GROUP_BY)
    $sql = mysqli_query($con, "SELECT po.No,
            MIN(po.Id) AS Id,
            MIN(po.Date) AS Date,
            MIN(po.Delivery_date) AS Delivery_date,
            SUM(po.Quantity * po.Unit_Price) AS crate_price,
            sum(po.Empties) as sum_Empties,
            sum(po.Quantity*po.Unit_Price)+sum(po.Empties) as total
        FROM Purchase_order po
        WHERE 1=1
        $btw
        GROUP BY po.No
        ORDER BY po.No ASC
    ");
    if (!$sql) {
        die('Query failed: ' . mysqli_error($con));
    }

    // ຕຽມ statement ຂອງຕາຕະລາງລູກຄັ້ງດຽວ ແລ້ວໃຊ້ຊ້ຳ (ບໍ່ prepare ໃນ loop)
    // ບໍ່ select p.crate_price (ບໍ່ມີ column ນີ້ໃນ products) ແລະບໍ່ໃສ່ $btw ຊ້ຳ
    $stmt = mysqli_prepare($con, "SELECT po.*, p.Product_Name, p.Unit
        FROM Purchase_order po
        LEFT JOIN products p ON p.Product_ID = po.Product_ID
        WHERE po.No = ?
        ORDER BY po.Id
    ");
    if (!$stmt) {
        die('Prepare failed: ' . mysqli_error($con));
    }

    while ($s = mysqli_fetch_assoc($sql)) {
        $no = $s['No'];

        mysqli_stmt_bind_param($stmt, "s", $no);
        mysqli_stmt_execute($stmt);
        $child = mysqli_stmt_get_result($stmt);
    ?>
    <tr>
        <td><button type="button" class="toggle-btn" data-target="detail-<?php echo e($no); ?>">+</button></td>
        <td><?php echo e($no); ?></td>
        <td><?php echo fmt_date($s['Date']); ?></td>
        <td><?php echo fmt_date($s['Delivery_date']); ?></td>
        <td align="right"><?php echo number_format($s['crate_price']); ?></td>
        <td align="right"><?php echo number_format($s['sum_Empties']); ?></td>
        <td align="right"><?php echo number_format($s['total']); ?></td>

        <td>
            <a href="edit_po.php?No=<?php echo urlencode($s['No']); ?>&Id=<?php echo urlencode($s['Id']); ?>">
                <button type="button" class="btn btn-warning">ແກ້ໄຂ</button>
            </a>
        </td>
        <td>
            <button type="button" class="btn btn-warning print_class" value="<?php echo e($s['No']); ?>">ພິມ</button>
        </td>
        <td>
            <a href="delete_Purchase_order.php?No=<?php echo urlencode($s['No']); ?>&Id=<?php echo urlencode($s['Id']); ?>"
               onclick="return confirm('ຢືນຢັນການລຶບ PO ເລກ <?php echo e($no); ?> ?');">
                <button type="button" class="btn btn-danger">ລຶບ</button>
            </a>
        </td>
    </tr>

    <!-- ແຖວລາຍລະອຽດ: ຫໍ່ດ້ວຍ <td colspan> (ຕາຕະລາງມີ 8 ຄໍລຳ, ຄໍລຳທຳອິດເປັນຊ່ອງວ່າງ => colspan = 7) -->
    <tr id="detail-<?php echo e($no); ?>" class="detail-row" style="display:none;">
        <td></td>
        <td colspan="7">
            <table border="1" cellpadding="4" cellspacing="0" width="100%">
                <tr>
                    <th>Inventory Code</th>
                    <th>Item Description</th>
                    <th>UOM</th>
                    <th>Quantity</th>
                    <th>Unit Price</th>
                    <th>Amount</th>
                    <th>Empties</th>
                    <th>Remark</th>
                </tr>
                <?php while ($c = mysqli_fetch_assoc($child)) { ?>
                <tr>
                    <td><?php echo e($c['Product_ID']); ?></td>
                    <td><?php echo e($c['Product_Name']); ?></td>
                    <td><?php echo e($c['Unit']); ?></td>
                    <td align="right"><?php echo e($c['Quantity']); ?></td>
                    <td align="right"><?php echo number_format((float)$c['Unit_Price']); ?></td>
                    <td align="right"><?php echo number_format((float)$c['Amount']); ?></td>
                    <td align="right"><?php echo number_format((float)$c['Empties']); ?></td>
                    <td><?php echo e($c['Remark']); ?></td>
                </tr>
                <?php } ?>


                <tr>

            </table>
        </td>
    </tr>
    <?php   $crate_price+=$s['crate_price'];
            $sum_Empties+=$s['sum_Empties'];
            $total+=$s['total'];
            } ?>

<td colspan="4"></td>
<td align="right"><?php echo @number_format($crate_price); ?></td>
<td align="right"><?php echo @number_format($sum_Empties); ?></td>
<td align="right"><?php echo @number_format($total); ?></td>
</tr>
</table>