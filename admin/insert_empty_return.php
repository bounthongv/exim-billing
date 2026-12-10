<?php
ob_start();

ini_set('display_errors', 0);   // ใช้งานจริงไม่ควรโชว์ error ให้ผู้ใช้เห็น
error_reporting(E_ALL);

// ถ้าเกิด Fatal error (เช่น HTTP 500) ให้แสดงข้อความใน alert แทนหน้าขาว
register_shutdown_function(function () {
    $e = error_get_last();
    if ($e && in_array($e['type'], array(E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR), true)) {
        while (ob_get_level() > 0) { ob_end_clean(); }
        if (!headers_sent()) { http_response_code(200); header('Content-Type: text/html; charset=utf-8'); }
        $msg = 'Fatal error: ' . $e['message'] . ' (' . basename($e['file']) . ':' . $e['line'] . ')';
        echo '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body><script>';
        echo 'alert(' . json_encode($msg, JSON_UNESCAPED_UNICODE) . '); history.back();';
        echo '</script></body></html>';
    }
});

include("init.php");
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$form_page = 'empty_return.php';   // หน้ารายการ

function post_val($key) {
    return isset($_POST[$key]) ? trim($_POST[$key]) : '';
}
function post_arr($key, $i) {
    return (isset($_POST[$key]) && isset($_POST[$key][$i])) ? trim($_POST[$key][$i]) : '';
}

// แจ้งเตือนสำเร็จ แล้วไปหน้ารายการ
function alert_success($url) {
    ob_end_clean();
    echo '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body><script>';
    echo 'alert(' . json_encode('ບັນທຶກສຳເລັດ!', JSON_UNESCAPED_UNICODE) . ');';
    echo 'window.location.href = ' . json_encode($url) . ';';
    echo '</script></body></html>';
    exit;
}

// แจ้งเตือนไม่สำเร็จ แล้วกลับหน้าฟอร์ม (ข้อมูลที่กรอกไว้ยังอยู่)
function alert_fail($text) {
    ob_end_clean();
    echo '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body><script>';
    echo 'alert(' . json_encode('ບໍ່ສຳເລັດ! ' . $text, JSON_UNESCAPED_UNICODE) . ');';
    echo 'history.back();';
    echo '</script></body></html>';
    exit;
}

if (!isset($_POST['save'])) {
    alert_fail('ບໍ່ມີຂໍ້ມູນສົ່ງມາ (ອາດເປັນເພາະໄຟລ໌ໃຫຍ່ເກີນກຳນົດຂອງ server)');
}

$no      = post_val('No');
$agent   = post_val('Agent_Name');
$date    = post_val('Order_Date');
$vehicle = post_val('Vehicle_Number');
$driver  = post_val('Driver_Name');

if ($no === '')   alert_fail('ກະລຸນາໃສ່ No');
if ($date === '') alert_fail('ກະລຸນາໃສ່ວັນທີສັ່ງ');

// ---- อัปโหลดรูปภาพ (ไม่บังคับ) ----
$st_img     = '';
$target_dir = __DIR__ . '/uploads/empty_return/';

