<?php

require_once "../../config/database.php";

/** @var mysqli $conn */

if(!isset($_GET['id'])){

    exit("Missing ID");

}

$id = (int)$_GET['id'];

/* =========================
   DELETE INVENTORY ITEM
========================= */

$delete = mysqli_query($conn, "

    DELETE FROM inventory_restock

    WHERE id = $id

");

if($delete){

    echo "Deleted";

} else {

    echo "Database delete failed";

}

