<!-- <?php
require_once '../../includes/config.php';

if (!isAdmin()) {
    flash('message', 'You do not have permission to access this page', 'danger');
    redirect('/');
}

$product_id = $_GET['id'] ?? 0;

// Get product details
$sql = "SELECT * FROM Products WHERE ProductID = ?";
$params = array($product_id);
$stmt = sqlsrv_query($conn, $sql, $params);

if ($stmt === false) {
    die(print_r(sqlsrv_errors(), true));
}

$product = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);

if (!$product) {
    flash('message', 'Product not found', 'danger');
    redirect('/admin/products/');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $price = (float)$_POST['price'];
    $stock = (int)$_POST['stock'];
    $category = $_POST['category'];
    
    // Handle image upload
    $image_url = $product['ImageURL'];
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../../assets/images/products/';
        $file_name = time() . '_' . basename($_FILES['image']['name']);
        $target_path = $upload_dir . $file_name;
        
        if (move_uploaded_file($_FILES['image']['tmp_name'], $target_path)) {
            // Delete old image if it exists
            if ($image_url && file_exists('../../' . ltrim($image_url, '/'))) {
                unlink('../../' . ltrim($image_url, '/'));
            }
            $image_url = '/assets/images/products/' . $file_name;
        }
    } elseif (isset($_POST['remove_image'])) {
        if ($image_url && file_exists('../../' . ltrim($image_url, '/'))) {
            unlink('../../' . ltrim($image_url, '/'));
        }
        $image_url = '';
    }
    
    $sql = "UPDATE Products SET 
            Name = ?, 
            Description = ?, 
            Price = ?, 
            Stock = ?, 
            ImageURL = ?, 
            Category = ? 
            WHERE ProductID = ?";
    $params = array($name, $description, $price, $stock, $image_url, $category, $product_id);
    $stmt = sqlsrv_query($conn, $sql, $params);
    
    if ($stmt) {
        flash('message', 'Product updated successfully!', 'success');
        redirect('/admin/products/');
    } else {
        flash('message', 'Failed to update product', 'danger');
    }
}

$page_title = "Edit Product";
require_once '../../includes/header.php';
?>

<!-- Edit Product Form (similar to add.php but with existing values) -->
<!-- ... (form HTML from previous example) ... -->

<?php require_once '../../includes/footer.php'; ?> -->



<?php
// edit_product.php
require_once 'includes/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $productId = $_POST['product_id'];
    $description = $_POST['description'];
    $brand = $_POST['brand'];
    
    $sql = "UPDATE Products 
            SET Description = ?, Brand = ?
            WHERE ProductID = ?";
    $params = [$description, $brand, $productId];
    sqlsrv_query($conn, $sql, $params);
    
    header("Location: products.php?updated=1");
    exit;
}

// Get product to edit
$product = [];
if (isset($_GET['id'])) {
    $sql = "SELECT * FROM Products WHERE ProductID = ?";
    $stmt = sqlsrv_query($conn, $sql, [$_GET['id']]);
    $product = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
}
?>

<form method="post" class="container mt-4">
    <input type="hidden" name="product_id" value="<?= $product['ProductID'] ?>">
    
    <div class="mb-3">
        <label class="form-label">Product Name</label>
        <input type="text" class="form-control" value="<?= htmlspecialchars($product['Name']) ?>" readonly>
    </div>
    
    <div class="mb-3">
        <label class="form-label">Brand</label>
        <input type="text" name="brand" class="form-control" 
               value="<?= htmlspecialchars($product['Brand'] ?? '') ?>" required>
    </div>
    
    <div class="mb-3">
        <label class="form-label">Description</label>
        <textarea name="description" class="form-control" rows="5" required><?= 
            htmlspecialchars($product['Description'] ?? '') 
        ?></textarea>
    </div>
    
    <button type="submit" class="btn btn-primary">Save Changes</button>
</form>