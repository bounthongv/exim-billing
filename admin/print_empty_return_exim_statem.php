<?php 
include("init.php");
?>
<!DOCTYPE>



<?php /* for($i=1;$i<=$total_page_data;$i++){ */ ?>
<div class="page-break<?=($i==1)?"-no":""?>">&nbsp;</div>
 <td align="left"></td>
<html>
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />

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


	
@media print {
    @page {
        	margin-top: 0;
		@bottom-left-corner{
		margin:0;	
			
	    }
    }
}
	
	
	
</style>


<?php

$from_date = mysqli_real_escape_string($con,$_GET['from_date']);
$to_date = mysqli_real_escape_string($con,$_GET['to_date']);	



	   $today=date("Y-m-d");
         if($from_date=='' or $to_date==''){$btw="and empty_return.Order_Date='$today'";} 
		  else{ $btw="and empty_return.Order_Date between '$from_date' and '$to_date' ";}

?>                 

<table width="700" border="0" align="center">
<tr>
    <td valign="bottom"><!--&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;--><img src="heineken-logos.png" width="128" > </td>
    <td width="30%" colspan="1" align="center" ><h5>ໃບແຈ້ງໜີ້ປະຈຳເດືອນ</h5></td>
    <td width="35%" align="right" >&nbsp;<br />
   &nbsp;<br><br>
    </td>
</tr>

<tr>
<td>ຊື່ລູກຄ້າ</td>
</tr>
<tr>
<td>ຊ່ວງໄລຍະໜີ້: ວັນທີ 
    
<?php $date=date_create($from_date);
echo date_format($date,"d/m/Y")	;?>
-
<?php $date1=date_create($to_date);
echo date_format($date1,"d/m/Y");?>
</td>
</tr>

</table>





<table width="700" border="1" align="center">
 <thead>
 
  <tr align="center">

<th>ເລກທີ</th>
<th>ວັນທີ</th>
<th>ເນື້ອໃນລະອຽດ</th>
<th>ມູນຄ່າ</th>
   
  </tr>
  </thead>
  
  
  
  
   <?php 

        
$empty_return_s_1='SELECT empty_return_s_1.*,sum(abs(products.s1_price)) as s1_price FROM empty_return_s_1
LEFT JOIN products ON empty_return_s_1.Product_ID=products.Product_ID
';



@$sp=mysqli_query($con,"SELECT empty_return.*,empty_return_s_1.s1_price FROM empty_return 
LEFT JOIN ($empty_return_s_1)as empty_return_s_1 ON empty_return_s_1.`No`=empty_return.`No`
WHERE 1=1 $btw");
	


           $i=0;
							
	  
            while($s=mysqli_fetch_array($sp)){
            $i++;
		
	
                        ?>
         
  <tr>
<td><?php echo $s["No"];?></td>
<td><?php $Order_Date=date_create($s["Order_Date"]); echo @date_format($Order_Date,"d/m/Y");?></td>
<td></td>
<td><?php echo @number_format($s["s1_price"]);?></td>
	</tr>
	
	<?php 
	  
      $tt_s1_price+=$s["s1_price"];
			  
		} 

	?>
	

<tr style="background-color:#99ff99;">	
<td colspan="3" align="center"><strong>ລວມ</strong></td>
<td ><strong><?php echo @number_format($tt_s1_price);?></strong></td>
</tr>	

  

						
</table>
<br>
<table width="700" border="0" align="center">

<tr align="center">
<td><strong><br><u>Remark:</u></strong>ບໍ່ລວມເບຍແຖມ ແລະ ລັງເປົ່າ</td>
    <td><strong><br></strong></td>
    <td><strong><br></strong></td>
    <td colspan="3"  align="center"><strong> &nbsp; &nbsp;<br></strong></td>
  </tr>

  <tr align="center">
<td><strong>ຜູ້ຈ່າຍເງິນ<br>Payer</strong></td>
    <td><strong><br></strong></td>
    <td><strong><br></strong></td>
    <td colspan="3"  align="center"><strong> &nbsp; &nbsp;ຜູ້ຮິບເງິນ<br>Payee</strong></td>
  </tr>
</table>

</body>
</html>
<?php
							/*	 }*/
?>
<script>



printpage();
function printpage() {
window.print(); 

}
</script>