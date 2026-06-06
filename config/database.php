<?php
$host = "localhost";
$user = "root";
$password = "kaisuan";
$database = "hardware_pos_system";

$conn = mysqli_connect($host, $user, $password, $database);

if (!$conn) {
    die("Database Connection Failed: " . mysqli_connect_error());
}
?>
