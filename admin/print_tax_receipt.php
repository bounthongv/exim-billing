<?php
/* =====================================================================
 * ໃບເກັບເງິນອາກອນ / TAX INVOICE  —  ຮູບແບບຕາມໃບບິນຈິງຂອງ MOF (TaxRIS)
 * ---------------------------------------------------------------------
 * ຮູບແບບ/ຕຳແໜ່ງ ຄັດຈາກໃບບິນຈິງ ETI266405446750000000000000641.pdf
 * (Inthira, 10/12/2026) ດ້ວຍ pdftohtml -xml → ຕຳແໜ່ງເປັນ mm ເທິງ A4.
 * ຂໍ້ມູນທັງໝົດມາຈາກ DB:  product_sale + products + customers + AP_TAX_InvList
 * ພາບພື້ນຫຼັງ:  admin/images/tax_invoice_bg.jpg  (ຖ້າບໍ່ມີ ຈະພິມຂາວສະອາດ)
 * PHP 5.6 ເທົ່ານັ້ນ
 * ===================================================================== */
include("init.php");
$exim_etax_cfg = dirname(__DIR__) . '/etax_config.php';
if (is_file($exim_etax_cfg)) {
    require_once $exim_etax_cfg;
}
if (!defined('ETAX_ENABLED') || !ETAX_ENABLED) {
    echo '<meta charset="utf-8"><p style="font-family:sans-serif;padding:30px">'
        . 'ລະບົບອອກໃບບິນອາກອນ ຍັງບໍ່ໄດ້ເປີດໃຊ້ ໃນເຊີນເວີນີ້.</p>';
    exit;
}
date_default_timezone_set('Asia/Vientiane');

function tx_h($v)
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}
function tx_num($v, $dec)
{
    return number_format((float) $v, $dec, '.', ',');
}

function tx_qty($v)
{
    $v = (float) $v;
    if (abs($v - round($v)) < 0.0000001) {
        return number_format($v, 0, '.', ',');
    }
    return rtrim(rtrim(number_format($v, 3, '.', ','), '0'), '.');
}

$sale_id = isset($_GET['sale_id']) ? trim((string) $_GET['sale_id']) : '';
if ($sale_id === '' && isset($_POST['sale_id'])) {
    $sale_id = trim((string) $_POST['sale_id']);
}
$pay_row_id = isset($_GET['pay_id']) ? trim((string) $_GET['pay_id']) : '';
if ($pay_row_id === '' && isset($_POST['pay_id'])) {
    $pay_row_id = trim((string) $_POST['pay_id']);
}
$pay_row_id = preg_match('/^[0-9]*$/', $pay_row_id) ? $pay_row_id : '';
/* ກັບຄືນລາຍການທີ່ມາຈາກ: 2 = ເງິນໂອນ (receipt_list_2), ອື່ນໆ = ເງິນສົດ (receipt_list) */
$from = '';
if (isset($_GET['from'])) {
    $from = trim((string) $_GET['from']);
} elseif (isset($_POST['from'])) {
    $from = trim((string) $_POST['from']);
}
$from = ($from === '2') ? '2' : '';
$list_back = ($from === '2') ? 'receipt_list_2.php' : 'receipt_list.php';
if ($sale_id === '') {
    echo '<meta charset="utf-8"><p style="font-family:sans-serif;padding:30px">ບໍ່ພົບເລກໃບບິນ.</p>';
    exit;
}
$sid = mysqli_real_escape_string($con, $sale_id);

