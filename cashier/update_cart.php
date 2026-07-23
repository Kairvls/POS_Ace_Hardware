<?php
session_start();

$id = $_POST['id'];
$action = $_POST['action'];

foreach($_SESSION['cart'] as $index => $item){
    if($item['inventory_id'] == $id){

        if($action == "add"){
            $_SESSION['cart'][$index]['quantity']++;
        }

        if($action == "minus"){
            $_SESSION['cart'][$index]['quantity']--;

            if($_SESSION['cart'][$index]['quantity'] <= 0){
                unset($_SESSION['cart'][$index]);
            }
        }

        break;
    }
}

$_SESSION['cart'] = array_values($_SESSION['cart']);

echo json_encode(["success"=>true]);