<?php
include("init.php");



$Id = isset($_GET['Id']) ? trim($_GET['Id']) : '';

$sql = mysqli_query($con, "SELECT * FROM empty_return WHERE Id='$Id'");
$s = mysqli_fetch_array($sql);
$No=$s['No'];


$sad=mysqli_query($con,"DELETE FROM empty_return WHERE `No`='$No'");
$sad=mysqli_query($con,"DELETE FROM empty_return_s_1 WHERE `No`='$No'");





    if ($sad) {
    echo "<script>
            alert('ບັນທືກສຳເລັດ!');
            window.location.href = 'empty_return.php';
          </script>";
} else {
    echo "<script>
            alert('ບໍ່ສຳເລັດ!');
            window.location.href = 'empty_return.php';
          </script>";
}



?>