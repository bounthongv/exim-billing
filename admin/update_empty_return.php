<?php
ob_start();
ini_set('display_errors', 0);
error_reporting(E_ALL);

include("init.php");
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// ຖ້າເກີດ Fatal error (ເຊັ່ນ HTTP 500) ໃຫ້ສະແດງຂໍ້ຄວາມໃນ alert ແທນໜ້າຂາວ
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

$list_page  = 'empty_return.php';        // <-- ชื่อไฟล์หน้ารายการ
$upload_dir = __DIR__ . '/uploads/empty_return/';   // โฟลเดอร์เก็บรูป (ต้องตรงกับ edit_empty_return.php)
$max_bytes  = 5 * 1024 * 1024;             // 5 MB

function post_val($key) {
    return isset($_POST[$key]) ? trim($_POST[$key]) : '';
}
function post_arr($key, $i) {
    return (isset($_POST[$key]) && isset($_POST[$key][$i])) ? trim($_POST[$key][$i]) : '';
}

function alert_success($url) {
    ob_end_clean();
    echo '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body><script>';
    echo 'alert(' . json_encode('ບັນທຶກສຳເລັດ!', JSON_UNESCAPED_UNICODE) . ');';
    echo 'window.location.href = ' . json_encode($url) . ';';
    echo '</script></body></html>';
    exit;
}

function alert_fail($text) {
    ob_end_clean();
    echo '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body><script>';
    echo 'alert(' . json_encode('ບໍ່ສຳເລັດ! ' . $text, JSON_UNESCAPED_UNICODE) . ');';
    echo 'history.back();';
    echo '</script></body></html>';
    exit;
}

// ตรวจและบันทึกไฟล์รูปที่อัปโหลด คืนชื่อไฟล์ใหม่ (หรือ null ถ้าไม่ได้เลือกไฟล์)
function save_uploaded_image($field, $dir, $max_bytes) {
    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $f = $_FILES[$field];

    if ($f['error'] !== UPLOAD_ERR_OK) {
        $msgs = array(
            UPLOAD_ERR_INI_SIZE   => 'ໄຟລ໌ໃຫຍ່ເກີນ upload_max_filesize ໃນ php.ini',
            UPLOAD_ERR_FORM_SIZE  => 'ໄຟລ໌ໃຫຍ່ເກີນກຳນົດຂອງຟອມ',
            UPLOAD_ERR_PARTIAL    => 'ອັບໂຫຼດໄຟລ໌ບໍ່ຄົບ',
            UPLOAD_ERR_NO_TMP_DIR => 'server ບໍ່ມີໂຟນເດີ temp ສຳລັບອັບໂຫຼດ',
            UPLOAD_ERR_CANT_WRITE => 'server ຂຽນໄຟລ໌ລົງດິສບໍ່ໄດ້',
            UPLOAD_ERR_EXTENSION  => 'ຖືກ PHP extension ຢຸດການອັບໂຫຼດ',
        );
        $m = isset($msgs[$f['error']]) ? $msgs[$f['error']] : 'ຂໍ້ຜິດພາດບໍ່ຮູ້ຈັກ';
        throw new Exception('ອັບໂຫຼດຮູບບໍ່ສຳເລັດ: ' . $m . ' (code ' . $f['error'] . ')');
    }
    if ($f['size'] > $max_bytes) {
        throw new Exception('ໄຟລ໌ຮູບໃຫຍ່ເກີນ 5 MB');
    }
    if (!is_uploaded_file($f['tmp_name'])) {
        throw new Exception('ໄຟລ໌ບໍ່ຖືກຕ້ອງ');
    }

    // ກວດຊະນິດຈາກເນື້ອໄຟລ໌ຈິງ ບໍ່ເຊື່ອນາມສະກຸນ/ຊະນິດທີ່ browser ສົ່ງມາ
    $allowed = array(
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/gif'  => 'gif',
        'image/webp' => 'webp',
    );
    // ໃຊ້ getimagesize ເປັນຫຼັກ (ບໍ່ຕ້ອງການ extension ເພີ່ມ) ແລະໃຊ້ finfo ຖ້າມີ
    $info = @getimagesize($f['tmp_name']);
    $mime = ($info && isset($info['mime'])) ? $info['mime'] : '';
    if (class_exists('finfo')) {
        $fi    = new finfo(FILEINFO_MIME_TYPE);
        $mime2 = $fi->file($f['tmp_name']);
        if ($mime2 !== $mime) {
            $mime = '';
        }
    }
    if ($info === false || !isset($allowed[$mime])) {
        throw new Exception('ອະນຸຍາດສະເພາະຮູບ JPG, PNG, GIF, WEBP');
    }

    // ກວດໂຟນເດີ picture/ ໃຫ້ລະອຽດ ເພື່ອບອກສາເຫດທີ່ແທ້ຈິງ
    if (!is_dir($dir)) {
        if (!@mkdir($dir, 0755, true) && !is_dir($dir)) {
            $err = error_get_last();
            throw new Exception('ສ້າງໂຟນເດີເກັບຮູບບໍ່ໄດ້: ' . $dir
                . ' | ເຫດຜົນ: ' . ($err ? $err['message'] : 'ບໍ່ມີສິດ (permission)'));
        }
    }
    if (!is_writable($dir)) {
        throw new Exception('ໂຟນເດີບໍ່ມີສິດຂຽນໄຟລ໌ (permission denied): ' . $dir
            . ' | ແນະນຳ: chmod 755 ຫຼື 775 ແລະໃຫ້ເຈົ້າຂອງເປັນ user ຂອງ web server');
    }

    $rand = function_exists('random_bytes') ? bin2hex(random_bytes(6)) : substr(md5(uniqid(mt_rand(), true)), 0, 12);
    $name = date('Ymd_His') . '_' . $rand . '.' . $allowed[$mime];
    if (!@move_uploaded_file($f['tmp_name'], $dir . $name)) {
        $err = error_get_last();
        throw new Exception('ບັນທຶກໄຟລ໌ຮູບບໍ່ໄດ້: ' . $dir . $name
            . ' | ເຫດຜົນ: ' . ($err ? $err['message'] : 'ບໍ່ຊັດເຈນ'));
    }
    return $name;
}

