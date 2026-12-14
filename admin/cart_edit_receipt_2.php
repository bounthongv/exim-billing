<?php

//action.php

include("init.php");

/* ---- ຫ້າມແກ້ໄຂ ຖ້າບິນນີ້ອອກໃບບິນອາກອນແລ້ວ ---- */
$_ex_sale = isset($_GET['sale_id']) ? trim((string) $_GET['sale_id']) : '';
if ($_ex_sale !== '') {
    $_ex_q = mysqli_query($con, "SELECT invoiceNumber FROM AP_TAX_InvList
                                  WHERE InvoiceNo='" . mysqli_real_escape_string($con, $_ex_sale) . "'
                                    AND invoiceNumber<>'' ORDER BY Id DESC LIMIT 1");
    $_ex_r = $_ex_q ? mysqli_fetch_assoc($_ex_q) : null;
    if ($_ex_r) {
        $_ex_back = (isset($_GET['from']) && trim((string) $_GET['from']) === '1') ? 'receipt_list.php' : 'receipt_list_2.php';
        echo '<meta charset="utf-8"><div style="font-family:\'Phetsarath OT\',sans-serif;max-width:640px;'
           . 'margin:60px auto;padding:24px;border:1px solid #ddd;border-radius:6px;background:#fff">'
           . '<h3 style="color:#c0392b;margin-top:0">ແກ້ໄຂບໍ່ໄດ້ — ບິນນີ້ອອກໃບບິນອາກອນແລ້ວ</h3>'
           . '<p>ເລກໃບບິນອາກອນ: <b>' . htmlspecialchars($_ex_r['invoiceNumber'], ENT_QUOTES, 'UTF-8') . '</b></p>'
           . '<p>ຖ້າຕ້ອງແກ້ໄຂ ຕ້ອງແກ້ໄຂ ຫຼື ຍົກເລີກໃບບິນອາກອນກັບ MOF ກ່ອນ.</p>'
           . '<a href="' . $_ex_back . '" style="display:inline-block;margin-top:12px;padding:8px 16px;'
           . 'background:#f0ad4e;color:#000;text-decoration:none;border-radius:4px">ກັບຄືນ ລາຍການ</a></div>';
        exit;
    }
}

   $sale_id = mysqli_real_escape_string($con,$_GET['sale_id']);
   $payment_id = mysqli_real_escape_string($con,$_GET['payment_id']);
   $_SESSION['sale_id']=$sale_id;




if($_GET["sale_id"])
	{
		
if(isset($_SESSION["cart_receipt_edit"]))
		{   		
		unset($_SESSION["cart_receipt_edit"]);
		}






 $sql_d2=mysqli_query($con,"SELECT customer_payment.* ,customers.customer_name,
 		tb_bank.Bank_Name
		 from  customer_payment
		 left join customers on customer_payment.customer_id=customers.customer_id
		 left join tb_bank on customer_payment.Bank_account=tb_bank.Bank_account
		 where customer_payment.sale_id='$sale_id' and customer_payment.payment_id='$payment_id'");		 
$f2=mysqli_fetch_array($sql_d2);





    $_SESSION['payment_id'] =$f2["payment_id"];
		$_SESSION['payment_date'] =$f2["payment_date"];
		$_SESSION['payment_name'] =$f2["payment_name"];
        $_SESSION['customer_name'] =$f2["customer_name"];
        $_SESSION['receipt_name'] =$f2["receipt_name"];

	  $_SESSION['pay_lak'] =$f2["cur_lak"];

      $_SESSION['pay_thb'] =$f2["cur_thb"];

      $_SESSION['pay_usd'] =$f2["cur_usd"];

	$_SESSION['total_lak'] =$f2["total_lak"];

    $_SESSION['payment_type'] =$f2["payment_type"];

 	$_SESSION['Bank_account'] =$f2["Bank_account"];
	$_SESSION['Bank_Name'] =$f2["Bank_Name"];

/*
          $sql_d=mysqli_query($con,"SELECT customer_payment.* ,customers.customer_name,
product_sale.total,
product_sale.payment,
product_sale.remain

		 from  customer_payment
		 left join customers on customer_payment.customer_id=customers.customer_id
		 left join product_sale on customer_payment.sale_id=product_sale.sale_id


		 where customer_payment.sale_id='$sale_id' and customer_payment.payment_id='$payment_id'");	
*/

          $sql_d=mysqli_query($con,"SELECT sale_id,sale_date,
		  sum(total) as total,
		  payment,remain from product_sale where product_sale.sale_id='$sale_id' group by sale_id");		 


$list_id=0;
    		while($f=mysqli_fetch_array($sql_d)){
$list_id++;
	
		  $item_array = array(
			   
				'list_id'               =>     $list_id,
				'sale_id'               =>     $f["sale_id"],  
				'sale_date'             =>     $f["sale_date"],  
				'total'                 =>     $f["total"],
				'payment'               =>     $f["payment"], 
                'remain'               =>      $f["remain"]

		
			);
			$_SESSION["cart_receipt_edit"][] = $item_array;
	      
    
	               }
	 
	 header("location:edit_receipt_2.php");
  
	
	}else{
		
	 header("location:receipt_list_2.php");
		}
		
	
?>