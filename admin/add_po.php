<?php
include("init.php");

function e($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

// ລາຍການສິນຄ້າທັງໝົດ (ໃຊ້ໃນ dropdown)
$products = array();
$q = mysqli_query($con, "SELECT Product_ID, Product_Name, Unit FROM products WHERE Product_ID NOT LIKE '%D' ORDER BY Product_ID");
while ($p = mysqli_fetch_assoc($q)) {
    $products[] = $p;
}

// ສ້າງແຖວວ່າງ 1 ແຖວຂອງຕາຕະລາງລາຍການ
function item_row($products) {
    $opts = '<option value="">-- ເລືອກ --</option>';
    foreach ($products as $p) {
        $opts .= '<option value="' . e($p['Product_ID']) . '"'
              . ' data-unit="' . e($p['Unit']) . '"'
              . ' data-name="' . e($p['Product_Name']) . '">'
              . e($p['Product_ID'] . ' ' . $p['Product_Name']) . '</option>';
    }

    return '<tr>'
        . '<td><select name="Product_ID[]" class="form-control Inventory" required>' . $opts . '</select></td>'
        . '<td><input type="text" class="form-control item_name" readonly></td>'
        . '<td><input type="text" class="form-control item_unit" readonly style="width:80px"></td>'
        . '<td><input type="text" class="form-control calc qty" name="Quantity[]" style="width:100px"></td>'
        . '<td><input type="text" class="form-control calc price" name="Unit_Price[]" style="width:120px"></td>'
        . '<td><input type="text" class="form-control amount" name="Amount[]" style="width:130px"></td>'
        . '<td><input type="text" class="form-control" name="Empties[]" style="width:90px"></td>'
        . '<td><input type="text" class="form-control" name="Remark[]"></td>'
        . '<td><button type="button" class="btn btn-danger btn-sm btn_remove"><i class="fa fa-minus"></i></button></td>'
        . '</tr>';
}




function next_no($con)
{
    $year = date('y');   // ปี 2026 ได้ "26"

    $sql = "SELECT MAX(CAST(SUBSTRING(`No`, 3) AS UNSIGNED)) AS max_no
            FROM Purchase_order
            WHERE `No` LIKE '{$year}______'";   // ปี + ขีดล่าง 6 ตัว

    $result = mysqli_query($con, $sql);
    if (!$result) {
        die("SQL error: " . htmlspecialchars(mysqli_error($con)));
    }
    $row = mysqli_fetch_assoc($result);

    return $year . str_pad((int) $row['max_no'] + 1, 6, '0', STR_PAD_LEFT);
}

$new_no = next_no($con);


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
<link href="//maxcdn.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css" rel="stylesheet">
<script type="text/javascript" src="js/jquery-2.2.3.min.js"></script>
<script type="text/javascript" src="js/bootstrap.min.js"></script>

<style>
th { text-align: center; padding: 10px; background-color: #E0E0E0; }
td { padding: 6px; }
</style>
</head>
<body>

<?php include("header.php"); ?>

<div class="container">
    <br>
    <h3 align="center">Purchase Order</h3><br>

    <form action="insert_po.php" method="post">

        <div class="form-group row">
            <div class="col-sm-10">
                <a href="PO.php" class="btn btn-danger"><i class="fa fa-times"></i>&nbsp;ປິດ</a>
                <button type="submit" name="save" value="save" class="btn btn-primary">
                    <i class="fa fa-file"></i>&nbsp;ບັນທືກ
                </button>
            </div>
        </div>

        <table border="0" style="width:50%;">
            <tr>
                <td align="left">PO No:</td>
                <td><input type="text" class="form-control" name="No" value="<?php echo $new_no; ?>" required readonly></td>
            </tr>
            <tr>
                <td align="left">Date:</td>
                <td><input type="date" class="form-control" name="Date" value="<?php echo date('Y-m-d'); ?>" required></td>
            </tr>
            <tr>
                <td align="left">Delivery Date:</td>
                <td><input type="date" class="form-control" name="Delivery_date" value="<?php echo date('Y-m-d'); ?>"></td>
            </tr>
        </table>

        <div style="margin:10px 0;">
            <button type="button" id="btn_add" class="btn btn-success btn-sm"><i class="fa fa-plus"></i></button>
        </div>

        <div class="table-responsive">
            <table border="0" cellpadding="4" cellspacing="0" id="detail_table" style="width:100%;">
                <thead>
                    <tr>
                        <th>Inventory Code</th>
                        <th>Item Description</th>
                        <th>UOM</th>
                        <th>Quantity</th>
                        <th>Unit Price</th>
                        <th>Amount</th>
                        <th>Empties</th>
                        <th>Remark</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody id="detail_body">
                    <?php echo item_row($products); ?>
                </tbody>
            </table>
        </div>

    </form>
</div>

<script>
// ເລືອກສິນຄ້າ -> ເຕີມ Item Description / UOM ໃນແຖວດຽວກັນ
$(document).on('change', '.Inventory', function () {
    var tr = $(this).closest('tr');
    var opt = $(this).find(':selected');
    tr.find('.item_name').val(opt.attr('data-name') || '');
    tr.find('.item_unit').val(opt.attr('data-unit') || '');
});

// ປ່ຽນ Quantity / Unit Price -> ຄຳນວນ Amount ໃນແຖວດຽວກັນ
$(document).on('keyup input', '.calc', function () {
    var tr = $(this).closest('tr');
    var q = parseFloat(String(tr.find('.qty').val()).replace(/,/g, '')) || 0;
    var p = parseFloat(String(tr.find('.price').val()).replace(/,/g, '')) || 0;
    tr.find('.amount').val(q * p);
});

(function () {
    var body = document.getElementById('detail_body');

    function clearRow(tr) {
        $(tr).find('input').val('');
        $(tr).find('select').prop('selectedIndex', 0);
    }

    // ກົດ + : ຄັດລອກແຖວສຸດທ້າຍ ລ້າງຄ່າ ແລ້ວຕໍ່ທ້າຍ
    document.getElementById('btn_add').addEventListener('click', function () {
        var row = body.rows[body.rows.length - 1].cloneNode(true);
        clearRow(row);
        body.appendChild(row);
    });

    // ກົດ - : ລຶບແຖວ (ເຫຼືອແຖວດຽວຈະລ້າງຄ່າແທນ)
    $(body).on('click', '.btn_remove', function () {
        var tr = $(this).closest('tr')[0];
        if (body.rows.length > 1) {
            body.removeChild(tr);
        } else {
            clearRow(tr);
        }
    });
})();
</script>

</body>
</html>