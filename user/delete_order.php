<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

if (!isLoggedIn()) {
    header('HTTP/1.0 403 Forbidden');
    die('Access denied');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('HTTP/1.0 405 Method Not Allowed');
    die('POST requests only');
}

$order_id = (int)$_POST['order_id'] ?? 0;
$user_id = $_SESSION['user_id'];

// Verify order ownership and status
$check = sqlsrv_query(
    $conn,
    "SELECT Status FROM Orders WHERE OrderID = ? AND UserID = ?",
    [$order_id, $user_id]
);


if (!$check || !sqlsrv_has_rows($check)) {
    $_SESSION['error'] = "Order not found";
    header("Location: orders.php");
    exit;
}

$order = sqlsrv_fetch_array($check, SQLSRV_FETCH_ASSOC);

if ($order['Status'] !== 'Processing') {
    $_SESSION['error'] = "Only Processing orders can be cancelled";
    header("Location: orders.php");
    exit;
}

// Perform deletion in transaction
sqlsrv_begin_transaction($conn);
try {
    // Delete order items first
    sqlsrv_query($conn, "DELETE FROM OrderItems WHERE OrderID = ?", [$order_id]);
    
    // Then delete order
    sqlsrv_query($conn, "DELETE FROM Orders WHERE OrderID = ?", [$order_id]);
    
    sqlsrv_commit($conn);
    $_SESSION['success'] = "Order #$order_id cancelled";
} catch (Exception $e) {
    sqlsrv_rollback($conn);
    $_SESSION['error'] = "Cancellation failed";
}

header("Location: orders.php");