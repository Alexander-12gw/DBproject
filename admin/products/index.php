<?php
require_once '../../includes/config.php';

// Admin access only
if (!isAdmin()) {
    flash('message', 'You do not have permission to access this page', 'danger');
    redirect('/');
}

// Get all products
$sql = "SELECT * FROM Products ORDER BY ProductID DESC";
$stmt = sqlsrv_query($conn, $sql);

if ($stmt === false) {
    die(print_r(sqlsrv_errors(), true));
}

$products = array();
while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    $products[] = $row;
}

$page_title = "Manage Products";
require_once '../../includes/header.php';
?>

<div class="container my-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-boxes me-2"></i>Product Management</h2>
        <a href="add.php" class="btn btn-primary">
            <i class="fas fa-plus me-2"></i>Add New Product
        </a>
    </div>

    <?php flash('message'); ?>

    <div class="card shadow">
        <div class="card-header bg-dark text-white">
            <h5 class="mb-0">All Products</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Image</th>
                            <th>Name</th>
                            <th>Price</th>
                            <th>Stock</th>
                            <th>Category</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $product): ?>
                        <tr>
                            <td><?php echo $product['ProductID']; ?></td>
                            <td>
                                <?php if ($product['ImageURL']): ?>
                                    <img src="<?php echo $product['ImageURL']; ?>" 
                                         alt="<?php echo htmlspecialchars($product['Name']); ?>" 
                                         style="width: 50px; height: 50px; object-fit: contain;">
                                <?php else: ?>
                                    <div class="bg-light d-flex align-items-center justify-content-center" 
                                         style="width: 50px; height: 50px;">
                                        <i class="fas fa-image text-muted"></i>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($product['Name']); ?></td>
                            <td>$<?php echo number_format($product['Price'], 2); ?></td>
                            <td><?php echo $product['Stock']; ?></td>
                            <td><?php echo $product['Category']; ?></td>
                            <td>
                                <div class="d-flex gap-2">
                                    <a href="edit.php?id=<?php echo $product['ProductID']; ?>" 
                                       class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="delete.php?id=<?php echo $product['ProductID']; ?>" 
                                       class="btn btn-sm btn-outline-danger" 
                                       onclick="return confirm('Are you sure you want to delete this product?')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer bg-light">
            <div class="row">
                <div class="col-md-6">
                    <p class="mb-0">Showing <?php echo count($products); ?> products</p>
                </div>
                <div class="col-md-6 text-end">
                    <a href="add.php" class="btn btn-primary">
                        <i class="fas fa-plus me-2"></i>Add New Product
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php 
sqlsrv_free_stmt($stmt);
require_once '../../includes/footer.php'; 
?>