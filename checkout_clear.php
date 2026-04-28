<?php
session_start();

// CLEAR CART
unset($_SESSION['cart']);  // now cart count = 0

// REDIRECT TO SUCCESS PAGE
header("Location: order_success.php");
exit();
