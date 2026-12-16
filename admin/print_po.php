<?php 
include("init.php");
?>
<!DOCTYPE>
<html">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<title>exim</title>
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
<?php 
$No=mysqli_real_escape_string($con,$_GET['No']);

$sql_h = mysqli_query($con,"SELECT * FROM Purchase_order WHERE `No`='$No'");
              $ff = mysqli_fetch_array($sql_h);
		
			   
			  


			  
			  $date=date_create($date_x);
 $sale_date=date_format($date,"d/m/Y");
?>
<body>
<style>
body{ font-family:"Phetsarath OT"; font-size:11px; }
h2,h3,h4,h5{ font-family:"Phetsarath OT";  }
a,a:link,a:hover { text-decoration:none; color:
#000;}
.ff{ font-family:"Times New Roman", Times, serif}
.print_size{ width:3in; alignment-adjust:central}
tr.border_top td{
  border-top:1pt solid black;

}

</style>
<!--<table width="700" border="0">
  <tr>
    <td align="center">ສາທາລະນະລັດ ປະຊາທິປະໄຕ ປະຊາຊົນລາວ</td>
  </tr>
  <tr>
    <td align="center">ສັນຕິພາບ ເອກະລາດ ປະຊາທິປະໄຕ ເອກະພາບ ວັດທະນາຖາວອນ</td>
  </tr>
</table>
-->
<table width="100%" border="0" cellpadding="2" cellspacing="0" style="font-family: 'Saysettha OT', sans-serif; font-size: 14px;">
  <tr>
    <td width="35%" valign="bottom">
      <img src="heineken-logos.png" width="128">
    </td>
    <td width="30%" align="center" valign="middle">
      <h3 style="margin: 0;">Purchase Order</h3>
    </td>
    <td width="35%" align="right" valign="top">
      <br />
      <br />
      <img src="exim-logo-n.png" width="60">
    </td>
  </tr>
</table>


<table width="100%" border="0" cellpadding="2" cellspacing="0" style="font-family: 'Saysettha OT', sans-serif; font-size: 14px; margin-top: 8px;">
  <!-- แถวที่ 1: ข้อมูลบริษัท -->
  <tr>
    <td width="50%" valign="top" align="left">
      <strong>Heineken Lao Brewery Co., Ltd.</strong><br />
      Vernkham Village, Xaythani District,<br />
      Vientiane Capital<br />
      Phone: 020 58993949, 020 55159590<br />
      Email:
    </td>
    <td width="50%" valign="top" align="right">
      <strong>Exim Sole Co., Ltd.</strong><br />
      Vientiane Office K21-22 Asian Mall,<br />
      Kamphaengmoung (T4) Road, Saysettha District,<br />
      Vientiane, Lao PDR<br />
      Phone: +856-21-264 087<br />
      Email: sale@exim.la, www.exim.la
    </td>
  </tr>





<table width="100%" border="2">
  <tr align="center">
<th>No.</th>
    <th>Inventory Code</th>
    <th>Item Description</th>
    <th>UOM</th>
    <th>Quantity</th>
    <th>Unit Price</th>
    <th>Amount</th>
    <th>Empties</th>
    <th>Remark</th>
  </tr>
   <?php 

	 $sql = mysqli_query($con,"SELECT Purchase_order.*
,products.Product_Name
,products.Unit

FROM Purchase_order 
LEFT JOIN products ON products.Product_ID=Purchase_order.Product_ID
WHERE Purchase_order.`No`='$No'
    
    ");
		 
		 $e=0;
                        while($f = mysqli_fetch_array($sql)){
   $e++;

                        ?>
  <tr>

   <td><?php echo $e; ?></td>
  <td><?php echo $f['Product_ID']; ?></td>
    <td><?php echo $f['Product_Name']; ?></td>
    <td><?php echo $f['Unit']; ?></td>
    <td align="right"><?php echo $f['Quantity']; ?></td>
    <td align="right"><?php echo number_format($f['Unit_Price']); ?></td>
    <td align="right"><?php echo number_format($f['Amount']); ?></td>
    <td align="right"><?php echo number_format($f['Empties']); ?></td>
    <td align="right"><?php echo $f['Remark']; ?></td>



  </tr>
  <?php  
  
  $Quantity+=$f['Quantity'];
  $Unit_Price+=$f['Unit_Price'];
  $Amount+=$f['Amount'];
  $Empties+=$f['Empties'];
  } ?>
  <tr>
  <td colspan="4" align="right"><strong>Total/ລວມ: </strong><strong id='money_charter'></strong></td>
  <td align="right"><strong><?php echo  $Quantity; ?></strong></td>
  <td align="right"><strong><?php echo ''; ?></strong></td>
  <td align="right"><strong><?php echo number_format($Amount); ?></strong></td>
  <td align="right"><strong><?php echo number_format($Empties); ?></strong></td>
  <td align="right"><strong><?php echo number_format($Amount+$Empties); ?></strong></td>

  </tr>
</table>
<br>
<table width="100%" border="0">
  <tr align="center">
    <td><strong>Receiver<br>ຜູ້ຮັບເຄື່ອງ</strong></td>
    <td><strong>Deliver<br>ຜູ້ສົ່ງເຄື່ອງ</strong></td>
    <td><strong>Cashair<br>ຜູ້ຮັບເງີນ</strong></td>
    <td><strong>Paid<br>ຜູ້ຈ່າຍເງີນ</strong></td>
  </tr>
</table>

</body>
</html>


<script>

window.onload = function() {


var td_1='<?php echo $amount;?>';

$.ajax({
			url:"fetch_number_to_character.php",
			method:"POST",
      data:{  total_amount:td_1 },
			success:function(data)
			{
        $('#money_charter').html(data);
     //$('#money_charter').val(data);

     printpage();
function printpage() {
window.print(); 

}


      }

    });

  }
</script>