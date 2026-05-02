<?php
$host = "localhost";
$user = "root";
$password = "kent12345678";
$database = "acehardware";

$conn = mysqli_connect($host, $user, $password, $database);

if (!$conn) {
    die("Database Connection Failed: " . mysqli_connect_error());
}
?>
