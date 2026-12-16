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
    if ($.fn.select2) { $('.select2').select2() }   // กัน error ถ้าโหลด select2 ไม่ได้
  })
</script>
 <script src="js/numeral.min.js"></script>





<script>
function loadData() {
  $('#head_list').html('ກຳລັງໂຫລດ...');

  $.ajax({
    url: 'fetch_monthly_invoice.php',
    method: 'POST',
    data: { from_date: $('#from_date').val(), to_date: $('#to_date').val() },
    success: function (data) {
      $('#head_list').html(data);
    },
    error: function (xhr) {
      // แสดงสาเหตุบนจอ
      $('#head_list').text('Error ' + xhr.status + ' ' + xhr.statusText + ' : ' + xhr.responseText);
    }
  });
}

$(document).on('click', '#search_product', loadData);
$(loadData);   // โหลดทันทีเมื่อเปิดหน้า


$(document).on('click', '#print', function(){
    


var from_date = $('#from_date').val();
var to_date = $('#to_date').val();

window.open('print_monthly_invoice.php?from_date='+from_date+'&to_date='+to_date+'','_blank'); 



});

</script>




<html>
<body>




<div class="container">
    <br>
    <h3 align="center">
<?php 
echo 'ໃບແຈ້ງໜີ້ປະຈຳເດືອນ'; 
?>
	</h3><br>
   



<table>
       <tr>
     <td><br><a href="index.php"> <button type="button" name="reset" value="reset" class="btn btn-danger"><i class="fa fa-times"></i>&nbsp;ປິດ</button></a></td>
       

            <td>ວັນທີ<br><input type="date" class="form-control" name="from_date" id="from_date" value="<?php echo date("Y-m-01"); ?>"></td> 
            
            <td>ຫາ<br><input type="date" class="form-control" name="to_date" id="to_date" value="<?php echo date("Y-m-d"); ?>"></td> 

            <td><br><button type="button" class="btn btn-info" id="search_product"><i class="fa fa-search"></i> ຄົ້ນຫາ</button></td>


            <td><br><button type="button" class="btn btn-warning" id="print">ພິມ</button></td>
           
</tr>
</table>











<div id="head_list"></div>
</div>

</body>
</html>