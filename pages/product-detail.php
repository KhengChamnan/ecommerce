<?php
// Handle add to cart
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_to_cart'])) {
    $product_id = intval($_POST['product_id']);
    $quantity = max(1, intval($_POST['quantity']));
    
    addToCart($product_id, $quantity);
    setMessage("Product added to cart successfully!", "success");
    header("Location: index.php?page=product&id=$product_id");
    exit();
}

$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$product = getProductById($product_id);

if (!$product) {
    header('Location: index.php?page=404');
    exit();
}

$page_title = $product['name'];
require_once 'includes/header.php';
?>

<div class="row">
    <div class="col-md-6">
        <?php if ($product['image']): ?>
            <img src="uploads/products/<?php echo htmlspecialchars($product['image']); ?>" 
                 class="img-fluid rounded" alt="<?php echo htmlspecialchars($product['name']); ?>">
        <?php else: ?>
            <div class="bg-light d-flex align-items-center justify-content-center rounded" 
                 style="height: 400px;">
                <i class="fas fa-image fa-5x text-muted"></i>
            </div>
        <?php endif; ?>
    </div>
    
    <div class="col-md-6">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <li class="breadcrumb-item"><a href="index.php?page=products">Products</a></li>
                <?php if ($product['category_name']): ?>
                    <li class="breadcrumb-item">
                        <a href="index.php?page=products&category=<?php echo $product['category_id']; ?>">
                            <?php echo htmlspecialchars($product['category_name']); ?>
                        </a>
                    </li>
                <?php endif; ?>
                <li class="breadcrumb-item active"><?php echo htmlspecialchars($product['name']); ?></li>
            </ol>
        </nav>
        
        <h1><?php echo htmlspecialchars($product['name']); ?></h1>
        
        <?php if ($product['category_name']): ?>
            <p class="text-muted">
                <i class="fas fa-tag"></i> 
                <a href="index.php?page=products&category=<?php echo $product['category_id']; ?>" 
                   class="text-decoration-none">
                    <?php echo htmlspecialchars($product['category_name']); ?>
                </a>
            </p>
        <?php endif; ?>
        
        <div class="mb-3">
            <span class="display-6 text-primary"><?php echo formatCurrency($product['price']); ?></span>
        </div>
        
        <div class="mb-4">
            <h5>Description</h5>
            <p><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
        </div>
        
        <!-- Add to Cart Form -->
        <form method="POST" class="mb-4">
            <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
            
            <div class="row g-3 align-items-end">
                <div class="col-auto">
                    <label for="quantity" class="form-label">Quantity</label>
                    <input type="number" class="form-control" id="quantity" name="quantity" 
                           value="1" min="1" max="99" style="width: 80px;">
                </div>
                <div class="col-auto">
                    <button type="submit" name="add_to_cart" class="btn btn-primary btn-lg">
                        <i class="fas fa-cart-plus me-2"></i>Add to Cart
                    </button>
                </div>
            </div>
        </form>
        
        <!-- Product Details -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Product Details</h5>
            </div>
            <div class="card-body">
                <table class="table table-borderless">
                    <tr>
                        <td><strong>SKU:</strong></td>
                        <td><?php echo htmlspecialchars($product['sku'] ?? 'N/A'); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Category:</strong></td>
                        <td><?php echo htmlspecialchars($product['category_name'] ?? 'Uncategorized'); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Stock:</strong></td>
                        <td>
                            <?php if ($product['stock_quantity'] > 0): ?>
                                <span class="text-success">
                                    <i class="fas fa-check-circle"></i> In Stock (<?php echo $product['stock_quantity']; ?> available)
                                </span>
                            <?php else: ?>
                                <span class="text-danger">
                                    <i class="fas fa-times-circle"></i> Out of Stock
                                </span>
                            <?php endif; ?>
                        </td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Related Products -->
<?php
$related_sql = "SELECT p.*, c.name as category_name FROM products p 
                LEFT JOIN categories c ON p.category_id = c.id 
                WHERE p.category_id = ? AND p.id != ? AND p.status = 'active' 
                ORDER BY RAND() LIMIT 4";
$stmt = $conn->prepare($related_sql);
$stmt->bind_param("ii", $product['category_id'], $product['id']);
$stmt->execute();
$related_products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

if (!empty($related_products)):
?>
<hr class="my-5">
<section>
    <h3 class="mb-4">Related Products</h3>
    <div class="row">
        <?php foreach ($related_products as $related_product): ?>
            <div class="col-md-3 mb-4">
                <div class="card h-100 product-card">
                    <?php if ($related_product['image']): ?>
                        <img src="uploads/products/<?php echo htmlspecialchars($related_product['image']); ?>" 
                             class="card-img-top" alt="<?php echo htmlspecialchars($related_product['name']); ?>"
                             style="height: 200px; object-fit: cover;">
                    <?php else: ?>
                        <div class="card-img-top bg-light d-flex align-items-center justify-content-center" 
                             style="height: 200px;">
                            <i class="fas fa-image fa-3x text-muted"></i>
                        </div>
                    <?php endif; ?>
                    
                    <div class="card-body d-flex flex-column">
                        <h6 class="card-title"><?php echo htmlspecialchars($related_product['name']); ?></h6>
                        <p class="card-text text-muted small"><?php echo htmlspecialchars($related_product['category_name']); ?></p>
                        <div class="mt-auto">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-primary fw-bold"><?php echo formatCurrency($related_product['price']); ?></span>
                                <div>
                                    <a href="index.php?page=product&id=<?php echo $related_product['id']; ?>" 
                                       class="btn btn-outline-primary btn-sm">View</a>
                                    <button onclick="addToCart(<?php echo $related_product['id']; ?>)" 
                                            class="btn btn-primary btn-sm">
                                        <i class="fas fa-cart-plus"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
