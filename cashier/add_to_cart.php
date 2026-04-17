<?php
session_start();
require_once "../config/database.php";

if(!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if(isset($_POST['product_id'], $_POST['quantity'])){
    $product_id = $_POST['product_id'];
    $quantity = intval($_POST['quantity']);

    // Fetch product info from DB
    $result = mysqli_query($conn, "SELECT * FROM products WHERE id = $product_id");
    $product = mysqli_fetch_assoc($result);

    if($product){
        // Add to cart
        $_SESSION['cart'][] = [
            'id' => $product['id'],
            'name' => $product['product_name'],  // Use product_name
            'price' => $product['price'],
            'quantity' => $quantity,
            'size' => $product['size'] ?? '',   // handle nulls
            'unit' => $product['unit'] ?? ''
        ];
    }
}

header("Location: pos.php?added=1");
exit;
?>