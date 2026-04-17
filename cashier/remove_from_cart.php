<?php
session_start();

if(isset($_POST['index']) && isset($_SESSION['cart'][$_POST['index']])){
    // Remove the item at that index
    unset($_SESSION['cart'][$_POST['index']]);
    // Reindex array so indexes stay continuous
    $_SESSION['cart'] = array_values($_SESSION['cart']);
}

header("Location: pos.php");
exit();