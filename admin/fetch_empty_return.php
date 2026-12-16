<?php 
  include("init.php");


	  
		   @$from_date= mysqli_real_escape_string($con,$_POST['from_date']);	
		   @$to_date= mysqli_real_escape_string($con,$_POST['to_date']);	
		   $today=date("Y-m-d");
         if($from_date=='' or $to_date==''){$btw="and empty_return.Order_Date='$today'";} 
		  else{ $btw="and empty_return.Order_Date between '$from_date' and '$to_date' ";}


?>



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
WHERE 1=1 $btw");
while ($s = mysqli_fetch_array($sql)) {

    $no = $s['No'];

    // ດຶງຂໍ້ມູນຈາກຕາຕະລາງລູກ ທີ່ No ຕົງກັນ (ໃຊ້ prepared statement ກັນ SQL injection)
    $stmt = mysqli_prepare($con, "SELECT * FROM empty_return_s_1 WHERE No = ?");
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