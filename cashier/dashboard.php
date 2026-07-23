<?php
session_start();
require_once "../config/database.php";
/** @var mysqli $conn */

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'cashier'){
    header("Location: ../login.php");
    exit();
}

// --- Fetch sales data ---
/* =========================================
   GET CASHIER ID
========================================= */

$username = $_SESSION['username'];

$getCashier = mysqli_query($conn, "

    SELECT id

    FROM users

    WHERE username = '$username'

    LIMIT 1

");

$cashier = mysqli_fetch_assoc($getCashier);

$cashier_id = $cashier['id'];

/* =========================================
   DASHBOARD STATS
========================================= */

$today_sales = mysqli_fetch_assoc(mysqli_query($conn, "

    SELECT SUM(total_amount) as total

    FROM sales

    WHERE DATE(created_at)=CURDATE()

    AND cashier_id=$cashier_id

"))['total'] ?? 0;

$transactions = mysqli_fetch_assoc(mysqli_query($conn, "

    SELECT COUNT(*) as total

    FROM sales

    WHERE DATE(created_at)=CURDATE()

    AND cashier_id=$cashier_id

"))['total'] ?? 0;

$weekly_sales = mysqli_fetch_assoc(mysqli_query($conn, "

    SELECT SUM(total_amount) as total

    FROM sales

    WHERE YEARWEEK(created_at,1)=YEARWEEK(CURDATE(),1)

    AND cashier_id=$cashier_id

"))['total'] ?? 0;

$monthly_sales = mysqli_fetch_assoc(mysqli_query($conn, "

    SELECT SUM(total_amount) as total

    FROM sales

    WHERE MONTH(created_at)=MONTH(CURDATE())

    AND YEAR(created_at)=YEAR(CURDATE())

    AND cashier_id=$cashier_id

"))['total'] ?? 0;

$items_sold = mysqli_fetch_assoc(mysqli_query($conn, "

    SELECT SUM(si.quantity) as total_qty

    FROM sale_items si

    JOIN sales s
    ON si.sale_id=s.id

    WHERE DATE(s.created_at)=CURDATE()

    AND s.cashier_id=$cashier_id

"))['total_qty'] ?? 0;
$low_stock_count = mysqli_num_rows(mysqli_query($conn, "

    SELECT 
        p.product_name,

        SUM(i.quantity) AS total_stock,

        MAX(p.reorder_level) AS reorder_level

    FROM products p

    INNER JOIN inventory_restock i
    ON p.id = i.product_id

    GROUP BY p.id, p.product_name

    HAVING total_stock <= reorder_level

"));

$top_products_query = mysqli_query($conn,"SELECT p.product_name, SUM(si.quantity) as sold_qty FROM sale_items si JOIN products p ON si.product_id=p.id JOIN sales s ON si.sale_id=s.id WHERE DATE(s.created_at)=CURDATE() AND s.cashier_id=".$cashier_id." GROUP BY si.product_id ORDER BY sold_qty DESC LIMIT 5");
$top_products = []; while($row = mysqli_fetch_assoc($top_products_query)) $top_products[]=$row;

$sales_chart_query = mysqli_query($conn,"SELECT DATE(created_at) as date, SUM(total_amount) as total FROM sales WHERE created_at>=DATE_SUB(CURDATE(), INTERVAL 6 DAY) AND cashier_id=".$cashier_id." GROUP BY DATE(created_at) ORDER BY DATE(created_at)");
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

/* =========================================
   RESET
========================================= */

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:'Segoe UI',sans-serif;
}

body{

    background:#f8f8f8;

    display:flex;

    color:#1f2937;

}

/* =========================================
   CONTENT
========================================= */

.content{

    padding:30px;

    width:100%;

    transition:.3s ease;

}

body.sidebar-expanded .content{

    margin-left:260px;

    width:calc(100% - 260px);

}

body.sidebar-collapsed .content{

    margin-left:80px;

    width:calc(100% - 80px);

}

@media(max-width:768px){

    .content{

        margin-left:0 !important;

        width:100% !important;

        padding:20px;

    }

}

/* =========================================
   HEADER
========================================= */

.dashboard-header{

    display:flex;

    justify-content:space-between;

    align-items:center;

    margin-bottom:30px;

}

.dashboard-header h1{

    font-size:32px;

    color:#7f1d1d;

    font-weight:800;

}

.dashboard-header p{

    color:#6b7280;

    margin-top:6px;

    font-size:15px;

}

/* =========================================
   HERO CARD
========================================= */

.hero-card{

    background:
    linear-gradient(
        135deg,
        #7f1d1d,
        #dc2626
    );

    color:white;

    padding:34px;

    border-radius:28px;

    margin-bottom:30px;

    display:flex;

    justify-content:space-between;

    align-items:center;

    overflow:hidden;

    position:relative;

    box-shadow:
    0 20px 40px rgba(127,29,29,0.18);

}

.hero-card::before{

    content:'';

    position:absolute;

    width:300px;
    height:300px;

    background:rgba(255,255,255,0.05);

    border-radius:50%;

    right:-100px;
    top:-100px;

}

.hero-text{

    position:relative;
    z-index:2;

}

.hero-text h2{

    font-size:32px;

    margin-bottom:12px;

    font-weight:700;

}

.hero-text p{

    color:rgba(255,255,255,0.85);

    font-size:15px;

}

.hero-badge{

    position:relative;

    z-index:2;

    background:white;

    color:#7f1d1d;

    padding:18px 24px;

    border-radius:20px;

    font-weight:700;

    font-size:16px;

    min-width:180px;

    text-align:center;

    box-shadow:
    0 10px 25px rgba(0,0,0,0.15);

}

/* =========================================
   STATS GRID
========================================= */

.top-cards{

    display:grid;

    grid-template-columns:
    repeat(auto-fit,minmax(240px,1fr));

    gap:22px;

    margin-bottom:30px;

}

/* =========================================
   CARD
========================================= */

.ui-card{

    background:white;

    border-radius:24px;

    padding:24px;

    border:1px solid #f1f1f1;

    box-shadow:
    0 8px 28px rgba(0,0,0,0.05);

    transition:.25s ease;

    overflow:hidden;

    position:relative;

}

.ui-card:hover{

    transform:translateY(-6px);

    box-shadow:
    0 18px 40px rgba(220,38,38,0.12);

}

.ui-card-top{

    display:flex;

    justify-content:space-between;

    align-items:center;

    margin-bottom:18px;

}

/* =========================================
   ICON
========================================= */

.ui-icon{

    width:58px;

    height:58px;

    border-radius:18px;

    display:flex;

    justify-content:center;

    align-items:center;

    font-size:28px;

    background:#fee2e2;

    color:#b91c1c;

}

/* =========================================
   TAG
========================================= */

.ui-tag{

    background:#7f1d1d;

    color:white;

    padding:8px 14px;

    border-radius:999px;

    font-size:12px;

    font-weight:600;

}

/* =========================================
   TEXT
========================================= */

.ui-title{

    font-size:14px;

    color:#6b7280;

    margin-bottom:10px;

}

.ui-price{

    font-size:32px;

    font-weight:800;

    color:#111827;

}

.ui-sub{

    margin-top:10px;

    color:#9ca3af;

    font-size:13px;

    line-height:1.5;

}

/* =========================================
   CHART SECTION
========================================= */

.cards{

    display:grid;

    grid-template-columns:
    repeat(auto-fit,minmax(350px,1fr));

    gap:24px;

}

.chart-card{

    background:white;

    border-radius:26px;

    padding:26px;

    border:1px solid #f1f1f1;

    box-shadow:
    0 8px 28px rgba(0,0,0,0.05);

}

.chart-card h3{

    font-size:19px;

    margin-bottom:22px;

    color:#7f1d1d;

    font-weight:700;

}

.chart-card canvas{

    width:100% !important;

    height:320px !important;

}

/* =========================================
   QUICK ACTION
========================================= */

.quick-action{

    margin-top:34px;

    display:flex;

    justify-content:flex-end;

}

.quick-btn{

    background:
    linear-gradient(
        135deg,
        #7f1d1d,
        #dc2626
    );

    color:white;

    text-decoration:none;

    padding:16px 30px;

    border-radius:18px;

    font-weight:600;

    transition:.25s ease;

    display:inline-flex;

    align-items:center;

    gap:10px;

    box-shadow:
    0 10px 25px rgba(127,29,29,0.18);

}

.quick-btn:hover{

    transform:translateY(-4px);

    box-shadow:
    0 18px 38px rgba(220,38,38,0.25);

}

/* =========================================
   RESPONSIVE
========================================= */

@media(max-width:768px){

    .hero-card{

        flex-direction:column;

        align-items:flex-start;

        gap:22px;

    }

    .dashboard-header{

        flex-direction:column;

        align-items:flex-start;

        gap:10px;

    }

    .hero-text h2{

        font-size:26px;

    }

    .ui-price{

        font-size:28px;

    }

}

</style>
</head>
<body class="sidebar-expanded">
<?php include 'sidebar.php'; ?>
    <div class="content">

    <!-- =========================================
    HEADER
    ========================================= -->

    <div class="dashboard-header">

        

    </div>

    <!-- =========================================
    HERO SECTION
    ========================================= -->

    <div class="hero-card">

        <div class="hero-text">

            <h2>
                Welcome back,
                <?php echo htmlspecialchars($_SESSION['username']); ?>
            </h2>

            <p>
                Here's your latest cashier activity and sales overview.
            </p>

        </div>

        <div class="hero-badge">

            Today's Sales

            <br><br>

            ₱ <?php echo number_format($today_sales,2); ?>

        </div>

    </div>

    <!-- =========================================
    STATS CARDS
    ========================================= -->

    <div class="top-cards">

        <!-- TODAY SALES -->
        <div class="ui-card">

            <div class="ui-card-top">

                <div class="ui-icon">
                    💰
                </div>

                <div class="ui-tag">
                    Today
                </div>

            </div>

            <p class="ui-title">
                Today's Sales
            </p>

            <p class="ui-price">
                ₱ <?php echo number_format($today_sales,2); ?>
            </p>

            <p class="ui-sub">
                <?php echo $transactions; ?> completed transactions
            </p>

        </div>

        <!-- TRANSACTIONS -->
        <div class="ui-card">

            <div class="ui-card-top">

                <div class="ui-icon">
                    🧾
                </div>

                <div class="ui-tag">
                    Records
                </div>

            </div>

            <p class="ui-title">
                Transactions
            </p>

            <p class="ui-price">
                <?php echo $transactions; ?>
            </p>

            <p class="ui-sub">
                Processed today
            </p>

        </div>

        <!-- WEEKLY SALES -->
        <div class="ui-card">

            <div class="ui-card-top">

                <div class="ui-icon">
                    📈
                </div>

                <div class="ui-tag">
                    Weekly
                </div>

            </div>

            <p class="ui-title">
                Weekly Sales
            </p>

            <p class="ui-price">
                ₱ <?php echo number_format($weekly_sales,2); ?>
            </p>

            <p class="ui-sub">

                Avg/day:
                ₱ <?php echo $weekly_sales > 0
                    ? number_format($weekly_sales / 7,2)
                    : "0.00"; ?>

            </p>

        </div>

        <!-- MONTHLY -->
        <div class="ui-card">

            <div class="ui-card-top">

                <div class="ui-icon">
                    📊
                </div>

                <div class="ui-tag">
                    Monthly
                </div>

            </div>

            <p class="ui-title">
                Monthly Sales
            </p>

            <p class="ui-price">
                ₱ <?php echo number_format($monthly_sales,2); ?>
            </p>

            <p class="ui-sub">

                Avg/day:
                ₱ <?php echo $monthly_sales > 0
                    ? number_format($monthly_sales / 30,2)
                    : "0.00"; ?>

            </p>

        </div>

        <!-- ITEMS SOLD -->
        <div class="ui-card">

            <div class="ui-card-top">

                <div class="ui-icon">
                    📦
                </div>

                <div class="ui-tag">
                    Items
                </div>

            </div>

            <p class="ui-title">
                Items Sold
            </p>

            <p class="ui-price">
                <?php echo $items_sold; ?>
            </p>

            <p class="ui-sub">

                Total products sold today

            </p>

        </div>

        <!-- LOW STOCK -->
        <div class="ui-card">

            <div class="ui-card-top">

                <div class="ui-icon">
                    ⚠️
                </div>

                <div class="ui-tag">
                    Warning
                </div>

            </div>

            <p class="ui-title">
                Low Stock Products
            </p>

            <p class="ui-price">
                <?php echo $low_stock_count; ?>
            </p>

            <p class="ui-sub">

                Needs restocking soon

            </p>

        </div>

        <!-- TOP PRODUCTS -->
        <div class="ui-card">

            <div class="ui-card-top">

                <div class="ui-icon">
                    🏆
                </div>

                <div class="ui-tag">
                    Top
                </div>

            </div>

            <p class="ui-title">
                Best Selling Products
            </p>

            <p class="ui-price">
                <?php echo count($top_products); ?>
            </p>

            <p class="ui-sub">

                Most sold products today

            </p>

        </div>

        <!-- POS -->
        <div class="ui-card">

            <div class="ui-card-top">

                <div class="ui-icon">
                    🛒
                </div>

                <div class="ui-tag">
                    POS
                </div>

            </div>

            <p class="ui-title">
                Start Selling
            </p>

            <p class="ui-price">
                
            </p>

            <div style="margin-top:18px;">

                <a
                    href="pos.php"
                    class="quick-btn"
                >
                    Open POS
                </a>

            </div>

        </div>

    </div>

    <!-- =========================================
    CHARTS
    ========================================= -->

    <div class="cards" style="margin-top:35px;">

        <div class="chart-card">

            <h3>
                Sales Last 7 Days
            </h3>

            <canvas id="salesChart"></canvas>

        </div>

        <div class="chart-card">

            <h3>
                Top Products Sold Today
            </h3>

            <canvas id="topProductsChart"></canvas>

        </div>

    </div>

</div>






<script>

document.addEventListener("DOMContentLoaded", () => {

    Chart.defaults.font.family = "Segoe UI";

    Chart.defaults.color = "#5c3333";

    /* =========================================
       SALES CHART
    ========================================= */

    const salesCtx =
        document
        .getElementById("salesChart");

    if(salesCtx){

        const ctx = salesCtx.getContext("2d");

        const gradient =
            ctx.createLinearGradient(0,0,0,320);

        gradient.addColorStop(
            0,
            "rgba(139,94,60,0.35)"
        );

        gradient.addColorStop(
            1,
            "rgba(139,94,60,0)"
        );

        new Chart(ctx, {

            type: "line",

            data: {

                labels:
                    <?php echo json_encode($sales_chart_labels); ?>,

                datasets: [{

                    label: "Sales",

                    data:
                        <?php echo json_encode($sales_chart_data); ?>,

                    borderColor: "#5c3333",

                    backgroundColor: gradient,

                    fill: true,

                    tension: 0.4,

                    borderWidth: 3,

                    pointRadius: 4,

                    pointBackgroundColor: "#8b3c3c"

                }]
            },

            options: {

                responsive: true,

                maintainAspectRatio: false,

                plugins: {

                    legend: {
                        display: false
                    }

                },

                scales: {

                    x: {

                        grid: {
                            display: false
                        }

                    },

                    y: {

                        grid: {

                            color:
                            "rgba(92, 51, 51, 0.08)"

                        }

                    }

                }

            }

        });

    }

    /* =========================================
       TOP PRODUCTS CHART
    ========================================= */

    const topCtx =
        document
        .getElementById("topProductsChart");

    if(topCtx){

        new Chart(topCtx, {

            type: "bar",

            data: {

                labels:
                    <?php echo json_encode($top_products_labels); ?>,

                datasets: [{

                    data:
                        <?php echo json_encode($top_products_data); ?>,

                    backgroundColor: "#8b3c3c",

                    borderRadius: 12,

                    borderSkipped: false

                }]
            },

            options: {

                responsive: true,

                maintainAspectRatio: false,

                plugins: {

                    legend: {
                        display: false
                    }

                },

                scales: {

                    x: {

                        grid: {
                            display: false
                        }

                    },

                    y: {

                        grid: {

                            color:
                            "rgba(92, 51, 51, 0.08)"

                        }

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


</body>
</html>