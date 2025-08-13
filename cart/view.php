<?php 
require_once '../includes/config.php';
require_once '../includes/header.php';

if (!isLoggedIn()) {
    redirect('/user/login.php');
}

// Handle cart actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['remove_item'])) {
        unset($_SESSION['cart'][$_POST['product_id']]);
        flash('message', 'Item removed from cart');
        redirect('/cart/view.php');
    }
}

// Get cart items with product details
$cart_items = [];
$total = 0;

if (!empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $product_id => $quantity) {
        $sql = "SELECT * FROM Products WHERE ProductID = ?";
        $params = array($product_id);
        $stmt = sqlsrv_query($conn, $sql, $params);
        $product = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
        
        if ($product) {
            $subtotal = $product['Price'] * $quantity;
            $total += $subtotal;
            
            $cart_items[] = [
                'product_id' => $product_id,
                'name' => $product['Name'],
                'price' => $product['Price'],
                'quantity' => $quantity,
                'subtotal' => $subtotal,
                'image' => $product['ImageURL'] ?: 'https://www.mastertechkh.com/storage/products/HoL5Yrtiqxckah3tpzwFviHrrFzkTe-metaMDJfc2Nhcl8xNl9sXzEucG5n-.png'
            ];
        }
    }
}
?>

<h2 class="mb-4">Your Shopping Cart</h2>

<?php if (empty($cart_items)): ?>
    <div class="alert alert-info">
        Your cart is empty. <a href="/products.php" class="alert-link">Start shopping</a>!
    </div>
<?php else: ?>
    <div class="table-responsive mb-4">
        <table class="table">
            <thead class="table-dark">
                <tr>
                    <th>Product</th>
                    <th>Price</th>
                    <th>Quantity</th>
                    <th>Total</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($cart_items as $item): ?>
                <tr>
                    <td>
                        <div class="d-flex align-items-center">
                            <img src="<?php echo $item['image']; ?>" 
                                 alt="<?php echo htmlspecialchars($item['name']); ?>" 
                                 style="width: 60px; height: 60px; object-fit: contain;" 
                                 class="me-3">
                            <div>
                                <h6 class="mb-0"><?php echo htmlspecialchars($item['name']); ?></h6>
                            </div>
                        </div>
                    </td>
                    <td>$<?php echo number_format($item['price'], 2); ?></td>
                    <td>
                        <form method="post" class="d-flex">
                            <input type="hidden" name="product_id" value="<?php echo $item['product_id']; ?>">
                            <input type="number" name="quantity" value="<?php echo $item['quantity']; ?>" 
                                   min="1" class="form-control form-control-sm" style="width: 70px;">
                            <button type="submit" class="btn btn-sm btn-outline-primary ms-2" name="update_item">
                                <i class="fas fa-sync-alt"></i>
                            </button>
                        </form>
                    </td>
                    <td>$<?php echo number_format($item['subtotal'], 2); ?></td>
                    <td>
                        <form method="post">
                            <input type="hidden" name="product_id" value="<?php echo $item['product_id']; ?>">
                            <button type="submit" name="remove_item" class="btn btn-sm btn-outline-danger">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot class="table-light">
                <tr>
                    <td colspan="3" class="text-end fw-bold">Total</td>
                    <td colspan="2" class="fw-bold">$<?php echo number_format($total, 2); ?></td>
                </tr>
            </tfoot>
        </table>
    </div>
    
    <div class="d-flex justify-content-between">
        <a href="/products.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left"></i> Continue Shopping
        </a>
        <a href="/cart/checkout.php" class="btn btn-primary">
            <i class="fas fa-credit-card"></i> Proceed to Checkout
        </a>
    </div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>