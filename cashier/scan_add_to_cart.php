<?php
session_start();
require_once "../config/database.php";

if(!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if(isset($_POST['barcode'])){

    $barcode = mysqli_real_escape_string($conn, $_POST['barcode']);

    $result = mysqli_query($conn, "SELECT * FROM products WHERE barcode='$barcode' LIMIT 1");
    $product = mysqli_fetch_assoc($result);

    if(!$product){
        echo json_encode(['error' => 'Product not found']);
        exit;
    }

    $found = false;

    // 🔥 AUTO INCREMENT IF EXISTS
    foreach($_SESSION['cart'] as &$item){
        if($item['id'] == $product['id']){
            $item['quantity'] += 1;
            $found = true;
            break;
        }
    }

    // 🔥 ADD NEW IF NOT EXISTS
    // 🔥 ADD NEW IF NOT EXISTS (TOP OF STACK)
    if(!$found){
        array_unshift($_SESSION['cart'], [
            'id' => $product['id'],
            'name' => $product['product_name'],
            'price' => $product['price'],
            'quantity' => 1,
            'size' => $product['size'] ?? '',
            'unit' => $product['unit'] ?? ''
        ]);
    }

    echo json_encode(['success' => true]);
}
?>