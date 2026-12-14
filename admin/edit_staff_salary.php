<?php
include("init.php");
include("../connect.php");

mysqli_set_charset($con, "utf8mb4");

// ---------- ດຶງຂໍ້ມູນທີ່ຈະແກ້ໄຂ ----------
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = mysqli_prepare($con, "SELECT * FROM `staff_salary` WHERE `id` = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$f   = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if (!$f) {
    echo "<script>alert('ບໍ່ພົບຂໍ້ມູນ!');window.location.href='staff_salary_list.php';</script>";
    exit();
}

// ---------- ຟັງຊັນຊ່ວຍ ----------
function h($v)        { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function val($f, $k)  { return h($f[$k] ?? ''); }
function num($f, $k)  { return number_format((float)($f[$k] ?? 0), 2); }
function sel($a, $b)  { return ((string)$a === (string)$b) ? ' selected' : ''; }

// ສ້າງ <option> ຈາກລາຍການ ແລະ ຖ້າຄ່າປັດຈຸບັນບໍ່ຢູ່ໃນລາຍການ ໃຫ້ເພີ່ມເຂົ້າໄປດ້ວຍ
function options($list, $current) {
    $out = '';
    if ($current !== '' && !in_array($current, $list, true)) {
        $list[] = $current;
    }
    foreach ($list as $o) {
        $out .= '<option value="' . h($o) . '"' . sel($o, $current) . '>' . h($o) . '</option>';
    }
    return $out;
}
?>
<!DOCTYPE html>
<html lang="lo">
<head>
<meta charset="utf-8">
<title>ຂໍ້ມູນຂັ້ນເງິນເດືອນ - ແກ້ໄຂຂໍ້ມູນ</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<link href="css/bootstrap.css" rel='stylesheet' type='text/css' />
<link href="css/style.css" rel='stylesheet' type='text/css' />
<link href="css/fontawesome-all.css" rel="stylesheet">
<script type="text/javascript" src="js/jquery-2.2.3.min.js"></script>
<script type="text/javascript" src="js/bootstrap.min.js"></script>

<style>
body {
    font-family: 'Phetsarath OT', 'Noto Sans Lao', sans-serif;
    font-size: 12px;
    padding: 15px;
}

.main-box-container {
    display: flex;
    gap: 15px;
    background-color: #c2d9ff;
    padding: 10px;
}
.left-panel  { flex: 0 0 320px; }
.right-panel {
    flex: 1;
    border: 1px solid #b0cbff;
    border-radius: 4px;
    padding: 10px 15px;
    background-color: rgba(255, 255, 255, 0.1);
}
.panel-title-blue {
    color: #1a3c61;
    font-weight: bold;
    font-size: 13px;
    margin-bottom: 12px;
    border-bottom: 1px solid #a8c8f8;
    padding-bottom: 4px;
}
.form-row-custom {
    display: flex;
    align-items: center;
    margin-bottom: 6px;
}
.form-row-custom label {
    font-weight: normal;
    font-size: 12px;
    margin-bottom: 0;
    white-space: nowrap;
}
.left-panel  .form-row-custom label { width: 120px; text-align: right; padding-right: 8px; }
.right-panel .form-row-custom label { width: 160px; text-align: right; padding-right: 8px; }

.form-row-custom input[type="text"],
.form-row-custom input[type="number"],
.form-row-custom select {
    height: 25px !important;
    padding: 2px 6px !important;
    font-size: 12px !important;
    border: 1px solid #7f9db9;
    border-radius: 1px;
    background-color: #ffffff;
}
.input-green-bg { background-color: #c1f2c1 !important; }
.lbl-red  { color: #b90000 !important; font-weight: bold !important; }
.lbl-blue { color: #0000b3 !important; font-weight: bold !important; }
.unit-slash { margin: 0 5px; color: #b90000; font-weight: bold; }
</style>
</head>
<body>

<?php include("header.php"); ?>

 <div class="col-lg-12">
                <h3 class="page-header">
                ແກ້ໄຂເງິນເດືອນພະນັກງານ
                </h3>
                <ol class="breadcrumb">
                    <li><a href="../home/index.php"><font color="#000000">ຫນ້າຫລັກ</font></a></li>
                    <li><a href="staff_salary_list.php"><font color="#000000">ລາຍການກຳນົດເງິນເດືອນພະນັກງານ</font></a></li>
                    <li class="active">ແກ້ໄຂ</li>
                </ol>
            </div>
        </div>

<div class="container-fluid" style="background-color: #c2d9ff; padding: 10px;">

    <!-- แถบปุ่มจัดการด้านบน -->
    <div style="margin-bottom: 10px;">
        <a href="staff_salary_list.php" class="btn btn-danger btn-xs" style="padding: 2px 10px;"><i class="fa fa-times"></i> ປິດ</a>
        <button type="submit" form="form_salary" name="save" class="btn btn-primary btn-xs" style="padding: 2px 10px;"><i class="fa fa-save"></i> ບັນທຶກ</button>
    </div>

    <form id="form_salary" action="update_staff_salary.php" method="post">
        <input type="hidden" name="id" value="<?php echo (int)$f['id']; ?>">

        <div class="main-box-container">

            <!-- ===== ฝั่งซ้าย: ข้อมูลทั่วไปพนักงาน ===== -->
            <div class="left-panel">

                <div class="form-row-custom">
                    <label>ບ່ອນປະຈຳການ</label>
                    <select name="workstation" id="workstation" class="form-control" style="width: 180px;">
                        <option value=""></option>
                        <?php echo options(['ນະຄອນຫຼວງ (ສູນກາງ)'], (string)($f['workstation'] ?? '')); ?>
                    </select>
                </div>

                <div class="form-row-custom">
                    <label>ພະແນກ</label>
                    <select name="department" id="department" class="form-control" style="width: 180px;">
                        <option value=""></option>
                        <?php
                        $depts = [];
                        $q_gw = mysqli_query($con, "SELECT group_work_name FROM group_work ORDER BY group_work_name ASC");
                        while ($gw = mysqli_fetch_assoc($q_gw)) { $depts[] = $gw['group_work_name']; }
                        echo options($depts, (string)($f['department'] ?? ''));
                        ?>
                    </select>
                </div>

                <div class="form-row-custom">
                    <label class="lbl-red">ລະຫັດພະນັກງານ</label>
                    <input type="text" name="staff_code" id="staff_code" class="form-control input-green-bg" style="width: 180px;" value="<?php echo val($f,'staff_code'); ?>" required readonly>
                </div>

                <div class="form-row-custom">
                    <label>ຊື່ ແລະ ນາມສະກຸນ</label>
                    <input type="text" name="fullname" id="fullname" class="form-control" style="width: 180px;" value="<?php echo val($f,'fullname'); ?>" required readonly>
                </div>

                <div class="form-row-custom">
                    <label>ຊື່ (ພາສາອັງກິດ)</label>
                    <input type="text" name="fullname_en" id="fullname_en" class="form-control" style="width: 180px;" value="<?php echo val($f,'fullname_en'); ?>">
                </div>

                <div class="form-row-custom">
                    <label>ເບີໂທລະສັບ</label>
                    <input type="text" name="tel" id="tel" class="form-control" style="width: 180px;" value="<?php echo val($f,'tel'); ?>">
                </div>

                <div class="form-row-custom">
                    <label>ເລກບັນຊີທະນາຄານ</label>
                    <input type="text" name="bank_account" id="bank_account" class="form-control" style="width: 180px;" value="<?php echo val($f,'bank_account'); ?>">
                </div>

                <div class="form-row-custom">
                    <label>ເລກບັດປະກັນສັງຄົມ</label>
                    <input type="text" name="social_security_num" id="social_security_num" class="form-control" style="width: 180px;" value="<?php echo val($f,'social_security_num'); ?>">
                </div>

            </div>

            <!-- ===== ฝั่งขวา: ข้อมูลเงินเดือน ===== -->
            <div class="right-panel">
                <div class="panel-title-blue">ຂໍ້ມູນທີ່ເງິນເດືອນ</div>

                <div class="form-row-custom">
                    <label>ກຸ່ມເງິນເດືອນ</label>
                    <select name="salary_group" class="form-control" style="width: 240px;">
                        <?php echo options(['ພາກສ່ວນຈຸບັນ(84h)', 'ກຸ່ມຄຸ້ມຄອງ ແລະ ຜະລິດທາງອ້ອມ(192h)'], (string)($f['salary_group'] ?? '')); ?>
                    </select>
                </div>

                <div class="form-row-custom">
                    <label>ພ/ງຮັບເງິນເດືອນຕົວຈິງ(%)</label>
                    <select name="real_salary_percent" class="form-control" style="width: 70px;">
                        <?php echo options(['100', '80', '50'], (string)($f['real_salary_percent'] ?? '100')); ?>
                    </select>
                </div>

                <div class="form-row-custom">
                    <label class="lbl-red">ສະກຸນເງິນ</label>
                    <select name="currency" class="form-control" style="width: 70px;">
                        <?php echo options(['KIP', 'USD', 'THB'], (string)($f['currency'] ?? 'KIP')); ?>
                    </select>
                </div>

                <div class="form-row-custom">
                    <label class="lbl-red">ເງິນເດືອນພື້ນຖານ</label>
                    <input type="text" name="basic_salary" id="basic_salary" class="form-control format-num" value="<?php echo num($f,'basic_salary'); ?>" style="width: 220px; text-align: right;">
                    <span class="unit-slash">/</span>
                    <input type="text" class="form-control" value="84" readonly style="width: 50px; text-align: center;">
                </div>

                <div class="form-row-custom">
                    <label class="lbl-red">ເງິນຕຳແໜ່ງບໍລິຫານ</label>
                    <input type="text" name="position_allowance" id="position_allowance" class="form-control format-num" value="<?php echo num($f,'position_allowance'); ?>" style="width: 220px; text-align: right;">
                </div>

                <div class="form-row-custom">
                    <label class="lbl-blue">ອັດຕາສ່ວນ/ຊົ່ວໂມງ</label>
                    <input type="text" name="hourly_rate" class="form-control format-num" value="<?php echo num($f,'hourly_rate'); ?>" style="width: 220px; text-align: right;">
                </div>

                <div class="form-row-custom">
                    <label class="lbl-red">ນ້ຳມັນ ລົດ/ເດືອນ</label>
                    <input type="text" name="fuel_allowance" class="form-control format-num input-green-bg" value="<?php echo num($f,'fuel_allowance'); ?>" style="width: 220px; text-align: right;">
                </div>

                <div class="form-row-custom">
                    <label class="lbl-red">ເງິນອຸດໜູນໂທລະສັບ</label>
                    <input type="text" name="phone_allowance" class="form-control format-num input-green-bg" value="<?php echo num($f,'phone_allowance'); ?>" style="width: 220px; text-align: right;">
                </div>

            </div>
        </div>

        <!-- แถวล่างสุด: หมายเหตุ -->
        <div class="form-row-custom" style="margin-top: 10px; align-items: flex-start;">
            <label style="width: 120px; text-align: right; padding-right: 8px;">ໝາຍເຫດ</label>
            <textarea name="remark" id="remark" class="form-control" rows="3" style="width: calc(100% - 130px); border: 1px solid #7f9db9; background: #fff;"><?php echo val($f,'remark'); ?></textarea>
        </div>

    </form>
</div>

<script>
// Format เครื่องหมายจุลภาค Comma (,) สำหรับช่องตัวเลขเงิน
$(document).on('input keyup', '.format-num', function() {
    let value = $(this).val().replace(/[^0-9.]/g, '');
    let parts = value.split('.');
    parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ',');

    if (parts.length > 1) {
        $(this).val(parts[0] + '.' + parts[1].substring(0, 2));
    } else {
        $(this).val(parts[0]);
    }
});
</script>

</body>
</html>