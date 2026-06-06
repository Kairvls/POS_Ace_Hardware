<?php
session_start();
require_once "../config/database.php";
/** @var mysqli $conn */

if(!isset($_GET['sale_id'])){
    header("Location: pos.php");
    exit();
}

$sale_id = intval($_GET['sale_id']);

/* =========================
   GET SALE INFO
========================= */
$stmt = $conn->prepare("
    SELECT s.*, u.fullname 
    FROM sales s
    LEFT JOIN users u ON s.cashier_id = u.id
    WHERE s.id = ?
");

$stmt->bind_param("i", $sale_id);
$stmt->execute();
$sale = $stmt->get_result()->fetch_assoc();

$method = strtoupper($sale['payment_method']);

switch($sale['payment_method']){
    case 'gcash': $method = '📱 GCASH'; break;
    case 'maya': $method = '📲 MAYA'; break;
    case 'bdo': $method = '🏦 BDO'; break;
    case 'pnb': $method = '🏦 PNB'; break;
    default: $method = '💵 CASH';
}

if(!$sale){
    echo "Sale not found.";
    exit();
}

/* =========================
   GET SALE ITEMS
========================= */
$stmt_items = $conn->prepare("
    SELECT 
    si.*,
    p.product_name,

    i.barcode,
    i.size,
    i.unit

    FROM sale_items si

    JOIN products p
    ON si.product_id = p.id

    LEFT JOIN inventory_restock i
    ON si.inventory_item_id = i.id

    WHERE si.sale_id = ?
");

$stmt_items->bind_param("i", $sale_id);
$stmt_items->execute();
$items = $stmt_items->get_result();

/* =========================
   FORMAT PAYMENT METHOD
========================= */
$method = strtoupper($sale['payment_method'] ?? 'CASH');

switch(strtolower($sale['payment_method'] ?? 'cash')){
    case 'gcash':
        $method = '📱 GCASH';
        break;
    case 'maya':
    case 'paymaya':
        $method = '📲 MAYA';
        break;
    case 'bdo':
        $method = '🏦 BDO';
        break;
    case 'pnb':
        $method = '🏦 PNB';
        break;
    default:
        $method = '💵 CASH';
        break;
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Receipt</title>

<style>
body {
    font-family: monospace;
    background: #f3f4f6;
}

.receipt {
    width: 280px;
    margin: 20px auto;
    background: #fff;
    padding: 15px;
    border-radius: 10px;
    box-shadow: 0 6px 20px rgba(0,0,0,0.1);
}

.center {
    text-align: center;
}

hr {
    border: 1px dashed #000;
    margin: 10px 0;
}

h3 {
    margin: 0;
}

p {
    margin: 4px 0;
    font-size: 13px;
}
</style>

</head>

<body onload="window.print()">

<div class="receipt">

    <!-- HEADER -->
    <div class="center">
        <h3>ACE HARDWARE</h3>
        <p>SM Ormoc Branch</p>
        <p>Tel: 0912-345-6789</p>
    </div>

    <hr>

    <!-- INFO -->
    <p><b>OR #:</b> OR-<?php echo str_pad($sale['id'], 5, "0", STR_PAD_LEFT); ?></p>
    <p><b>Date:</b> <?php echo $sale['created_at']; ?></p>
    <p><b>Cashier:</b> <?php echo $sale['fullname']; ?></p>
    <p>Payment Method: <?php echo $method; ?></p>

    <hr>

    <!-- ITEMS -->
    <?php
    $total = 0;
    while($row = $items->fetch_assoc()){
        $subtotal = $row['price_at_sale'] * $row['quantity'];
        $total += $subtotal;
    ?>

        <p>
            <?php echo $row['product_name']; ?> x <?php echo $row['quantity']; ?><br>
            ₱ <?php echo number_format($subtotal, 2); ?>
        </p>

    <?php } ?>

    <hr>

    <!-- TOTAL -->
    <p><b>Total:</b> ₱ <?php echo number_format($sale['total_amount'], 2); ?></p>
    <p><b>Payment:</b> ₱ <?php echo number_format($sale['payment'], 2); ?></p>
    <p><b>Change:</b> ₱ <?php echo number_format($sale['change_amount'], 2); ?></p>

    <hr>

    <!-- FOOTER -->
    <div class="center">
        <p>Thank you for shopping!</p>
        <p>Please come again.</p>
    </div>

</div>

</body>
</html>