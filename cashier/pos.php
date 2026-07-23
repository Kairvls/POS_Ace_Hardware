<?php
session_start();
require_once "../config/database.php";

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'cashier'){
    header("Location: ../login.php");
    exit();
}

// Fetch products
$products = mysqli_query($conn, "SELECT * FROM products WHERE quantity > 0");
?>

<!DOCTYPE html>
<html>
<head>
    <title>POS System</title>
    <?php include 'header.php'; ?>
    <style>
        /* ================= POS LAYOUT ================= */
        * {
            box-sizing: border-box;
        }

        body {
            background: #f3f4f6;
            font-family: 'Segoe UI', sans-serif;
            margin: 0;
            display: flex;
        }
        /* ================= LAYOUT ================= */
        .content {
            margin-left: 260px;
            padding: 30px;
            min-height: 100vh;
            width: calc(100% - 260px);
            transition: all 0.3s ease;
        }

        /* COLLAPSED MODE */
        body.sidebar-collapsed .content {
            margin-left: 80px;
            width: calc(100% - 80px);
        }

        /* POS WRAPPER RESPONSIVE FIX */
        .pos-wrapper {
            display: flex;
            gap: 20px;
            transition: all 0.3s ease;
        }

        /* Make it adapt better */
        body.sidebar-collapsed .pos-wrapper {
            gap: 15px;
        }

        h2 {
            font-size: 22px;
            font-weight: 700;
            color: #111827;
            margin-bottom: 15px;
        }

        /* ================= POS WRAPPER ================= */
        .pos-wrapper {
            display: flex;
            gap: 20px;
        }

        /* ================= PRODUCTS ================= */
        .products-section {
            flex: 7;
            background: #ffffff;
            padding: 20px;
            border-radius: 16px;
            box-shadow: 0 6px 18px rgba(0,0,0,0.06);
            display: flex;
            flex-direction: column;
        }

        .section-title {
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 12px;
            color: #111827;
        }

        /* SEARCH */
        #barcodes {
            padding: 12px 14px;
            border-radius: 10px;
            border: 1px solid #e5e7eb;
            margin-bottom: 15px;
            outline: none;
            transition: 0.2s;
        }

        #barcodes:focus {
            border-color: #ef4444;
            box-shadow: 0 0 0 3px rgba(239,68,68,0.15);
        }

        /* SCANNER BUTTON */
        #openScanner {
            background: transparent;
            color: #111827;
            border: 1px solid black;
            padding: 12px 14px;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 500;
            margin-bottom: 10px;
            transition: 0.2s;
            text-align: center;
        }

        #openScanner:hover {
            background: #1f2937;
            color: white;
        }

        /* TABLE WRAPPER */
        .products-table-wrapper {
            flex: 1;
            overflow-y: auto;
            border-radius: 10px;
        }

        /* TABLE */
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }

        th {
            position: sticky;
            top: 0;
            background: #f9fafb;
            padding: 12px;
            text-align: left;
            font-size: 12px;
            text-transform: uppercase;
            color: #6b7280;
            border-bottom: 1px solid #e5e7eb;
        }

        td {
            padding: 12px;
            border-bottom: 1px solid #f3f4f6;
        }

        tr:hover {
            background: #f9fafb;
        }

        /* ADD BUTTON */
        button {
            background: #111827;
            color: white;
            border: none;
            padding: 7px 12px;
            border-radius: 8px;
            cursor: pointer;
            transition: 0.2s;
            font-size: 13px;
        }

        button:hover {
            background: gray;
        }

        /* ================= CART ================= */
        .cart-section {
            flex: 3;
            background: #ffffff;
            padding: 20px;
            border-radius: 16px;
            box-shadow: 0 6px 18px rgba(0,0,0,0.06);
            display: flex;
            flex-direction: column;
            height: 85vh;
        }

        .cart-table-wrapper {
            flex: 1;
            overflow-y: auto;
        }

        /* CART TOTAL */
        .cart-total {
            background: #f3f4f6;
            padding: 15px;
            border-radius: 8px;
            margin-top: 15px;
            font-weight: 600;
            font-size: 16px;
            margin-bottom: 8px;
        }


        /* CHECKOUT */
        /* dropdown */
        #payment_method {
            width: 100%;
            padding: 10px;
            margin-bottom: 10px;
            border-radius: 10px;
            border: 1px solid #ddd;
            font-size: 14px;
        }

        /* focus */
        #payment_method:focus {
            cursor: pointer;
            border-color: #dc2626;
            box-shadow: 0 0 0 2px rgba(220,38,38,0.2);
        }

        #payment_method {
            background: #f9fafb;
        }
        
        .checkout-box input {
            width: 100%;
            padding: 12px;
            border-radius: 10px;
            border: 2px solid #e5e7eb;
            margin-bottom: 10px;
        }

        .checkout-box button {
            width: 100%;
            margin-top: 8px;
            background: #059669;
            border: 1px solid #10b981;
            font-size: 16px;
            height: 40px;
            color: white;
        }

        .checkout-box button:hover {
            background: #047857;
            color: white;
        }

        /* CLEAR CART */
        .clear-cart {
            margin-top: 10px;
            text-align: center;
            padding: 8px;
            border-radius: 10px;
            border: 1px solid #ef4444;
            color: #ef4444;
            font-weight: 500;
            text-decoration: none;
            transition: 0.2s;
        }

        .clear-cart:hover {
            background: #BF0A0A;
            color: white;
        }

        /* REMOVE BUTTON */
        .remove:hover {
            background: #1d4ed8;
        }

        #scanner-container {
            /*width: 100%;
            /*max-width: 600px;   /* control overall box size */
            margin: 10px auto;
        }

        #scanner {
            /*width: 100%;
            height: 350px;      /* 🔥 THIS controls camera height */
            height: 350px;
            overflow: hidden;
            border-radius: 12px;
            border: 2px solid #ddd;
            position: relative;
        }

        /* 🔥 GREEN LASER LINE */
        .scanner-laser {
            position: absolute;
            width: 100%;
            height: 2px;
            background: #00ff6a;
            box-shadow: 0 0 12px #00ff6a;
            top: 0;
            animation: scanMove 2s linear infinite;
            z-index: 999;
        }

        .btn-red {
            background: #BF0A0A;
            padding: 8px 8px;
            font-size: 12px;
            color: #fff;
            border-radius: 6px;
            transition: 0.2s ease;
        }

        /* HOVER EFFECT */
        .btn-red:hover {
            background: #8f0808; /* darker red */
            transform: scale(1.05);
        }

        .product-img {
            width: 80px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        /* ANIMATION */
        @keyframes scanMove {
            0% { top: 0; }
            50% { top: 100%; }
            100% { top: 0; }
        }
    </style>
</head>
<body class="sidebar-expanded">

<?php include 'sidebar.php'; ?>
    <div class="content">
        <h2 style="margin-bottom:15px;">🧾Cashier POS</h2>

        <div class="pos-wrapper">

            <!-- ================= PRODUCTS ================= -->
            <div class="products-section">
                <div class="section-title">Products</div>

                <button id="openScanner" style="margin-bottom:10px;">
                    📷 Scan Barcode
                </button>

                <div id="scanner-container" style="display:none; position:relative;">
                    <div id="scanner" ></div>
                    <button id="closeScanner" style="margin-top:10px;">Close</button>
                </div>
                

                <input type="text" id="barcodes" placeholder="Search product name, barcode, stock..." autofocus>

                <div class="products-table-wrapper" style="max-height:70vh; overflow-y:auto;">
                    
                    <table>
                        <thead>
                            <tr>
                                <th>Image</th>
                                <th>Name</th>
                                <th>Barcode</th>
                                <th>Price</th>
                                <th>Stock</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($row = mysqli_fetch_assoc($products)) { ?>
                                <tr data-barcode="<?php echo $row['barcode'] ?? ''; ?>">
                                    <td>
                                    <?php if(!empty($row['image'])): ?>
                                        <img src="../admin/<?= $row['image'] ?>" class="product-img">
                                    <?php else: ?>
                                        <img src="../admin/uploads/default.png" class="product-img">
                                    <?php endif; ?>
                                    </td>
                                    <td><?= $row['product_name']; if(!empty($row['size']) && !empty($row['unit'])){ echo " (" . $row['size'] . " " . $row['unit'] . ")"; } ?></td>
                                    <td><?php echo $row['barcode']; ?></td>
                                    <td>₱ <?php echo number_format($row['price'],2); ?></td>
                                    <td><?php echo $row['quantity']; ?></td>
                                    <td>
                                        <form method="POST" action="add_to_cart.php">
                                            <input type="hidden" name="product_id" value="<?php echo $row['id']; ?>">
                                            <input type="number" name="quantity" value="1" min="1" max="<?php echo $row['quantity']; ?>" style="width:60px;">
                                            <button type="submit">Add</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- ================= CART ================= -->
            <div class="cart-section">
                <div class="section-title">Cart</div>

                <div class="cart-table-wrapper" style="flex:1; overflow-y:auto;">
                    <?php
                        if(!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
                        $total = 0;

                        // 🔥 STACK ORDER (NEWEST ON TOP)
                        $cartItems = array_reverse($_SESSION['cart'], true);

                        if(count($cartItems) > 0){
                            echo "<table>";
                            echo "<thead>
                                    <tr>
                                        <th>Product</th>
                                        <th>Qty</th>
                                        <th>Subtotal</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>";

                            foreach($cartItems as $index => $item){
                                $subtotal = $item['price'] * $item['quantity'];
                                $total += $subtotal;

                                echo "<tr>
                                        <td>" . htmlspecialchars($item['name']) . 
                                            (!empty($item['size']) && !empty($item['unit']) 
                                                ? " (" . htmlspecialchars($item['size']) . " " . htmlspecialchars($item['unit']) . ")" 
                                                : "") . 
                                        "</td>

                                        <td style='display:flex;align-items:center;gap:10px'>
                                            <button type='button' onclick='changeQty($index, -1)'>-</button>
                                            <span id='qty-$index'>{$item['quantity']}</span>
                                            <button type='button' onclick='changeQty($index, 1)'>+</button>
                                        </td>

                                        <td>₱ ".number_format($subtotal,2)."</td>

                                        <td>
                                            <button class='btn-red' type='button' onclick='removeItem($index)'>
                                                Remove
                                            </button>
                                        </td>
                                    </tr>";
                            }

                            echo "</tbody></table>";
                        } else {
                            echo "<p style='color:#6b7280;'>Cart is empty.</p>";
                        }
                        ?>
                </div>

                <div class="cart-total">
                    Total: ₱ <?php echo number_format($total,2); ?>
                </div>

                <div class="checkout-box">
                    <form id="checkoutForm">
                        <!-- MODE OF PAYMENT -->
                                <select name="payment_method" id="payment_method" required>
                                    <option value="">Select Payment Method</option>
                                    <option value="cash" selected>💵 Cash</option>
                                    <option value="gcash">📱 GCash</option>
                                    <option value="paymaya">📲 PayMaya / Maya</option>
                                    <option value="bdo">🏦 BDO</option>
                                    <option value="pnb">🏦 PNB</option>
                                </select>
                        <input type="number" name="payment" id="payment" placeholder="Enter payment" required>
                        <button type="submit" style="width:100%;">Checkout</button>
                    </form>
                </div>

                <a href="clear_cart.php" class="clear-cart">Clear Cart</a>
            </div>
        </div>
    </div>

<script>
    const checkoutForm = document.getElementById('checkoutForm');

    checkoutForm.addEventListener('submit', function(e){
        e.preventDefault(); // prevent normal form submission

        const formData = new FormData(checkoutForm);

        fetch('checkout.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if(data.error){
                alert(data.error);
                return;
            }
            // Open receipt in new tab
            window.open('receipt.php?sale_id=' + data.sale_id, '_blank');
            // Reload POS page to clear cart
            window.location.reload();
        })
        .catch(err => {
            alert('Checkout failed. Try again.');
            console.error(err);
        });
    });
</script>

<script>
    const input = document.getElementById('barcodes');
    const rows = document.querySelectorAll('.products-section tbody tr');

    // Function to filter table
    function filterTable() {
        const filter = input.value.toLowerCase().trim();

        rows.forEach(row => {
            const nameCell = row.cells[0].textContent.toLowerCase();
            const barcodeCell = row.dataset.barcode ? row.dataset.barcode.toLowerCase() : '';

            if (
                filter === '' ||
                nameCell.includes(filter) ||
                barcodeCell.includes(filter)
            ) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }

    // 🔥 THIS is the important part
    input.addEventListener('input', filterTable);
</script>


<script src="https://cdnjs.cloudflare.com/ajax/libs/quagga/0.12.1/quagga.min.js"></script>

<script>
const openScanner = document.getElementById("openScanner");
const closeScanner = document.getElementById("closeScanner");
const scannerContainer = document.getElementById("scanner-container");
const scannerTarget = document.querySelector("#scanner");

let scannerRunning = false;
let lastScan = null;
let scanCooldown = false;

// 🔥 BARCODE GUN BUFFER
let barcodeBuffer = "";
let lastKeyTime = Date.now();

/* =========================
   OPEN CAMERA
========================= */
openScanner.addEventListener("click", function () {
    scannerContainer.style.display = "block";

    if (scannerRunning) return;

    // wait for camera to load then inject laser
    setTimeout(() => {
        const scanner = document.getElementById("scanner");

        // avoid duplicate laser
        if (!document.querySelector(".scanner-laser")) {
            const laser = document.createElement("div");
            laser.classList.add("scanner-laser");
            scanner.appendChild(laser);
        }

    }, 500);

    Quagga.init({
        inputStream: {
            name: "Live",
            type: "LiveStream",
            target: scannerTarget,
            constraints: {
                facingMode: "environment"
            }
        },
        decoder: {
            readers: [
                "code_128_reader" // 🔥 IMPORTANT (your format)
            ]
        },
        locate: true
    }, function (err) {
        if (err) {
            console.error(err);
            alert("Camera error");
            return;
        }

        Quagga.start();
        scannerRunning = true;
    });
});

Quagga.onProcessed(function () {
    const video = document.querySelector("#scanner video");

    if (video) {
        video.style.width = "100%";
        video.style.height = "100%";
        video.style.objectFit = "cover"; // IMPORTANT for clean POS look
        video.style.borderRadius = "12px";
    }
});

/* =========================
   CAMERA SCAN DETECT
========================= */
Quagga.onDetected(function(result){
    const code = result.codeResult.code;
    

    // 🔥 prevent duplicate fast scans
    if(scanCooldown || code === lastScan) return;

    lastScan = code;
    scanCooldown = true;

    processScan(code);

    setTimeout(() => {
        scanCooldown = false;
    }, 100);

    
});

/* =========================
   PROCESS SCAN (REUSABLE)
========================= */
function processScan(code){
    fetch('scan_add_to_cart.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'barcode=' + encodeURIComponent(code)
    })
    .then(res => res.json())
    .then(data => {
        if(data.success){
            playBeep();
            updateCartUI();
        } else {
            console.log(data.error);
        }
    })
    .catch(err => console.error("Scan error:", err));
}

/* =========================
   STOP SCANNER
========================= */
function stopScanner() {
    if (scannerRunning) {
        Quagga.stop();
        scannerRunning = false;
    }
    scannerContainer.style.display = "none";
}

closeScanner.addEventListener("click", stopScanner);

/* =========================
   FAST CART UPDATE (NO RELOAD)
========================= */
function updateCartUI(){
    fetch('refresh_cart.php')
    .then(res => res.json())
    .then(data => {
        console.log(data.html); // 👈 CHECK THIS

        const wrapper = document.querySelector('.cart-table-wrapper');
        wrapper.innerHTML = data.html;

        // re-focus barcode input after update
        const input = document.getElementById("barcodes");
        if(input) input.focus();
        document.querySelector('.cart-total').innerHTML = "Total: ₱ " + data.total;
    });
}

// =====================
    // IMAGE PREVIEW (ADD)
    // =====================
    const addImageInput = document.getElementById('add_image');
    const addCurrentImage = document.getElementById('addCurrentImage');

    addImageInput.addEventListener('change', function() {
        const file = this.files[0];
        if(file){
            const reader = new FileReader();
            reader.onload = e => addCurrentImage.src = e.target.result;
            reader.readAsDataURL(file);
        } else {
            addCurrentImage.src = 'uploads';
        }
    });

/* =========================
   KEYBOARD / USB SCANNER SUPPORT
========================= */
document.addEventListener("keydown", function(e){

    const currentTime = Date.now();

    // reset buffer if typing is slow (human typing)
    if(currentTime - lastKeyTime > 100){
        barcodeBuffer = "";
    }

    lastKeyTime = currentTime;

    // ignore special keys except Enter
    if(e.key.length > 1 && e.key !== "Enter") return;

    if(e.key === "Enter"){
        if(barcodeBuffer.length > 3){
            processScan(barcodeBuffer);
        }
        barcodeBuffer = "";
    } else {
        barcodeBuffer += e.key;
    }
});

/* =========================
   SOUND + VISUAL FEEDBACK
========================= */
function playBeep(){
    let beep = new Audio("https://www.soundjay.com/button/beep-07.wav");
    beep.play();

    // flash effect
    document.body.style.background = "#d1fae5";
    setTimeout(() => document.body.style.background = "", 80);
}

/* =========================
   ALWAYS READY INPUT (POS FEEL)
========================= */
setInterval(() => {
    const input = document.getElementById("barcode");
    if(input) input.focus();
}, 300);

function changeQty(index, change){
    fetch('update_cart_qty.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'index=' + index + '&change=' + change
    })
    .then(res => res.json())
    .then(data => {
        if(data.success){
            updateCartUI();
            playBeep(); // optional 🔥 POS feel
        }
    });
}

function removeItem(index){
    fetch('update_cart_qty.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'index=' + index + '&change=-999'
    })
    .then(()=> updateCartUI());
}

</script>

<script>
const sidebar = document.querySelector('.sidebar');
const toggleBtn = document.getElementById('toggleSidebar');

toggleBtn.addEventListener('click', () => {
    sidebar.classList.toggle('collapsed');
    document.body.classList.toggle('sidebar-collapsed');
});
</script>



</body>
</html>