<?php
include("init.php");

function h($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

// รายการสินค้าทั้งหมด (ดึงครั้งเดียว แทนการ query ซ้ำทุกแถว)
$products = array();
$q = mysqli_query($con, "SELECT Product_ID, Product_Name FROM products WHERE Product_ID NOT LIKE '%D'");
while ($p = mysqli_fetch_assoc($q)) {
    $products[] = $p;
}

// สร้างแถวสินค้า 1 แถว (แถวว่าง)
function item_row($products) {
    $html  = '<tr>';
    $html .= '<td>';
    $html .= '<select name="Product_ID[]" class="form-control" style="width:210px;" required>';
    $html .= '<option value="">-- เลือกสินค้า --</option>';
    foreach ($products as $prod) {
        $html .= '<option value="' . h($prod['Product_ID']) . '">'
               . h($prod['Product_ID'] . ' ' . $prod['Product_Name'])
               . '</option>';
    }
    $html .= '</select>';
    $html .= '</td>';
    $html .= '<td><input type="text" class="form-control" name="customer_count[]"></td>';
    $html .= '<td><input type="text" class="form-control" name="driver_count[]"></td>';
    $html .= '<td><input type="text" class="form-control" name="driver_count_in_warehouse[]"></td>';
    $html .= '<td><input type="text" class="form-control" name="storekeeper_count[]"></td>';
    $html .= '<td><input type="text" class="form-control" name="detail_of_information[]"></td>';
    $html .= '<td><button type="button" class="btn btn-danger btn-sm btn_remove">-</button></td>';
    $html .= '</tr>';

    return $html;
}




function next_no($con)
{
    $year = date('y');   // ปี 2026 ได้ "26"

    $sql = "SELECT MAX(CAST(SUBSTRING(`No`, 3) AS UNSIGNED)) AS max_no
            FROM empty_return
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

<link href="css/bootstrap.css" rel='stylesheet' type='text/css' />
<link rel="stylesheet" href="css/flexslider.css" type="text/css" media="screen" property="" />
<link href="css/style.css" rel='stylesheet' type='text/css' />
<link href="css/fontawesome-all.css" rel="stylesheet">
<link href="//maxcdn.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css" rel="stylesheet">
<script type="text/javascript" src="js/jquery-2.2.3.min.js"></script>
<script type="text/javascript" src="js/bootstrap.min.js"></script>
</head>
<body>

<?php include("header.php"); ?>

<style>
th{ text-align:center; padding:10px; background-color:#E0E0E0; }
td{ padding:6px; }

.img-preview-frame {
    width: 200px;
    height: 200px;
    border: 1px solid #777;
    background-color: #fff;
    margin: 0 0 8px 0;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}
.img-preview-frame img { max-width: 100%; max-height: 100%; }
.img-preview-frame .no-img { color: #999; font-size: 13px; }
</style>

<div class="container">
    <br>
    <h3 align="center">ເພີ່ມ ສົ່ງຄືນລັງເປົ່າ ແລະ ແກ້ວເປົ່າ</h3><br>

    <?php if (isset($_GET['saved'])) { ?>
        <div class="alert alert-success">ບັນທຶກສຳເລັດ</div>
    <?php } ?>

    <!-- enctype ຕ້ອງເປັນ multipart/form-data ຈຶ່ງຈະ upload ໄຟລ໌ໄດ້ -->
    <form action="insert_empty_return.php" method="post" enctype="multipart/form-data">

        <div class="form-group row">
            <div class="col-sm-10">
                <a href="empty_return.php" class="btn btn-danger"><i class="fa fa-times"></i>&nbsp;ປິດ</a>
                <button type="submit" name="save" value="save" class="btn btn-primary">
                    <i class="fa fa-file"></i>&nbsp;ບັນທືກ
                </button>
            </div>
        </div>

        <table border="0">
            <tr>
                <td align="right">No:</td>
                <td style="width:40%;"><input type="text" class="form-control" name="No" id="No"
       value="<?php echo $new_no; ?>" readonly></td>


 <td align="right" valign="top">ຮູບ:</td>
                <td rowspan="5">
                    <div class="img-preview-frame" id="img_frame">
                        <span class="no-img">ບໍ່ມີຮູບ</span>
                    </div>
                    <input type="file" name="st_img" id="st_img" accept="image/jpeg,image/png,image/gif,image/webp">
                    <br>
                    <small class="text-muted">JPG, PNG, GIF, WEBP ບໍ່ເກີນ 5 MB</small>
                </td>


            </tr>
            <tr>
                <td align="right">ຊື່ຕົວແທນສົ່ງ:</td>
                <td><input type="text" class="form-control" name="Agent_Name" id="Agent_Name" value="EXIM CNKD" readonly></td>
            </tr>
            <tr>
                <td align="right">ວັນທີສັ່ງ:</td>
                <td><input type="date" class="form-control" name="Order_Date" id="Order_Date" value="<?php echo date('Y-m-d'); ?>" required></td>
            </tr>
            <tr>
                <td align="right">ເລກລົດ:</td>
                <td><input type="text" class="form-control" name="Vehicle_Number" id="Vehicle_Number"></td>
            </tr>
            <tr>
                <td align="right">ຊື່ຄົນຂັບລົດ:</td>
                <td><input type="text" class="form-control" name="Driver_Name" id="Driver_Name"></td>
            </tr>


           
               
            
        </table>

        <div style="margin:10px 0;">
            <button type="button" id="btn_add" class="btn btn-success btn-sm">+</button>
        </div>

        <div class="table-responsive">
            <table border="0" id="detail_table">
                <thead>
                    <tr>
                        <th>ລະຫັດ</th>
                        <th>ລູກຄ້ານັບ</th>
                        <th>ຄົນຂັບນັບ</th>
                        <th>ຄົນຂັບນັບຢູ່ສາງ</th>
                        <th>ນາຍສາງນັບ</th>
                        <th>ລາຍລະອຽດ</th>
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
(function () {
    var body = document.getElementById('detail_body');

    function clearRow(tr) {
        var inputs = tr.querySelectorAll('input');
        for (var i = 0; i < inputs.length; i++) { inputs[i].value = ''; }
        var sels = tr.querySelectorAll('select');
        for (var j = 0; j < sels.length; j++) { sels[j].selectedIndex = 0; }
    }

    // กด + : คัดลอกแถวสุดท้าย ล้างค่า แล้วต่อท้าย
    document.getElementById('btn_add').addEventListener('click', function () {
        var row = body.rows[body.rows.length - 1].cloneNode(true);
        clearRow(row);
        body.appendChild(row);
    });

    // กด - : ลบแถวที่กดปุ่ม (เหลือแถวเดียวจะล้างค่าแทน)
    body.addEventListener('click', function (e) {
        var btn = e.target;
        while (btn && btn !== body && !(btn.classList && btn.classList.contains('btn_remove'))) {
            btn = btn.parentNode;
        }
        if (!btn || btn === body) return;

        if (body.rows.length > 1) {
            var tr = btn;
            while (tr && tr.tagName !== 'TR') { tr = tr.parentNode; }
            body.removeChild(tr);
        } else {
            clearRow(body.rows[0]);
        }
    });

    // ===== ຮູບ: preview ກ່ອນບັນທຶກ + ກວດຂະໜາດ/ຊະນິດ =====
    var fileInput = document.getElementById('st_img');
    var frame = document.getElementById('img_frame');
    var originalHTML = frame.innerHTML;
    var MAX_BYTES = 5 * 1024 * 1024;

    fileInput.addEventListener('change', function () {
        var f = this.files && this.files[0];
        if (!f) {
            frame.innerHTML = originalHTML;
            return;
        }
        if (!/^image\/(jpeg|png|gif|webp)$/.test(f.type)) {
            alert('ອະນຸຍາດສະເພາະຮູບ JPG, PNG, GIF, WEBP');
            this.value = '';
            frame.innerHTML = originalHTML;
            return;
        }
        if (f.size > MAX_BYTES) {
            alert('ໄຟລ໌ໃຫຍ່ເກີນ 5 MB');
            this.value = '';
            frame.innerHTML = originalHTML;
            return;
        }
        var reader = new FileReader();
        reader.onload = function (ev) {
            frame.innerHTML = '';
            var img = document.createElement('img');
            img.src = ev.target.result;
            frame.appendChild(img);
        };
        reader.readAsDataURL(f);
    });
})();
</script>

</body>
</html>