/* ---------- ຫົວໃບບິນ ---------- */
$q_bill = mysqli_query($con, "SELECT sale_id, sale_date, sale_time, TRIM(customer_id) AS customer_id
                              FROM product_sale WHERE sale_id='$sid' ORDER BY Id ASC LIMIT 1");
$bill = $q_bill ? mysqli_fetch_assoc($q_bill) : null;
if (!$bill) {
    echo '<meta charset="utf-8"><p style="font-family:sans-serif;padding:30px">ບໍ່ພົບໃບບິນເລກທີ '
        . tx_h($sale_id) . '.</p>';
    exit;
}

/* ---------- ຜູ້ຊື້ ---------- */
$by_name = '';
$by_tin  = '';
$by_addr = '';
$by_tel  = '';
$cid = trim((string) $bill['customer_id']);
if ($cid !== '') {
    $cid_esc = mysqli_real_escape_string($con, $cid);
    $q_cust = mysqli_query($con, "SELECT customer_name, TIN, address, phone FROM customers
                                  WHERE TRIM(customer_id)='$cid_esc' LIMIT 1");
    $cust = $q_cust ? mysqli_fetch_assoc($q_cust) : null;
    if ($cust) {
        $by_name = trim((string) $cust['customer_name']);
        $by_tin  = preg_replace('/\D+/', '', (string) $cust['TIN']);
        $by_addr = trim((string) $cust['address']);
        $by_tel  = trim((string) $cust['phone']);
    }
}
if ($by_tin === '999999999999' || !preg_match('/^\d{12}$/', $by_tin) || (int) $by_tin === 0) {
    $by_tin = '.';
}
$by_name = ($by_name !== '') ? $by_name : 'ລູກຄ້າທົ່ວໄປ';
$by_addr = ($by_addr !== '') ? $by_addr : '-';
$by_tel  = ($by_tel  !== '') ? $by_tel  : '-';

/* ---------- ລາຍການ (ລວມຄືກັນກັບ send_tax_receipt.php) ---------- */
$lines = array();
$q_lines = mysqli_query($con, "SELECT ps.qty, ps.price, p.Product_Name, p.Unit
                                 FROM product_sale ps
                                 LEFT JOIN products p ON TRIM(ps.product_id)=TRIM(p.product_id)
                                WHERE ps.sale_id='$sid'
                                  AND (ps.free='' OR ps.free IS NULL)
                                ORDER BY ps.Id ASC");
$agg = array();
if ($q_lines) {
    while ($row = mysqli_fetch_assoc($q_lines)) {
        $qty   = (float) $row['qty'];
        $price = (float) $row['price'];
        if ($qty == 0 && $price == 0) {
            continue;
        }
        $key = trim((string) $row['Product_Name']) . '|' . trim((string) $row['Unit']) . '|' . $price;
        if (!isset($agg[$key])) {
            $agg[$key] = array('name' => trim((string) $row['Product_Name']),
                               'unit' => trim((string) $row['Unit']),
                               'qty'  => $qty, 'price' => $price);
        } else {
            $agg[$key]['qty'] += $qty;
        }
    }
}
foreach ($agg as $a) {
    $a['amount'] = round($a['qty'] * $a['price'], 2);
    $lines[] = $a;
}

$sum_total = 0.0;
$has_return = false;
foreach ($lines as $ln) {
    $sum_total += $ln['amount'];
    if ($ln['amount'] < 0) {
        $has_return = true;
    }
}
$sum_total = round($sum_total, 2);
$summary_only = ($has_return || count($lines) > 30);

/* ---------- ຍອດເງິນ: ໃຊ້ເລກຈາກ AP_TAX (DB truth) ຖ້າມີ ---------- */
$q_tax_sql = "SELECT InvoiceNo, InvoiceNo2, invoiceNumber, internalId, issueTime, URL,
                        TIN, InvoiceDate, PayerAccountID, PaymentRowId,
                        AmountNet, AmountTax, AmountTotal
                   FROM AP_TAX_InvList ";
if ($pay_row_id !== '') {
    $q_tax_sql .= "WHERE PaymentRowId='" . mysqli_real_escape_string($con, $pay_row_id) . "'";
} else {
    $q_tax_sql .= "WHERE InvoiceNo='$sid'";
}
$q_tax_sql .= " ORDER BY Id DESC LIMIT 1";
$q_tax = mysqli_query($con, $q_tax_sql);
$tax_inv = $q_tax ? mysqli_fetch_assoc($q_tax) : null;

$taxRate = defined('ETAX_TAX_RATE') ? (float) ETAX_TAX_RATE : 10;
$sum_tax   = round($sum_total * $taxRate / (100 + $taxRate), 2);
$sum_net   = round($sum_total - $sum_tax, 2);

$show_net   = $tax_inv ? (float) $tax_inv['AmountNet']   : $sum_net;
/* ຖ້າໃບບິນນີ້ອອກຕາມຍອດຊຳລະ (ບໍ່ຄຸມຍອດສິນຄ້າຂອງບິນ) → ສະແດງລາຍການລວມດຽວ */
if ($tax_inv && abs((float) $tax_inv['AmountTotal'] - $sum_total) >= 0.01) {
    $summary_only = true;
}
$show_tax   = $tax_inv ? (float) $tax_inv['AmountTax']   : $sum_tax;
$show_total = $tax_inv ? (float) $tax_inv['AmountTotal'] : $sum_total;

$invoice_no = ($tax_inv && trim((string) $tax_inv['invoiceNumber']) !== '')
                ? trim((string) $tax_inv['invoiceNumber']) : $sale_id;
$issue_time = $tax_inv ? trim((string) $tax_inv['issueTime']) : '';
$sale_date_show = ((string) $bill['sale_date'] !== '' && strtotime((string) $bill['sale_date']))
                ? date('d/m/Y', strtotime((string) $bill['sale_date'])) : '';
$issue_show = ($issue_time !== '' && strtotime($issue_time))
                ? date('d/m/Y H:i:s', strtotime($issue_time)) : $sale_date_show;
$qr_url = $tax_inv ? trim((string) $tax_inv['URL']) : '';

/* ແຍກຍອດແຕ່ລະລາຍການ (ປັບສະຕາງແຖວສຸດທ້າຍ) */
$acc_tax = 0.0;
$acc_net = 0.0;
$n = count($lines);
for ($i = 0; $i < $n; $i++) {
    if ($i == $n - 1) {
        $lines[$i]['tax'] = round($show_tax - $acc_tax, 2);
        $lines[$i]['net'] = round($show_net - $acc_net, 2);
    } else {
        $lines[$i]['tax'] = round($lines[$i]['amount'] * $taxRate / (100 + $taxRate), 2);
        $lines[$i]['net'] = round($lines[$i]['amount'] - $lines[$i]['tax'], 2);
        $acc_tax += $lines[$i]['tax'];
        $acc_net += $lines[$i]['net'];
    }
}
if ($summary_only) {
    $lines = array(array(
        'name'   => 'ຂາຍສິນຄ້າ',
        'unit'   => '-',
        'qty'    => 1,
        'price'  => $show_total,
        'amount' => $show_total,
        'tax'    => $show_tax,
        'net'    => $show_net,
    ));
}

/* ---------- QR: SVG (PHP 5.6 ບໍ່ມີ GD) ---------- */
$qr_svg = '';
if ($qr_url !== '' && file_exists(__DIR__ . '/qrcode/phpqrcode.php')) {
    require_once __DIR__ . '/qrcode/phpqrcode.php';
    ob_start();
    @QRcode::svg($qr_url, false, QR_ECLEVEL_M, 4, 0);
    $svg = ob_get_clean();
    /* QRcode::svg() sets Content-Type: image/svg+xml — put it back to HTML or the
       whole invoice is served as SVG and Firefox/Chrome abort with an XML tag-mismatch
       error at the first non-XHTML tag (<link ...>). */
    header('Content-Type: text/html; charset=utf-8');
    if ($svg !== '' && strpos($svg, '<svg') !== false) {
        $qr_svg = $svg;
    }
}

$sup_name = defined('ETAX_SUPPLIER_NAME') ? ETAX_SUPPLIER_NAME : '';
$sup_tin  = defined('ETAX_SUPPLIER_TIN') ? ETAX_SUPPLIER_TIN : '';
$sup_addr = defined('ETAX_SUPPLIER_ADDRESS') ? ETAX_SUPPLIER_ADDRESS : '';
$sup_tel  = defined('ETAX_SUPPLIER_PHONE') ? ETAX_SUPPLIER_PHONE : '';

$bg_file = 'images/tax_invoice_bg.jpg';
$has_bg  = file_exists(__DIR__ . '/' . $bg_file);
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>ໃບເກັບເງິນອາກອນ <?php echo tx_h($invoice_no); ?></title>
<link rel="stylesheet" href="LAOS/stylesheet.css" type="text/css">
<style>
    @page { size: A4 portrait; margin: 0; }
    * { box-sizing: border-box; }
    html, body { margin: 0; padding: 0; background: #e8e8e8; }
    body { font-family: "Phetsarath OT", "Saysettha OT", "Noto Serif Lao", serif; color: #000; }

    .toolbar { text-align: center; padding: 8px 0; background: #fff; border-bottom: 1px solid #ccc; }
    .toolbar button, .toolbar a {
        font-family: "Phetsarath OT", sans-serif; font-size: 13px; padding: 6px 16px; margin: 0 4px;
        cursor: pointer; border: 1px solid #888; border-radius: 3px; background: #f7d774;
        text-decoration: none; color: #000;
    }

    .page {
        position: relative;
        width: 210mm; height: 297mm;
        margin: 10px auto; background: #fff; overflow: hidden;
        box-shadow: 0 0 4px rgba(0,0,0,.25);
    }
    /* letterhead: natural aspect, never stretched, centred on the sheet
       -> left margin = right margin, top margin = bottom margin */
    .bg { position: absolute; left: 0; top: 0; width: 210mm; height: 297mm; z-index: 0;
          display: flex; align-items: center; justify-content: center; }
    .bg img { max-width: 100%; max-height: 100%; width: auto; height: auto; }
    .content { position: absolute; left: 0; top: 0; width: 210mm; height: 297mm; z-index: 1; }

    /* --- ຫົວໃບບິນ --- */
    .title { position: absolute; top: 18.5mm; left: 0; width: 210mm; text-align: center; }
    .title .t1 { font-size: 20pt; font-weight: bold; letter-spacing: .2px; }
    .title .t2 { font-size: 15pt; margin-top: 1mm; }

    .meta { position: absolute; top: 39mm; right: 17mm; width: 92mm; font-size: 10.5pt; line-height: 5.7mm; }

    /* --- ຜູ້ຂາຍ / ຜູ້ຊື້  +  ຕາຕະລາງລາຍການ (ໄຫຼຕໍ່ກັນ: ຊື່ຍາວພັບ 2 ແຖວ ກໍບໍ່ທັບຕາຕະລາງ) --- */
    .flow { position: absolute; top: 56.5mm; left: 18.8mm; width: 173mm; }
    .parties { position: static; width: 100%; font-size: 10.5pt; line-height: 5.7mm; }
    .parties table { border-collapse: collapse; width: 100%; }
    .parties td { vertical-align: top; padding: 0; }
    .parties .lft { width: 88mm; }
    .parties .rgt { width: 85mm; }

    .items { position: static; width: 100%; margin-top: 1.2mm; font-size: 10.5pt; }
    .items table { border-collapse: collapse; width: 100%; }
    .items th { font-weight: bold; text-align: center; vertical-align: top; padding: 1mm 1mm 1.4mm; }
    .items th .en { font-weight: normal; font-size: 8.5pt; display: block; margin-top: .6mm; }
    .items td { padding: 1mm; vertical-align: top; }
    .items .c-no   { width: 9mm;  text-align: center; }
    .items .c-desc { width: 68mm; }
    .items .c-unit { width: 22mm; text-align: center; }
    .items .c-qty  { width: 22mm; text-align: right; }
    .items .c-price{ width: 26mm; text-align: right; }
    .items .c-amt  { width: 26mm; text-align: right; }
    .items tr.headline td { border-top: .3mm solid #000; }

    /* --- ຍອດລວມ --- */
    .totals { position: absolute; top: 187mm; left: 18.8mm; width: 173mm; font-size: 10.5pt; }
    .totals table { border-collapse: collapse; width: 100%; }
    .totals td { padding: .8mm 1mm; vertical-align: bottom; }
    .totals .lbl { text-align: right; }
    .totals .val { text-align: right; width: 26mm; white-space: nowrap; }
    .totals tr.t1 td, .totals tr.t2 td, .totals tr.t3 td { border-bottom: .25mm solid #999; }
    .totals tr.grand td { font-weight: bold; border-bottom: none; border-top: .3mm solid #000; }

    /* --- ທ້າຍໃບບິນ / QR --- */
    .qrbox { position: absolute; left: 53mm; top: 228mm; width: 22mm; text-align: center; }
    .qrbox .qr { width: 22mm; height: 22mm; }
    .qrbox .qr svg { width: 100%; height: 100%; display: block; }
    .qrhint { position: absolute; top: 220.5mm; left: 18.8mm; width: 78mm; font-size: 8pt; line-height: 3.4mm; }
    .signed { position: absolute; top: 222mm; right: 17mm; width: 92mm; text-align: right; font-size: 8pt; line-height: 3.4mm; }
    /* ເຄື່ອງໝາຍທົດລອງ — ຫາຍໄປເອງເມື່ອ ETAX_RELAY_ENV = prod */
    .testmark { position: absolute; left: 0; top: 118mm; width: 210mm; z-index: 2;
                text-align: center; transform: rotate(-21deg); pointer-events: none;
                color: #c0392b; opacity: .16; font-weight: bold; font-size: 54pt; letter-spacing: 3px; }
    .testmark span { display: block; font-size: 15pt; letter-spacing: 1px; margin-top: 2mm; }

    .nobill { position: absolute; top: 200mm; left: 18.8mm; width: 173mm; text-align: center; font-size: 10pt; }

    @media print {
        html, body { background: #fff; }
        .toolbar { display: none; }
        .page { margin: 0; box-shadow: none; }
    }
</style>
</head>
<body>

<div class="toolbar">
    <button type="button" onclick="window.print();">ພິມໃບບິນອາກອນ</button>
    <a href="<?php echo tx_h($list_back); ?>">ກັບຄືນ</a>
    <?php if (defined('ETAX_RELAY_ENV')) { ?>
        <span style="font-size:11px;color:#888;margin-left:8px;">env: <?php echo tx_h(ETAX_RELAY_ENV); ?></span>
    <?php } ?>
</div>

<div class="page">
<?php if ($has_bg) { ?>
    <div class="bg"><img src="<?php echo tx_h($bg_file); ?>" alt=""></div>
<?php if (defined('ETAX_RELAY_ENV') && ETAX_RELAY_ENV !== 'prod') { ?>
    <div class="testmark">TEST<span>ບໍ່ໃຊ້ສຳລັບການເສຍອາກອນ / NOT VALID FOR TAX</span></div>
<?php } ?>
<?php } ?>

<div class="content">

    <div class="title">
        <div class="t1">ໃບເກັບເງິນອາກອນ / TAX INVOICE</div>
        <div class="t2">(ອາກອນມູນຄ່າເພີ່ມ / VAT)</div>
    </div>

    <div class="meta">
        ເລກທີ / No. : <?php echo tx_h($invoice_no); ?><br>
        ວັນທີ / Date : <?php echo tx_h($issue_show); ?>
        <?php if ($pay_row_id !== '') { ?><br>ອ້າງອີງ / Ref : <?php echo tx_h($sale_id); ?> · ຊຳລະ #<?php echo tx_h($pay_row_id); ?><?php } ?>
    </div>

    <div class="flow">
    <div class="parties">
        <table>
            <tr>
                <td class="lft">ຜູ້ຂາຍ / Supplier : <?php echo tx_h($sup_name); ?></td>
                <td class="rgt">ຜູ້ຊື້ / Buyer : <?php echo tx_h($by_name); ?></td>
            </tr>
            <tr>
                <td>ເລກປະຈຳຕົວຜູ້ເສຍອາກອນ / TIN : <?php echo tx_h($sup_tin); ?></td>
                <td>ເລກປະຈຳຕົວຜູ້ເສຍອາກອນ / TIN : <?php echo tx_h($by_tin); ?></td>
            </tr>
            <tr>
                <td>ໂທ / Tel : <?php echo tx_h($sup_tel); ?></td>
                <td>ໂທ / Tel : <?php echo tx_h($by_tel); ?></td>
            </tr>
            <tr>
                <td>ທີ່ຢູ່ / Address : <?php echo tx_h($sup_addr); ?></td>
                <td>ທີ່ຢູ່ / Address : <?php echo tx_h($by_addr); ?></td>
            </tr>
        </table>
    </div>

    <div class="items">
        <table>
            <tr>
                <th class="c-no">ລຳດັບ<span class="en">No</span></th>
                <th class="c-desc">ເນື້ອໃນລາຍການ<span class="en">Description</span></th>
                <th class="c-unit">ຫົວໜ່ວຍ<span class="en">Unit</span></th>
                <th class="c-qty">ຈຳນວນ<span class="en">Qty</span></th>
                <th class="c-price">ລາຄາ<span class="en">Unit Price</span></th>
                <th class="c-amt">ຈຳນວນເງິນ<span class="en">Amount (LAK)</span></th>
            </tr>
            <tr class="headline"><td colspan="6"></td></tr>
            <?php
            $i = 0;
            foreach ($lines as $ln) {
                $i++;
            ?>
            <tr>
                <td class="c-no"><?php echo $i; ?></td>
                <td class="c-desc"><?php echo tx_h($ln['name']); ?></td>
                <td class="c-unit"><?php echo tx_h($ln['unit'] !== '' ? $ln['unit'] : '-'); ?></td>
                <td class="c-qty"><?php echo tx_qty($ln['qty']); ?></td>
                <td class="c-price"><?php echo tx_num(isset($ln['price']) ? $ln['price'] : (($ln['qty'] != 0) ? $ln['amount'] / $ln['qty'] : $ln['amount']), 2); ?></td>
                <td class="c-amt"><?php echo tx_num($ln['amount'], 2); ?></td>
            </tr>
            <?php } ?>
        </table>
    </div>
    </div>

    <div class="totals">
        <table>
            <tr class="t1">
                <td class="lbl">ລວມມູນຄ່າຂາຍບໍ່ມີອາກອນ / Subtotal</td>
                <td class="val"><?php echo tx_num($show_net, 2); ?></td>
            </tr>
            <tr class="t2">
                <td class="lbl">ລາຄາບໍ່ລວມອາກອນ / Amount Excl. Tax</td>
                <td class="val"><?php echo tx_num($show_net, 2); ?></td>
            </tr>
            <tr class="t3">
                <td class="lbl">ອາກອນມູນຄ່າເພີ່ມ / VAT (<?php echo tx_num($taxRate, 0); ?>%)</td>
                <td class="val"><?php echo tx_num($show_tax, 2); ?></td>
            </tr>
            <tr class="grand">
                <td class="lbl">ຈຳນວນເງິນລວມທັງໝົດ / Total Amount(LAK)</td>
                <td class="val"><?php echo tx_num($show_total, 2); ?></td>
            </tr>
        </table>
    </div>

    <?php if ($qr_svg !== '') { ?>
        <div class="qrbox"><div class="qr"><?php echo $qr_svg; ?></div></div>
    <?php } ?>

    <div class="qrhint">
        ສະແກນ QR Code ດ້ານລຸ່ມນີ້ເພື່ອກວດສອບຄວາມຖືກຕ້ອງ<br>
        Scan QR Code below to verify
    </div>
    <div class="signed">
        ລົງລາຍເຊັນດິຈິຕອນໂດຍກົມສ່ວຍສາອາກອນ, ກະຊວງການເງິນ<br>
        Digitally Signed by Tax Department, MOF
    </div>

    <?php if (!$tax_inv) { ?>
        <div class="nobill">
            ຍັງບໍ່ໄດ້ອອກໃບບິນອາກອນສຳລັບບິນນີ້ —
            <a href="send_tax_receipt.php?sale_id=<?php echo urlencode($sale_id); ?><?php echo ($pay_row_id !== '') ? '&amp;pay_id=' . urlencode($pay_row_id) : ''; ?><?php echo ($from === '2') ? '&amp;from=2' : ''; ?>">ອອກໃບບິນອາກອນ</a>
        </div>
    <?php } ?>

</div>
</div>

<?php if ($tax_inv) { ?>
<script>window.onload = function () { window.print(); };</script>
<?php } ?>

</body>
</html>
