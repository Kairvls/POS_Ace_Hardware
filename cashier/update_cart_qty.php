<?php
session_start();
require_once "../config/database.php";
/** @var mysqli $conn */

/* =========================================
   GET REQUEST DATA
========================================= */
$index = $_POST['index'];
$change = $_POST['change'];

/* =========================================
   CHECK IF CART ITEM EXISTS
========================================= */
if(!isset($_SESSION['cart'][$index])){

    echo json_encode([
        "success" => false,
        "message" => "Cart item not found"
    ]);

    exit;
}

/* =========================================
   GET CART ITEM
========================================= */
$item = $_SESSION['cart'][$index];

$inventory_id = $_SESSION['cart'][$index]['inventory_id'];

/* =========================================
   GET REAL STOCK FROM INVENTORY
========================================= */
$query = mysqli_query($conn, "
    SELECT quantity
    FROM inventory_restock
    WHERE id = '$inventory_id'
    LIMIT 1
");

$row = mysqli_fetch_assoc($query);

/* =========================================
   CHECK IF INVENTORY EXISTS
========================================= */
if(!$row){

    echo json_encode([
        "success" => false,
        "message" => "Inventory item not found"
    ]);

    exit;
}

$stock = $row['quantity'];

/* =========================================
   COMPUTE NEW QUANTITY
========================================= */
$currentQty = $_SESSION['cart'][$index]['quantity'];

$newQty = $currentQty + $change;

/* =========================================
   PREVENT EXCEEDING STOCK
========================================= */
if($newQty > $stock){

    echo json_encode([
        "success" => false,
        "message" => "Not enough stock"
    ]);

    exit;
}

/* =========================================
   REMOVE ITEM IF ZERO
========================================= */
if($newQty <= 0 || $change == -999){

    unset($_SESSION['cart'][$index]);

    // Reindex array
    $_SESSION['cart'] = array_values($_SESSION['cart']);

} else {

    $_SESSION['cart'][$index]['quantity'] = $newQty;
}

/* =========================================
   SUCCESS RESPONSE
========================================= */
echo json_encode([
    "success" => true
]);
?>