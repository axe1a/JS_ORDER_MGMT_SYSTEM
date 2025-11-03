<?php
require_once '../includes/Auth.php';
require_once '../includes/Database.php';
require_once '../includes/Product.php';

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    header('Location: ../login.php');
    exit;
}

$product = new Product();

// Handle product actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $name = $_POST['name'] ?? '';
                $price = $_POST['price'] ?? 0;
                if ($product->addProduct($name, $price, $_FILES['image'], $_SESSION['user_id'])) {
                    $success = "Product added successfully";
                } else {
                    $error = "Failed to add product";
                }
                break;
                
            case 'delete':
                $productId = $_POST['product_id'] ?? '';
                if ($product->deleteProduct($productId)) {
                    $success = "Product deleted successfully";
                } else {
                    $error = "Failed to delete product";
                }
                break;
        }
    }
}

// Get all products
$products = $product->getAllProducts();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>uaPOS - Products</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="../styles/style.css">
    <link rel="stylesheet" href="../styles/styles.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark" style="background-color: #2a5748;">
        <div class="container-fluid" style="background-color: #2a5748; width: 100%">
            <a class="navbar-brand" href="dashboard.php" style="background-color: #2a5748;">uaPOS - Superadmin</a>
            <button class="navbar-toggler bg-transparent" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" >
                <span class="navbar-toggler-icon bg-transparent"></span>
            </button>
            <div class="collapse navbar-collapse bg-transparent" id="navbarNav" style="background-color: #2a5748;">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item" style="background-color: #2a5748;">
                        <a class="nav-link" href="dashboard.php" style="background-color: #2a5748;">
                            <i class="bi bi-speedometer2" style="background-color: #2a5748;"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item" style="background-color: #2a5748;">
                        <a class="nav-link" href="pos.php" style="background-color: #2a5748;">
                            <i class="bi bi-people" style="background-color: #2a5748;"></i> User Management
                        </a>
                    </li>
                    <li class="nav-item" style="background-color: #2a5748;">
                        <a class="nav-link active" href="products.php" style="background-color: #2a5748;">
                            <i class="bi bi-box" style="background-color: #2a5748;"></i> Products
                        </a>
                    </li>
                    <li class="nav-item" style="background-color: #2a5748;">
                        <a class="nav-link" href="reports.php" style="background-color: #2a5748;">
                            <i class="bi bi-file-text" style="background-color: #2a5748;"></i> Reports
                        </a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item" >
                        <a class="nav-link" href="../logout.php" style="background-color: #2a5748;">
                            <i class="bi bi-box-arrow-right" style="background-color: #2a5748;"></i> Logout
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>


    <div class="container mt-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Products</h5>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addProductModal">
                    <i class="bi bi-plus" style="background: transparent"></i> Add New Product
                </button>
            </div>
            <div class="card-body" style="background-color: #ffffff;">
                <div class="row row-cols-1 row-cols-md-3 g-4" style="background-color: #ffffff;">
                    <?php foreach ($products as $prod): ?>
                    <div class="col" style="background-color: #ffffff;">
                        <div class="card h-100" style="background-color: #ffffff;">
                            <?php if ($prod['image_path']): ?>
                                <img src="<?php echo '../' . $prod['image_path']; ?>" class="card-img-top" alt="<?php echo htmlspecialchars($prod['name']); ?>" style="height: 200px; object-fit: cover;">
                            <?php else: ?>
                                <div class="bg-light text-center p-4" >
                                    <i class="bi bi-image" style="font-size: 4rem; background: transparent;"></i>
                                </div>
                            <?php endif; ?>
                            <div class="card-body" style="background-color: #fffaf5;"> 
                                <h5 class="card-title" style="background-color: #fffaf5;"><?php echo htmlspecialchars($prod['name']); ?></h5>
                                <p class="card-text" style="background-color: #fffaf5;">
                                    <strong style="background-color: #fffaf5;">Price:</strong> ₱<?php echo number_format($prod['price'], 2); ?><br>
                                    <small class="text-muted" style="background-color: #fffaf5;">
                                        Added by: <?php echo htmlspecialchars($prod['added_by_name']); ?><br>
                                        on <?php echo date('M j, Y', strtotime($prod['date_added'])); ?>
                                    </small>
                                </p>
                                <form method="POST" class="mt-2" onsubmit="return confirm('Are you sure you want to delete this product?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="product_id" value="<?php echo $prod['product_id']; ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">
                                        <i class="bi bi-trash" style="background: transparent"></i> Delete
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php if (empty($products)): ?>
                    <div class="col-12 text-center">
                        <p>No products found</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Product Modal (uses same structure/styles as superadmin user modal) -->
    <div class="modal fade" id="addProductModal" tabindex="-1" data-bs-backdrop="false" data-bs-keyboard="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header" style="background-color: #2a5748; color: #fff;">
                    <h5 class="modal-title" style="background: transparent;">Add New Product</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" enctype="multipart/form-data" style="background-color: transparent;">
                    <div class="modal-body" style="background-color: #f7f7fa;">
                        <input type="hidden" name="action" value="add">
                        <div class="mb-3" style="background-color: transparent;">
                            <label for="name" class="form-label" style="background-color: transparent;">Product Name</label>
                            <input type="text" class="form-control payment-input" id="name" name="name" required>
                        </div>
                        <div class="mb-3" style="background-color: transparent;">
                            <label for="price" class="form-label" style="background-color: transparent;">Price (₱)</label>
                            <input type="number" step="0.01" class="form-control payment-input" id="price" name="price" required>
                        </div>
                        <div class="mb-3" style="background-color: transparent;">
                            <label for="image" class="form-label" style="background-color: transparent;">Product Image</label>
                            <input type="file" class="form-control payment-input" id="image" name="image" accept="img/*">
                        </div>
                    </div>
                    <div class="modal-footer" style="background-color: transparent;">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn pay-btn">Add Product</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="container mt-4">
        <?php if (isset($success)): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>