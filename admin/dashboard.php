<?php
/** @var mysqli $conn */
$product_count = mysqli_fetch_assoc(
    mysqli_query($conn, "SELECT COUNT(*) as total FROM products")
)['total'] ?? 0;

$sales_today = mysqli_fetch_assoc(
    mysqli_query($conn, "
        SELECT SUM(total_amount) as total 
        FROM sales 
        WHERE DATE(created_at)=CURDATE()
    ")
)['total'] ?? 0;

$monthly_sales = mysqli_fetch_assoc(
    mysqli_query($conn, "
        SELECT SUM(total_amount) as total 
        FROM sales 
        WHERE MONTH(created_at)=MONTH(CURDATE()) 
        AND YEAR(created_at)=YEAR(CURDATE())
    ")
)['total'] ?? 0;

$low_stock_query = mysqli_query($conn, "

    SELECT

        products.product_name,

        SUM(inventory_restock.quantity) AS total_stock,

        products.reorder_level

    FROM inventory_restock

    INNER JOIN products
    ON inventory_restock.product_id = products.id

    GROUP BY
        products.id,
        products.product_name,
        products.reorder_level

    HAVING total_stock <= products.reorder_level

    ORDER BY total_stock ASC

    LIMIT 5

");



$low_stock_count = mysqli_num_rows($low_stock_query);

$monthly_totals = [];
for($m=1;$m<=12;$m++){
    $total = mysqli_fetch_assoc(
        mysqli_query($conn, "
            SELECT SUM(total_amount) as total 
            FROM sales 
            WHERE MONTH(created_at)=$m AND YEAR(created_at)=YEAR(CURDATE())
        ")
    )['total'] ?? 0;
    $monthly_totals[] = $total;
}
$monthly_totals_json = json_encode($monthly_totals);

$weekly_totals = [];
for($w=0;$w<4;$w++){
    $week_start = date('Y-m-d', strtotime("-$w week monday"));
    $week_end = date('Y-m-d', strtotime("-$w week sunday"));
    $total = mysqli_fetch_assoc(
        mysqli_query($conn, "
            SELECT SUM(total_amount) as total 
            FROM sales 
            WHERE DATE(created_at) BETWEEN '$week_start' AND '$week_end'
        ")
    )['total'] ?? 0;
    $weekly_totals[] = $total;
}
$weekly_totals = array_reverse($weekly_totals); // oldest week first
$weekly_totals_json = json_encode($weekly_totals);
?>


    
<style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        font-family: 'Segoe UI', sans-serif;
        background: #f3f4f6;
        color: #333;
    }

    .navbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        padding: 15px 20px;
        background: white;
        
        border-radius: 10px;
        margin-bottom: 15px;
    }

    .searchable.highlight {
        /* border: 2px solid #16a34a;  <- remove */
        box-shadow: 0 0 0 1px gray, 0 4px 12px rgba(0,0,0,0.08); 
        transition: box-shadow 0.3s ease;
    }

    .search-box input {
        padding: 8px 12px;
        width: 260px;
        border-radius: 8px;
        border: 1px solid #ddd;
        font-size: 14px;
    }

    .dashboard {
        display: grid;
        grid-template-columns: 2fr 1fr;
        gap: 20px;
        width: 100%;
        max-width: 100%;
    }

    .left-top {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
    }

    .left-section {
        display: flex;
        flex-direction: column;
    }

    /* ================= CARD STYLING ================= */
    /* ================= CARD BASE ================= */
    .card {
        background: white;
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        padding: 20px;
        position: relative;
        transition: 0.3s ease;
    }

    .card:hover {
        transform: translateY(-6px);
        box-shadow: 0 15px 30px rgba(0,0,0,0.08);
    }

    /* ================= SMALL CARD LAYOUT (NEW) ================= */
    .small-card {
        height: 140px;
        display: grid;

        /* 2x2 layout:
        top-right icon
        bottom-left title + number */
        grid-template-columns: 1fr auto;
        grid-template-rows: auto 1fr;
        align-items: start;
    }

    /* ICON (TOP RIGHT) */
    .small-card h1 {
        grid-column: 2;
        grid-row: 1;
        justify-self: end;
        font-size: 26px;
        margin: 0;
    }

    /* TITLE (BOTTOM LEFT - TOP PART) */
    .small-card h4 {
        grid-column: 1;
        grid-row: 1;
        align-self: start;
        font-size: 15px;
        color: #6b7280;
        margin-top: 8px;
        margin-left: 4px;
    }

    /* NUMBER (BOTTOM LEFT - BIG VALUE) */
    .small-card h2 {
        grid-column: 1;
        grid-row: 2;
        align-self: end;
        font-size: 25px;
        font-weight: 700;
        margin-bottom: 8px;
        color: #111827;
        margin-left: 4px;
    }

    /* REMOVE CENTERING EFFECT */
    .card.small-card {
        text-align: left;
    }

    .card.small-card svg {
        width: 40px;
        height: 40px;
        fill: #dc2626; 
    }

    /* ================= CHART CARDS ================= */
    .chart-card {
        background: white;
        backdrop-filter: blur(14px);
        border-radius: 14px;
        padding: 18px;
        border: 1px solid rgba(59,130,246,0.15);
        margin-top: 20px;
        
        color: #e5e7eb;
    }

    /* THIS FIXES MISSING CHART ISSUE */
    .chart-card canvas {
        width: 100% !important;
        height: 320px !important;
        display: block;
    }

    /* glow wrapper for trading feel 
    .chart-card::before {
        content: "";
        position: absolute;
        inset: 0;
        background: radial-gradient(circle at top left, rgba(245, 240, 240), transparent 60%);
        pointer-events: none;
        border-radius: 14px;
    } */

    /* container fix */
    .chart-container {
        position: relative;
        width: 100%;
        height: 320px;
    }

    /* smooth hover 
    .chart-card:hover {
        transform: translateY(-5px);
        transition: 0.3s ease;
        box-shadow: 0 0 35px rgba(59,130,246,0.2);
    } */

    .monthly-card {
        display: flex;
        flex-direction: column;  
        align-items: center;     
        justify-content: flex-start; 
        text-align: center;
        padding: 20px;
        gap: 12px; 
    }

    .monthly-card svg {
        width: 48px;
        height: 48px;
        fill: #dc2626; 
    }

    .mini-chart {
        position: relative;
        width: 100%;
        height: 250px;
        margin-top: 10px;
    }


    /* VIDEO BODY */
    .video-body {
        height: 150px;
        width: 100%;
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

    /* ================= LOW STOCK ALERT ================= */
    .alert {
        background: #f3f4f6;
        padding: 16px;
        border-radius: 10px;
        border: 1px solid #e5e7eb;
        margin-top: 20px;
        margin-bottom: 20px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    }

    .alert ul {
        margin-top: 10px;
        font-family: Verdana, Geneva, Tahoma, sans-serif;
        font-weight: 400;
        list-style: none;

        display: grid;
        grid-template-columns: repeat(3, 1fr); /* 3 per row */
        gap: 8px;

        padding: 10px;
        border-radius: 2px;
        color: black;
    }

    .alert li {
        background: white;
        padding: 6px 8px;
        border-radius: 6px;
    }

    /* RESPONSIVE CHART WRAPPER */
    .chart-wrapper {
        transition: all 0.3s ease;
        width: 100%;
    }

    /* important: canvas container must fill width */
    .chart-container {
        position: relative;
        width: 100%;
        height: 320px;
        transition: all 0.3s ease;
    }

    /* when sidebar collapses → chart expands smoothly */
    body.sidebar-collapsed .chart-container {
        height: 340px;
    }

    /* optional: make charts feel more spacious when sidebar is collapsed */
    body.sidebar-collapsed .chart-wrapper {
        padding-right: 10px;
    }

    
</style>

    

    

    <div class="dashboard">

        <!-- LEFT SECTION -->
        <div class="left-section">
            <div class="left-top">

                <!-- TOTAL PRODUCTS -->
                <div class="card small-card searchable" data-label="Total Products">
                    <h1>📦</h1>
                    <h4>Total Products</h4>
                    <h2><?php echo $product_count; ?></h2>
                </div>

                <!-- SALES TODAY -->
                <div class="card small-card searchable" data-label="Sales Today">
                    <h1>💰</h1>
                    <h4>Sales Today</h4>
                    <h2>₱ <?php echo number_format($sales_today,2); ?></h2>
                </div>
            </div>

            <div class="chart-card searchable" data-label="Monthly Sales Overview">
                <h4 style="color: black; margin-bottom: 20px; margin-left: 4px;">Monthly Sales Overview</h4>
                <canvas id="barChart"></canvas>
            </div>
        </div>

        <!-- RIGHT SECTION -->
        <div class="card monthly-card searchable" data-label="Monthly Sales">
            
            <div class="video-body">
                <video autoplay muted loop playsinline>
                    <source src="../assets/video/sales.mp4" type="video/mp4">
                </video>
            </div>
            

            <!-- Chart -->
            <div class="mini-chart">
                <canvas id="targetChart"></canvas>
            </div>

            <!-- Label -->
            <h4 style="margin-top: 10px;">Monthly Sales</h4>

            <!-- Amount -->
            <h2>₱ <?php echo number_format($monthly_sales,2); ?></h2>
        </div>
    </div>

    <!-- WEEKLY REVENUE -->
    <div class="chart-card searchable" data-label="Revenue Statistics" style="width:100%;">
        <h4 style="color: black; margin-bottom: 20px; margin-left: 4px;">Revenue Statistics (Last 4 Weeks)</h4>
        <canvas id="salesChart" style="width:100%; height:300px;"></canvas>
    </div>

    <div class="chart-card searchable chart-wrapper" data-label="Revenue Analytics">
        <h4 style="color:black; margin-bottom: 20px; margin-left: 4px;">Revenue Analytics (Auto Responsive)</h4>
        <div class="chart-container">
            <canvas id="responsiveChart"></canvas>
        </div>
    </div>

    

    

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
document.addEventListener("DOMContentLoaded", () => {

    const charts = [];

    function add(chart){
        charts.push(chart);
        return chart;
    }

    function resizeCharts(){
        setTimeout(() => {
            charts.forEach(c => c.resize());
        }, 300);
    }

    /* ================= THEME COLORS ================= */
    const base = "#111728";          // MAIN BACKGROUND THEME
    const accent = "26, 2, 2";        // highlight line
    const grid = "rgba(255,255,255,0.05)";

    Chart.defaults.color = "#cbd5e1";
    Chart.defaults.font.family = "Segoe UI";

    function gradient(ctx, chartArea, opacity = 0.5){
        const g = ctx.createLinearGradient(0, 0, 0, chartArea.bottom);
        g.addColorStop(0, `rgba(242, 7, 7,${opacity})`);
        g.addColorStop(1, "rgba(26, 2, 2)");
        return g;
    }

    /* ================= SALES BAR (UPDATED DARK FINANCE STYLE) ================= */
    const salesCanvas = document.getElementById('salesChart');

    if (salesCanvas) {
        const ctx = salesCanvas.getContext("2d");

        fetch('sales_chart.php')
        .then(res => res.json())
        .then(data => {

            add(new Chart(salesCanvas, {
                type: 'bar',
                data: {
                    labels: data.labels,
                    datasets: [{
                        label: 'Sales',
                        data: data.values,

                        backgroundColor: (context) => {
                            const chart = context.chart;
                            const {ctx, chartArea} = chart;
                            if (!chartArea) return accent;
                            return gradient(ctx, chartArea, 0.85);
                        },

                        borderRadius: 12,
                        borderSkipped: false,
                        barThickness: 20
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,

                    animation: {
                        duration: 1400,
                        easing: "easeOutQuart"
                    },

                    plugins: {
                        legend: { display: false }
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
            }));
        });
    }

    /* ================= DOUGHNUT (DARK TRADING RING) ================= */
    const targetCanvas = document.getElementById('targetChart');

    if (targetCanvas) {

        add(new Chart(targetCanvas, {
            type: 'doughnut',
            data: {
                datasets: [{
                    data: [
                        <?php echo $monthly_sales; ?>,
                        Math.max(0, 100000 - <?php echo $monthly_sales; ?>)
                    ],
                    backgroundColor: [
                        accent,
                        "rgba(235, 211, 211)"
                    ],
                    borderWidth: 0,
                    cutout: "50%"
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,

                animation: {
                    animateRotate: true,
                    duration: 1500
                },

                plugins: {
                    legend: { display: false }
                }
            }
        }));
    }

    /* ================= MONTHLY BAR (CLEAN FINANCE STYLE) ================= */
    const barCanvas = document.getElementById('barChart');

    if (barCanvas) {
        const ctx = barCanvas.getContext("2d");

        add(new Chart(barCanvas, {
            type: 'bar',
            data: {
                labels: ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'],
                datasets: [{
                    data: <?php echo $monthly_totals_json; ?>,

                    backgroundColor: (context) => {
                        const chart = context.chart;
                        const {ctx, chartArea} = chart;
                        if (!chartArea) return accent;
                        return gradient(ctx, chartArea, 0.7);
                    },

                    borderRadius: 14,
                    borderSkipped: false,
                    barThickness: 20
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
                    legend: { display: false }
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
        }));
    }

    /* ================= LINE CHART (TRADINGVIEW STYLE WITH #111728 THEME) ================= */
    const lineCanvas = document.getElementById('responsiveChart');

    if (lineCanvas) {
        const ctx = lineCanvas.getContext("2d");

        const lineGradient = ctx.createLinearGradient(0, 0, 0, 400);
        lineGradient.addColorStop(0, "rgba(239,68,68,0.35)");
        lineGradient.addColorStop(1, "rgba(17,23,40,0)");

        add(new Chart(lineCanvas, {
            type: 'line',
            data: {
                labels: ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'],
                datasets: [{
                    label: 'Revenue',

                    data: <?php echo $monthly_totals_json; ?>,

                    borderColor: "#730202",
                    borderWidth: 3,

                    tension: 0.6, /* smooth trading curve */

                    pointRadius: 1, /* clean trading view style */
                    pointHoverRadius: 6,

                    fill: true,
                    backgroundColor: lineGradient
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,

                animation: {
                    duration: 1800,
                    easing: "easeOutQuart"
                },

                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: base,
                        borderColor: accent,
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
        }));
    }

    /* ================= SIDEBAR RESIZE FIX ================= */
    const toggleBtn = document.getElementById('toggleSidebar');

    if (toggleBtn) {
        toggleBtn.addEventListener('click', resizeCharts);
    }

    const observer = new MutationObserver(resizeCharts);
    observer.observe(document.body, {
        attributes: true,
        attributeFilter: ['class']
    });

});
</script>

