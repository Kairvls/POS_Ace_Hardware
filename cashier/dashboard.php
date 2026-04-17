<?php
session_start();
require_once "../config/database.php";

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'cashier'){
    header("Location: ../login.php");
    exit();
}

// --- Fetch sales data ---
$today_sales = mysqli_fetch_assoc(mysqli_query($conn,"SELECT SUM(total_amount) as total FROM sales WHERE DATE(created_at)=CURDATE() AND cashier_id=".$_SESSION['user_id']))['total'] ?? 0;
$transactions = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as total FROM sales WHERE DATE(created_at)=CURDATE() AND cashier_id=".$_SESSION['user_id']))['total'] ?? 0;
$weekly_sales = mysqli_fetch_assoc(mysqli_query($conn,"SELECT SUM(total_amount) as total FROM sales WHERE YEARWEEK(created_at,1)=YEARWEEK(CURDATE(),1) AND cashier_id=".$_SESSION['user_id']))['total'] ?? 0;
$monthly_sales = mysqli_fetch_assoc(mysqli_query($conn,"SELECT SUM(total_amount) as total FROM sales WHERE MONTH(created_at)=MONTH(CURDATE()) AND YEAR(created_at)=YEAR(CURDATE()) AND cashier_id=".$_SESSION['user_id']))['total'] ?? 0;
$items_sold = mysqli_fetch_assoc(mysqli_query($conn,"SELECT SUM(si.quantity) as total_qty FROM sale_items si JOIN sales s ON si.sale_id=s.id WHERE DATE(s.created_at)=CURDATE() AND s.cashier_id=".$_SESSION['user_id']))['total_qty'] ?? 0;
$low_stock_count = mysqli_num_rows(mysqli_query($conn,"SELECT product_name, quantity FROM products WHERE quantity<=minimum_level"));

$top_products_query = mysqli_query($conn,"SELECT p.product_name, SUM(si.quantity) as sold_qty FROM sale_items si JOIN products p ON si.product_id=p.id JOIN sales s ON si.sale_id=s.id WHERE DATE(s.created_at)=CURDATE() AND s.cashier_id=".$_SESSION['user_id']." GROUP BY si.product_id ORDER BY sold_qty DESC LIMIT 5");
$top_products = []; while($row = mysqli_fetch_assoc($top_products_query)) $top_products[]=$row;

$sales_chart_query = mysqli_query($conn,"SELECT DATE(created_at) as date, SUM(total_amount) as total FROM sales WHERE created_at>=DATE_SUB(CURDATE(), INTERVAL 6 DAY) AND cashier_id=".$_SESSION['user_id']." GROUP BY DATE(created_at) ORDER BY DATE(created_at)");
$sales_chart_labels=[]; $sales_chart_data=[];
while($row=mysqli_fetch_assoc($sales_chart_query)) { $sales_chart_labels[]=$row['date']; $sales_chart_data[]=$row['total']; }

$top_products_labels=[]; $top_products_data=[];
foreach($top_products as $prod){ $top_products_labels[]=$prod['product_name']; $top_products_data[]=$prod['sold_qty']; }

// Count today's transactions
$today_transactions = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT COUNT(*) as total 
    FROM sales 
    WHERE DATE(created_at) = CURDATE()
