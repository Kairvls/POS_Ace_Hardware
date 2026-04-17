<?php
// sidebar.php
$currentFile = basename($_SERVER['PHP_SELF']); // e.g., "dashboard.php"
?>

<?php
// header.php
?>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
        .sidebar {
            width: 260px;
            height: 100vh;
            background: white;
            position: fixed;
            padding: 20px;
            box-shadow: 4px 0 20px rgba(0,0,0,0.1);
            border-top-right-radius: 30px;

            display: flex;
            flex-direction: column;
            transition: 0.3s ease;
            overflow: hidden;
        }

        /* logo */
        .sidebar img {
            width: 75%;
            margin: 10px auto 20px;
            transition: 0.3s ease;
        }

        /* links */
        .sidebar a {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #111;
            text-decoration: none;
            margin: 8px 0;
            padding: 12px 15px;
            border-radius: 8px;
            font-size: 14px;
            transition: 0.2s ease;
        }

        /* hover */
        .sidebar a:hover {
            background: #F3F4F6;

            width: calc(100% + 20px);   /* extend to edge */
                    margin-right: -12px;         /* cancel .menu-links padding */
                    border-radius: 8px 0 0 8px; /* modern sidebar look */
                
        }

        /* ACTIVE (NORMAL) */
        .sidebar a.active {
            background: #111827;
            color: white;
            font-weight: 600;
            position: relative;

            width: calc(100% + 20px);   /* extend to edge */
                    margin-right: -12px;         /* cancel .menu-links padding */
                    border-radius: 8px 0 0 8px; /* modern sidebar look */
                
        }

        .sidebar a.active::before {
            content: "";
            position: absolute;
            left: 0;
            top: 8px;
            bottom: 8px;
            width: 4px;
            border-radius: 10px;
            background: linear-gradient(180deg, #3b82f6, #06b6d4);
            box-shadow: 0 0 10px rgba(59,130,246,0.6);
        }
        /* icons */
        .sidebar a svg {
            width: 18px;
            height: 18px;
            flex-shrink: 0;
        }

        /* toggle button */
        .toggle-btns {
            margin-top: auto;
            background: transparent;
            color: black;
            font-size: 20px;
            font-weight: bold;
            padding: 14px;
            border-radius: 10px;
            cursor: pointer;
            transition: 0.3s ease;
        }

        .toggle-btns:hover {
            background: transparent;
            border: 1px solid #e5e7eb;
            color: gray;
        }

        /* ================= COLLAPSED MODE ================= */

        .sidebar.collapsed {
            width: 80px;
        }

        /* hide text when collapsed */
        .sidebar.collapsed a span {
            display: none;
        }

        /* center icons */
        .sidebar.collapsed a {
            justify-content: center;
        }

        /* shrink logo */
        .sidebar.collapsed img {
            width: 40px;
        }

        /* fix active style in collapsed */
        .sidebar.collapsed a.active {
            width: 50px;
            margin: 10px auto;
            border-radius: 10px;

            width: calc(100% + 20px);   /* extend to edge */
            margin-right: -12px;         /* cancel .menu-links padding */
            border-radius: 8px 0 0 8px; /* modern sidebar look */
        }
        
        body.sidebar-collapsed .content {
            margin-left: 80px;
        }
</style>

<div class="sidebar">
    <img src="../assets/images/Ace-Hardware-logo.png" alt="Ace Hardware Logo">

    <a href="dashboard.php" data-title="Dashboard" class="<?= $currentFile == 'dashboard.php' ? 'active' : '' ?>">
        <!-- Dashboard Icon -->
        <svg xmlns="http://www.w3.org/2000/svg" data-title="Dashboard" width="18" height="18" fill="currentColor" class="bi bi-house" viewBox="0 0 16 16">
        <path d="M8.707 1.5a1 1 0 0 0-1.414 0L.646 8.146a.5.5 0 0 0 .708.708L2 8.207V13.5A1.5 1.5 0 0 0 3.5 15h9a1.5 1.5 0 0 0 1.5-1.5V8.207l.646.647a.5.5 0 0 0 .708-.708L13 5.793V2.5a.5.5 0 0 0-.5-.5h-1a.5.5 0 0 0-.5.5v1.293zM13 7.207V13.5a.5.5 0 0 1-.5.5h-9a.5.5 0 0 1-.5-.5V7.207l5-5z"/>
        </svg>
        <span style="margin-left:6px">Dashboard</span>
        
    </a>

    <a href="pos.php" class="<?= $currentFile == 'pos.php' ? 'active' : '' ?>">
        <!-- POS Icon -->
        <svg xmlns="http://www.w3.org/2000/svg" data-title="Start POS" width="18" height="18" fill="currentColor" class="bi bi-tv" viewBox="0 0 16 16">
        <path d="M2.5 13.5A.5.5 0 0 1 3 13h10a.5.5 0 0 1 0 1H3a.5.5 0 0 1-.5-.5M13.991 3l.024.001a1.5 1.5 0 0 1 .538.143.76.76 0 0 1 .302.254c.067.1.145.277.145.602v5.991l-.001.024a1.5 1.5 0 0 1-.143.538.76.76 0 0 1-.254.302c-.1.067-.277.145-.602.145H2.009l-.024-.001a1.5 1.5 0 0 1-.538-.143.76.76 0 0 1-.302-.254C1.078 10.502 1 10.325 1 10V4.009l.001-.024a1.5 1.5 0 0 1 .143-.538.76.76 0 0 1 .254-.302C1.498 3.078 1.675 3 2 3zM14 2H2C0 2 0 4 0 4v6c0 2 2 2 2 2h12c2 0 2-2 2-2V4c0-2-2-2-2-2"/>
        </svg>
        <span style="margin-left:6px">Start POS</span>
        
    </a>

    <a href="../logout.php" class="<?= $currentFile == 'logout.php' ? 'active' : '' ?>">
        <!-- Logout Icon -->
        <svg xmlns="http://www.w3.org/2000/svg" data-title="Logout" width="18" height="18" fill="currentColor" class="bi bi-box-arrow-left" viewBox="0 0 16 16">
        <path fill-rule="evenodd" d="M6 12.5a.5.5 0 0 0 .5.5h8a.5.5 0 0 0 .5-.5v-9a.5.5 0 0 0-.5-.5h-8a.5.5 0 0 0-.5.5v2a.5.5 0 0 1-1 0v-2A1.5 1.5 0 0 1 6.5 2h8A1.5 1.5 0 0 1 16 3.5v9a1.5 1.5 0 0 1-1.5 1.5h-8A1.5 1.5 0 0 1 5 12.5v-2a.5.5 0 0 1 1 0z"/>
        <path fill-rule="evenodd" d="M.146 8.354a.5.5 0 0 1 0-.708l3-3a.5.5 0 1 1 .708.708L1.707 7.5H10.5a.5.5 0 0 1 0 1H1.707l2.147 2.146a.5.5 0 0 1-.708.708z"/>
        </svg>
        <span style="margin-left:6px">Logout</span>
        
    </a>

    <button id="toggleSidebar" class="toggle-btns">☰</button>
</div>

<script>
const sidebar = document.querySelector('.sidebar');
const toggleBtn = document.getElementById('toggleSidebar');

/* ================= LOAD SAVED STATE ================= */
window.addEventListener("load", () => {
    const state = localStorage.getItem("sidebarState");

    if(state === "collapsed"){
        sidebar.classList.add("collapsed");
        document.body.classList.add("sidebar-collapsed");
    }
});

/* ================= TOGGLE ================= */
toggleBtn.addEventListener('click', () => {
    sidebar.classList.toggle('collapsed');
    document.body.classList.toggle('sidebar-collapsed');

    const isCollapsed = sidebar.classList.contains('collapsed');
    localStorage.setItem("sidebarState", isCollapsed ? "collapsed" : "expanded");
});

/* ================= MOBILE HAMBURGER SUPPORT ================= */
function toggleMobileSidebar(){
    sidebar.classList.toggle("mobile-open");
}
</script>