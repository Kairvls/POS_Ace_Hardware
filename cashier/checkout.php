<?php
session_start();
require_once "../config/database.php";

/* =========================
   CHECK CART
========================= */
if(!isset($_SESSION['cart']) || empty($_SESSION['cart'])){
    echo json_encode(['error' => 'Cart is empty']);
    exit();
}

/* =========================
   INPUTS (SAFE)
========================= */
$payment = $_POST['payment'] ?? 0;
$payment_method = $_POST['payment_method'] ?? '';

if(empty($payment_method)){
    echo json_encode(['error' => 'Please select payment method']);
    exit();
}

/* =========================
   COMPUTE TOTAL
========================= */
$total = 0;

foreach($_SESSION['cart'] as $item){
    $price = $item['price'] ?? 0;
    $qty   = $item['quantity'] ?? 0;

    $total += $price * $qty;
}

if($total <= 0){
    echo json_encode(['error' => 'Invalid total amount']);
    exit();
}

/* =========================
   PAYMENT LOGIC

// If CASH only → check payment
if($payment_method === 'cash'){
    if($payment < $total){
        echo json_encode(['error' => 'Insufficient payment']);
        exit();
    }

    $change = $payment - $total;
} else {
    // Digital payments (GCash, Maya, BDO, PNB)
    $payment = $total;
    $change = 0;
} ===== */

/* =========================
   PAYMENT LOGIC
========================= */

// Apply validation to ALL payment methods
if($payment < $total){
    echo json_encode(['error' => 'Insufficient payment']);
    exit();
}

// Compute change (optional for digital, but safe)
$change = $payment - $total;

/* =========================
   INSERT SALE
========================= */
$stmt = $conn->prepare("
    INSERT INTO sales (cashier_id, total_amount, payment, change_amount, payment_method, created_at)
    VALUES (?, ?, ?, ?, ?, NOW())
");

$stmt->bind_param(
    "iddds",
    $_SESSION['user_id'],
    $total,
    $payment,
    $change,
    $payment_method
);

$stmt->execute();
$sale_id = $stmt->insert_id;

/* =========================
   INSERT ITEMS + DEDUCT STOCK
========================= */
foreach($_SESSION['cart'] as $item){

    $product_id = $item['id'];
    $price = $item['price'];
    $qty = $item['quantity'];
    $subtotal = $price * $qty;

    // Insert sale items
    $stmt_items = $conn->prepare("
        INSERT INTO sale_items (sale_id, product_id, quantity, price, subtotal)
        VALUES (?, ?, ?, ?, ?)
    ");

    $stmt_items->bind_param(
        "iiidd",
        $sale_id,
        $product_id,
        $qty,
        $price,
        $subtotal
    );

    $stmt_items->execute();

    // Update stock
    $stmt_stock = $conn->prepare("
        UPDATE products 
        SET quantity = quantity - ? 
        WHERE id = ?
    ");

    $stmt_stock->bind_param("ii", $qty, $product_id);
    $stmt_stock->execute();
}

/* =========================
   CLEAR CART
========================= */
$_SESSION['cart'] = [];

/* =========================
   RETURN RESPONSE
========================= */
echo json_encode([
    'success' => true,
    'sale_id' => $sale_id
]);

exit();
?>