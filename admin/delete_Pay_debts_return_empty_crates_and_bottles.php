<?php
include("init.php");



$Id = isset($_GET['Id']) ? trim($_GET['Id']) : '';



$sad=mysqli_query($con,"DELETE FROM tb_PDRECB WHERE `Id`='$Id'");





    if ($sad) {
    echo "<script>
            alert('ລຶບສຳເລັດ!');
            window.location.href = 'Pay_debts_return_empty_crates_and_bottles.php';
          </script>";
} else {
    echo "<script>
            alert('ບໍ່ສຳເລັດ!');
            window.location.href = 'Pay_debts_return_empty_crates_and_bottles.php';
          </script>";
}
