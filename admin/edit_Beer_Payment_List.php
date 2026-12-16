<?php
include("init.php");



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

<?php include("header.php"); 


$Id = mysqli_real_escape_string($con,$_GET['Id']);


$sql = mysqli_query($con, "SELECT *,abs(cost) as cost FROM tb_Beer_Payment WHERE Id='$Id'");
$s = mysqli_fetch_array($sql);
?>

<div class="container">
    <br>
    <h3 align="center">ລາຍການຈ່າຍເງິນຄ່າເບຍ</h3><br>

    <form action="update_Beer_Payment_List.php" method="post">

        <div class="form-group row">
            <div class="col-sm-10">
                <a href="Beer_Payment_List.php" class="btn btn-danger"><i class="fa fa-times"></i>&nbsp;ປິດ</a>
                <button type="submit" name="save" value="save" class="btn btn-primary">
                    <i class="fa fa-file"></i>&nbsp;ບັນທືກ
                </button>
            </div>
        </div>

        <table border="0" style="width:50%;">

<input type="hidden" class="form-control" name="Id" id="Id" value="<?php echo $s['Id']; ?>" required>


            <tr>
                <td align="left">ເລກທີ</td>
                <td>
                    <div class="input-group input-group-sm">
                        <input type="text" class="form-control ss" name="No" id="No" value="<?php echo $s['No']; ?>">
                        <span class="input-group-addon">
                            <button type="button" class="btn btn-sm" data-toggle="modal" data-target="#customer_add">
                                <i class="fa fa-search"></i>
                            </button>
                        </span>
                    </div>
                </td>
            </tr>
            <tr>
                <td align="left">ວັນທີ:</td>
                <td><input type="date" class="form-control" name="Date" id="Date" value="<?php echo $s['date']; ?>" required></td>
            </tr>

            <tr>
                <td align="left">ເນື້ອໃນລະອຽດ:</td>
                <td><input type="text" class="form-control" name="detailed_content" id="detailed_content" value="<?php echo $s['detailed_content']; ?>"></td>
            </tr>

            <tr>
                <td align="left">ມູນຄ່າ:</td>
                <td><input type="text" class="form-control" name="cost" id="cost" value="<?php echo $s['cost']; ?>" required></td>
            </tr>


        </table>

    </form>
</div>


<div class="modal" id="customer_add">
    <div class="modal-dialog">
        <div class="modal-content">

            <!-- Modal Header -->
            <div class="modal-header">
                <h4 class="modal-title">Purchase Order</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>

            <!-- Modal body -->
            <div class="modal-body">

                <table>
                    <tr>
                        <td>ລະຫັດ<br><input type="text" name="no_s" id="no_s" class="form-control"></td>
                        <td>ເບີໂທ<br><input type="date" class="form-control" name="from_date_s" id="from_date_s" value="<?php echo date("Y-m-d");?>">
                        <td>ຫາ<br><input type="date" class="form-control" name="to_date_s" id="to_date_s" value="<?php echo date("Y-m-d");?>">


                        <td><br><button type="button" class="btn btn-info" id="search_product"><i class="fa fa-search"></i> ຄົ້ນຫາ</button></td>
                    </tr>
                </table>

                <div id="s_customer">
                    <table class="table-bordered">
                        <tr align="center">
                            <th>ລະຫັດ</th>
                            <th>ວັນທີ</th>
                            <th>ລາຄາ</th>
                            <th>ເລືອກ</th>
                        </tr>

                        <?php

$sql = "SELECT
    Purchase_order.`No`,
    Purchase_order.`Date`,
    SUM(Purchase_order.Quantity*Purchase_order.Unit_Price) as crate_price
FROM
    Purchase_order
LEFT JOIN products ON Purchase_order.Product_ID = products.Product_ID
WHERE
    Purchase_order.`No` NOT IN(
SELECT
    `No`
FROM
    tb_Beer_Payment
)
GROUP BY
    Purchase_order.`No`";

                        $sp = mysqli_query($con, $sql) or die(mysqli_error($con));

                        while ($f = mysqli_fetch_assoc($sp)) {
                            $time    = !empty($f['Date']) ? strtotime($f['Date']) : false;
                            $showDay = $time ? date('d/m/Y', $time) : '';
                            $isoDay  = $time ? date('Y-m-d', $time) : '';
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars((string)$f['No']); ?></td>
                            <td><?php echo $showDay; ?></td>
                            <td><?php echo number_format((float)$f['crate_price']); ?></td>
                            <td>
                                <button type="button" class="btn btn-sm btn-success btn-select"
                                        data-dismiss="modal"
                                        data-no="<?php echo htmlspecialchars((string)$f['No']); ?>"
                                        data-date="<?php echo $isoDay; ?>"
                                        data-s1-price="<?php echo htmlspecialchars((string)$f['crate_price']); ?>">
                                    ເລືອກ
                                </button>
                            </td>
                        </tr>
                        <?php } ?>
                    </table>
                </div>

            </div>

            <!-- Modal footer -->
            <div align="left">&nbsp;&nbsp;
                <button type="button" class="btn btn-danger" data-dismiss="modal">ປິດ</button>
                <br><br>
            </div>

        </div>
    </div>
</div>


<script>


 $(function(){
  $('#search_product').click(function(){
   
 
   var no_s = $('#no_s').val();
   var from_date_s = $('#from_date_s').val();
   var to_date_s = $('#to_date_s').val();

 
         $.ajax({
				url:"fetch_BPL.php",
				method:"POST",
				data:{  no_s:no_s,from_date_s:from_date_s,to_date_s:to_date_s },
				success:function(data)
				{
					$('#s_customer').html(data);

				}
			});

  });

 });






$(document).on('click', '.btn-select', function () {
    // ใส่ค่าจากปุ่มที่กด ลงในช่อง No และ Date
    $('#No').val($(this).attr('data-no'));
    $('#Date').val($(this).attr('data-date'));
    $('#cost').val($(this).attr('data-s1-price'));
});
</script>

</body>
</html>