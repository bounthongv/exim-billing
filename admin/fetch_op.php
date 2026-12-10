<?php 
  include("init.php");


	  
		   @$from_date= mysqli_real_escape_string($con,$_POST['from_date']);	
		   @$to_date= mysqli_real_escape_string($con,$_POST['to_date']);	
		   $today=date("Y-m-d");
         if($from_date=='' or $to_date==''){$btw="and Purchase_order.Date='$today'";} 
		  else{ $btw="and Purchase_order.Date between '$from_date' and '$to_date' ";}


?>



<table border="1" cellpadding="6" cellspacing="0" width="100%">

<tr>
    <th>No.</th>
    <th>Inventory Code</th>
    <th>Item Description</th>
    <th>UOM</th>
    <th>Quantity</th>
    <th>Unit Price</th>
    <th>Amount</th>
    <th>Empties</th>
    <th>Remark</th>
    <th>ແກ້ໄຂ</th>
    <th>ພິມ</th>


</tr>

<?php

$i=0;
$sql = mysqli_query($con, "SELECT Purchase_order.*
,products.Product_Name
,products.Unit
FROM Purchase_order 
LEFT JOIN products ON products.Product_ID=Purchase_order.Product_ID
WHERE 1=1 $btw
");
while ($s = mysqli_fetch_array($sql)) {
$i++;
?>

<tr>
    <td><?php echo $i; ?></td>
    <td><?php echo $s['Product_ID']; ?></td>
    <td><?php echo $s['Product_Name']; ?></td>
    <td><?php echo $s['Unit']; ?></td>
    <td><?php echo $s['Quantity']; ?></td>
    <td><?php echo $s['Unit_Price']; ?></td>
    <td><?php echo $s['Amount']; ?></td>
    <td><?php echo $s['Empties']; ?></td>
    <td><?php echo $s['Remark']; ?></td>



    <td><a href="edit_po.php?No=<?php echo $s['No'];?>&Id=<?php echo $s['Id'];?>"><button type="button" class="btn btn-warning">ແກ້ໄຂ</button></a></td>

    <td><button type="button" class="btn btn-warning print_class" value='<?php echo htmlspecialchars($s['No']);?>'>ພິມ</button></td>


</tr>
<?php } ?>

</table>