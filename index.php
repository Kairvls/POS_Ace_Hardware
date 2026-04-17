<?php
// Total Products
$product_count_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM products");
$product_count = mysqli_fetch_assoc($product_count_query)['total'];

// Total Sales Today
$sales_today_query = mysqli_query($conn, "
    SELECT SUM(total_amount) as total 
    FROM sales 
    WHERE DATE(created_at) = CURDATE()
");
$sales_today = mysqli_fetch_assoc($sales_today_query)['total'];
if(!$sales_today) $sales_today = 0;

// Low Stock
$low_stock_query = mysqli_query($conn, "
    SELECT COUNT(*) as total 
    FROM products 
    WHERE quantity <= minimum_level
");
$low_stock = mysqli_fetch_assoc($low_stock_query)['total'];

// Monthly Sales
$monthly_sales_query = mysqli_query($conn, "
    SELECT SUM(total_amount) as total 
    FROM sales 
    WHERE MONTH(created_at) = MONTH(CURDATE()) 
    AND YEAR(created_at) = YEAR(CURDATE())
");
$monthly_sales = mysqli_fetch_assoc($monthly_sales_query)['total'];
if(!$monthly_sales) $monthly_sales = 0;

// Inventory Overview
$inventory_query = mysqli_query($conn, "
    SELECT SUM(quantity) as total_stock 
    FROM products
");
$total_inventory = mysqli_fetch_assoc($inventory_query)['total_stock'];
if(!$total_inventory) $total_inventory = 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <style>
        h1 {
            margin-bottom: 20px;
            font-family:Verdana, Geneva, Tahoma, sans-serif;
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
        }

        .card {
            padding: 25px;
            border-radius: 16px;
            background: linear-gradient(135deg, #ffffff, #fff0f0); 
            box-shadow: 0 8px 20px rgba(0,0,0,0.08);
            transition: transform 0.3s, box-shadow 0.3s;
            cursor: default;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 25px rgba(0,0,0,0.12);
        }

        .card h3 {
            font-size: 14px;
            font-weight: 500;
            color: #555;
            margin-bottom: 12px;
            letter-spacing: 0.5px;
        }

        .card h2 {
            font-size: 26px;
            font-weight: 700;
            color: #c8102e; /* Ace Hardware red */
        }

        .card .currency {
            font-size: 20px;
            color: #c8102e;
        }
    </style>
</head>
<body>
    <h1>Welcome, <?php echo $_SESSION['fullname']; ?></h1>
    <div class="cards">
    <div class="card">
        <h3>Total Products</h3>
        <h2><?php echo $product_count; ?></h2>
    </div>

    <div class="card">
        <h3>Sales Today</h3>
        <h2 class="currency">₱ <?php echo number_format($sales_today,2); ?></h2>
    </div>

    <div class="card">
        <h3>Low Stock Items</h3>
        <h2><?php echo $low_stock; ?></h2>
    </div>

    <div class="card">
        <h3>Monthly Sales</h3>
        <h2 class="currency">₱ <?php echo number_format($monthly_sales,2); ?></h2>
    </div>

    <div class="card">
        <h3>Inventory Overview</h3>
        <h2><?php echo $total_inventory; ?></h2>
    </div>
</div>

</body>
</html>
<?php
    // =====================
    // DATABASE QUERIES
    // =====================
    // Total Products
    $product_count = mysqli_fetch_assoc(
        mysqli_query($conn, "SELECT COUNT(*) as total FROM products")
    )['total'];

    // Sales Today
    $sales_today = mysqli_fetch_assoc(
        mysqli_query($conn, "
            SELECT SUM(total_amount) as total 
            FROM sales 
            WHERE DATE(created_at)=CURDATE()
        ")
    )['total'] ?? 0;

    // Monthly Sales
    $monthly_sales = mysqli_fetch_assoc(
        mysqli_query($conn, "
            SELECT SUM(total_amount) as total 
            FROM sales 
            WHERE MONTH(created_at)=MONTH(CURDATE()) 
            AND YEAR(created_at)=YEAR(CURDATE())
        ")
    )['total'] ?? 0;

    // Low Stock Count
    $low_stock_count = mysqli_fetch_assoc(
        mysqli_query($conn, "
            SELECT COUNT(*) as total 
            FROM products 
            WHERE quantity <= minimum_level
        ")
    )['total'];

    // Low Stock List (Top 5)
    $low_stock_query = mysqli_query($conn, "
        SELECT product_name, quantity 
        FROM products 
        WHERE quantity <= minimum_level
        ORDER BY quantity ASC
        LIMIT 5
    ");
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        font-family: 'Segoe UI', sans-serif;
        background: #eef2f7;
        display: flex;
    }


    /* ================= MAIN ================= */
    .main {
        flex: 1;
        padding: 20px 25px;  
    }

    /* ================= NAVBAR ================= */
    .navbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px; 
    }

    .search-box input {
        padding: 8px 12px;
        width: 260px;
        border-radius: 8px;
        border: 1px solid #ddd;
        font-size: 14px;
    }

    /* ================= GRID ================= */
    .dashboard-layout {
        display: grid;
        grid-template-columns: 2fr 1fr; 
        grid-template-rows: auto auto;
        gap: 20px;
    }

    .left-top {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
    }

    .monthly-overview {
        margin-top: 20px;
    }

    .monthly-card {
        height: 100%;
    }

    /* ================= CARD ================= */
    .card {
        background: white;
        border-radius: 10px;
        padding: 14px;
        box-shadow: 0 2px 6px rgba(0,0,0,0.05);
        height: 120px;
    }

    .monthly-card {
        min-height: 280px;
    }

    .card h4 {
        font-size: 12px;
        color: #6b7280;
    }

    .card h2 {
        font-size: 18px;
    }

    .mini-chart {
        position: relative;
        height: 70px;  
        width: 100%;
    }

    /* ================= ALERT ================= */
    .alert {
        background: #fee2e2;
        border-left: 5px solid #dc2626;
        padding: 15px;
        border-radius: 10px;
        margin-bottom: 20px;
        font-size: 14px;
    }

    .alert ul {
        margin-top: 8px;
        padding-left: 18px;
    }

    /* ================= CHART ================= */
    .chart-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
    }

    .chart-card {
        background: white;
        border-radius: 12px;
        padding: 18px;
        box-shadow: 0 3px 12px rgba(0,0,0,0.04);
        height: 250px;
    }
    .chart-card canvas {
        height: 240px !important;
    }
</style>
</head>
<body>
    <!-- NAVBAR -->
    <div class="navbar">
        <div class="search-box">
            <input type="text" placeholder="Search or type command...">
        </div>
        <div class="profile">
            Welcome, <?php echo $_SESSION['fullname']; ?>
        </div>
    </div>

    <!-- TOP CARDS -->
    <div class="dashboard-layout">

        <!-- LEFT SIDE -->
        <div>

            <div class="left-top">
                <div class="card">
                    <h4>Total Products</h4>
                    <h2><?php echo $product_count; ?></h2>
                </div>

                <div class="card">
                    <h4>Sales Today</h4>
                    <h2>₱ <?php echo number_format($sales_today,2); ?></h2>
                </div>
            </div>

            <div class="chart-card monthly-overview">
                <h4>Monthly Sales Overview</h4>
                <canvas id="barChart"></canvas>
            </div>

        </div>

        <!-- RIGHT SIDE -->
        <div class="card monthly-card">
            <h4>Monthly Sales</h4>
            <h2>₱ <?php echo number_format($monthly_sales,2); ?></h2>
            <div class="mini-chart">
                <canvas id="targetChart"></canvas>
            </div>
        </div>

    </div>

    <!-- LOW STOCK ALERT PANEL -->
    <?php if($low_stock_count > 0): ?>
    <div class="card alert" style="margin-bottom:25px;">
        <h4>⚠ Low Stock Alert (<?php echo $low_stock_count; ?> items)</h4>
        <ul>
            <?php while($row = mysqli_fetch_assoc($low_stock_query)): ?>
                <li>
                    <?php echo $row['product_name']; ?> 
                    (<?php echo $row['quantity']; ?> left)
                </li>
            <?php endwhile; ?>
        </ul>
    </div>
    <?php endif; ?>

    <div class="chart-card" style="margin-top:20px;">
        <h4>Revenue Statistics</h4>
        <canvas id="lineChart"></canvas>
    </div>

<script>
    // Doughnut Target
    new Chart(document.getElementById('targetChart'),{
        type:'doughnut',
        data:{
            datasets:[{
                data:[<?php echo $monthly_sales; ?>, 100000-<?php echo $monthly_sales; ?>],
                backgroundColor:['#2563eb','#e5e7eb'],
                borderWidth:0
            }]
        },
        options:{
            responsive:true,
            maintainAspectRatio:false,
            cutout:'75%',
            plugins:{legend:{display:false}}
        }
    });

    // Bar Chart
    new Chart(document.getElementById('barChart'),{
        type:'bar',
        data:{
            labels:['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'],
            datasets:[{
                data:[12000,18000,15000,21000,17000,22000,26000,20000,24000,28000,25000,30000],
                backgroundColor:'#3b82f6'
            }]
        },
        options:{plugins:{legend:{display:false}}}
    });

    // Line Chart
    new Chart(document.getElementById('lineChart'),{
        type:'line',
        data:{
            labels:['Week 1','Week 2','Week 3','Week 4'],
            datasets:[{
                data:[40000,55000,48000,62000],
                borderColor:'#2563eb',
                backgroundColor:'rgba(37,99,235,0.15)',
                tension:0.4,
                fill:true
            }]
        },
        options:{plugins:{legend:{display:false}}}
    });
</script>
</body>
</html>
