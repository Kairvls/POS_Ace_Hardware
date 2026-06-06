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

$size = mysqli_real_escape_string(

    $conn,

    trim($_POST['size'] ?? '')

);

$unit = mysqli_real_escape_string(

    $conn,

    trim($_POST['unit'] ?? '')

);

$reorder_level = intval(
    $_POST['reorder_level'] ?? 0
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

$currentSize = trim($current['size']);
$currentUnit = trim($current['unit']);
$currentReorderLevel = intval($current['reorder_level']);

/* =========================================
   CHANGE DETECTION
========================================= */

$hasSizeChanged =
    $size !== $currentSize;

$hasUnitChanged =
    $unit !== $currentUnit;

$hasQuantityAdded =
    $add_quantity > 0;

$hasReorderChanged =
    $reorder_level !== $currentReorderLevel;

/* =========================================
   NO CHANGES
========================================= */

if(

    !$hasSizeChanged &&
    !$hasUnitChanged &&
    !$hasQuantityAdded &&
    !$hasReorderChanged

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

/* =========================================
   UPDATE INVENTORY
========================================= */

$update = mysqli_query($conn, "

    UPDATE inventory_restock

    SET

        quantity = quantity + $safeQuantity,
        size = '$size',
        unit = '$unit',
        reorder_level = '$reorder_level'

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
        : 'Inventory details updated successfully'

]);
?>

