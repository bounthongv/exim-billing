<?php 
  include("init.php");


	  
		   @$from_date= mysqli_real_escape_string($con,$_POST['from_date']);	
		   @$to_date= mysqli_real_escape_string($con,$_POST['to_date']);	
		   $today=date("Y-m-d");
         if($from_date=='' or $to_date==''){$btw="and tb_PDRECB.date='$today'";} 
		  else{ $btw="and tb_PDRECB.date between '$from_date' and '$to_date' ";}


?>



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

$sql = mysqli_query($con, "SELECT * FROM tb_PDRECB WHERE 1=1 $btw");

$i=0;
while ($s = mysqli_fetch_array($sql)) {
 $i++;

?>

<tr>

    <td><?php echo $i; ?></td>
    <td><?php echo htmlspecialchars($s['No']); ?></td>
    <td><?php $date=date_create($s['date']);echo date_format($date,"d/m/Y");?></td>
    <td><?php echo htmlspecialchars($s['detailed_content']); ?></td>
    <td><?php echo htmlspecialchars($s['cost']); ?></td>


    <td><a href="edit_Pay_debts_return_empty_crates_and_bottles.php?Id=<?php echo $s['Id'];?>"><button type="button" class="btn btn-warning">ແກ້ໄຂ</button></a></td>

    <td><a href="delete_Pay_debts_return_empty_crates_and_bottles.php?Id=<?php echo $s['Id'];?>"><button type="button" class="btn btn btn-danger">ລຶບ</button></a></td>


</tr>



<?php } ?>

</table>

