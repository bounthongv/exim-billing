<?php
include("init.php");

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo "<script>window.location.href = 'PO.php';</script>";
    exit;
}

$old_No   = isset($_POST['old_No']) ? $_POST['old_No'] : '';
$No       = isset($_POST['No']) ? trim($_POST['No']) : '';
$Date     = isset($_POST['Date']) ? $_POST['Date'] : '';
$Delivery = isset($_POST['Delivery_date']) && $_POST['Delivery_date'] !== '' ? $_POST['Delivery_date'] : null;

$Ids      = isset($_POST['Id']) ? $_POST['Id'] : array();
$Products = isset($_POST['Product_ID']) ? $_POST['Product_ID'] : array();
$Qty      = isset($_POST['Quantity']) ? $_POST['Quantity'] : array();
$Price    = isset($_POST['Unit_Price']) ? $_POST['Unit_Price'] : array();
$Amount   = isset($_POST['Amount']) ? $_POST['Amount'] : array();
$Empties  = isset($_POST['Empties']) ? $_POST['Empties'] : array();
$Remark   = isset($_POST['Remark']) ? $_POST['Remark'] : array();

if ($No === '' || $old_No === '') {
    echo "<script>
            alert('ບໍ່ສຳເລັດ!');
            window.location.href = 'PO.php';
          </script>";
    exit;
}

$sad = false;

mysqli_begin_transaction($con);

try {
    // Id ທີ່ມີຢູ່ເດີມຂອງ PO ນີ້
    $existing = array();
    $stmt = mysqli_prepare($con, "SELECT Id FROM Purchase_order WHERE `No` = ?");
    mysqli_stmt_bind_param($stmt, "s", $old_No);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($r = mysqli_fetch_assoc($res)) {
        $existing[] = (string)$r['Id'];
    }
    mysqli_stmt_close($stmt);

    $upd = mysqli_prepare($con, "UPDATE Purchase_order
        SET `No`=?, `Date`=?, Delivery_date=?, Product_ID=?, Quantity=?, Unit_Price=?, Amount=?, Empties=?, Remark=?
        WHERE Id=? AND `No`=?");
    $ins = mysqli_prepare($con, "INSERT INTO Purchase_order
        (`No`, `Date`, Delivery_date, Product_ID, Quantity, Unit_Price, Amount, Empties, Remark)
        VALUES (?,?,?,?,?,?,?,?,?)");

    $kept = array();

    for ($i = 0; $i < count($Products); $i++) {
        $pid = $Products[$i];
        if ($pid === '') continue; // ຂ້າມແຖວທີ່ບໍ່ໄດ້ເລືອກສິນຄ້າ

        $q  = isset($Qty[$i]) ? $Qty[$i] : '';
        $p  = isset($Price[$i]) ? $Price[$i] : '';
        $a  = isset($Amount[$i]) ? $Amount[$i] : '';
        $em = isset($Empties[$i]) ? $Empties[$i] : '';
        $rm = isset($Remark[$i]) ? $Remark[$i] : '';
        $id = isset($Ids[$i]) ? (string)$Ids[$i] : '';

        if ($id !== '' && in_array($id, $existing, true)) {
            mysqli_stmt_bind_param($upd, "sssssssssss",
                $No, $Date, $Delivery, $pid, $q, $p, $a, $em, $rm, $id, $old_No);
            mysqli_stmt_execute($upd);
            $kept[] = $id;
        } else {
            mysqli_stmt_bind_param($ins, "sssssssss",
                $No, $Date, $Delivery, $pid, $q, $p, $a, $em, $rm);
            mysqli_stmt_execute($ins);
        }
    }

    // ລຶບແຖວທີ່ຖືກເອົາອອກຈາກຟອມ
    $del = mysqli_prepare($con, "DELETE FROM Purchase_order WHERE Id=? AND `No`=?");
    foreach ($existing as $eid) {
        if (!in_array($eid, $kept, true)) {
            mysqli_stmt_bind_param($del, "ss", $eid, $No);
            mysqli_stmt_execute($del);
        }
    }

    mysqli_commit($con);
    $sad = true;
} catch (Exception $ex) {
    mysqli_rollback($con);
    $sad = false;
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