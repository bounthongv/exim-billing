<?php
/* =====================================================================
 * ອອກໃບບິນອາກອນ (TaxRIS / MOF) ສຳລັບໃບບິນຂາຍຂອງ Exim
 * ---------------------------------------------------------------------
 * ໂຄງສ້າງຄັດມາຈາກ aprms (pages/tbsale/tax_2.php) ທີ່ໃຊ້ງານກັບ MOF ແລ້ວ:
 *   1) ຍອດເງິນອ່ານຈາກ DATABASE (ບໍ່ເຊື່ອຄ່າທີ່ສົ່ງມາທາງ POST)
 *   2) tax-inclusive: tax = total*10/110, net = total-tax
 *   3) ເລກລຳດັບ = MAX(invoiceNo2)+1 (ກັນ serial ຊ້ຳ → TS20367)
 *   4) dedupe: ບິນນີ້ອອກແລ້ວ → ໃຊ້ເລກເກົ່າ, ບໍ່ສົ່ງ relay ຊ້ຳ
 *   5) ສົ່ງ POST ຫາ relay (DEV/PROD ຕາມ etax_config.php)
 *   6) verify-then-advance (timeout/TS20367 → query ກ່ອນແລ້ວຈຶ່ງເລື່ອນເລກ)
 *   7) INSERT AP_TAX_InvList → ໄປໜ້າພິມໃບບິນອາກອນ
 * PHP 5.6 ເທົ່ານັ້ນ — ຫ້າມໃຊ້ ?? / fn() / ?->
 * ===================================================================== */
include("init.php");
$exim_etax_cfg = dirname(__DIR__) . '/etax_config.php';
if (is_file($exim_etax_cfg)) {
    require_once $exim_etax_cfg;
}
date_default_timezone_set('Asia/Vientiane');

/* ກັບຄືນລາຍການທີ່ມາຈາກ: 2 = ເງິນໂອນ (receipt_list_2), ອື່ນໆ = ເງິນສົດ (receipt_list) */
$_exim_from = '';
if (isset($_POST['from'])) {
    $_exim_from = trim((string) $_POST['from']);
} elseif (isset($_GET['from'])) {
    $_exim_from = trim((string) $_GET['from']);
}
$_exim_from = ($_exim_from === '2') ? '2' : '';
$GLOBALS['exim_back'] = ($_exim_from === '2') ? 'receipt_list_2.php' : 'receipt_list.php';

/* ---------- helper ---------- */
function exim_tax_h($v)
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}
function exim_tax_money($v)
{
    return number_format((float) $v, 2, '.', '');
}
function exim_tax_state($title, $body, $ok)
{
    echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>' . exim_tax_h($title) . '</title>';
    echo '<style>body{font-family:"Phetsarath OT","Noto Serif Lao",sans-serif;background:#f4f4f4;padding:40px}';
    echo '.box{max-width:760px;margin:0 auto;padding:22px 26px;border-radius:6px;background:#fff;border:1px solid ';
    echo ($ok ? '#1a7f37' : '#c0392b') . '}h2{margin:0 0 12px;font-size:20px;color:' . ($ok ? '#1a7f37' : '#c0392b') . '}';
    echo 'td{padding:3px 10px 3px 0;font-size:14px}a.btn{display:inline-block;margin-top:18px;padding:8px 16px;background:#f0ad4e;';
    echo 'color:#000;text-decoration:none;border-radius:4px}</style></head><body><div class="box">';
    echo '<h2>' . exim_tax_h($title) . '</h2>' . $body;
    echo '<a class="btn" href="' . (isset($GLOBALS['exim_back']) ? $GLOBALS['exim_back'] : 'receipt_list.php') . '">ກັບຄືນ ລາຍການໃບບິນ</a>';
    echo '</div></body></html>';
    exit;
}

