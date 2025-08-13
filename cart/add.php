<?php
require_once '../includes/config.php';

if (!isLoggedIn()) {
    $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
    flash('message', 'Please login to add items to cart', 'warning');
    redirect('/user/login.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['product_id'])) {
    $product_id = (int)$_POST['product_id'];
    $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;
    
    // Validate quantity
    if ($quantity < 1) {
        flash('message', 'Quantity must be at least 1', 'danger');
        redirect($_SERVER['HTTP_REFERER'] ?? '/products.php');
    }
    
    // Check product exists and has enough stock
    $sql = "SELECT * FROM Products WHERE ProductID = ?";
    $params = array($product_id);
    $stmt = sqlsrv_query($conn, $sql, $params);
    
    if ($stmt === false) {
        die(print_r(sqlsrv_errors(), true));
    }
    
    $product = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
    
    if (!$product) {
        flash('message', 'Product not found', 'danger');
        redirect('/products.php');
    }
    
    if ($product['Stock'] < $quantity) {
        flash('message', 'Not enough stock available', 'danger');
        redirect($_SERVER['HTTP_REFERER'] ?? '/products.php');
    }
    
    // Initialize cart if not exists
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = array();
    }
    
    // Add or update item in cart
    if (isset($_SESSION['cart'][$product_id])) {
        $_SESSION['cart'][$product_id] += $quantity;
    } else {
        $_SESSION['cart'][$product_id] = $quantity;
    }
    
    flash('message', 'Product added to cart!', 'success');
    redirect('/cart/view.php');
} else {
    flash('message', 'Invalid request', 'danger');
    redirect('/products.php');
}
?>