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
   SCAN BARCODE
========================================= */
if(isset($_POST['barcode'])){

    // -------------------------------------
    // SANITIZE BARCODE
    // -------------------------------------
    $barcode = trim($_POST['barcode']);

    $barcode = preg_replace('/[^A-Za-z0-9\-]/', '', $barcode);

    $barcode = mysqli_real_escape_string($conn, $barcode);

    file_put_contents(
        "scan_log.txt",
        "\nSCANNED: " . $barcode,
        FILE_APPEND
    );

    // -------------------------------------
    // FETCH INVENTORY + PRODUCT INFO
    // barcode now belongs to inventory
    // -------------------------------------
    $query = mysqli_query($conn, "

    SELECT

        inventory_restock.id AS inventory_id,

        inventory_restock.barcode,
        inventory_restock.quantity AS stock,
        inventory_restock.size,
        inventory_restock.unit,
        inventory_restock.price,

        products.id AS product_id,
        products.product_name

    FROM inventory_restock

    INNER JOIN products
    ON inventory_restock.product_id = products.id

    WHERE
    REPLACE(
        REPLACE(
            UPPER(inventory_restock.barcode),
            '-',
            ''
        ),
        ' ',
        ''
    )
    LIKE CONCAT(
        '%',
        REPLACE(
            REPLACE(
                UPPER('$barcode'),
                '-',
                ''
            ),
            ' ',
            ''
        ),
        '%'
    )

    LIMIT 1

    ");

    $product = mysqli_fetch_assoc($query);

    /* =====================================
       PRODUCT NOT FOUND
    ===================================== */
    if(!$product){

        echo json_encode([
            'error' => 'Product not found'
        ]);

        exit;
    }

    /* =====================================
       CHECK IF ALREADY IN CART
    ===================================== */
    $found = false;

    foreach($_SESSION['cart'] as &$item){

        // match inventory item
        if($item['inventory_id'] == $product['inventory_id']){

            // prevent exceeding stock
            if($item['quantity'] < $product['stock']){

                $item['quantity'] += 1;
            }

            $found = true;

            break;
        }
    }

    /* =====================================
       ADD NEW ITEM TO CART
    ===================================== */
    if(!$found){

        // prevent adding zero stock
        if($product['stock'] <= 0){

            echo json_encode([
                'error' => 'Out of stock'
            ]);

            exit;
        }

        array_unshift($_SESSION['cart'], [

            // inventory reference
            'inventory_id' => $product['inventory_id'],

            // product reference
            'product_id' => $product['product_id'],

            // product details
            'name' => $product['product_name'],
            'price' => $product['price'],

            // inventory details
            'barcode' => $product['barcode'],
            'size' => $product['size'],
            'unit' => $product['unit'],

            // quantity
            'quantity' => 1
        ]);
    }

    /* =====================================
       SUCCESS RESPONSE
    ===================================== */
    echo json_encode([
        'success' => true
    ]);
}
?>