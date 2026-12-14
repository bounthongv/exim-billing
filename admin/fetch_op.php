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
                <th></th>
                <th>No.</th>
                <th>Date</th>
                <th>Delivery Date</th>
                <th>ແກ້ໄຂ</th>
                <th>ພິມ</th>
            <th>ລຶບ</th>
          
            </tr>

            <?php
            // ແຖວຫົວ: 1 ແຖວຕໍ່ 1 ເລກ PO (ເລືອກແຖວທຳອິດຂອງແຕ່ລະ No ແບບບໍ່ໃຊ້ GROUP BY
            // ເພື່ອບໍ່ໃຫ້ error ກັບ ONLY_FULL_GROUP_BY ຂອງ MySQL 5.7+)
            $sql = mysqli_query($con, "SELECT po.*, p.Product_Name, p.Unit
                FROM Purchase_order po
                LEFT JOIN products p ON p.Product_ID = po.Product_ID
                WHERE po.Id = (SELECT MIN(x.Id) FROM Purchase_order x WHERE x.No = po.No)
                 $btw
                ORDER BY po.No DESC
            ");

            // ຕຽມ statement ຂອງຕາຕະລາງລູກຄັ້ງດຽວ ແລ້ວໃຊ້ຊ້ຳ (ບໍ່ prepare ໃນ loop)
            $stmt = mysqli_prepare($con, "SELECT po.*, p.Product_Name, p.Unit
                FROM Purchase_order po
                LEFT JOIN products p ON p.Product_ID = po.Product_ID
                WHERE po.No = ?
                 $btw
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
                            <td><?php echo e($c['Quantity']); ?></td>
                            <td><?php echo e($c['Unit_Price']); ?></td>
                            <td><?php echo e($c['Amount']); ?></td>
                            <td><?php echo e($c['Empties']); ?></td>
                            <td><?php echo e($c['Remark']); ?></td>
                        </tr>
                        <?php } ?>
                    </table>
                </td>
            </tr>
            <?php } ?>
        </table>