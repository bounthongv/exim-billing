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
				url:"fetch_Pay_debts_return_empty_crates_and_bottles.php",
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

window.open('print_Pay_debts_return_empty_crates_and_bottles.php?from_date='+from_date+'&to_date='+to_date+'','_blank'); 



});

</script>




<html>
<body>




<div class="container">
    <br>
    <h3 align="center">
<?php 
echo 'ລາຍການຫັກເບຍຢືມ&amp;ເຄຣມ'; 
?>
	</h3><br>
   



<table>
       <tr>
     <td><br><a href="index.php"> <button type="button" name="reset" value="reset" class="btn btn-danger"><i class="fa fa-times"></i>&nbsp;ປິດ</button></a></td>
       
            <td><br><a href="add_Pay_debts_return_empty_crates_and_bottles.php"><button type="button" class="btn btn-success"><i class="fa fa-plus-square"></i>&nbsp;</button></a></td>
            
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
  
<th>ລຳດັບ</th>
<th>ເລກທີ</th>
<th>ວັນທີ</th>
<th>ເນື້ອໃນລະອຽດ</th>
<th>ມູນຄ່າ</th>
<th>ແກ້ໄຂ</th>
<th>ລຶບ</th>
</tr>

<?php

$sql = mysqli_query($con, "SELECT * FROM tb_PDRECB");
$i=0;
while ($s = mysqli_fetch_array($sql)) {
$i++;
?>

<tr>

    <td><?php echo $i; ?></td>
    <td><?php echo htmlspecialchars($s['No']); ?></td>
    <td><?php $date=date_create($s['date']);echo date_format($date,"d/m/Y");?></td>
    <td><?php echo htmlspecialchars($s['detailed_content']); ?></td>
    <td><?php echo @number_format($s['cost']); ?></td>


    <td><a href="edit_Pay_debts_return_empty_crates_and_bottles.php?Id=<?php echo $s['Id'];?>"><button type="button" class="btn btn-warning">ແກ້ໄຂ</button></a></td>


    <td><a href="delete_Pay_debts_return_empty_crates_and_bottles.php?Id=<?php echo $s['Id'];?>"><button type="button" class="btn btn btn-danger">ລຶບ</button></a></td>


</tr>



<?php } ?>

</table>

</div>	
</div>




</body>
</html>