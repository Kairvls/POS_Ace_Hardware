<?php
session_start();
require_once "../config/database.php";
/** @var mysqli $conn */

/* =========================================
   CREATE CART IF NOT EXISTS
========================================= */
if(!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

/* =========================================
   ADD TO CART
========================================= */
if(isset($_POST['inventory_id'], $_POST['quantity'])){

    // -------------------------------------
    // GET INPUTS
    // -------------------------------------
    $inventory_id = intval($_POST['inventory_id']);
    $quantity = intval($_POST['quantity']);

    // -------------------------------------
    // FETCH inventory_restock + PRODUCT INFO
    // inventory_restock now stores:
    // quantity
    // barcode
    // size
    // unit
    // -------------------------------------
    
    $query = mysqli_query($conn, "

        SELECT

            inventory_restock.id AS inventory_id,

            inventory_restock.quantity AS stock,

            inventory_restock.barcode,

            inventory_restock.size,

            inventory_restock.unit,

            inventory_restock.price,

            products.id AS product_id,

            products.product_name

        FROM inventory_restock

        INNER JOIN products
        ON inventory_restock.product_id = products.id

        WHERE inventory_restock.id = $inventory_id

        LIMIT 1

    ");



    $item = mysqli_fetch_assoc($query);

    // -------------------------------------
    // CHECK IF PRODUCT EXISTS
    // -------------------------------------
    if($item){

        // ---------------------------------
        // PREVENT EXCEEDING STOCK
        // ---------------------------------
        if($quantity > $item['stock']){

            $_SESSION['error'] = "Not enough stock";

            header("Location: pos.php");
            exit();
        }

        // ---------------------------------
        // ADD ITEM TO CART
        // ---------------------------------
        array_unshift($_SESSION['cart'], [

            // inventory_restock reference
            'inventory_id' => $item['inventory_id'],

            // product reference
            'product_id' => $item['product_id'],

            // product details
            'name' => $item['product_name'],
            'price' => $item['price'],

            // inventory_restock details
            'barcode' => $item['barcode'],
            'size' => $item['size'],
            'unit' => $item['unit'],

            // cart quantity
            'quantity' => $quantity

        ]);
    }
}

/* =========================================
   REDIRECT BACK
========================================= */
header("Location: pos.php?added=1");
exit;
?>