/* ---------- ເປີດໃຊ້ງານແລ້ວຫຼືບໍ່ (per-server switch) ---------- */
if (!defined('ETAX_ENABLED') || !ETAX_ENABLED) {
    exim_tax_state('ຍັງບໍ່ໄດ້ເປີດໃຊ້ງານ',
        '<p>ລະບົບອອກໃບບິນອາກອນ ຍັງບໍ່ໄດ້ເປີດໃຊ້ ໃນເຊີນເວີນີ້ (etax_config.php).</p>', false);
}

/* ---------- ຮັບການຊຳລະ (pay_id = customer_payment.Id) ---------- */
$pay_row_id = '';
if (isset($_POST['pay_id'])) {
    $pay_row_id = $_POST['pay_id'];
} elseif (isset($_GET['pay_id'])) {
    $pay_row_id = $_GET['pay_id'];
}
$pay_row_id = trim((string) $pay_row_id);

$pay = null;
if ($pay_row_id !== '') {
    if (!preg_match('/^[0-9]+$/', $pay_row_id)) {
        exim_tax_state('ຂໍ້ມູນບໍ່ຖືກ', '<p>ລະຫັດການຊຳລະ (pay_id) ບໍ່ຖືກຕ້ອງ.</p>', false);
    }
    $pay_esc = mysqli_real_escape_string($con, $pay_row_id);
    $q_pay = mysqli_query($con, "SELECT Id, payment_id, sale_id, payment_date, amount, payment_type
                                   FROM customer_payment WHERE Id='$pay_esc' LIMIT 1");
    $pay = $q_pay ? mysqli_fetch_assoc($q_pay) : null;
    if (!$pay) {
        exim_tax_state('ບໍ່ພົບການຊຳລະ', '<p>ບໍ່ພົບການຊຳລະເລກທີ ' . exim_tax_h($pay_row_id) . ' ໃນລະບົບ.</p>', false);
    }
    $sale_id = trim((string) $pay['sale_id']);
} else {
    $sale_id = '';
    if (isset($_POST['sale_id'])) {
        $sale_id = $_POST['sale_id'];
    } elseif (isset($_GET['sale_id'])) {
        $sale_id = $_GET['sale_id'];
    }
    $sale_id = trim((string) $sale_id);
}
if ($sale_id === '') {
    exim_tax_state('ບໍ່ພົບເລກໃບບິນ', '<p>ບໍ່ໄດ້ສົ່ງເລກໃບບິນ (sale_id) ມາ.</p>', false);
}
$sid = mysqli_real_escape_string($con, $sale_id);

/* ---------- ຫົວໃບບິນ (DB truth) ---------- */
$q_bill = mysqli_query($con, "SELECT sale_id, sale_date, sale_time, TRIM(customer_id) AS customer_id
                              FROM product_sale WHERE sale_id='$sid' ORDER BY Id ASC LIMIT 1");
$bill = $q_bill ? mysqli_fetch_assoc($q_bill) : null;
if (!$bill) {
    exim_tax_state('ບໍ່ພົບໃບບິນ', '<p>ບໍ່ພົບໃບບິນເລກທີ ' . exim_tax_h($sale_id) . ' ໃນລະບົບ.</p>', false);
}

/* ---------- ຜູ້ຊື້ ---------- */
$buyer_name = '';
$buyer_tin  = '';
$buyer_addr = '';
$buyer_tel  = '';
$cid = trim((string) $bill['customer_id']);
if ($cid !== '') {
    $cid_esc = mysqli_real_escape_string($con, $cid);
    $q_cust = mysqli_query($con, "SELECT customer_name, TIN, address, phone FROM customers
                                  WHERE TRIM(customer_id)='$cid_esc' LIMIT 1");
    $cust = $q_cust ? mysqli_fetch_assoc($q_cust) : null;
    if ($cust) {
        $buyer_name = trim((string) $cust['customer_name']);
        $buyer_tin  = trim((string) $cust['TIN']);
        $buyer_addr = trim((string) $cust['address']);
        $buyer_tel  = trim((string) $cust['phone']);
    }
}
/* MOF: buyerCode = TIN 12 ຕົວເລກ, ຖ້າບໍ່ມີ ຫຼື ບໍ່ຖືກຮູບແບບ → '.'   (exim ໃຊ້ 999999999999 ເປັນຄ່າຫວ່າງ)
   ຕ້ອງເປັນ 12 ຕົວເລກເທົ່ານັ້ນ: ຄ່າຂີ້ເຫຍື້ອ (ເຊັ່ນ '9') ເຮັດໃຫ້ MOF ຕອບ TS20026 */
$buyer_tin_digits = preg_replace('/\D+/', '', (string) $buyer_tin);
if ($buyer_tin_digits === '999999999999'
        || !preg_match('/^\d{12}$/', $buyer_tin_digits)
        || (int) $buyer_tin_digits === 0) {
    $buyer_tin_digits = '.';
}

/* ---------- ລາຍການສິນຄ້າ (ລວມເປັນລາຍການດຽວຕໍ່ ສິນຄ້າ+ລາຄາ) ---------- */
$raw_lines = array();
$q_lines = mysqli_query($con, "SELECT ps.qty, ps.price,
                                      p.Product_Name, p.Unit
                                 FROM product_sale ps
                                 LEFT JOIN products p ON TRIM(ps.product_id)=TRIM(p.product_id)
                                WHERE ps.sale_id='$sid'
                                  AND (ps.free='' OR ps.free IS NULL)
                                ORDER BY ps.Id ASC");
if ($q_lines) {
    while ($row = mysqli_fetch_assoc($q_lines)) {
        $qty   = (float) $row['qty'];
        $price = (float) $row['price'];
        if ($qty == 0 && $price == 0) {
            continue;
        }
        $raw_lines[] = array(
            'name'  => trim((string) $row['Product_Name']),
            'unit'  => trim((string) $row['Unit']),
            'qty'   => $qty,
            'price' => $price,
        );
    }
}
if (count($raw_lines) == 0) {
    exim_tax_state('ບໍ່ມີລາຍການ', '<p>ໃບບິນນີ້ບໍ່ມີລາຍການສິນຄ້າທີ່ຈະອອກໃບບິນອາກອນ.</p>', false);
}

$agg = array();
foreach ($raw_lines as $r) {
    $key = $r['name'] . '|' . $r['unit'] . '|' . $r['price'];
    if (!isset($agg[$key])) {
        $agg[$key] = $r;
    } else {
        $agg[$key]['qty'] = $agg[$key]['qty'] + $r['qty'];
    }
}
$lines = array();
foreach ($agg as $a) {
    $amt = round($a['qty'] * $a['price'], 2);
    $a['amount'] = $amt;
    $lines[] = $a;
}

/* ຍອດລວມ (ອາດມີລາຍການລົບ = ສິນຄ້າຄືນ) */
$total = 0.0;
$has_return_line = false;
foreach ($lines as $ln) {
    $total += $ln['amount'];
    if ($ln['amount'] < 0) {
        $has_return_line = true;
    }
}
$total = round($total, 2);

/* ---------- ອອກໃບບິນຕາມຍອດທີ່ຊຳລະຕົວຈິງ ----------
   Exim: ລູກຄ້າຊຳລະກ່ອນ ແລ້ວຈຶ່ງຂໍໃບບິນອາກອນ. ຖ້າຍອດຊຳລະນີ້ບໍ່ຄຸມຍອດສິນຄ້າຂອງບິນ
   (ຊຳລະບາງສ່ວນ/ຊຳລະຫຼາຍບິນ) → ອອກໃບບິນເປັນລາຍການລວມຕາມຍອດທີ່ຊຳລະ. */
if ($pay) {
    $pay_amount = round((float) $pay['amount'], 2);
    if (abs($pay_amount - $total) >= 0.01) {
        $lines = array(array(
            'name'   => 'ຂາຍສິນຄ້າ',
            'unit'   => '-',
            'qty'    => 1,
            'price'  => $pay_amount,
            'amount' => $pay_amount,
        ));
        $total = $pay_amount;
        $has_return_line = false;
    }
}

/* ຖ້າມີລາຍການລົບ (ຄືນສິນຄ້າ) ຫຼື ລາຍການຫຼາຍເກີນ 30 → ສົ່ງລາຍການລວມດຽວ
   ເພາະ MOF ບໍ່ຮັບ unitPrice ລົບ (TS20423 Unit price format error) */
if ($has_return_line || count($lines) > 30) {
    $lines = array(array(
        'name'   => 'ຂາຍສິນຄ້າ',
        'unit'   => '-',
        'qty'    => 1,
        'price'  => $total,
        'amount' => $total,
    ));
}

/* ---------- ຄິດໄລ່ອາກອນ (tax inclusive) ---------- */
$taxRate = defined('ETAX_TAX_RATE') ? (float) ETAX_TAX_RATE : 10;
$tax = round($total * $taxRate / (100 + $taxRate), 2);
$net = round($total - $tax, 2);

$n_lines = count($lines);
$acc_tax = 0.0;
for ($i = 0; $i < $n_lines; $i++) {
    if ($i == $n_lines - 1) {
        $lines[$i]['tax'] = round($tax - $acc_tax, 2);
    } else {
        $lines[$i]['tax'] = round($lines[$i]['amount'] * $taxRate / (100 + $taxRate), 2);
        $acc_tax += $lines[$i]['tax'];
    }
    $lines[$i]['net'] = round($lines[$i]['amount'] - $lines[$i]['tax'], 2);
}

/* ---------- ຜູ້ຂາຍ (TEST = TIN ຂອງ APIS) ---------- */
$supplierTin  = preg_replace('/\D+/', '', (string) ETAX_SUPPLIER_TIN);
$supplierName = (string) ETAX_SUPPLIER_NAME;
if (!preg_match('/^\d{12}$/', $supplierTin)) {
    exim_tax_state('ຕັ້ງຄ່າບໍ່ຖືກ', '<p>TIN ຜູ້ຂາຍ (ETAX_SUPPLIER_TIN) ໃນ etax_config.php ຕ້ອງເປັນ 12 ຕົວເລກ.</p>', false);
}

/* ---------- dedupe ຕາມເລກໃບບິນຂາຍ ---------- */
$invoiceNo  = $sale_id;
$invoiceNo2 = '';
$result     = null;
$deduped    = false;

/* ບິນດຽວ = ໃບບິນອາກອນດຽວ ຕໍ່ການຊຳລະ. ຄົ້ນຕາມເລກບິນກ່ອນ ແລ້ວຈຶ່ງເລືອກແຖວຂອງການຊຳລະນີ້.
   ແຖວທີ່ PaymentRowId ຫວ່າງ (ອອກຈາກໜ້າພິມ ທີ່ສົ່ງມາແຕ່ sale_id) ກໍຖືວ່າເປັນໃບບິນຂອງບິນນີ້
   ແລ້ວບັນທຶກ pay_id ໃສ່ ເພື່ອບໍ່ໃຫ້ອອກເລກໃໝ່ອີກ. */
$q_dup = mysqli_query($con, "SELECT Id, invoiceNumber, internalId, issueTime, URL, InvoiceNo2, PaymentRowId
                               FROM AP_TAX_InvList WHERE InvoiceNo='$sid'
                              ORDER BY Id DESC LIMIT 10");
$dup = null;
if ($q_dup) {
    $fallback = null;
    while ($dr = mysqli_fetch_assoc($q_dup)) {
        if (trim((string) $dr['invoiceNumber']) === '') {
            continue;
        }
        $row_pay = trim((string) $dr['PaymentRowId']);
        if ($pay_row_id === '') {
            $dup = $dr;
            break;
        }
        if ($row_pay === $pay_row_id) {
            $dup = $dr;
            break;
        }
        if ($row_pay === '' && $fallback === null) {
            $fallback = $dr;
        }
    }
    if ($dup === null && $fallback !== null) {
        $dup = $fallback;
        mysqli_query($con, "UPDATE AP_TAX_InvList SET PaymentRowId='$pay_esc' WHERE Id=" . (int) $dup['Id'] . " LIMIT 1");
    }
}
if ($dup && trim((string) $dup['invoiceNumber']) !== '') {
    $result = array(
        'internalId'    => (string) $dup['internalId'],
        'issueTime'     => (string) $dup['issueTime'],
        'invoiceNumber' => (string) $dup['invoiceNumber'],
        'url'           => (string) $dup['URL'],
    );
    $deduped    = true;
    $invoiceNo2 = trim((string) $dup['InvoiceNo2']);
}

if (!$deduped) {
    $res_last = mysqli_query($con, "SELECT InvoiceNo2 AS inv2 FROM AP_TAX_InvList
                                    ORDER BY InvoiceNo2 DESC LIMIT 1");
    $row_last = $res_last ? mysqli_fetch_assoc($res_last) : null;
    $last = ($row_last && isset($row_last['inv2'])) ? trim((string) $row_last['inv2']) : '';
    $seq  = ($last === '' ? 0 : (int) substr($last, -12)) + 1;
    $invoiceNo2 = str_pad((string) $seq, 12, '0', STR_PAD_LEFT);
}
$serialNum = $supplierTin . $invoiceNo2;

/* ---------- payload ---------- */
$lineList = array();
$sn = 0;
foreach ($lines as $ln) {
    $sn++;
    $line_name = $ln['name'] !== '' ? $ln['name'] : 'ສິນຄ້າ';
    $qty_div   = ($ln['qty'] != 0) ? $ln['qty'] : 1;
    $lineList[] = array(
        'sn'                 => (string) $sn,
        'description'        => $line_name,
        'unitPrice'          => exim_tax_money($ln['net'] / $qty_div),
        'quantity'           => exim_tax_money($ln['qty']),
        'unit'               => ($ln['unit'] !== '') ? $ln['unit'] : '-',
        'taxExcludingAmount' => exim_tax_money($ln['net']),
        'taxAmount'          => exim_tax_money($ln['tax']),
        'taxIncludingAmount' => exim_tax_money($ln['amount']),
        'taxList' => array(
            array('sn' => '1', 'taxType' => '001', 'taxRate' => exim_tax_money($taxRate / 100),
                  'taxAmount' => exim_tax_money($ln['tax'])),
        ),
    );
}

$payload = array(
    'issueCode' => $supplierTin,
    'data' => array(
        'serialNum'      => $serialNum,
        'businessTime'   => date('Y-m-d H:i:s'),
        'issueType'      => '0',
        'issueCode'      => $supplierTin,
        'supplierCode'   => $supplierTin,
        'buyerCode'      => $buyer_tin_digits,
        'totalNetAmount' => exim_tax_money($net),
        'totalTaxAmount' => exim_tax_money($tax),
        'remarks'        => exim_tax_money($total),
        'partyList' => array(
            array('sn' => '1', 'partyType' => '001', 'code' => $supplierTin, 'name' => $supplierName),
            array('sn' => '2', 'partyType' => '003', 'code' => $buyer_tin_digits,
                  'name' => ($buyer_name !== '') ? $buyer_name : 'ລູກຄ້າທົ່ວໄປ'),
        ),
        'taxList' => array(
            array('sn' => '1', 'taxType' => '001', 'taxRate' => exim_tax_money($taxRate / 100),
                  'taxAmount' => exim_tax_money($tax)),
        ),
        'lineList' => $lineList,
    ),
);

/* ---------- ສົ່ງ relay ---------- */
$relay_post = function ($u, $body) {
    return @file_get_contents($u, false, stream_context_create(array(
        'http' => array(
            'method'        => 'POST',
            'header'        => "Content-Type: application/x-www-form-urlencoded\r\n",
            'content'       => $body,
            'timeout'       => 30,
            'ignore_errors' => true,
        ),
    )));
};

$query_serial = function ($tin, $serial) {
    $qurl = defined('ETAX_URL_QUERY') ? ETAX_URL_QUERY : '';
    if ($qurl === '') {
        return null;
    }
    $qbody = json_encode(array('issueCode' => $tin, 'data' => array('serialNum' => $serial)),
        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    for ($qi = 0; $qi < 2; $qi++) {
        $r = @file_get_contents($qurl, false, stream_context_create(array(
            'http' => array(
                'method'        => 'POST',
                'header'        => "Content-Type: application/json; charset=utf-8\r\n",
                'content'       => $qbody,
                'timeout'       => 20,
                'ignore_errors' => true,
            ),
        )));
        if ($r !== false && trim((string) $r) !== '') {
            $p = strpos($r, '{');
            if ($p !== false) {
                $d = json_decode(substr($r, $p), true);
                if (is_array($d) && (isset($d['success']) ? $d['success'] : null) === true
                        && isset($d['data'][0])) {
                    return $d['data'][0];
                }
                if (is_array($d) && (isset($d['success']) ? $d['success'] : null) === false
                        && (isset($d['errorCode']) ? $d['errorCode'] : '') === 'TS0109') {
                    return null;
                }
            }
        }
        sleep(2);
    }
    return null;
};

$error = '';
if (!$deduped) {
    $maxAttempts = 3;
    $deadline = microtime(true) + 75;
    for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
        if (microtime(true) > $deadline) {
            $error = 'Relay ຕອບຊ້າເກີນໄປ — ຢຸດລອງ.';
            break;
        }
        $serialNum = $supplierTin . $invoiceNo2;
        $payload['data']['serialNum'] = $serialNum;
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $resp = $relay_post(ETAX_URL_ISSUE, $json);
        $rawEmpty = ($resp === false || trim((string) $resp) === '' || trim((string) $resp) === '0');
        $decoded = null;
        if (!$rawEmpty) {
            $pos = strpos($resp, '{');
            if ($pos !== false) {
                $decoded = json_decode(substr($resp, $pos), true);
            }
        }

        if (is_array($decoded) && (isset($decoded['success']) ? $decoded['success'] : null) === true
                && isset($decoded['data'][0])) {
            $row = $decoded['data'][0];
            $strip = function ($v) {
                $v = (string) (isset($v) ? $v : '');
                return ($v !== '' && ($v[0] === '"' || substr($v, -1) === '"'))
                    ? substr($v, 1, strlen($v) - 2)
                    : $v;
            };
            $result = array(
                'internalId'    => $strip(isset($row['internalId']) ? $row['internalId'] : ''),
                'issueTime'     => $strip(isset($row['issueTime']) ? $row['issueTime'] : ''),
                'invoiceNumber' => $strip(isset($row['invoiceNumber']) ? $row['invoiceNumber'] : ''),
                'url'           => $strip(isset($row['url']) ? $row['url'] : ''),
            );
            break;
        }

        $errCode = is_array($decoded) ? (string) (isset($decoded['errorCode']) ? $decoded['errorCode'] : '') : '';
        $errMsg  = is_array($decoded) ? (string) (isset($decoded['errorMsg']) ? $decoded['errorMsg'] : '') : '';
        $ambiguous = $rawEmpty || !is_array($decoded);

        if ($ambiguous || $errCode === 'TS20367') {
            $mo = $query_serial($supplierTin, $serialNum);
            $moStatus = is_array($mo) ? (string) (isset($mo['invoiceStatus']) ? $mo['invoiceStatus'] : '') : '';
            $moInvNum = is_array($mo) ? (string) (isset($mo['invoiceNumber']) ? $mo['invoiceNumber'] : '') : '';
            if (is_array($mo) && trim($moInvNum) !== '' && !in_array($moStatus, array('3', '6'), true)) {
                $result = array(
                    'internalId'    => (string) (isset($mo['internalId']) ? $mo['internalId'] : ''),
                    'issueTime'     => (string) (isset($mo['issueTime']) ? $mo['issueTime'] : ''),
                    'invoiceNumber' => $moInvNum,
                    'url'           => '',
                );
                break;
            }
            if ($errCode === 'TS20367' || in_array($moStatus, array('3', '6'), true)) {
                $invoiceNo2 = str_pad((string) (((int) $invoiceNo2) + 1), 12, '0', STR_PAD_LEFT);
            }
            continue;
        }

        $error = 'TaxRIS ປະຕິເສດ: ' . $errCode . ' ' . $errMsg;
        break;
    }
    if ($result === null && $error === '') {
        $error = 'ບໍ່ສາມາດອອກໃບບິນໄດ້ຫຼັງລອງ ' . $maxAttempts . ' ຄັ້ງ (serial ຊ້ຳ ຫຼື relay ບໍ່ຕອບ).';
    }
}

/* ---------- ບັນທຶກ ---------- */
$saved = false;
if ($result !== null) {
    if (!$deduped) {
        $ins = "INSERT INTO AP_TAX_InvList
                (InvoiceNo, InvoiceNo2, invoiceNumber, internalId, issueTime, URL,
                 TIN, InvoiceDate, PayerAccountID, InvoiceDescription,
                 AmountNet, AmountTax, AmountDiscount, AmountTotal, PaymentRowId)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $st = mysqli_prepare($con, $ins);
        if ($st) {
            $v_inv    = $invoiceNo;
            $v_inv2   = $invoiceNo2;
            $v_invnum = $result['invoiceNumber'];
            $v_iid    = $result['internalId'];
            $v_itime  = $result['issueTime'];
            $v_url    = $result['url'];
            $v_tin    = $supplierTin;
            $v_date   = (string) $bill['sale_date'];
            $v_buyer  = $buyer_tin_digits;
            $v_desc   = 'ຂາຍສິນຄ້າ';
            $v_net    = exim_tax_money($net);
            $v_tax    = exim_tax_money($tax);
            $v_disc   = '0.00';
            $v_total  = exim_tax_money($total);
            $v_payrow = $pay_row_id;
            mysqli_stmt_bind_param($st, 'sssssssssssssss',
                $v_inv, $v_inv2, $v_invnum, $v_iid,
                $v_itime, $v_url,
                $v_tin, $v_date, $v_buyer, $v_desc,
                $v_net, $v_tax, $v_disc, $v_total, $v_payrow);
            $saved = mysqli_stmt_execute($st);
            mysqli_stmt_close($st);
        }
    } else {
        $saved = true;
    }
}

if ($saved && trim((string) $result['invoiceNumber']) !== '') {
    header('Location: print_tax_receipt.php?sale_id=' . urlencode($sale_id)
        . ($pay_row_id !== '' ? '&pay_id=' . urlencode($pay_row_id) : '')
        . ($_exim_from === '2' ? '&from=2' : ''));
    exit;
}

/* ---------- ຜິດພາດ ---------- */
$body  = '<p>' . exim_tax_h($error !== '' ? $error : 'ບໍ່ສາມາດບັນທຶກໃບບິນອາກອນໄດ້.') . '</p>';
$body .= '<table>';
$body .= '<tr><td>ເລກໃບບິນ</td><td>' . exim_tax_h($sale_id) . '</td></tr>';
$body .= '<tr><td>ລູກຄ້າ</td><td>' . exim_tax_h($buyer_name) . '</td></tr>';
$body .= '<tr><td>ຍອດລວມ</td><td>' . exim_tax_money($total) . ' LAK</td></tr>';
$body .= '<tr><td>serialNum</td><td>' . exim_tax_h($serialNum) . '</td></tr>';
$body .= '</table>';
exim_tax_state('ອອກໃບບິນອາກອນບໍ່ສຳເລັດ', $body, false);
