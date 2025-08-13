<?php
require_once '../includes/config.php';

// Redirect if not logged in
if (!isLoggedIn()) {
    redirect('/user/login.php');
}

// Get order ID from URL
$order_id = $_GET['id'] ?? 0;

// Get order details
$sql = "SELECT o.*, u.Username, u.Email, u.FullName 
        FROM Orders o
        JOIN Users u ON o.UserID = u.UserID
        WHERE o.OrderID = ? AND o.UserID = ?";
$params = array($order_id, $_SESSION['user_id']);
$stmt = sqlsrv_query($conn, $sql, $params);

if ($stmt === false) {
    die(print_r(sqlsrv_errors(), true));
}

$order = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);

if (!$order) {
    flash('message', 'Order not found', 'danger');
    redirect('/user/orders.php');
}

// Get order items
$sql_items = "SELECT oi.*, p.Name, p.ImageURL, p.Description 
              FROM OrderItems oi
              JOIN Products p ON oi.ProductID = p.ProductID
              WHERE oi.OrderID = ?";
$params_items = array($order_id);
$stmt_items = sqlsrv_query($conn, $sql_items, $params_items);

if ($stmt_items === false) {
    die(print_r(sqlsrv_errors(), true));
}

$order_items = array();
while ($item = sqlsrv_fetch_array($stmt_items, SQLSRV_FETCH_ASSOC)) {
    $order_items[] = $item;
}

$page_title = "Order Details";
require_once '../includes/header.php';
?>

<div class="container my-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-receipt me-2"></i>Order #<?php echo $order['OrderID']; ?></h2>
        <a href="/user/orders.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-2"></i>Back to Orders
        </a>
    </div>
    
    <div class="row">
        <div class="col-md-6">
            <div class="card mb-4">
                <div class="card-header bg-dark text-white">
                    <h5 class="mb-0">Order Information</h5>
                </div>
                <div class="card-body">
                    <dl class="row">
                        <dt class="col-sm-4">Order Date</dt>
                        <dd class="col-sm-8"><?php echo $order['OrderDate']->format('F j, Y \a\t g:i a'); ?></dd>
                        
                        <dt class="col-sm-4">Order Status</dt>
                        <dd class="col-sm-8">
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
                        </dd>
                        
                        <dt class="col-sm-4">Order Total</dt>
                        <dd class="col-sm-8">$<?php echo number_format($order['TotalAmount'], 2); ?></dd>
                    </dl>
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="card mb-4">
                <div class="card-header bg-dark text-white">
                    <h5 class="mb-0">Customer Information</h5>
                </div>
                <div class="card-body">
                    <dl class="row">
                        <dt class="col-sm-4">Name</dt>
                        <dd class="col-sm-8"><?php echo htmlspecialchars($order['FullName']); ?></dd>
                        
                        <dt class="col-sm-4">Email</dt>
                        <dd class="col-sm-8"><?php echo htmlspecialchars($order['Email']); ?></dd>
                        
                        <dt class="col-sm-4">Shipping Address</dt>
                        <dd class="col-sm-8"><?php echo nl2br(htmlspecialchars($order['ShippingAddress'])); ?></dd>
                    </dl>
                </div>
            </div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header bg-dark text-white">
            <h5 class="mb-0">Order Items</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Price</th>
                            <th>Quantity</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($order_items as $item): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center">
                                    <img src="<?php echo $item['ImageURL'] ?: 'https://via.placeholder.com/50'; ?>" 
                                         alt="<?php echo htmlspecialchars($item['Name']); ?>" 
                                         class="img-thumbnail me-3" style="width: 50px; height: 50px; object-fit: contain;">
                                    <div>
                                        <h6 class="mb-0"><?php echo htmlspecialchars($item['Name']); ?></h6>
                                        <small class="text-muted"><?php echo substr(htmlspecialchars($item['Description']), 0, 50); ?>...</small>
                                    </div>
                                </div>
                            </td>
                            <td>$<?php echo number_format($item['Price'], 2); ?></td>
                            <td><?php echo $item['Quantity']; ?></td>
                            <td>$<?php echo number_format($item['Price'] * $item['Quantity'], 2); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot class="table-group-divider">
                        <tr>
                            <td colspan="3" class="text-end fw-bold">Subtotal</td>
                            <td class="fw-bold">$<?php echo number_format($order['TotalAmount'], 2); ?></td>
                        </tr>
                        <tr>
                            <td colspan="3" class="text-end fw-bold">Shipping</td>
                            <td class="fw-bold">$0.00</td>
                        </tr>
                        <tr>
                            <td colspan="3" class="text-end fw-bold">Order Total</td>
                            <td class="fw-bold">$<?php echo number_format($order['TotalAmount'], 2); ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>

<?php 
// Free the statement resources
if ($stmt) {
    sqlsrv_free_stmt($stmt);
}
if ($stmt_items) {
    sqlsrv_free_stmt($stmt_items);
}
require_once '../includes/footer.php'; 
?>