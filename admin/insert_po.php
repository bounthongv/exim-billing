<?php
include("init.php");

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo "<script>window.location.href = 'PO.php';</script>";
    exit;
}

$No       = isset($_POST['No']) ? trim($_POST['No']) : '';
$Date     = isset($_POST['Date']) ? $_POST['Date'] : '';
$Delivery = isset($_POST['Delivery_date']) && $_POST['Delivery_date'] !== '' ? $_POST['Delivery_date'] : null;

$Products = isset($_POST['Product_ID']) ? $_POST['Product_ID'] : array();
$Qty      = isset($_POST['Quantity']) ? $_POST['Quantity'] : array();
$Price    = isset($_POST['Unit_Price']) ? $_POST['Unit_Price'] : array();
$Amount   = isset($_POST['Amount']) ? $_POST['Amount'] : array();
$Empties  = isset($_POST['Empties']) ? $_POST['Empties'] : array();
$Remark   = isset($_POST['Remark']) ? $_POST['Remark'] : array();

$sad = false;

if ($No !== '' && $Date !== '') {
    mysqli_begin_transaction($con);

    try {
        // ກັນເລກ PO ຊ້ຳ
        $chk = mysqli_prepare($con, "SELECT COUNT(*) FROM Purchase_order WHERE `No` = ?");
        mysqli_stmt_bind_param($chk, "s", $No);
        mysqli_stmt_execute($chk);
        mysqli_stmt_bind_result($chk, $cnt);
        mysqli_stmt_fetch($chk);
        mysqli_stmt_close($chk);

        if ($cnt > 0) {
            throw new Exception("PO No ຊ້ຳ");
        }

        $ins = mysqli_prepare($con, "INSERT INTO Purchase_order
            (`No`, `Date`, Delivery_date, Product_ID, Quantity, Unit_Price, Amount, Empties, Remark)
            VALUES (?,?,?,?,?,?,?,?,?)");

        $count = 0;
        for ($i = 0; $i < count($Products); $i++) {
            $pid = $Products[$i];
            if ($pid === '') continue; // ຂ້າມແຖວທີ່ບໍ່ໄດ້ເລືອກສິນຄ້າ

            $q  = isset($Qty[$i]) ? $Qty[$i] : '';
            $p  = isset($Price[$i]) ? $Price[$i] : '';
            $a  = isset($Amount[$i]) ? $Amount[$i] : '';
            $em = isset($Empties[$i]) ? $Empties[$i] : '';
            $rm = isset($Remark[$i]) ? $Remark[$i] : '';

            mysqli_stmt_bind_param($ins, "sssssssss",
                $No, $Date, $Delivery, $pid, $q, $p, $a, $em, $rm);
            if (!mysqli_stmt_execute($ins)) {
                throw new Exception(mysqli_stmt_error($ins));
            }
            $count++;
        }

        if ($count === 0) {
            throw new Exception("ບໍ່ມີລາຍການສິນຄ້າ");
        }

        mysqli_commit($con);
        $sad = true;
    } catch (Exception $ex) {
        mysqli_rollback($con);
        $sad = false;
    }
}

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
exit;