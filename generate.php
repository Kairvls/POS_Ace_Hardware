<?php
echo "ADMIN HASH:<br>";
echo password_hash("admin123", PASSWORD_DEFAULT);
echo "<br><br>";

echo "CASHIER HASH:<br>";
echo password_hash("cashier123", PASSWORD_DEFAULT);
?>