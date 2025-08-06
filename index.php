<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Simple routing
$page = $_GET['page'] ?? 'home';

switch($page) {
    case 'home':
        include 'pages/home.php';
        break;
    case 'products':
        include 'pages/products.php';
        break;
    case 'product':
        include 'pages/product-detail.php';
        break;
    case 'cart':
        include 'pages/cart.php';
        break;
    case 'checkout':
        include 'pages/checkout.php';
        break;
    case 'order-success':
        include 'pages/order-success.php';
        break;
    case 'login':
        include 'pages/login.php';
        break;
    case 'register':
        include 'pages/register.php';
        break;
    case 'logout':
        include 'pages/logout.php';
        break;
    case 'admin':
        include 'admin/index.php';
        break;
    case 'admin-products':
        include 'admin/products.php';
        break;
    case 'admin-categories':
        if (file_exists('admin/categories.php')) {
            include 'admin/categories.php';
        } else {
            include 'pages/404.php';
        }
        break;
    case 'admin-orders':
        if (file_exists('admin/orders.php')) {
            include 'admin/orders.php';
        } else {
            include 'pages/404.php';
        }
        break;
    case 'admin-users':
        if (file_exists('admin/users.php')) {
            include 'admin/users.php';
        } else {
            include 'pages/404.php';
        }
        break;
    case 'admin-order-detail':
        if (file_exists('admin/order-detail.php')) {
            include 'admin/order-detail.php';
        } else {
            include 'pages/404.php';
        }
        break;
    default:
        include 'pages/404.php';
        break;
}
?>
