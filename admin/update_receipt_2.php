<?php 
include("init.php");




 $payment_id=mysqli_real_escape_string($con,$_POST['payment_id']);

/* ---- ຫ້າມແກ້ໄຂ ຖ້າບິນນີ້ອອກໃບບິນອາກອນແລ້ວ (ກັນ POST ກົງ) ---- */
$_ex_q1 = mysqli_query($con, "SELECT sale_id FROM customer_payment WHERE payment_id='" . $payment_id . "' LIMIT 1");
$_ex_r1 = $_ex_q1 ? mysqli_fetch_assoc($_ex_q1) : null;
if ($_ex_r1 && trim((string) $_ex_r1['sale_id']) !== '') {
    $_ex_q2 = mysqli_query($con, "SELECT invoiceNumber FROM AP_TAX_InvList
                                   WHERE InvoiceNo='" . mysqli_real_escape_string($con, trim((string) $_ex_r1['sale_id'])) . "'
                                     AND invoiceNumber<>'' ORDER BY Id DESC LIMIT 1");
    $_ex_r2 = $_ex_q2 ? mysqli_fetch_assoc($_ex_q2) : null;
    if ($_ex_r2) {
        echo '<meta charset="utf-8"><div style="font-family:\'Phetsarath OT\',sans-serif;max-width:640px;'
           . 'margin:60px auto;padding:24px;border:1px solid #ddd;border-radius:6px;background:#fff">'
           . '<h3 style="color:#c0392b;margin-top:0">ບັນທຶກບໍ່ໄດ້ — ບິນນີ້ອອກໃບບິນອາກອນແລ້ວ</h3>'
           . '<p>ເລກໃບບິນອາກອນ: <b>' . htmlspecialchars($_ex_r2['invoiceNumber'], ENT_QUOTES, 'UTF-8') . '</b></p>'
           . '<a href="receipt_list_2.php" style="display:inline-block;margin-top:12px;padding:8px 16px;'
           . 'background:#f0ad4e;color:#000;text-decoration:none;border-radius:4px">ກັບຄືນ ລາຍການ</a></div>';
        exit;
    }
}


 $payment_date=mysqli_real_escape_string($con,$_POST['payment_date']);
 $payment_type=mysqli_real_escape_string($con,$_POST['payment_type']);
 $Bank_account=mysqli_real_escape_string($con,$_POST['Bank_account']);


 $sql_up=mysqli_query($con,"UPDATE customer_payment set payment_date='$payment_date',payment_type='$payment_type',Bank_account='$Bank_account' 
 where payment_id='$payment_id' ");




  if($sql_up){
		
		   if(isset($_SESSION['smg'])){    }
		   else{
		       $_SESSION['smg']="<div class='alert alert-success'><strong>ບັນທືກສຳເລັດ!</strong></div>";
		        }
				

		       header("location:receipt_list_2.php");
			



		     }


?>