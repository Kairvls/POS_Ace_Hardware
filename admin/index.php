<?php
session_start();
require_once "../config/database.php";
/** @var mysqli $conn */

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    header("Location: ../login.php");
    exit();
}

$page = $_GET['page'] ?? 'dashboard';

ob_start();

switch($page){
    case 'dashboard':
        include "dashboard.php";
        break;

    case 'products':
        include "products/index.php";
        break;

    case 'supplier':
        include "supplier.php";
        break;

    case 'categories':
        include "categories.php";
        break;

    case 'inventory':
        include "inventory.php";
        break;

    case 'sales':
        include "sales.php";
        break;

    case 'reports':
        include "reports.php";
        break;

    default:
        echo "<h2>Page Not Found</h2>";
}

$content = ob_get_clean();

// Now load layout
include "layout.php";
