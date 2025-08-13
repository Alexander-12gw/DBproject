<?php
require_once '../includes/config.php';
require_once '../includes/header.php';

if (!isLoggedIn()) {
    redirect('/user/login.php');
}

if (empty($_SESSION['cart'])) {
    redirect('/products.php');
}

// Handle checkout
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $address = $_POST['address'];
    $total = 0;
    
    // Calculate total
    foreach ($_SESSION['cart'] as $product_id => $quantity) {
        $product = sqlsrv_fetch_array(sqlsrv_query($conn, "SELECT Price FROM Products WHERE ProductID = ?", array($product_id)), SQLSRV_FETCH_ASSOC);
        $total += $product['Price'] * $quantity;
    }
    
    // Start transaction
    sqlsrv_begin_transaction($conn);
    
    try {
        // Create order
        $sql = "INSERT INTO Orders (UserID, TotalAmount, ShippingAddress) VALUES (?, ?, ?)";
        $params = array($_SESSION['user_id'], $total, $address);
        $stmt = sqlsrv_query($conn, $sql, $params);
        
        if (!$stmt) {
            throw new Exception("Failed to create order");
        }
        
        // Get order ID
        $sql = "SELECT SCOPE_IDENTITY() AS OrderID";
        $stmt = sqlsrv_query($conn, $sql);
        $order = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
        $order_id = $order['OrderID'];
        
        // Add order items
        foreach ($_SESSION['cart'] as $product_id => $quantity) {
            $product = sqlsrv_fetch_array(sqlsrv_query($conn, "SELECT Price FROM Products WHERE ProductID = ?", array($product_id)), SQLSRV_FETCH_ASSOC);
            
            $sql = "INSERT INTO OrderItems (OrderID, ProductID, Quantity, Price) VALUES (?, ?, ?, ?)";
            $params = array($order_id, $product_id, $quantity, $product['Price']);
            $stmt = sqlsrv_query($conn, $sql, $params);
            
            if (!$stmt) {
                throw new Exception("Failed to add order item");
            }
            
            // Update stock
            $sql = "UPDATE Products SET Stock = Stock - ? WHERE ProductID = ?";
            $params = array($quantity, $product_id);
            $stmt = sqlsrv_query($conn, $sql, $params);
            
            if (!$stmt) {
                throw new Exception("Failed to update product stock");
            }
        }
        
        // Commit transaction
        sqlsrv_commit($conn);
        
        // Clear cart
        unset($_SESSION['cart']);
        
        // Redirect to success page
        redirect("/cart/success.php?order_id=$order_id");
        
    } catch (Exception $e) {
        sqlsrv_rollback($conn);
        flash('message', 'Checkout failed: ' . $e->getMessage(), 'danger');
        redirect('/cart/view.php');
    }
}

// Calculate total
$total = 0;
foreach ($_SESSION['cart'] as $product_id => $quantity) {
    $product = sqlsrv_fetch_array(sqlsrv_query($conn, "SELECT Price FROM Products WHERE ProductID = ?", array($product_id)), SQLSRV_FETCH_ASSOC);
    $total += $product['Price'] * $quantity;
}
?>

<h2 class="mb-4">Checkout</h2>

<div class="row">
    <div class="col-md-6">
        <div class="card mb-4">
            <div class="card-header bg-dark text-white">
                <h5 class="mb-0">Order Summary</h5>
            </div>
            <div class="card-body">
                <ul class="list-group list-group-flush">
                    <?php foreach ($_SESSION['cart'] as $product_id => $quantity): 
                        $product = sqlsrv_fetch_array(sqlsrv_query($conn, "SELECT Name, Price FROM Products WHERE ProductID = ?", array($product_id)), SQLSRV_FETCH_ASSOC);
                    ?>
                    <li class="list-group-item d-flex justify-content-between">
                        <span><?php echo htmlspecialchars($product['Name']); ?> × <?php echo $quantity; ?></span>
                        <span>$<?php echo number_format($product['Price'] * $quantity, 2); ?></span>
                    </li>
                    <?php endforeach; ?>
                    <li class="list-group-item d-flex justify-content-between fw-bold">
                        <span>Total</span>
                        <span>$<?php echo number_format($total, 2); ?></span>
                    </li>
                </ul>
            </div>
            <img src="../image/image.png" alt="">
        </div>
    </div>
    <div class="col-md-6">
      <div class="card">
            <div class="card-header bg-dark text-white">
                <h5 class="mb-0">Shipping Information</h5>
            </div>
            <div class="card-body">
                <form method="post">
                    <div class="mb-3">
                        <label for="address" class="form-label">Shipping Address</label>
                        <textarea class="form-control" id="address" name="address" rows="3" required></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-check-circle"></i> Place Order
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>