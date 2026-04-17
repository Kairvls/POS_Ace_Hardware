<?php
require_once "../../config/database.php";

mysqli_query($conn, "UPDATE notifications SET is_read = 1");

echo json_encode(["success" => true]);
?>