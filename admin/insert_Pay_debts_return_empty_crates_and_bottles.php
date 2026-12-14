<?php 
include("init.php");

?>
<html>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />

<?php




	$No = mysqli_real_escape_string($con,$_POST['No']);
	$Date = mysqli_real_escape_string($con,$_POST['Date']);
    $detailed_content = mysqli_real_escape_string($con,$_POST['detailed_content']);

	$cost = mysqli_real_escape_string($con,$_POST['cost']);
	$cost = filter_var($cost, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    $cost=$cost*(-1);


$sad=mysqli_query($con,"INSERT INTO tb_PDRECB (`No`,`Date`,detailed_content,cost)
     values('$No', '$Date','$detailed_content','$cost')");




    if ($sad) {
    echo "<script>
            alert('ບັນທືກສຳເລັດ!');
            window.location.href = 'Pay_debts_return_empty_crates_and_bottles.php';
          </script>";
} else {
    echo "<script>
            alert('ບໍ່ສຳເລັດ!');
            window.location.href = 'Pay_debts_return_empty_crates_and_bottles.php';
          </script>";
}
?>