<?php
require_once '../includes/config.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('/user/login.php');
}

// Check if order ID is provided
$order_id = $_GET['order_id'] ?? 0;
if (!$order_id) {
    flash('message', 'Invalid order reference', 'danger');
    redirect('/');
}

// Get order details
$sql = "SELECT o.*, u.Username, u.Email 
        FROM Orders o
        JOIN Users u ON o.UserID = u.UserID
        WHERE o.OrderID = ?";
$params = array($order_id);
$stmt = sqlsrv_query($conn, $sql, $params);

if ($stmt === false) {
    die(print_r(sqlsrv_errors(), true));
}

$order = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);

// Verify order belongs to current user (unless admin)
if (!$order || ($order['UserID'] != $_SESSION['user_id'] && !isAdmin())) {
    flash('message', 'Order not found', 'danger');
    redirect('/');
}

// Get order items
$sql = "SELECT oi.*, p.Name, p.ImageURL 
        FROM OrderItems oi
        JOIN Products p ON oi.ProductID = p.ProductID
        WHERE oi.OrderID = ?";
$params = array($order_id);
$stmt = sqlsrv_query($conn, $sql, $params);

if ($stmt === false) {
    die(print_r(sqlsrv_errors(), true));
}

$order_items = array();
while ($item = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    $order_items[] = $item;
}

$page_title = "Order Confirmation";
require_once '../includes/header.php';
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow">
                <div class="card-header bg-success text-white">
                    <h2 class="mb-0"><i class="fas fa-check-circle me-2"></i>Order Confirmation</h2>
                </div>
                <div class="card-body">
                    <div class="alert alert-success">
                        <h4 class="alert-heading">Thank you for your order!</h4>
                        <p>Your order #<?php echo $order['OrderID']; ?> has been placed successfully.</p>
                        <p>A confirmation email has been sent to <?php echo htmlspecialchars($order['Email']); ?>.</p>
                    </div>
                    
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <h5>Order Summary</h5>
                            <p><strong>Order #:</strong> <?php echo $order['OrderID']; ?></p>
                            <p><strong>Date:</strong> <?php echo $order['OrderDate']->format('F j, Y'); ?></p>
                            <p><strong>Status:</strong> <span class="badge bg-primary"><?php echo $order['Status']; ?></span></p>
                        </div>
                        <div class="col-md-6">
                            <h5>Shipping Information</h5>
                            <p><?php echo nl2br(htmlspecialchars($order['ShippingAddress'])); ?></p>
                        </div>
                    </div>
                    
                    <h5 class="mb-3">Order Items</h5>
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
                                            <div><?php echo htmlspecialchars($item['Name']); ?></div>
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
                                    <td colspan="3" class="text-end fw-bold">Order Total</td>
                                    <td class="fw-bold">$<?php echo number_format($order['TotalAmount'], 2); ?></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-4">
                        <a href="/products.php" class="btn btn-outline-primary me-md-2">
                            <i class="fas fa-shopping-bag me-2"></i>Continue Shopping
                        </a>
                        <a href="/user/orders.php" class="btn btn-primary">
                            <i class="fas fa-list me-2"></i>View All Orders
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>