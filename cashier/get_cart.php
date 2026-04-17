<?php
session_start();

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$total = 0;

$html = "";

if (count($_SESSION['cart']) > 0) {
    $html .= "<table>
        <thead>
            <tr>
                <th>Product</th>
                <th>Qty</th>
                <th>Subtotal</th>
            </tr>
        </thead>
        <tbody>";

    foreach ($_SESSION['cart'] as $item) {
        $subtotal = $item['price'] * $item['quantity'];
        $total += $subtotal;

        $html .= "<tr>
            <td>{$item['name']}</td>
            <td>{$item['quantity']}</td>
            <td>₱ " . number_format($subtotal, 2) . "</td>
        </tr>";
    }

    $html .= "</tbody></table>";
} else {
    $html .= "<p>Cart is empty</p>";
}

echo json_encode([
    "html" => $html,
    "total" => number_format($total, 2)
]);