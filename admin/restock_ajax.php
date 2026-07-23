<?php

session_start();
require_once "../config/database.php";

/** @var mysqli $conn */

header('Content-Type: application/json');

/* =========================================
   AUTH CHECK
========================================= */

if(

    !isset($_SESSION['role']) ||
    $_SESSION['role'] != 'admin'

){

    echo json_encode([

        'success' => false,
        'error' => 'Unauthorized'

    ]);

    exit();
}

/* =========================================
   REQUIRED CHECK
========================================= */

if(!isset($_POST['inventory_id'])){

    echo json_encode([

        'success' => false,
        'error' => 'Missing inventory ID'

    ]);

    exit();
}

/* =========================================
   GET INPUTS
========================================= */

$inventory_id = intval(
    $_POST['inventory_id']
);

$add_quantity = intval(
    $_POST['add_quantity'] ?? 0
);

$expiry_date = mysqli_real_escape_string(

    $conn,

    trim($_POST['expiry_date'] ?? '')

);

/* =========================================
   CHECK INVENTORY EXISTS
========================================= */

$check = mysqli_query($conn, "

    SELECT *

    FROM inventory_restock

    WHERE id = $inventory_id

    LIMIT 1

");

if(mysqli_num_rows($check) <= 0){

    echo json_encode([

        'success' => false,
        'error' => 'Inventory item not found'

    ]);

    exit();
}

/* =========================================
   GET CURRENT DATA
========================================= */

$current = mysqli_fetch_assoc($check);

/* =========================================
   CHANGE DETECTION
========================================= */

$hasQuantityAdded =
    $add_quantity > 0;

$hasExpiryChanged =
    trim($expiry_date) !== trim($current['expiry_date'] ?? '');

/* =========================================
   NO CHANGES
========================================= */

if(

    !$hasQuantityAdded &&
    !$hasExpiryChanged

){

    echo json_encode([

        'success' => false,
        'error' => 'No changes made'

    ]);

    exit();
}

/* =========================================
   SAFE QUANTITY
========================================= */

$safeQuantity = max(0, $add_quantity);

$expiryValue =
    $expiry_date !== ''
        ? "'$expiry_date'"
        : 'NULL';

/* =========================================
   UPDATE INVENTORY
========================================= */

$update = mysqli_query($conn, "

    UPDATE inventory_restock

    SET

        quantity = quantity + $safeQuantity,
        expiry_date = $expiryValue

    WHERE id = $inventory_id

");

/* =========================================
   UPDATE FAILED
========================================= */

if(!$update){

    echo json_encode([

        'success' => false,
        'error' => 'Database update failed'

    ]);

    exit();
}

/* =========================================
   GET UPDATED STOCK
========================================= */

$result = mysqli_query($conn, "

    SELECT quantity

    FROM inventory_restock

    WHERE id = $inventory_id

");

$row = mysqli_fetch_assoc($result);

/* =========================================
   SUCCESS RESPONSE
========================================= */

echo json_encode([

    'success' => true,

    'new_stock' => $row['quantity'],

    'message' => $hasQuantityAdded
        ? 'Stock updated successfully'
        : 'Expiry date updated successfully'

]);
?>

