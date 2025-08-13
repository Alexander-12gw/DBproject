<?php
require_once '../includes/config.php';

if (!isLoggedIn()) {
    redirect('/user/login.php');
}

// Handle order deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_order'])) {
    $orderId = (int)$_POST['order_id'];
    
    // Verify the order belongs to the current user
    $verifySql = "SELECT UserID FROM Orders WHERE OrderID = ?";
    $verifyStmt = sqlsrv_query($conn, $verifySql, array($orderId));
    
    if ($verifyStmt === false) {
        die(print_r(sqlsrv_errors(), true));
    }
    
    $order = sqlsrv_fetch_array($verifyStmt, SQLSRV_FETCH_ASSOC);
    
    if ($order && $order['UserID'] == $_SESSION['user_id']) {
        // Begin transaction
        sqlsrv_begin_transaction($conn);
        
        try {
            // First delete order items
            $deleteItemsSql = "DELETE FROM OrderItems WHERE OrderID = ?";
            $deleteItemsStmt = sqlsrv_query($conn, $deleteItemsSql, array($orderId));
            
            if ($deleteItemsStmt === false) {
                throw new Exception("Failed to delete order items");
            }
            
            // Then delete the order
            $deleteOrderSql = "DELETE FROM Orders WHERE OrderID = ?";
            $deleteOrderStmt = sqlsrv_query($conn, $deleteOrderSql, array($orderId));
            
            if ($deleteOrderStmt === false) {
                throw new Exception("Failed to delete order");
            }
            
            // Commit transaction
            sqlsrv_commit($conn);
            flash('success', 'Order deleted successfully', 'success');
        } catch (Exception $e) {
            // Rollback on error
            sqlsrv_rollback($conn);
            flash('error', 'Failed to delete order: ' . $e->getMessage(), 'danger');
        }
        
        sqlsrv_free_stmt($deleteItemsStmt);
        sqlsrv_free_stmt($deleteOrderStmt);
    } else {
        flash('error', 'Order not found or unauthorized', 'danger');
    }
    
    sqlsrv_free_stmt($verifyStmt);
    redirect('/user/orders.php');
}

// Get all orders for the current user
$sql = "SELECT o.OrderID, o.OrderDate, o.TotalAmount, o.Status 
        FROM Orders o
        WHERE o.UserID = ?
        ORDER BY o.OrderDate DESC";
$params = array($_SESSION['user_id']);
$stmt = sqlsrv_query($conn, $sql, $params);

if ($stmt === false) {
    die(print_r(sqlsrv_errors(), true));
}

$orders = array();
while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    $orders[] = $row;
}

$page_title = "My Orders";
require_once '../includes/header.php';
?>

<div class="container my-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-history me-2"></i>My Orders</h2>
        <a href="/products.php" class="btn btn-outline-primary">
            <i class="fas fa-shopping-bag me-2"></i>Continue Shopping
        </a>
    </div>

    <?php if (empty($orders)): ?>
        <div class="alert alert-info">
            <h4 class="alert-heading">No orders yet!</h4>
            <p>You haven't placed any orders with us yet.</p>
            <a href="/products.php" class="btn btn-primary mt-2">Browse Products</a>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-dark">
                    <tr>
                        <th>Order #</th>
                        <th>Date</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                    <tr>
                        <td><?php echo $order['OrderID']; ?></td>
                        <td><?php echo $order['OrderDate']->format('M j, Y'); ?></td>
                        <td>$<?php echo number_format($order['TotalAmount'], 2); ?></td>
                        <td>
                            <span class="badge 
                                <?php 
                                switch($order['Status']) {
                                    case 'Completed': echo 'bg-success'; break;
                                    case 'Processing': echo 'bg-primary'; break;
                                    case 'Shipped': echo 'bg-info'; break;
                                    case 'Cancelled': echo 'bg-danger'; break;
                                    default: echo 'bg-secondary';
                                }
                                ?>">
                                <?php echo $order['Status']; ?>
                            </span>
                        </td>
                        <td>
                            <a href="/user/order_details.php?id=<?php echo $order['OrderID']; ?>" 
                               class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-eye"></i> Details
                            </a>
                            
                            <?php if ($order['Status'] === 'Processing'): ?>
                            <form method="post" action="/user/orders.php" class="">
                                <input type="hidden" name="order_id" value="<?php echo $order['OrderID']; ?>">
                                <button type="submit" name="delete_order" class="btn btn-sm btn-outline-danger"
                                        onclick="return confirm('Are you sure you want to delete this order?')">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php 
sqlsrv_free_stmt($stmt);
require_once '../includes/footer.php'; 
?>