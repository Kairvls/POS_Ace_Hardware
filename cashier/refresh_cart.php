<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$total = 0;
ob_start();

$cartItems = array_reverse($_SESSION['cart'], true);

if (count($cartItems) > 0) {

    echo "<table>";
    echo "<thead>
            <tr>
                <th>Product</th>
                <th>Qty</th>
                <th>Subtotal</th>
                <th>Action</th>
            </tr>
          </thead><tbody>";

    foreach ($cartItems as $index => $item) {

        $subtotal = $item['price'] * $item['quantity'];
        $total += $subtotal;

        echo "<tr>

            <td>" . htmlspecialchars($item['name']) .

                (!empty($item['size']) && !empty($item['unit'])

                    ? " (" . htmlspecialchars($item['size']) . " " . htmlspecialchars($item['unit']) . ")"

                    : "") .

            "</td>

            <td style='display:flex;align-items:center;gap:10px'>

                <button
                    type='button'
                    onclick='changeQty(" . $index . ", -1)'
                >
                    -
                </button>

                <span id='qty-" . $index . "'>

                    " . $item['quantity'] . "

                </span>

                <button
                    type='button'
                    onclick='changeQty(" . $index . ", 1)'
                >
                    +
                </button>

            </td>

            <td>

                ₱ " . number_format($subtotal,2) . "

            </td>

            <td>

                <button
                    class='btn-red'
                    type='button'
                    onclick='removeItem(" . $index . ")'
                >
                    Remove
                </button>

            </td>

        </tr>";
    }

    echo "</tbody></table>";

} else {
    echo "<p style='color:#6b7280;'>Cart is empty.</p>";
}

$html = ob_get_clean();

echo json_encode([
    "html" => $html,
    "total" => number_format($total, 2)
]);