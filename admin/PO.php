<?php
include("init.php");

// ฟังก์ชันช่วย escape ข้อมูลก่อนแสดงผล (กัน XSS)
function e($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link href="css/bootstrap.css" rel="stylesheet" type="text/css" />
    <link rel="stylesheet" href="css/flexslider.css" type="text/css" media="screen" />
    <link href="css/style.css" rel="stylesheet" type="text/css" />
    <link href="css/fontawesome-all.css" rel="stylesheet">
    <link rel="stylesheet" href="select2/select2.min.css">

    <script type="text/javascript" src="js/jquery-2.2.3.min.js"></script>
    <script type="text/javascript" src="js/bootstrap.min.js"></script>
    <script src="select2/select2.full.min.js"></script>
    <script src="js/numeral.min.js"></script>

    <style>
        #search { border: 1px solid #008000; border-radius: 4px; background-color: #008000; padding: 5px; color: #FFF; font-family: "Phetsarath OT"; }
        input { padding: 4px; border: 1px solid #D8D8D8; border-radius: 4px; }
        td { padding: 10px; height: 40px; }
        th { background-color: #E0E0E0; text-align: center; padding: 10px; height: 40px; }
        .save1 { color: #000; border: 1px solid #E4E4E4; border-radius: 3px; padding: 5px; }
        .bgtd { background-color: #EBEBEB; }
        .container_xx { padding-left: 20px; }
        .tableFixHead { overflow-y: auto; height: 600px; }
        .tableFixHead thead th { position: sticky; top: 0; }
        .detail-row > td { background: #f5f5f5; padding: 10px; }
        .toggle-btn { min-width: 28px; }
    </style>
</head>
<body>

<?php include("header.php"); ?>

<div class="container">
    <br>
    <h3 align="center">Purchase Order</h3>
    <br>

    <table>
        <tr>
            <td><br><a href="index.php"><button type="button" class="btn btn-danger"><i class="fa fa-times"></i>&nbsp;ປິດ</button></a></td>
            <td><br><a href="add_po.php"><button type="button" class="btn btn-success"><i class="fa fa-plus-square"></i>&nbsp;</button></a></td>
            <td>ວັນທີ<br><input type="date" class="form-control" name="from_date" id="from_date" value="<?php echo date("Y-m-d"); ?>"></td>
            <td>ຫາ<br><input type="date" class="form-control" name="to_date" id="to_date" value="<?php echo date("Y-m-d"); ?>"></td>
            <td><br><button type="button" class="btn btn-info" id="search_product"><i class="fa fa-search"></i> ຄົ້ນຫາ</button></td>
<?php /*
            <td><br><button type="button" class="btn btn-warning" id="print">ພິມ</button></td>
*/ ?>
        </tr>
    </table>

    <div id="head_list">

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
            // ແຖວຫົວ: 1 ແຖວຕໍ່ 1 ເລກ PO (ເລືອກແຖວທຳອິດຂອງແຕ່ລະ No ແບບບໍ່ໃຊ້ GROUP BY
            // ເພື່ອບໍ່ໃຫ້ error ກັບ ONLY_FULL_GROUP_BY ຂອງ MySQL 5.7+)
            $sql = mysqli_query($con, "SELECT po.*, p.Product_Name, p.Unit,sum(po.Quantity*po.Unit_Price)as crate_price,sum(po.Empties) as sum_Empties
            ,sum(po.Quantity*po.Unit_Price)+sum(po.Empties) as total
                FROM Purchase_order po
                LEFT JOIN products p ON p.Product_ID = po.Product_ID
               /* WHERE po.Id = (SELECT MIN(x.Id) FROM Purchase_order x WHERE x.No = po.No)*/
                GROUP BY po.No
                ORDER BY po.No ASC
            ");

            // ຕຽມ statement ຂອງຕາຕະລາງລູກຄັ້ງດຽວ ແລ້ວໃຊ້ຊ້ຳ (ບໍ່ prepare ໃນ loop)
            $stmt = mysqli_prepare($con, "SELECT po.*, p.Product_Name, p.Unit, p.crate_price
                FROM Purchase_order po
                LEFT JOIN products p ON p.Product_ID = po.Product_ID
                WHERE po.No = ?
                ORDER BY po.Id
            ");

            while ($s = mysqli_fetch_assoc($sql)) {
                $no = $s['No'];

                mysqli_stmt_bind_param($stmt, "s", $no);
                mysqli_stmt_execute($stmt);
                $child = mysqli_stmt_get_result($stmt);
            ?>
            <tr>
                <td>
                    <button type="button" class="toggle-btn" data-target="detail-<?php echo e($no); ?>">+</button></td>
                <td><?php echo e($no); ?></td>
                <td><?php $Date=date_create($s['Date']);echo date_format($Date,"d/m/Y"); ?></td>
                <td><?php $Delivery_date=date_create($s['Delivery_date']);echo date_format($Delivery_date,"d/m/Y"); ?></td>
                <td align="right"><?php echo number_format($s['crate_price']); ?></td>
                <td align="right"><?php echo number_format($s['sum_Empties']); ?></td>
                <td align="right"><?php echo number_format($s['total']); ?></td>


                <td><a href="edit_po.php?No=<?php echo urlencode($s['No']); ?>&Id=<?php echo urlencode($s['Id']); ?>"><button type="button" class="btn btn-warning">ແກ້ໄຂ</button></a></td>
                <td><button type="button" class="btn btn-warning print_class" value="<?php echo e($s['No']); ?>">ພິມ</button></td>
                <td><a href="delete_Purchase_order.php?Id=<?php echo $s['id'];?>"><button type="button" class="btn btn btn-danger">ລຶບ</button></a></td>

            </tr>

            <!-- ແຖວລາຍລະອຽດ: ຕ້ອງຫໍ່ດ້ວຍ <td colspan> ບໍ່ດັ່ງນັ້ນ HTML ບໍ່ຖືກຕ້ອງ -->
            <tr id="detail-<?php echo e($no); ?>" class="detail-row" style="display:none;">
                <td></td>
                <td colspan="9">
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
                            <td align="right"><?php echo @number_format($c['Unit_Price']); ?></td>
                            <td align="right"><?php echo @number_format($c['Amount']); ?></td>
                            <td align="right"><?php echo @number_format($c['Empties']); ?></td>
          
                            <td><?php echo e($c['Remark']); ?></td>
                        </tr>
                        <?php } ?>
                    </table>
                </td>
            </tr>
            <?php 
            $crate_price+=$s['crate_price'];
            $sum_Empties+=$s['sum_Empties'];
            $total+=$s['total'];
            } ?>

<tr>
<td colspan="4"></td>
<td align="right"><?php echo @number_format($crate_price); ?></td>
<td align="right"><?php echo @number_format($sum_Empties); ?></td>
<td align="right"><?php echo @number_format($total); ?></td>
</tr>

        </table>

    </div>
</div>

<script>
$(function () {
    // Select2
    $('.select2').select2();

    // ຄົ້ນຫາຕາມວັນທີ
    $('#search_product').on('click', function () {
        $.ajax({
            url: "fetch_op.php",
            method: "POST",
            data: { from_date: $('#from_date').val(), to_date: $('#to_date').val() },
            success: function (data) {
                $('#head_list').html(data);
            }
        });
    });


$(document).on('click', '#print', function(){
    


var from_date = $('#from_date').val();
var to_date = $('#to_date').val();

window.open('print_po_exim_statem.php?from_date='+from_date+'&to_date='+to_date+'','_blank'); 



});



    // ພິມ (event delegation: ໃຊ້ໄດ້ກັບເນື້ອຫາທີ່ໂຫຼດຜ່ານ ajax)
    $(document).on('click', '.print_class', function () {
        window.open('print_po.php?No=' + encodeURIComponent($(this).val()), '_blank');
    });

    // ປຸ່ມ + / - ເປີດປິດລາຍລະອຽດ (event delegation: ໃຊ້ໄດ້ຫຼັງຄົ້ນຫາດ້ວຍ ajax ດ້ວຍ)
    $(document).on('click', '.toggle-btn', function () {
        var row = document.getElementById(this.dataset.target);
        if (!row) return;
        var isOpen = row.style.display !== 'none';
        row.style.display = isOpen ? 'none' : 'table-row';
        this.textContent = isOpen ? '+' : '-';
    });
});
</script>

</body>
</html>