<?php 
  include("init.php");


   @$no_s= mysqli_real_escape_string($con,$_POST['no_s']);

if($no_s==''){$n="";} 
else{ $n="and empty_return.	No='$no_s'";}


   @$from_date= mysqli_real_escape_string($con,$_POST['from_date']);	
		   @$to_date= mysqli_real_escape_string($con,$_POST['to_date']);	
		   $today=date("Y-m-d");
         if($from_date=='' or $to_date==''){$btw="and Purchase_order.Date='$today'";} 
		  else{ $btw="and Purchase_order.Date between '$from_date' and '$to_date' ";}


  ?>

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
$n $btw
GROUP BY
    Purchase_order.`No`
                                ";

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