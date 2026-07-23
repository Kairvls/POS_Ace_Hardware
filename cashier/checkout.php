<?php
session_start();
require_once "../config/database.php";
/** @var mysqli $conn */

/* =========================
   CHECK CART
========================= */
if(!isset($_SESSION['cart']) || empty($_SESSION['cart'])){
    echo json_encode(['error' => 'Cart is empty']);
    exit();
}

/* =========================
   INPUTS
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
    $qty = $item['quantity'] ?? 0;

    $total += ($price * $qty);
}

if($total <= 0){
    echo json_encode(['error' => 'Invalid total']);
    exit();
}

/* =========================
   PAYMENT VALIDATION
========================= */
if($payment < $total){

    echo json_encode([
        'error' => 'Insufficient payment'
    ]);

    exit();
}

$change = $payment - $total;

/* =========================
   INSERT SALE
========================= */
$stmt = $conn->prepare("
    INSERT INTO sales
    (
        cashier_id,
        total_amount,
        payment,
        change_amount,
        payment_method,
        created_at
    )
    VALUES (?, ?, ?, ?, ?, NOW())
");

// =====================================
// GET CASHIER ID
// =====================================

$username = $_SESSION['username'];

$getCashier = mysqli_query($conn, "

    SELECT id

    FROM users

    WHERE username = '$username'

    LIMIT 1

");

$cashier = mysqli_fetch_assoc($getCashier);

$cashier_id = $cashier['id'];

// =====================================
// INSERT SALE
// =====================================

$stmt->bind_param(
    "iddds",
    $cashier_id,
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

    // -------------------------------------
    // GET CART DATA
    // -------------------------------------
    $inventory_id = $item['inventory_id'];

    $product_id = $item['product_id'];

    $price = $item['price'];

    $qty = $item['quantity'];

    $subtotal = $price * $qty;

    /* =====================================
       INSERT SALE ITEMS
    ===================================== */
    $stmt_items = $conn->prepare("
        INSERT INTO sale_items
        (
            sale_id,
            product_id,
            inventory_item_id,
            quantity,
            price_at_sale,
            subtotal
        )
        VALUES (?, ?, ?, ?, ?, ?)
    ");

    $stmt_items->bind_param(
        "iiiidd",
        $sale_id,
        $product_id,
        $inventory_id,
        $qty,
        $price,
        $subtotal
    );

    $stmt_items->execute();

    /* =====================================
       DEDUCT INVENTORY STOCK
    ===================================== */
    $stmt_stock = $conn->prepare("
        UPDATE inventory_restock
        SET quantity = quantity - ?
        WHERE id = ?
    ");

    $stmt_stock->bind_param(
        "ii",
        $qty,
        $inventory_id
    );

    $stmt_stock->execute();

    /* =====================================
       STOCK MOVEMENT LOG
    ===================================== */
    $movement = $conn->prepare("
        INSERT INTO stock_movements
        (
            inventory_item_id,
            movement_type,
            quantity,
            reference_id
        )
        VALUES (?, 'sale', ?, ?)
    ");

    $negative_qty = -$qty;

    $movement->bind_param(
        "iii",
        $inventory_id,
        $negative_qty,
        $sale_id
    );

    $movement->execute();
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