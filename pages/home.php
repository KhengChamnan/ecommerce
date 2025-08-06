<?php
$page_title = 'Home';
require_once 'includes/header.php';

// Get featured products
$featured_products = getProducts(8);
$categories = getCategories();
?>

<!-- Hero Section -->
<div class="hero-section bg-primary text-white text-center py-5 mb-5 rounded">
    <div class="container">
        <h1 class="display-4">Welcome to <?php echo SITE_NAME; ?></h1>
        <p class="lead">Discover amazing products at unbeatable prices</p>
        <a href="index.php?page=products" class="btn btn-light btn-lg">Shop Now</a>
    </div>
</div>

<!-- Categories Section -->
<?php if (!empty($categories)): ?>
<section class="mb-5">
    <h2 class="text-center mb-4">Shop by Category</h2>
    <div class="row">
        <?php foreach ($categories as $category): ?>
            <div class="col-md-3 mb-3">
                <div class="card h-100 text-center">
                    <div class="card-body">
                        <h5 class="card-title"><?php echo htmlspecialchars($category['name']); ?></h5>
                        <a href="index.php?page=products&category=<?php echo $category['id']; ?>" 
                           class="btn btn-outline-primary">View Products</a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<!-- Featured Products -->
<section>
    <h2 class="text-center mb-4">Featured Products</h2>
    
    <?php if (!empty($featured_products)): ?>
        <div class="row">
            <?php foreach ($featured_products as $product): ?>
                <div class="col-md-3 mb-4">
                    <div class="card h-100 product-card">
                        <?php if ($product['image']): ?>
                            <img src="uploads/products/<?php echo htmlspecialchars($product['image']); ?>" 
                                 class="card-img-top" alt="<?php echo htmlspecialchars($product['name']); ?>"
                                 style="height: 200px; object-fit: cover;">
                        <?php else: ?>
                            <div class="card-img-top bg-light d-flex align-items-center justify-content-center" 
                                 style="height: 200px;">
                                <i class="fas fa-image fa-3x text-muted"></i>
                            </div>
                        <?php endif; ?>
                        
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title"><?php echo htmlspecialchars($product['name']); ?></h5>
                            <p class="card-text text-muted small"><?php echo htmlspecialchars($product['category_name']); ?></p>
                            <p class="card-text flex-grow-1">
                                <?php echo htmlspecialchars(substr($product['description'], 0, 100)); ?>
                                <?php if (strlen($product['description']) > 100) echo '...'; ?>
                            </p>
                            <div class="mt-auto">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="h5 text-primary mb-0"><?php echo formatCurrency($product['price']); ?></span>
                                    <div>
                                        <a href="index.php?page=product&id=<?php echo $product['id']; ?>" 
                                           class="btn btn-outline-primary btn-sm">View</a>
                                        <button onclick="addToCart(<?php echo $product['id']; ?>)" 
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
    <?php else: ?>
        <div class="text-center">
            <p class="lead">No products available at the moment.</p>
            <p>Please check back later or contact us for more information.</p>
        </div>
    <?php endif; ?>
</section>

<?php require_once 'includes/footer.php'; ?>
