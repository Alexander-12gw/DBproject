<?php
require_once '../includes/config.php';

if (!isLoggedIn()) {
    redirect('/user/login.php');
}

// Handle order deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_order'])) {
    $order_id = $_POST['order_id'] ?? null;
    $user_id = $_SESSION['user_id'];
    
    if ($order_id) {
        // Verify the order belongs to the user and is in a deletable state
        $verify_sql = "SELECT Status FROM Orders WHERE OrderID = ? AND UserID = ?";
        $verify_params = array($order_id, $user_id);
        $verify_stmt = sqlsrv_query($conn, $verify_sql, $verify_params);
        
        if ($verify_stmt && sqlsrv_has_rows($verify_stmt)) {
            $order = sqlsrv_fetch_array($verify_stmt, SQLSRV_FETCH_ASSOC);
            
            // Only allow deletion if status is "Processing"
            if ($order['Status'] === 'Processing') {
                // Begin transaction
                sqlsrv_begin_transaction($conn);
                
                try {
                    // First delete order items
                    $delete_items_sql = "DELETE FROM OrderItems WHERE OrderID = ?";
                    $delete_items_params = array($order_id);
                    $delete_items_stmt = sqlsrv_query($conn, $delete_items_sql, $delete_items_params);
                    
                    if ($delete_items_stmt === false) {
                        throw new Exception("Failed to delete order items");
                    }
                    
                    // Then delete the order
                    $delete_order_sql = "DELETE FROM Orders WHERE OrderID = ?";
                    $delete_order_params = array($order_id);
                    $delete_order_stmt = sqlsrv_query($conn, $delete_order_sql, $delete_order_params);
                    
                    if ($delete_order_stmt === false) {
                        throw new Exception("Failed to delete order");
                    }
                    
                    // Commit transaction
                    sqlsrv_commit($conn);
                    
                    $_SESSION['success_message'] = "Order #$order_id has been successfully deleted.";
                    redirect('/user/orders.php');
                } catch (Exception $e) {
                    sqlsrv_rollback($conn);
                    $_SESSION['error_message'] = "Error deleting order: " . $e->getMessage();
                }
            } else {
                $_SESSION['error_message'] = "You can only delete orders that are in 'Processing' status.";
            }
        } else {
            $_SESSION['error_message'] = "Order not found or you don't have permission to delete it.";
        }
        
        if (isset($verify_stmt)) {
            sqlsrv_free_stmt($verify_stmt);
        }
    }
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

    <?php if (isset($_SESSION['error_message'])): ?>
        <div class="alert alert-danger"><?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?></div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="alert alert-success"><?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?></div>
    <?php endif; ?>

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
                            <div class="d-flex gap-2">
                                <a href="/user/order_details.php?id=<?php echo $order['OrderID']; ?>" 
                                   class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-eye"></i> Details
                                </a>
                                <form method="post" action="/user/orders.php" class="d-flex bg-danger">
                                    <input type="hidden" name="order_id" value="<?php echo $order['OrderID']; ?>">
                                    <button type="submit" name="delete_order" class="btn btn-sm btn-outline-danger"
                                            onclick="return confirm('Are you sure you want to cancel this order?')">
                                        <i class="fas fa-trash"></i> Cancel
                                    </button>
                                </form>
                            </div>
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