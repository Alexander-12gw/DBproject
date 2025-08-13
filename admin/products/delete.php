<?php
require_once '../../includes/config.php';

// Verify admin privileges
if (!isAdmin()) {
    flash('message', 'You do not have permission to perform this action', 'danger');
    redirect('/admin/products/');
}

// Get product ID from URL
$product_id = $_GET['id'] ?? 0;

// Check if product exists first
$check_sql = "SELECT ProductID, ImageURL FROM Products WHERE ProductID = ?";
$check_params = array($product_id);
$check_stmt = sqlsrv_query($conn, $check_sql, $check_params);

if ($check_stmt === false || !sqlsrv_has_rows($check_stmt)) {
    flash('message', 'Product not found', 'danger');
    redirect('/admin/products/');
}

$product = sqlsrv_fetch_array($check_stmt, SQLSRV_FETCH_ASSOC);

// Start transaction for atomic operation
sqlsrv_begin_transaction($conn);

try {
    // First delete from OrderItems if this product exists in any orders
    $delete_items_sql = "DELETE FROM OrderItems WHERE ProductID = ?";
    $delete_items_params = array($product_id);
    $delete_items_stmt = sqlsrv_query($conn, $delete_items_sql, $delete_items_params);
    
    if ($delete_items_stmt === false) {
        throw new Exception("Failed to remove product from orders");
    }

    // Then delete the product
    $delete_sql = "DELETE FROM Products WHERE ProductID = ?";
    $delete_params = array($product_id);
    $delete_stmt = sqlsrv_query($conn, $delete_sql, $delete_params);
    
    if ($delete_stmt === false) {
        throw new Exception("Failed to delete product");
    }

    // Delete associated image file if exists
    if (!empty($product['ImageURL']) && file_exists('../../' . ltrim($product['ImageURL'], '/'))) {
        if (!unlink('../../' . ltrim($product['ImageURL'], '/'))) {
            throw new Exception("Failed to delete product image");
        }
    }

    // Commit transaction if all operations succeeded
    sqlsrv_commit($conn);
    flash('message', 'Product deleted successfully', 'success');
} catch (Exception $e) {
    // Roll back on any failure
    sqlsrv_rollback($conn);
    flash('message', 'Error: ' . $e->getMessage(), 'danger');
}

redirect('/admin/products/');
?>