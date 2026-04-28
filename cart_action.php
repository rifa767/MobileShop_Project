<?php
session_start();

if (isset($_POST['add_to_cart'])) {
    $id = $_POST['product_id'];

    // Initialize cart if not exists
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    // Add or increment quantity
    if (isset($_SESSION['cart'][$id])) {
        $_SESSION['cart'][$id]++;
    } else {
        $_SESSION['cart'][$id] = 1;
    }

    // Go back to shop
    header("Location: index.php");
    exit();
}
