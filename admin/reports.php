<?php
/** @var mysqli $conn */
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    header("Location: ../login.php");
    exit();
}

// DAILY SALES
$daily_query = mysqli_query($conn, "
    SELECT SUM(total_amount) as total 
    FROM sales 
    WHERE DATE(created_at) = CURDATE()
");
$daily_total = mysqli_fetch_assoc($daily_query)['total'] ?? 0;

// MONTHLY SALES
$monthly_query = mysqli_query($conn, "
    SELECT SUM(total_amount) as total 
    FROM sales 
    WHERE MONTH(created_at) = MONTH(CURDATE())
    AND YEAR(created_at) = YEAR(CURDATE())
");
$monthly_total = mysqli_fetch_assoc($monthly_query)['total'] ?? 0;

// INVENTORY STATUS
$inventory_query = mysqli_query($conn, "

    SELECT

        COUNT(DISTINCT products.id) as total_products,

        IFNULL(SUM(inventory_restock.quantity),0) as total_stock

    FROM products

    LEFT JOIN inventory_restock
    ON products.id = inventory_restock.product_id

");
$inventory = mysqli_fetch_assoc($inventory_query);

// LOW STOCK COUNT
$low_stock_query = mysqli_query($conn, "

    SELECT COUNT(*) as low_stock

    FROM (

        
        SELECT

            products.id,

            SUM(inventory_restock.quantity) AS total_stock,

            MAX(inventory_restock.reorder_level) AS reorder_level

        FROM inventory_restock

        INNER JOIN products
        ON products.id = inventory_restock.product_id

        GROUP BY products.id

        HAVING
        total_stock <= reorder_level



    ) AS low_stock_table

");
$low_stock = mysqli_fetch_assoc($low_stock_query)['low_stock'] ?? 0;

/* ========================
   SUMMARY METRICS
======================== */
// Weekly Sales
$weekly = mysqli_fetch_assoc(mysqli_query($conn,"
    SELECT IFNULL(SUM(total_amount),0) as total
    FROM sales
    WHERE YEARWEEK(created_at,1)=YEARWEEK(CURDATE(),1)
"))['total'];

// Yearly Sales
$yearly = mysqli_fetch_assoc(mysqli_query($conn,"
    SELECT IFNULL(SUM(total_amount),0) as total
    FROM sales
    WHERE YEAR(created_at)=YEAR(CURDATE())
"))['total'];

// Inventory Value
$inventory_value = mysqli_fetch_assoc(mysqli_query($conn,"

    SELECT

        IFNULL(SUM(inventory_restock.price * inventory_restock.quantity),0) as total

    FROM inventory_restock

    INNER JOIN products
    ON inventory_restock.product_id = products.id

"))['total'];

// Out of Stock
$out_of_stock = mysqli_fetch_assoc(mysqli_query($conn,"

    SELECT COUNT(*) as total

    FROM (

        SELECT

            products.id,

            IFNULL(SUM(inventory_restock.quantity),0) AS total_stock

        FROM products

        LEFT JOIN inventory_restock
        ON products.id = inventory_restock.product_id

        GROUP BY products.id

        HAVING total_stock <= 0

    ) AS out_stock_table

"))['total'];


/* ========================
   SALES TREND (7 DAYS)
======================== */
$trend_query = mysqli_query($conn,"
    SELECT DATE(created_at) as sale_date,
    SUM(total_amount) as total
    FROM sales
    WHERE created_at >= CURDATE() - INTERVAL 6 DAY
    GROUP BY DATE(created_at)
");

$dates = [];
$totals = [];

while($row = mysqli_fetch_assoc($trend_query)){
    $dates[] = $row['sale_date'];
    $totals[] = $row['total'];
}

/* ========================
   TOP 5 PRODUCTS
======================== */
$top_products = mysqli_query($conn,"
    SELECT p.product_name, SUM(si.quantity) as total_sold
    FROM sale_items si
    JOIN products p ON si.product_id = p.id
    GROUP BY si.product_id
    ORDER BY total_sold DESC
    LIMIT 5
");

/* ========================
   CASHIER PERFORMANCE
======================== */
$cashier_perf = mysqli_query($conn,"
    SELECT u.fullname, SUM(s.total_amount) as total_sales
    FROM sales s
    JOIN users u ON s.cashier_id = u.id
    GROUP BY s.cashier_id
    ORDER BY total_sales DESC
");

/* ========================
   INVENTORY TABLE
======================== */
$inventory_table = mysqli_query($conn, "

    

    SELECT

        products.product_name,

        inventory_restock.price,

        inventory_restock.reorder_level,

        categories.category_name,

        inventory_restock.quantity AS total_stock

    FROM inventory_restock

    INNER JOIN products
    ON inventory_restock.product_id = products.id

    LEFT JOIN categories
    ON inventory_restock.category_id = categories.id

    ORDER BY products.product_name ASC




");

/* =========================
   FETCH PRODUCTS (WITH SEARCH)
========================= */
$search = $_GET['search'] ?? '';
$search = mysqli_real_escape_string($conn, $search);


?>

<!DOCTYPE html>
<html>
<head>
    <title>Reports Dashboard</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
    body {
        font-family: 'Segoe UI', Arial, sans-serif;
        background: #f4f6f9;
        margin: 0;
    }

    h2 {
        text-align: center;
        margin-bottom: 40px;
        color: #b91c1c; 
        font-size: 32px;
    }

    /* ===== GRID LAYOUT ===== */
    .dashboard {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
        gap: 25px;
        margin-bottom: 30px;
    }

    /* ===== PANEL DESIGN ===== */
    .panel {
        position: relative;
        padding: 25px;
        border-radius: 16px;
        color: white;
        overflow: hidden;
        border: 1px solid #e5e7eb;
        transition: transform 0.2s ease;
    }

    /* ===== CHART BACKGROUND EFFECT ===== */
    .panel::before {
        content: "";
        position: absolute;
        bottom: -40px;
        right: -40px;
        width: 180px;
        height: 180px;
        background: rgba(255,255,255,0.15);
        border-radius: 50%;
    }

    /* ===== PANEL COLORS (Ace Red Theme) ===== */
    .daily { background: white; color: black;}
    .monthly { background: white; color: black;}
    .inventory { background: white; color: black; }
    .lowstock { background: white; color: black; }

    /* ===== PANEL TEXT ===== */
    .panel h3 {
        margin: 0;
        font-size: 18px;
        font-weight: 600;
    }

    .panel .value {
        margin-top: 15px;
        font-size: 28px;
        font-weight: bold;
    }

    .panel small {
        opacity: 0.8;
        font-size: 13px;
    }

    /* Optional: mini sparkline inside card */
    .panel canvas {
        position: absolute;
        bottom: 0;
        left: 0;
        width: 100% !important;
        height: 60px !important;
        opacity: 0.3;
        z-index: 0;
    }

    /* ================= ICON POSITION (GLOBAL FIX) ================= */
    .panel, .card {
        position: relative;
    }

    /* ICON TOP RIGHT */
    .panel .icon,
    .card .icon {
        position: absolute;
        top: 15px;
        right: 15px;
        margin-right: 6px;

        font-size: 22px; /* adjust per design */
        opacity: 0.9;
    }

    /* make bigger icons for summary cards */
    .panel .icon {
        font-size: 32px;
    }

    .card .icon {
        font-size: 32px;
    }

    /* ===== SUMMARY CARDS ===== */
    .grid {
        display:grid;
        grid-template-columns: repeat(auto-fit,minmax(230px,1fr));
        gap:20px;
        margin-bottom:30px;
    }

    .card {
        position: relative;
        background: #ffffff; 
        color: #111827; 
        padding: 25px;
        border-radius: 16px;
        overflow: hidden;
        border: 1px solid #e5e7eb;
        transition: transform 0.2s ease;
        height: 150px;
    }

    

    /* Soft circular background for depth */
    .card::before {
        content: "";
        position: absolute;
        bottom: -20px;
        right: -20px;
        width: 120px;
        height: 120px;
        background: rgba(239, 68, 68, 0.05); /* light red glow */
        border-radius: 50%;
        z-index: 0;
    }

    /* Wavy data flow in light red 
    .card::after {
        content: "";
        position: absolute;
        top: 0;
        left: -50%;
        width: 200%;
        height: 100%;
        background: linear-gradient(
            90deg, 
            transparent 0%, 
            rgba(239, 68, 68, 0.3) 25%, 
            rgba(239, 68, 68, 0.6) 50%, 
            rgba(239, 68, 68, 0.3) 75%, 
            transparent 100%
        );
        transform: skewX(-20deg);
        animation: waveFlow 4s linear infinite;
        z-index: 0;
    }

    @keyframes waveFlow {
        0% { transform: translateX(0) skewX(-20deg); }
        100% { transform: translateX(-50%) skewX(-20deg); }
    } */

    .card h3 {
        margin: 0;
        font-size: 18px;
        font-weight: 600;
        position: relative;
        z-index: 1;
        color: black;
    }

    .card .value {
        margin-top: 15px;
        font-size: 28px;
        font-weight: bold;
        position: relative;
        z-index: 1;
    }

    .card small {
        opacity: 0.8;
        font-size: 13px;
    }

    /* Optional: mini sparkline inside card */
    .card canvas {
        position: absolute;
        bottom: 0;
        left: 0;
        width: 100% !important;
        height: 60px !important;
        opacity: 0.3;
        z-index: 0;
    }

    /* ===== SECTIONS (CHART, TABLES) ===== */
    .section {
        background:white;
        padding:20px;
        border-radius:12px;
        margin-bottom:30px;
        box-shadow:0 4px 12px rgba(0,0,0,0.08);
    }

    .section h3 {
        margin-bottom: 10px;
    }

    table {
        width:100%;
        border-collapse:collapse;
    }

    table th, table td {
        padding:10px;
        border-bottom:1px solid #eee;
        text-align:left;
    }

    table th {
        background: #F7F9FA; 
        color: black;
        font-weight:600;
    }

    .low-stock {
        background:#fee2e2; 
    }

    /* ===== CHART FIX ===== */
    .section canvas {
        width: 100% !important;
        height: 350px !important;   
    }

    .section {
        width: 100%;
        overflow: hidden;
    }

    /* ===== RESPONSIVE ===== */
    @media (max-width: 768px) {
        h2 { font-size: 24px; }
        .panel .value { font-size: 22px; }
        table, th, td { font-size: 14px; }
    }
</style>
</head>
<body>
    <div class="dashboard">
        <div class="panel daily">
            <h3>Daily Sales</h3>
            <div class="value">₱ <?php echo number_format($daily_total,2); ?></div>
            <small>Today's total revenue</small>
            <p class="icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="#979C07" class="bi bi-currency-exchange" viewBox="0 0 16 16">
                    <path d="M0 5a5 5 0 0 0 4.027 4.905 6.5 6.5 0 0 1 .544-2.073C3.695 7.536 3.132 6.864 3 5.91h-.5v-.426h.466V5.05q-.001-.07.004-.135H2.5v-.427h.511C3.236 3.24 4.213 2.5 5.681 2.5c.316 0 .59.031.819.085v.733a3.5 3.5 0 0 0-.815-.082c-.919 0-1.538.466-1.734 1.252h1.917v.427h-1.98q-.004.07-.003.147v.422h1.983v.427H3.93c.118.602.468 1.03 1.005 1.229a6.5 6.5 0 0 1 4.97-3.113A5.002 5.002 0 0 0 0 5m16 5.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0m-7.75 1.322c.069.835.746 1.485 1.964 1.562V14h.54v-.62c1.259-.086 1.996-.74 1.996-1.69 0-.865-.563-1.31-1.57-1.54l-.426-.1V8.374c.54.06.884.347.966.745h.948c-.07-.804-.779-1.433-1.914-1.502V7h-.54v.629c-1.076.103-1.808.732-1.808 1.622 0 .787.544 1.288 1.45 1.493l.358.085v1.78c-.554-.08-.92-.376-1.003-.787zm1.96-1.895c-.532-.12-.82-.364-.82-.732 0-.41.311-.719.824-.809v1.54h-.005zm.622 1.044c.645.145.943.38.943.796 0 .474-.37.8-1.02.86v-1.674z"/>
                </svg>
            </p>
        </div>

        <div class="panel monthly">
            <h3>Weekly Sales</h3>
            <div class="value">₱ <?php echo number_format($weekly,2); ?></div>
            <small>This week's total revenue</small>
            <p class="icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="#079C1B" class="bi bi-cash-coin" viewBox="0 0 16 16">
                    <path fill-rule="evenodd" d="M11 15a4 4 0 1 0 0-8 4 4 0 0 0 0 8m5-4a5 5 0 1 1-10 0 5 5 0 0 1 10 0"/>
                    <path d="M9.438 11.944c.047.596.518 1.06 1.363 1.116v.44h.375v-.443c.875-.061 1.386-.529 1.386-1.207 0-.618-.39-.936-1.09-1.1l-.296-.07v-1.2c.376.043.614.248.671.532h.658c-.047-.575-.54-1.024-1.329-1.073V8.5h-.375v.45c-.747.073-1.255.522-1.255 1.158 0 .562.378.92 1.007 1.066l.248.061v1.272c-.384-.058-.639-.27-.696-.563h-.668zm1.36-1.354c-.369-.085-.569-.26-.569-.522 0-.294.216-.514.572-.578v1.1zm.432.746c.449.104.655.272.655.569 0 .339-.257.571-.709.614v-1.195z"/>
                    <path d="M1 0a1 1 0 0 0-1 1v8a1 1 0 0 0 1 1h4.083q.088-.517.258-1H3a2 2 0 0 0-2-2V3a2 2 0 0 0 2-2h10a2 2 0 0 0 2 2v3.528c.38.34.717.728 1 1.154V1a1 1 0 0 0-1-1z"/>
                    <path d="M9.998 5.083 10 5a2 2 0 1 0-3.132 1.65 6 6 0 0 1 3.13-1.567"/>
                </svg>
            </p>
        </div>

        <div class="panel inventory">
            <h3>Monthly Sales</h3>
            <div class="value">₱ <?php echo number_format($monthly_total,2); ?></div>
            <small>This month's total revenue</small>
            <p class="icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="#92079C" class="bi bi-calendar" viewBox="0 0 16 16">
                    <path d="M3.5 0a.5.5 0 0 1 .5.5V1h8V.5a.5.5 0 0 1 1 0V1h1a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2V3a2 2 0 0 1 2-2h1V.5a.5.5 0 0 1 .5-.5M1 4v10a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V4z"/>
                </svg>
            </p>
        </div>

        <div class="panel lowstock">
            <h3>Yearly Sales</h3>
            <div class="value">₱ <?php echo number_format($yearly,2); ?></div>
            <small>This yearly's total revenue</small>
            <p class="icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="#C81C09" class="bi bi-wallet" viewBox="0 0 16 16">
                    <path d="M0 3a2 2 0 0 1 2-2h13.5a.5.5 0 0 1 0 1H15v2a1 1 0 0 1 1 1v8.5a1.5 1.5 0 0 1-1.5 1.5h-12A2.5 2.5 0 0 1 0 12.5zm1 1.732V12.5A1.5 1.5 0 0 0 2.5 14h12a.5.5 0 0 0 .5-.5V5H2a2 2 0 0 1-1-.268M1 3a1 1 0 0 0 1 1h12V2H2a1 1 0 0 0-1 1"/>
                </svg>
            </p>
        </div>
    </div>

    <!-- SUMMARY CARDS -->
    <div class="grid">
        <div class="card">
            <h3>Total Products</h3>
            <div class="value"><?php echo $inventory['total_products']; ?></div>
            <small>Total stock: <?php echo $inventory['total_stock']; ?></small>
            <p class="icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="#614A15" class="bi bi-box-seam" viewBox="0 0 16 16">
                    <path d="M8.186 1.113a.5.5 0 0 0-.372 0L1.846 3.5l2.404.961L10.404 2zm3.564 1.426L5.596 5 8 5.961 14.154 3.5zm3.25 1.7-6.5 2.6v7.922l6.5-2.6V4.24zM7.5 14.762V6.838L1 4.239v7.923zM7.443.184a1.5 1.5 0 0 1 1.114 0l7.129 2.852A.5.5 0 0 1 16 3.5v8.662a1 1 0 0 1-.629.928l-7.185 2.874a.5.5 0 0 1-.372 0L.63 13.09a1 1 0 0 1-.63-.928V3.5a.5.5 0 0 1 .314-.464z"/>
                </svg>
            </p>
        </div>

        <div class="card">
            <h3>Inventory Value</h3>
            <div class="value">₱ <?php echo number_format($inventory_value,2); ?></div>
            <small>Total stock worth</small>
            <p class="icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="#9C6F07" class="bi bi-bank" viewBox="0 0 16 16">
                    <path d="m8 0 6.61 3h.89a.5.5 0 0 1 .5.5v2a.5.5 0 0 1-.5.5H15v7a.5.5 0 0 1 .485.38l.5 2a.498.498 0 0 1-.485.62H.5a.498.498 0 0 1-.485-.62l.5-2A.5.5 0 0 1 1 13V6H.5a.5.5 0 0 1-.5-.5v-2A.5.5 0 0 1 .5 3h.89zM3.777 3h8.447L8 1zM2 6v7h1V6zm2 0v7h2.5V6zm3.5 0v7h1V6zm2 0v7H12V6zM13 6v7h1V6zm2-1V4H1v1zm-.39 9H1.39l-.25 1h13.72z"/>
                </svg>
            </p>
        </div>

        <div class="card">
            <h3>Low Stock Items</h3>
            <div class="value"><?php echo $low_stock; ?></div>
            <small>Below minimum level</small>
            <p class="icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="#701B05" class="bi bi-graph-down-arrow" viewBox="0 0 16 16">
                    <path fill-rule="evenodd" d="M0 0h1v15h15v1H0zm10 11.5a.5.5 0 0 0 .5.5h4a.5.5 0 0 0 .5-.5v-4a.5.5 0 0 0-1 0v2.6l-3.613-4.417a.5.5 0 0 0-.74-.037L7.06 8.233 3.404 3.206a.5.5 0 0 0-.808.588l4 5.5a.5.5 0 0 0 .758.06l2.609-2.61L13.445 11H10.5a.5.5 0 0 0-.5.5"/>
                </svg>
            </p>
        </div>

        <div class="card">
            <h3>Out of Stock</h3>
            <div class="value"><?php echo $out_of_stock; ?></div>
            <small>No stock available</small>
            <p class="icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" class="bi bi-x-octagon" viewBox="0 0 16 16">
                    <path d="M4.54.146A.5.5 0 0 1 4.893 0h6.214a.5.5 0 0 1 .353.146l4.394 4.394a.5.5 0 0 1 .146.353v6.214a.5.5 0 0 1-.146.353l-4.394 4.394a.5.5 0 0 1-.353.146H4.893a.5.5 0 0 1-.353-.146L.146 11.46A.5.5 0 0 1 0 11.107V4.893a.5.5 0 0 1 .146-.353zM5.1 1 1 5.1v5.8L5.1 15h5.8l4.1-4.1V5.1L10.9 1z"/>
                    <path d="M4.646 4.646a.5.5 0 0 1 .708 0L8 7.293l2.646-2.647a.5.5 0 0 1 .708.708L8.707 8l2.647 2.646a.5.5 0 0 1-.708.708L8 8.707l-2.646 2.647a.5.5 0 0 1-.708-.708L7.293 8 4.646 5.354a.5.5 0 0 1 0-.708"/>
                </svg>
            </p>
        </div>
    </div>

    <!-- SALES TREND CHART -->
    <div class="section">
        <h3>Sales Trend (Last 7 Days)</h3>
        <canvas id="salesChart"></canvas>
    </div>

<script>
document.addEventListener("DOMContentLoaded", () => {

    const canvas = document.getElementById('salesChart');

    if (!canvas) return;

    const ctx = canvas.getContext("2d");

    /* ================= THEME ================= */
    const base = "#111728";
    const red = "#ef4444";
    const grid = "rgba(255,255,255,0.05)";

    /* ================= GRADIENT FILL ================= */
    const gradient = ctx.createLinearGradient(0, 0, 0, 350);
    gradient.addColorStop(0, "rgba(239,68,68,0.35)");
    gradient.addColorStop(1, "rgba(17,23,40,0)");

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($dates); ?>,
            datasets: [{
                label: 'Sales ₱',
                data: <?php echo json_encode($totals); ?>,

                /* ===== TRADING STYLE LINE ===== */
                borderColor: "#730202",
                borderWidth: 3,
                tension: 0.55,

                /* cleaner trading look */
                pointRadius: 2,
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
                    ticks: { color: "#94a3b8" }
                },
                y: {
                    grid: { color: grid },
                    ticks: { color: "#94a3b8" }
                }
            }
        }
    });

});
</script>

    <!-- TOP PRODUCTS -->
    <div class="section">
        <h3>Top 5 Products</h3>
        <table>
            <tr>
                <th>Product</th>
                <th>Total Sold</th>
            </tr>
            <?php while($row=mysqli_fetch_assoc($top_products)): ?>
            <tr>
                <td><?php echo $row['product_name']; ?></td>
                <td><?php echo $row['total_sold']; ?></td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>
    <!-- CASHIER PERFORMANCE -->
    <div class="section">
        <h3>Cashier Performance</h3>
        <table>
            <tr>
                <th>Cashier</th>
                <th>Total Sales</th>
            </tr>
            <?php while($row=mysqli_fetch_assoc($cashier_perf)): ?>
            <tr>
                <td><?php echo $row['fullname']; ?></td>
                <td>₱ <?php echo number_format($row['total_sales'],2); ?></td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>

    <!-- INVENTORY TABLE -->
    <div class="section">
        <h3>Inventory Monitoring</h3>
        <table>
            <tr>
                <th>Product</th>
                <th>Category</th>
                <th>Price</th>
                <th>Stock</th>
            </tr>
            <?php while($row=mysqli_fetch_assoc($inventory_table)): ?>
            <tr class="<?php echo ($row['total_stock'] <= $row['reorder_level']) ? 'low-stock' : ''; ?>">
                <td><?php echo $row['product_name']; ?></td>
                <td><?php echo $row['category_name']; ?></td>
                <td>₱ <?php echo number_format($row['price'],2); ?></td>
                <td><?php echo $row['total_stock']; ?></td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>
</body>
</html>