"))['total'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cashier Dashboard</title>
<?php include 'header.php'; ?>
<style>
    /* ===== RESET ===== */
    * {
        box-sizing: border-box;
    }

    body {
        background: #f3f4f6;
        font-family: 'Segoe UI', sans-serif;
        margin: 0;
        display: flex;
    }

    /* DEFAULT (expanded sidebar) */
    body.sidebar-expanded .content {
        margin-left: 260px;
        width: calc(100% - 260px);
    }

    /* COLLAPSED sidebar */
    body.sidebar-collapsed .content {
        margin-left: 80px;
        width: calc(100% - 80px);
    }

    /* smooth transition */
    .content {
        transition: all 0.3s ease;
        padding: 30px;
    }

    /* Responsive fix for sidebar */
    @media (max-width: 768px) {
        .content {
            margin-left: 0;
            width: 100%;
            padding: 20px;
        }
    }

    /* ===== HEADER ===== */
    .content h2 {
        font-size: 22px;
        font-weight: 700;
        margin-bottom: 20px;
    }

    /* ===== TOP CARDS GRID ===== */
    .top-cards {
        display: grid;
        /*grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); */
        grid-template-columns: repeat(4, 1fr);
        gap: 20px;
    }

    /* ===== UIVERSE CARD ===== */
    .ui-card {
        width: 100%;
        max-width: 100%;
        height: 260px;
        background: #fff;
        padding: 15px;
        border-radius: 14px;
        overflow: hidden;
        transition: all 0.3s ease;
        position: relative;
        border: 1px solid #e5e7eb;
    }

    /* Hover */
    .ui-card:hover {
        transform: translateY(-6px);
        box-shadow: 0 12px 25px rgba(0,0,0,0.08);
        background: white;
    }

    .ui-wrapper {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 12px;
    }

    /* ICON */
    .ui-card-image {
        width: 100%;
        height: 140px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 3em;
        transition: 0.3s;
    }

    /* Hover shrink */
    .ui-card:hover .ui-card-image {
        height: 110px;
    }

    /* CONTENT */
    .ui-content {
        text-align: center;
    }

    .ui-title {
        font-size: 11px;
        text-transform: uppercase;
        color: #6b7280;
        
    }

    .ui-price {
        font-size: 18px;
        font-weight: 700;
        color: #111827;
        margin-bottom: -10px;
    }

    .ui-old-price {
        font-size: 11px;
        text-decoration: line-through;
        color: #9ca3af;
    }

    /* BUTTON (HIDDEN BY DEFAULT) */
    .ui-card-btn {
        width: 100%;
        height: 38px;
        background: #111827;
        border: none;
        border-radius: 30px;
        color: #fff;
        cursor: pointer;

        margin-top: 5px;

        /* hidden state */
        opacity: 0;
        transform: translateY(30px);
        pointer-events: none;

        transition: all 0.3s ease;
    }

    /* SHOW ON HOVER */
    .ui-card:hover .ui-card-btn {
        opacity: 1;
        transform: translateY(0);
        pointer-events: auto;
    }

    /* hover color */
    .ui-card-btn:hover {
        background: red;
        color: white;
    }

    /* TAG */
    .ui-tag {
        position: absolute;
        top: 10px;
        left: 10px;
        background: red;
        padding: 5px 10px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 600;
        color: white;
    }

    /* CARD POSITIONING */
    .ui-card {
        position: relative;
    }

    /* FRONT & BACK */
    .ui-front,
    .ui-back {
        width: 100%;
        height: 100%;
        transition: 0.4s ease;
    }

    /* BACK IS HIDDEN BY DEFAULT */
    .ui-back {
        position: absolute;
        top: 0;
        left: 0;
        background: #fff;
        padding: 15px;

        opacity: 0;
        transform: translateX(100%);
        pointer-events: none;
    }

    /* ACTIVE STATE */
    .ui-card.active .ui-front {
        opacity: 0;
        transform: translateX(-100%);
        pointer-events: none;
    }

    .ui-card.active .ui-back {
        opacity: 1;
        transform: translateX(0);
        pointer-events: auto;
    }

    /* HEADER */
    .ui-back-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .close-x {
        border: none;
        background: #111827;
        color: white;
        border-radius: 6px;
        padding: 5px 10px;
        cursor: pointer;
    }

    .close-x:hover {
        background: gray;
    }

    /* LIST */
    .product-list {
        margin-top: 15px;
        list-style: none;
        padding: 0;
    }

    .product-list li {
        display: flex;
        justify-content: space-between;
        padding: 8px 0;
        border-bottom: 1px solid #eee;
    }







    

    /* ===== CHART GRID (MODERN TRADING DASHBOARD) ===== */
    .cards {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
        gap: 20px;
    }

    /* ===== CHART CARD (DARK FINTECH STYLE) ===== */
    .chart-card {
        background: white; /* trading dark theme */
        border-radius: 16px;
        padding: 20px;

        /* glass + depth */
        border: 1px solid rgba(255,255,255,0.06);
        box-shadow: 0 10px 30px rgba(0,0,0,0.35);

        position: relative;
        overflow: hidden;

        transition: 0.25s ease;
    }

    /* glow effect (like trading apps) 
    .chart-card::before {
        content: "";
        position: absolute;
        inset: 0;
        background: radial-gradient(
            circle at top left,
            rgba(59,130,246,0.12),
            transparent 60%
        );
        pointer-events: none;
    } */

    /* hover effect */
    .chart-card:hover {
        transform: translateY(-6px);
        border-color: rgba(59,130,246,0.25);
        box-shadow: 0 15px 40px rgba(59,130,246,0.12);
    }

    /* ===== TITLE STYLE ===== */
    .chart-card h3 {
        margin-bottom: 15px;
        font-size: 14px;
        font-weight: 600;
        color: #cbd5e1;
        letter-spacing: 0.3px;
    }

    /* optional subtitle feel */
    .chart-card h3::after {
        content: "";
        display: block;
        width: 40px;
        height: 2px;
        margin-top: 6px;
        background: #3b82f6;
        border-radius: 2px;
        opacity: 0.7;
    }

    /* ===== CANVAS FIX (IMPORTANT FOR CHART RENDERING) ===== */
    .chart-card canvas {
        width: 100% !important;
        height: 280px !important; /* FIXES "MISSING OR SMALL CHART" ISSUE */
        display: block;
    }

    /* ===== RESPONSIVE IMPROVEMENT ===== */
    @media (max-width: 768px) {
        .cards {
            grid-template-columns: 1fr;
        }
    }

        /* PANEL CONTAINER */
    .video-panel {
        width: 100%;
        background: #111827;
        border-radius: 14px;
        overflow: hidden;
        margin-bottom: 20px;
        transition: all 0.4s ease;
    }

    /* HEADER */
    .video-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 12px 16px;
        color: #fff;
        background: #1f2937;
    }

    /* BUTTON */
    .video-header button {
        background: #374151;
        color: #fff;
        border: none;
        padding: 6px 12px;
        border-radius: 8px;
        cursor: pointer;
    }

    /* VIDEO BODY */
    .video-body {
        height: 220px;
        transition: all 0.4s ease;
    }

    /* VIDEO */
    .video-body video {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    /* COLLAPSED STATE */
    .video-panel.collapsed .video-body {
        height: 0;
    }

    /* ===== MOBILE FIX ===== */
    @media (max-width: 480px) {
        .ui-card {
            height: auto;
        }

        .ui-card-image {
            height: 100px;
            font-size: 2.5em;
        }
    }
</style>
</head>
<body class="sidebar-expanded">
<?php include 'sidebar.php'; ?>
    <div class="content">
        <h2>Welcome, Cashier</h2>

        <div class="video-panel" id="videoPanel">

            <div class="video-header">
                <h3>📉 Dashboard Overview</h3>
                <button onclick="togglePanel()">Toggle</button>
            </div>

            <div class="video-body">
                <video autoplay muted loop playsinline>
                    <source src="../assets/video/sales.mp4" type="video/mp4">
                </video>
            </div>

        </div>

        <div class="top-cards">

    <!-- Today's Sales -->
    <div class="ui-card" id="todaySalesCard">

        <!-- FRONT VIEW -->
        <div class="ui-front">
            <div class="ui-wrapper">

                <div class="ui-card-image">💰</div>

                <div class="ui-content">
                    <p class="ui-title">Today's Sales</p>
                    <p class="ui-price">
                        ₱ <?php echo number_format($today_sales,2); ?>
                    </p>
                </div>

                <button class="ui-card-btn" onclick="toggleTodaySales()">
                    View
                </button>

            </div>

            <p class="ui-tag">
                <?php echo $today_sales > ($yesterday_sales ?? 0) ? '+ Growth' : '- Decline'; ?>
            </p>
        </div>

        <!-- BACK VIEW (DETAILS) -->
        <div class="ui-back">
            <div class="ui-back-header">
                <h3>Today's Sales Details</h3>
                <button onclick="toggleTodaySales()" class="close-x">✖</button>
            </div>

            <ul class="product-list">
                <li>
                    <span>Total Sales</span>
                    <b>₱ <?php echo number_format($today_sales,2); ?></b>
                </li>

                <li>
                    <span>Transactions</span>
                    <b><?php echo $today_transactions; ?></b>
                </li>
            </ul>
        </div>

    </div>

    <!-- Transactions -->
    <div class="ui-card" id="transactionsCard">

        <!-- FRONT VIEW -->
        <div class="ui-front">
            <div class="ui-wrapper">

                <div class="ui-card-image">🧾</div>

                <div class="ui-content">
                    <p class="ui-title">Transactions</p>
                    <p class="ui-price"><?php echo $transactions; ?></p>
                </div>

                <button class="ui-card-btn" onclick="toggleTransactions()">
                    View
                </button>

            </div>

            <p class="ui-tag">Records</p>
        </div>

        <!-- BACK VIEW -->
        <div class="ui-back">
            <div class="ui-back-header">
                <h3>Transaction Summary</h3>
                <button class="close-x" onclick="toggleTransactions()">✖</button>
            </div>

            <ul class="product-list">
                <li>
                    <span>Total Transactions</span>
                    <b><?php echo $transactions; ?></b>
                </li>

                <li>
                    <span>Today's Completed Sales</span>
                    <b><?php echo $today_transactions; ?></b>
                </li>
            </ul>
        </div>

    </div>

    <!-- Weekly Sales -->
    <div class="ui-card" id="weeklySalesCard">

        <!-- FRONT VIEW -->
        <div class="ui-front">
            <div class="ui-wrapper">

                <div class="ui-card-image">📈</div>

                <div class="ui-content">
                    <p class="ui-title">Weekly Sales</p>
                    <p class="ui-price">₱ <?php echo number_format($weekly_sales,2); ?></p>
                </div>

                <button class="ui-card-btn" onclick="toggleWeeklySales()">
                    View
                </button>

            </div>

            <p class="ui-tag">Weekly</p>
        </div>

        <!-- BACK VIEW -->
        <div class="ui-back">
            <div class="ui-back-header">
                <h3>Weekly Sales Details</h3>
                <button class="close-x" onclick="toggleWeeklySales()">✖</button>
            </div>

            <ul class="product-list">
                <li>
                    <span>Total Weekly Sales</span>
                    <b>₱ <?php echo number_format($weekly_sales,2); ?></b>
                </li>

                <li>
                    <span>Average Per Day</span>
                    <b>
                        ₱ <?php echo number_format($weekly_sales / 7,2); ?>
                    </b>
                </li>

                <li>
                    <span>Week Status</span>
                    <b>
                        <?php echo ($weekly_sales > 0) ? "Active" : "No Sales"; ?>
                    </b>
                </li>
            </ul>
        </div>

    </div>

    <!-- Monthly Sales -->
    <div class="ui-card" id="monthlySalesCard">

        <!-- FRONT VIEW -->
        <div class="ui-front">
            <div class="ui-wrapper">

                <div class="ui-card-image">📊</div>

                <div class="ui-content">
                    <p class="ui-title">Monthly Sales</p>
                    <p class="ui-price">₱ <?php echo number_format($monthly_sales,2); ?></p>
                </div>

                <button class="ui-card-btn" onclick="toggleMonthlySales()">
                    View
                </button>

            </div>

            <p class="ui-tag">Monthly</p>
        </div>

        <!-- BACK VIEW -->
        <div class="ui-back">
            <div class="ui-back-header">
                <h3>Monthly Sales Details</h3>
                <button class="close-x" onclick="toggleMonthlySales()">✖</button>
            </div>

            <ul class="product-list">
                <li>
                    <span>Total Monthly Sales</span>
                    <b>₱ <?php echo number_format($monthly_sales,2); ?></b>
                </li>

                <li>
                    <span>Average Per Day</span>
                    <b>
                        ₱ <?php echo number_format($monthly_sales / 30,2); ?>
                    </b>
                </li>

                <li>
                    <span>Status</span>
                    <b>
                        <?php echo ($monthly_sales > 0) ? "Active" : "No Sales"; ?>
                    </b>
                </li>
            </ul>
        </div>

    </div>

    <!-- Items Sold -->
    <div class="ui-card" id="itemsSoldCard">

        <!-- FRONT VIEW -->
        <div class="ui-front">
            <div class="ui-wrapper">

                <div class="ui-card-image">📦</div>

                <div class="ui-content">
                    <p class="ui-title">Items Sold</p>
                    <p class="ui-price"><?php echo $items_sold; ?> pcs</p>
                </div>

                <button class="ui-card-btn" onclick="toggleItemsSold()">
                    View
                </button>

            </div>

            <p class="ui-tag">Inventory</p>
        </div>

        <!-- BACK VIEW -->
        <div class="ui-back">
            <div class="ui-back-header">
                <h3>Items Sold Details</h3>
                <button class="close-x" onclick="toggleItemsSold()">✖</button>
            </div>

            <ul class="product-list">
                <li>
                    <span>Total Items Sold Today</span>
                    <b><?php echo $items_sold; ?> pcs</b>
                </li>

                <li>
                    <span>Average Per Transaction</span>
                    <b>
                        <?php 
                            echo $transactions > 0 
                                ? number_format($items_sold / $transactions, 2) . " pcs"
                                : "0 pcs";
                        ?>
                    </b>
                </li>

                <li>
                    <span>Status</span>
                    <b>
                        <?php echo ($items_sold > 0) ? "Active Sales" : "No Sales Yet"; ?>
                    </b>
                </li>
            </ul>
        </div>

    </div>

    <!-- Low Stock -->
    <div class="ui-card" id="lowStockCard">

        <!-- FRONT VIEW -->
        <div class="ui-front">
            <div class="ui-wrapper">
                <div class="ui-card-image">⚠️</div>

                <div class="ui-content">
                    <p class="ui-title">Low Stock</p>
                    <p class="ui-price"><?php echo $low_stock_count; ?></p>
                </div>

                <button class="ui-card-btn" onclick="toggleLowStock()">View</button>
            </div>

            <p class="ui-tag">Warning</p>
        </div>

        <!-- BACK VIEW (DETAILS) -->
        <div class="ui-back">
            <div class="ui-back-header">
                <h3>Low Stock Products</h3>
                <button onclick="toggleLowStock()" class="close-x">✖</button>
            </div>

            <ul class="product-list">
                <?php
                $low_stock_query = mysqli_query($conn,
                    "SELECT product_name, quantity 
                    FROM products 
                    WHERE quantity <= minimum_level 
                    ORDER BY quantity ASC"
                );

                while($p = mysqli_fetch_assoc($low_stock_query)) {
                ?>
                    <li>
                        <span><?php echo $p['product_name']; ?></span>
                        <b><?php echo $p['quantity']; ?> left</b>
                    </li>
                <?php } ?>
            </ul>
        </div>

    </div>

    <!-- Top Products -->
    <div class="ui-card" id="topProductsCard">

        <!-- FRONT VIEW -->
        <div class="ui-front">
            <div class="ui-wrapper">
                <div class="ui-card-image">🏆</div>

                <div class="ui-content">
                    <p class="ui-title">Top Products</p>
                    <p class="ui-price"><?php echo count($top_products); ?></p>
                    
                </div>

                <button class="ui-card-btn" onclick="toggleTopProducts()">View</button>
            </div>

            <p class="ui-tag">Top</p>
        </div>

        <!-- BACK VIEW (DETAILS) -->
        <div class="ui-back">
            <div class="ui-back-header">
                <h3>Top 5 Best Sellers</h3>
                <button onclick="toggleTopProducts()" class="close-x">✖</button>
            </div>

            <ul class="product-list">
                <?php foreach($top_products as $p){ ?>
                    <li>
                        <span><?php echo $p['product_name']; ?></span>
                        <b><?php echo $p['sold_qty']; ?> sold</b>
                    </li>
                <?php } ?>
            </ul>
        </div>

    </div>

    <!-- POS -->
    <div class="ui-card">
        <div class="ui-wrapper">
            <div class="ui-card-image">🛒</div>
            <div class="ui-content">
                <p class="ui-title">Start Selling</p>
                <p class="ui-price">POS</p>
                
            </div>
            <a href="pos.php" class="ui-card-btn" style="text-decoration:none; display:flex; justify-content:center; align-items:center;">Open</a>
        </div>
        <p class="ui-tag">Action</p>
    </div>

</div>

        <!-- ===== Charts Section ===== -->
        <div class="cards" style="margin-top:40px;">
            <div class="chart-card">
                <h3 style="color: black;">Sales Last 7 Days</h3>
                <canvas id="salesChart"></canvas>
            </div>
            <div class="chart-card">
                <h3 style="color: black;">Top Products Sold Today</h3>
                <canvas id="topProductsChart"></canvas>
            </div>
        </div>
    </div>




<script>
    function toggleTodaySales() {
        document.getElementById("todaySalesCard").classList.toggle("active");
    }
</script>

<script>
    function toggleTransactions() {
        document.getElementById("transactionsCard").classList.toggle("active");
    }
</script>

<script>
    function toggleWeeklySales() {
        document.getElementById("weeklySalesCard").classList.toggle("active");
    }
</script>

<script>
    function toggleMonthlySales() {
        document.getElementById("monthlySalesCard").classList.toggle("active");
    }
</script>

<script>
    function toggleItemsSold() {
        document.getElementById("itemsSoldCard").classList.toggle("active");
    }
</script>

<script>
    function toggleLowStock() {
        document.getElementById("lowStockCard").classList.toggle("active");
    }
</script>

<script>
    function toggleTopProducts() {
        const card = document.getElementById("topProductsCard");
        card.classList.toggle("active");
    }
</script>

<script>
document.addEventListener("DOMContentLoaded", () => {

    /* ================= THEME COLORS ================= */
    const base = "#111728";
    const accent = "#3b82f6";
    const red = "#ef4444";
    const grid = "rgba(255,255,255,0.05)";

    Chart.defaults.color = "#cbd5e1";
    Chart.defaults.font.family = "Segoe UI";

    /* ================= SALES LINE (TRADING STYLE) ================= */
    const salesCanvas = document.getElementById('salesChart');

    if (salesCanvas) {
        const ctx = salesCanvas.getContext("2d");

        const gradient = ctx.createLinearGradient(0, 0, 0, 350);
        gradient.addColorStop(0, "rgba(239,68,68,0.35)");
        gradient.addColorStop(1, "rgba(17,23,40,0)");

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($sales_chart_labels); ?>,
                datasets: [{
                    label: 'Sales ₱',
                    data: <?php echo json_encode($sales_chart_data); ?>,

                    /* 🔥 MODERN TRADING LINE */
                    borderColor: "#730202",
                    borderWidth: 3,
                    tension: 0.55,

                    /* remove harsh dots (clean trading look) */
                    pointRadius: 1,
                    pointHoverRadius: 6,
                    pointBackgroundColor: red,

                    fill: true,
                    backgroundColor: gradient
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,

                animation: {
                    duration: 1600,
                    easing: "easeOutQuart"
                },

                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: base,
                        borderColor: red,
                        borderWidth: 1
                    }
                },

                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: "black" }
                    },
                    y: {
                        grid: { color: grid },
                        ticks: { color: "black" }
                    }
                }
            }
        });
    }

    /* ================= TOP PRODUCTS BAR (MODERN FINANCE STYLE) ================= */
    const topCanvas = document.getElementById('topProductsChart');

    if (topCanvas) {
        const ctx2 = topCanvas.getContext("2d");

        const barGradient = ctx2.createLinearGradient(0, 0, 0, 300);
        barGradient.addColorStop(0, "rgba(242, 7, 7)");
        barGradient.addColorStop(1, "rgba(26, 2, 2)");

        new Chart(ctx2, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($top_products_labels); ?>,
                datasets: [{
                    label: 'Quantity Sold',
                    data: <?php echo json_encode($top_products_data); ?>,

                    /* 💠 MODERN BAR STYLE */
                    backgroundColor: barGradient,
                    borderRadius: 12,
                    borderSkipped: false,

                    barThickness: 28,
                    maxBarThickness: 34
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,

                animation: {
                    duration: 1500,
                    easing: "easeOutQuart"
                },

                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: base,
                        borderColor: red,
                        borderWidth: 1
                    }
                },

                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: "black" }
                    },
                    y: {
                        grid: { color: grid },
                        ticks: { color: "black" }
                    }
                }
            }
        });
    }

});
</script>
<script>
const sidebar = document.querySelector('.sidebar');
const toggleBtn = document.getElementById('toggleSidebar');

toggleBtn.addEventListener('click', () => {

    sidebar.classList.toggle('collapsed');

    document.body.classList.toggle('sidebar-collapsed');
});
</script>

<script>
function togglePanel() {
    document.getElementById("videoPanel").classList.toggle("collapsed");
}
</script>
</body>
</html>