<?php
include("init.php");



$Id = isset($_GET['Id']) ? trim($_GET['Id']) : '';

$sql = mysqli_query($con, "SELECT * FROM Purchase_order WHERE id='$Id'");
$s = mysqli_fetch_array($sql);
$No=$s['No'];

$sad=mysqli_query($con,"DELETE FROM Purchase_order WHERE `No`='$No'");





    if ($sad) {
    echo "<script>
            alert('ບັນທືກສຳເລັດ!');
            window.location.href = 'PO.php';
          </script>";
} else {
    echo "<script>
            alert('ບໍ່ສຳເລັດ!');
            window.location.href = 'PO.php';
          </script>";
}



?>