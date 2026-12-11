<?php
/* =====================================================================
 * e-Tax relay configuration — ແບບຢ່າງ (SAMPLE)
 * ---------------------------------------------------------------------
 * ສຳເນົາໄຟລ໌ນີ້ເປັນ etax_config.php ຢູ່ root ຂອງ app ເທິງແຕ່ລະເຊີນເວີ (ບໍ່ເຂົ້າ git, ຄື dblink.php).
 * ແຕ່ລະເຊີນເວັບເລືອກ block ດຽວ:
 *
 *   TEST / UAT  (exim.apis.com.la)  → DEV  : /etax/issueInvoice.php
 *   PROD        (hnk.exim.la)       → PROD : /etax/index.php  + /prod/api/
 *
 * TIN ຜູ້ຂາຍ: TEST ໃຊ້ TIN ຂອງ APIS 990531603900 (ບ້ວງດຽວກັບ test station),
 *             PROD ໃຊ້ TIN ຂອງ EXIM ເອງ (ຕ້ອງຂໍຈາກ MOF).
 * ===================================================================== */

/* ---------- DEV / TEST ---------- */
if (!defined('ETAX_ENABLED'))       define('ETAX_ENABLED',       1);   // 1 = ສະແດງປຸ່ມ + ອອກໃບບິນໄດ້
if (!defined('ETAX_RELAY_ENV'))     define('ETAX_RELAY_ENV',     'dev');
if (!defined('ETAX_URL_ISSUE'))     define('ETAX_URL_ISSUE',     'http://209.126.1.13:84/etax/issueInvoice.php');
if (!defined('ETAX_URL_QUERY'))     define('ETAX_URL_QUERY',     'http://209.126.1.13:84/etax/queryInvoiceResult.php');

/* ---------- PROD ----------
if (!defined('ETAX_ENABLED'))       define('ETAX_ENABLED',       0);   // ← ປ່ຽນເປັນ 1 ຫຼັງທົດລອງບິນທຳອິດ
if (!defined('ETAX_RELAY_ENV'))     define('ETAX_RELAY_ENV',     'prod');
if (!defined('ETAX_URL_ISSUE'))     define('ETAX_URL_ISSUE',     'http://209.126.1.13:84/etax/index.php');
if (!defined('ETAX_URL_QUERY'))     define('ETAX_URL_QUERY',     'http://209.126.1.13:84/etax/prod_queryInvoiceResult.php');
*/

/* ---------- ຜູ້ຂາຍ ---------- */
if (!defined('ETAX_SUPPLIER_TIN'))      define('ETAX_SUPPLIER_TIN',      '990531603900');
if (!defined('ETAX_SUPPLIER_NAME'))     define('ETAX_SUPPLIER_NAME',     'APIS');
if (!defined('ETAX_SUPPLIER_ADDRESS'))  define('ETAX_SUPPLIER_ADDRESS',  '');
if (!defined('ETAX_SUPPLIER_PHONE'))    define('ETAX_SUPPLIER_PHONE',    '');
if (!defined('ETAX_SUPPLIER_BANK'))     define('ETAX_SUPPLIER_BANK',     '');
if (!defined('ETAX_SUPPLIER_ACCOUNT'))  define('ETAX_SUPPLIER_ACCOUNT',  '');

/* ---------- PROD ຜູ້ຂາຍ (EXIM — ໃສ່ຄ່າຈາກ docs/6-exim-company-info.md ເທິງເຊີນເວີ PROD)
if (!defined('ETAX_SUPPLIER_TIN'))      define('ETAX_SUPPLIER_TIN',      '');   // TIN 12 ຕົວເລກ
if (!defined('ETAX_SUPPLIER_NAME'))     define('ETAX_SUPPLIER_NAME',     '');   // ຊື່ບໍລິສັດ
if (!defined('ETAX_SUPPLIER_ADDRESS'))  define('ETAX_SUPPLIER_ADDRESS',  '');   // ທີ່ຢູ່
if (!defined('ETAX_SUPPLIER_PHONE'))    define('ETAX_SUPPLIER_PHONE',    '');   // ໂທລະສັບ
if (!defined('ETAX_SUPPLIER_BANK'))     define('ETAX_SUPPLIER_BANK',     '');   // ບໍ່ສະແດງໃນໃບບິນອາກອນ
if (!defined('ETAX_SUPPLIER_ACCOUNT'))  define('ETAX_SUPPLIER_ACCOUNT',  '');
*/

/* ---------- ອາກອນ ---------- */
if (!defined('ETAX_TAX_RATE'))          define('ETAX_TAX_RATE',          10);