if (!isset($_POST['save'])) {
    alert_fail('ບໍ່ມີຂໍ້ມູນສົ່ງມາ (ອາດເປັນເພາະໄຟລ໌ໃຫຍ່ເກີນກຳນົດຂອງ server)');
}

$no      = post_val('No');
$agent   = post_val('Agent_Name');
$date    = post_val('Order_Date');
$vehicle = post_val('Vehicle_Number');
$driver  = post_val('Driver_Name');
$remove  = isset($_POST['remove_image']) && $_POST['remove_image'] === '1';

if ($no === '')   alert_fail('ບໍ່ພົບ No');
if ($date === '') alert_fail('ກະລຸນາໃສ່ວັນທີສັ່ງ');

$new_image = null;   // ไฟล์ใหม่ที่เพิ่งบันทึกลงดิสก์
$old_image = null;   // ไฟล์เก่าที่ต้องลบหลัง commit สำเร็จ

mysqli_begin_transaction($con);
try {
    // 0) ອ່ານຊື່ຮູບເກົ່າຈາກ DB (ບໍ່ເຊື່ອຄ່າຈາກຟອມ)
    $stmt = mysqli_prepare($con, "SELECT Image FROM empty_return WHERE `No` = ?");
    mysqli_stmt_bind_param($stmt, "s", $no);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);
    if (!$row) {
        throw new Exception('ບໍ່ພົບຂໍ້ມູນ No ນີ້');
    }
    $current_image = ($row['Image'] !== null && $row['Image'] !== '') ? basename($row['Image']) : '';

    // 1) ຈັດການຮູບ
    $new_image = save_uploaded_image('Image', $upload_dir, $max_bytes);
    if ($new_image !== null) {
        $image_sql   = $new_image;           // ປ່ຽນເປັນຮູບໃໝ່
        $old_image   = $current_image;
    } elseif ($remove) {
        $image_sql   = '';                   // ລຶບຮູບ
        $old_image   = $current_image;
    } else {
        $image_sql   = $current_image;       // ໃຊ້ຮູບເດີມ
    }

    // 2) อัปเดตตารางหลัก
    $stmt = mysqli_prepare($con,
        "UPDATE empty_return
         SET Agent_Name = ?, Order_Date = ?, Vehicle_Number = ?, Driver_Name = ?, Image = ?
         WHERE `No` = ?");
    mysqli_stmt_bind_param($stmt, "ssssss", $agent, $date, $vehicle, $driver, $image_sql, $no);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    // 3) ลบรายการเก่า
    $del = mysqli_prepare($con, "DELETE FROM empty_return_s_1 WHERE `No` = ?");
    mysqli_stmt_bind_param($del, "s", $no);
    mysqli_stmt_execute($del);
    mysqli_stmt_close($del);

    // 4) บันทึกรายการใหม่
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

    // ลบไฟล์รูปเก่าหลัง commit สำเร็จเท่านั้น
    if ($old_image !== null && $old_image !== '' && is_file($upload_dir . $old_image)) {
        @unlink($upload_dir . $old_image);
    }

    alert_success($list_page);

} catch (Throwable $e) {
    // Throwable: ຈັບທັງ Exception ແລະ Error (ເຊັ່ນ ບໍ່ມີ class finfo) ເພື່ອບໍ່ໃຫ້ໜ້າຂາວເປົ່າ
    mysqli_rollback($con);
    // ถ้าบันทึกไม่สำเร็จ ลบรูปใหม่ที่เพิ่งอัปโหลด ไม่ให้ไฟล์ค้าง
    if ($new_image !== null && is_file($upload_dir . $new_image)) {
        @unlink($upload_dir . $new_image);
    }
    error_log($e->getMessage());
    alert_fail($e->getMessage());
}