if (isset($_FILES['st_img']) && $_FILES['st_img']['error'] !== UPLOAD_ERR_NO_FILE) {

    $err_code = $_FILES['st_img']['error'];
    if ($err_code !== UPLOAD_ERR_OK) {
        $msgs = array(
            UPLOAD_ERR_INI_SIZE   => 'ໄຟລ໌ໃຫຍ່ເກີນ upload_max_filesize ໃນ php.ini',
            UPLOAD_ERR_FORM_SIZE  => 'ໄຟລ໌ໃຫຍ່ເກີນກຳນົດຂອງຟອມ',
            UPLOAD_ERR_PARTIAL    => 'ອັບໂຫຼດໄຟລ໌ບໍ່ຄົບ',
            UPLOAD_ERR_NO_TMP_DIR => 'server ບໍ່ມີໂຟນເດີ temp ສຳລັບອັບໂຫຼດ',
            UPLOAD_ERR_CANT_WRITE => 'server ຂຽນໄຟລ໌ລົງດິສບໍ່ໄດ້',
            UPLOAD_ERR_EXTENSION  => 'ຖືກ PHP extension ຢຸດການອັບໂຫຼດ',
        );
        $m = isset($msgs[$err_code]) ? $msgs[$err_code] : 'ຂໍ້ຜິດພາດບໍ່ຮູ້ຈັກ';
        alert_fail('ອັບໂຫຼດຮູບບໍ່ສຳເລັດ: ' . $m . ' (code ' . $err_code . ')');
    }
    if ($_FILES['st_img']['size'] > 5 * 1024 * 1024) {
        alert_fail('ຮູບໃຫຍ່ເກີນ 5 MB');
    }

    // ກວດຊະນິດຈາກເນື້ອໄຟລ໌ຈິງ
    $info    = @getimagesize($_FILES['st_img']['tmp_name']);
    $allowed = array(
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG  => 'png',
        IMAGETYPE_GIF  => 'gif'
    );
    if (defined('IMAGETYPE_WEBP')) {
        $allowed[IMAGETYPE_WEBP] = 'webp';
    }
    if ($info === false || !isset($allowed[$info[2]])) {
        alert_fail('ອະນຸຍາດສະເພາະຮູບ JPG, PNG, GIF, WEBP');
    }

    if (!is_dir($target_dir)) {
        if (!@mkdir($target_dir, 0755, true) && !is_dir($target_dir)) {
            $e = error_get_last();
            alert_fail('ສ້າງໂຟນເດີເກັບຮູບບໍ່ໄດ້: ' . $target_dir
                . ' | ເຫດຜົນ: ' . ($e ? $e['message'] : 'ບໍ່ມີສິດ (permission)'));
        }
    }
    if (!is_writable($target_dir)) {
        alert_fail('ໂຟນເດີບໍ່ມີສິດຂຽນໄຟລ໌ (permission denied): ' . $target_dir
            . ' | ແນະນຳ: chmod 755 ຫຼື 775 ແລະໃຫ້ເຈົ້າຂອງເປັນ user ຂອງ web server');
    }

    $st_img = preg_replace('/[^A-Za-z0-9_-]/', '_', $no) . '_' . time() . '.' . $allowed[$info[2]];

    if (!@move_uploaded_file($_FILES['st_img']['tmp_name'], $target_dir . $st_img)) {
        $e = error_get_last();
        $st_img = '';
        alert_fail('ບັນທຶກໄຟລ໌ຮູບບໍ່ໄດ້: ' . $target_dir
            . ' | ເຫດຜົນ: ' . ($e ? $e['message'] : 'ບໍ່ຊັດເຈນ'));
    }
}

mysqli_begin_transaction($con);
try {
    // 0) กัน No ซ้ำ
    $chk = mysqli_prepare($con, "SELECT COUNT(*) FROM empty_return WHERE `No` = ?");
    mysqli_stmt_bind_param($chk, "s", $no);
    mysqli_stmt_execute($chk);
    mysqli_stmt_bind_result($chk, $cnt);
    mysqli_stmt_fetch($chk);
    mysqli_stmt_close($chk);
    if ($cnt > 0) {
        throw new Exception('No ນີ້ມີຢູ່ແລ້ວ: ' . $no);
    }

    // 1) ตารางหลัก
    $stmt = mysqli_prepare($con,
        "INSERT INTO empty_return (`No`, Agent_Name, Order_Date, Vehicle_Number, Driver_Name, `Image`)
         VALUES (?, ?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "ssssss", $no, $agent, $date, $vehicle, $driver, $st_img);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    // 2) ตารางรายการ
    $stmt2 = mysqli_prepare($con,
        "INSERT INTO empty_return_s_1
         (`No`, Product_ID, customer_count, driver_count,
          driver_count_in_warehouse, storekeeper_count, detail_of_information)
         VALUES (?, ?, ?, ?, ?, ?, ?)");

    $rows = 0;
    $ids  = isset($_POST['Product_ID']) ? $_POST['Product_ID'] : array();
    foreach ($ids as $i => $pid) {
        $pid = trim($pid);
        if ($pid === '') continue;

        $c1  = post_arr('customer_count', $i);
        $c2  = post_arr('driver_count', $i);
        $c3  = post_arr('driver_count_in_warehouse', $i);
        $c4  = post_arr('storekeeper_count', $i);
        $det = post_arr('detail_of_information', $i);

        mysqli_stmt_bind_param($stmt2, "sssssss", $no, $pid, $c1, $c2, $c3, $c4, $det);
        mysqli_stmt_execute($stmt2);
        $rows++;
    }
    mysqli_stmt_close($stmt2);

    if ($rows === 0) {
        throw new Exception('ຕ້ອງມີຢ່າງໜ້ອຍ 1 ລາຍການສິນຄ້າ');
    }

    mysqli_commit($con);
    alert_success($form_page);

} catch (Throwable $e) {
    mysqli_rollback($con);
    if ($st_img !== '') { @unlink($target_dir . $st_img); }   // ลบรูปที่ค้าง
    error_log($e->getMessage());
    alert_fail($e->getMessage());
}