<?php 



include("init.php");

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

    <script type="text/javascript" src="js/jquery-2.2.3.min.js"></script>
	<script type="text/javascript" src="js/bootstrap.min.js"></script>

  
</head>




<?php  include("header.php");?>
<style>
#search{border:1px solid #008000; border-radius:4px; background-color:#008000; padding:5px; color:#FFF; font-family:"Phetsarath OT";}

input{padding:4px; border:1px solid #D8D8D8; border-radius:4px;}



td{ padding:10px;
font-weight:!important;
height:20px;
 }
	
.tableFixHead {
		overflow-y: auto;
		height: 600px;
	}

	.tableFixHead thead th {
		position: sticky;
		top: 0;
	}		
</style>

    <!-- Navigation -->
<style>
.save1{
	    color:#000;
	    border:1px solid #E4E4E4;
		border-radius:3px;
		padding:5px;
}
.bgtd{background-color: #EBEBEB;
		
}



td{ padding:10px;
font-weight:!important;
height:40px;
 }
 th{ background-color:#E0E0E0; text-align:center;
 padding:10px;
font-weight:!important;
height:40px;
 }
 .container_xx{ padding-left:20px;}
</style>




 <link rel="stylesheet" href="select2/select2.min.css">
<script src="select2/select2.full.min.js"></script>
<script>

  $(function () {
    //Initialize Select2 Elements
    $('.select2').select2()
  })
</script>
 <script src="js/numeral.min.js"></script>





<script>
$(function(){
  $('#search_product').click(function(){
   
 
  
   var from_date = $('#from_date').val();
   var to_date = $('#to_date').val();

   
         $.ajax({
				url:"fetch_empty_return.php",
				method:"POST",
				data:{  from_date:from_date,to_date:to_date },
				success:function(data)
				{
					$('#head_list').html(data);

				}
			});

  });

 });



$(document).on('click', '.print_class', function(){
    

var print_Id = $(this).val();
    
window.open('print_empty_return.php?No='+print_Id+'','_blank'); 



});


$(document).on('click', '#print', function(){
    


var from_date = $('#from_date').val();
var to_date = $('#to_date').val();

window.open('print_empty_return_exim_statem.php?from_date='+from_date+'&to_date='+to_date+'','_blank'); 



});

</script>




<html>
<body>




<div class="container">
    <br>
    <h3 align="center">
<?php 
echo 'ສົ່ງຄືນລັງເປົ່າ ແລະ ແກ້ວເປົ່າ'; 
?>
	</h3><br>
   


<table>
       <tr>
     <td><br><a href="index.php"> <button type="button" name="reset" value="reset" class="btn btn-danger"><i class="fa fa-times"></i>&nbsp;ປິດ</button></a></td>
       
            <td><br><a href="add_empty_return.php"><button type="button" class="btn btn-success"><i class="fa fa-plus-square"></i>&nbsp;</button></a></td>
            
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
    <th>ຊື່ຕົວແທນສົ່ງ</th>
    <th>ວັນທີສັ່ງ</th>
    <th>ເລກລົດ</th>
    <th>ຊື່ຄົນຂັບລົດ</th>
    <th>ມູນຄ່າ</th>
    <th>ແກ້ໄຂ</th>
    <th>ພິມ</th>
    <th>PDF</th>
    <th>ລຶບ</th>

</tr>

<?php


$empty_return_s_1="SELECT empty_return_s_1.No,sum(products.crate_price) as crate_price
    FROM empty_return_s_1
    LEFT JOIN products ON empty_return_s_1.Product_ID=products.Product_ID";


$sql = mysqli_query($con, "SELECT empty_return.*,empty_return_s_1.crate_price FROM empty_return
LEFT JOIN ($empty_return_s_1) as empty_return_s_1 ON empty_return_s_1.No=empty_return.No
");

while ($s = mysqli_fetch_array($sql)) {

    $no = $s['No'];

    // ດຶງຂໍ້ມູນຈາກຕາຕະລາງລູກ ທີ່ No ຕົງກັນ (ໃຊ້ prepared statement ກັນ SQL injection)
    $stmt = mysqli_prepare($con, "SELECT empty_return_s_1.*,products.Product_Name,products.Unit,
    products.crate_price
    FROM empty_return_s_1
    LEFT JOIN products ON empty_return_s_1.Product_ID=products.Product_ID
    WHERE empty_return_s_1.No = ?");
    mysqli_stmt_bind_param($stmt, "s", $no);
    mysqli_stmt_execute($stmt);
    $child = mysqli_stmt_get_result($stmt);
?>

<tr>
    <td>
        <button type="button" class="toggle-btn" data-target="detail-<?php echo htmlspecialchars($no); ?>">+</button>
    </td>
    <td><?php echo htmlspecialchars($s['No']); ?></td>
    <td><?php echo htmlspecialchars($s['Agent_Name']); ?></td>
    <td><?php $Order_Date=date_create($s['Order_Date']);echo date_format($Order_Date,"d/m/Y");?></td>
    <td><?php echo htmlspecialchars($s['Vehicle_Number']); ?></td>
    <td><?php echo htmlspecialchars($s['Driver_Name']); ?></td>
    <td align="right"><?php echo number_format($s['crate_price']); ?></td>

    <td><a href="edit_empty_return.php?Id=<?php echo $s['Id'];?>"><button type="button" class="btn btn-warning">ແກ້ໄຂ</button></a></td>

    <td><button type="button" class="btn btn-warning print_class" value='<?php echo htmlspecialchars($s['No']);?>'>ພິມ</button></td>




 <td>
    <a href="<?php
        if($s['Image']==''){
            echo '#';
        }else{
            echo 'uploads/empty_return/'.$s['Image'];
        }
    ?>" <?php if($s['Image']!=''){ echo 'target="_blank" rel="noopener noreferrer"'; } ?>>
        <button type="button" class="btn btn-danger">PDF</button>
    </a>
</td>

    <td><a href="delete_empty_return.php?Id=<?php echo $s['Id'];?>"><button type="button" class="btn btn btn-danger">ລຶບ</button></a></td>


</tr>

<!-- ແຖວລາຍລະອຽດ (ເຊື່ອງໄວ້ກ່ອນ) -->
<tr id="detail-<?php echo htmlspecialchars($no); ?>" style="display:none; background:#f5f5f5;">
    <td></td>
    <td colspan="10">
        <?php if (mysqli_num_rows($child) > 0) { ?>
            <table border="1" cellpadding="4" cellspacing="0" width="100%">
                <tr>
                    <?php

echo '<th>' . 'ລາຍລະອຽດສິນຄ້າ' . '</th>';
echo '<th>' . 'ລະຫັດ' . '</th>';
echo '<th>' . 'ຫົວໜ່ວຍ' . '</th>';
echo '<th>' . 'ລູກຄ້ານັບ' . '</th>';
echo '<th>' . 'ຄົນຂັບລົດນັບ' . '</th>';
echo '<th>' . 'ຄົນຂັບລົດນັບເຄື່ອງລົງສາງ' . '</th>';
echo '<th>' . 'ນາຍສາງນັບ' . '</th>';
echo '<th>' . 'ລາຍລະອຽດ' . '</th>';
echo '<th>' . 'ມູນຄ່າ' . '</th>';


                    ?>
                </tr>
                <?php while ($c = mysqli_fetch_assoc($child)) { ?>
                    <tr>
 



<td><?php echo $c['Product_Name'];?></td> 
<td><?php echo $c['Product_ID'];?></td> 
<td><?php echo $c['Unit'];?></td>	
<td><?php echo $c['customer_count'];?></td> 
<td><?php echo $c['driver_count'];?></td>
<td><?php echo $c['driver_count_in_warehouse'];?></td>
<td><?php echo $c['storekeeper_count'];?></td>
<td><?php echo $c['detail_of_information'];?></td>
<td align="right"><?php echo @number_format($c['crate_price']);?></td>

                    </tr>
                <?php } ?>
            </table>
        <?php } else { ?>
            <em>ບໍ່ມີຂໍ້ມູນ</em>
        <?php } ?>
    </td>
</tr>

<?php } ?>

</table>

</div>	


<script>
document.querySelectorAll('.toggle-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var row = document.getElementById(this.dataset.target);
        var open = row.style.display !== 'none';
        row.style.display = open ? 'none' : 'table-row';
        this.textContent = open ? '+' : '-';
    });
});
</script>


</div>









</body>
</html>