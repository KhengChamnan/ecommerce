<?php
// Handle cart actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_cart']) && verifyCSRFToken($_POST['csrf_token'])) {
        foreach ($_POST['quantities'] as $product_id => $quantity) {
            $product_id = intval($product_id);
            $quantity = max(0, intval($quantity));
            
            if ($quantity == 0) {
                removeFromCart($product_id);
            } else {
                $_SESSION['cart'][$product_id] = $quantity;
            }
        }
        setMessage("Cart updated successfully!", "success");
        header('Location: index.php?page=cart');
        exit();
    }
    
    if (isset($_POST['remove_item'])) {
        $product_id = intval($_POST['product_id']);
        removeFromCart($product_id);
        setMessage("Item removed from cart!", "info");
        header('Location: index.php?page=cart');
        exit();
    }
}

$page_title = 'Shopping Cart';
require_once 'includes/header.php';

$cart_items = array();
$total = 0;

if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $product_id => $quantity) {
        $product = getProductById($product_id);
        if ($product) {
            $product['quantity'] = $quantity;
            $product['subtotal'] = $product['price'] * $quantity;
            $cart_items[] = $product;
            $total += $product['subtotal'];
        }
    }
}
?>

<h2>Shopping Cart</h2>

<?php if (!empty($cart_items)): ?>
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
        
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Price</th>
                        <th>Quantity</th>
                        <th>Subtotal</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cart_items as $item): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center">
                                    <?php if ($item['image']): ?>
                                        <img src="uploads/products/<?php echo htmlspecialchars($item['image']); ?>" 
                                             alt="<?php echo htmlspecialchars($item['name']); ?>"
                                             style="width: 60px; height: 60px; object-fit: cover;" 
                                             class="me-3 rounded">
                                    <?php else: ?>
                                        <div class="bg-light d-flex align-items-center justify-content-center me-3 rounded" 
                                             style="width: 60px; height: 60px;">
                                            <i class="fas fa-image text-muted"></i>
                                        </div>
                                    <?php endif; ?>
                                    <div>
                                        <h6 class="mb-0">
                                            <a href="index.php?page=product&id=<?php echo $item['id']; ?>" 
                                               class="text-decoration-none">
                                                <?php echo htmlspecialchars($item['name']); ?>
                                            </a>
                                        </h6>
                                        <?php if ($item['category_name']): ?>
                                            <small class="text-muted"><?php echo htmlspecialchars($item['category_name']); ?></small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td class="align-middle"><?php echo formatCurrency($item['price']); ?></td>
                            <td class="align-middle">
                                <input type="number" name="quantities[<?php echo $item['id']; ?>]" 
                                       value="<?php echo $item['quantity']; ?>" 
                                       min="0" max="99" class="form-control" style="width: 80px;">
                            </td>
                            <td class="align-middle font-weight-bold"><?php echo formatCurrency($item['subtotal']); ?></td>
                            <td class="align-middle">
                                <button type="submit" name="remove_item" value="1" 
                                        class="btn btn-sm btn-outline-danger"
                                        onclick="this.form.product_id.value = <?php echo $item['id']; ?>">
                                    <i class="fas fa-trash"></i>
                                </button>
                                <input type="hidden" name="product_id" value="">
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="3">Total</th>
                        <th><?php echo formatCurrency($total); ?></th>
                        <th></th>
                    </tr>
                </tfoot>
            </table>
        </div>
        
        <div class="row mt-4">
            <div class="col-md-6">
                <a href="index.php?page=products" class="btn btn-outline-primary">
                    <i class="fas fa-arrow-left me-2"></i>Continue Shopping
                </a>
            </div>
            <div class="col-md-6 text-end">
                <button type="submit" name="update_cart" class="btn btn-secondary me-2">
                    <i class="fas fa-sync me-2"></i>Update Cart
                </button>
                <a href="index.php?page=checkout" class="btn btn-success">
                    <i class="fas fa-credit-card me-2"></i>Proceed to Checkout
                </a>
            </div>
        </div>
    </form>
    
    <!-- Cart Summary -->
    <div class="row mt-5">
        <div class="col-md-6 offset-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Cart Summary</h5>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-2">
                        <span>Subtotal:</span>
                        <span><?php echo formatCurrency($total); ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Shipping:</span>
                        <span>Free</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Tax:</span>
                        <span><?php echo formatCurrency($total * 0.08); ?></span>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between fw-bold">
                        <span>Total:</span>
                        <span><?php echo formatCurrency($total * 1.08); ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
<?php else: ?>
    <div class="text-center py-5">
        <i class="fas fa-shopping-cart fa-3x text-muted mb-3"></i>
        <h4>Your cart is empty</h4>
        <p class="text-muted">Looks like you haven't added any items to your cart yet.</p>
        <a href="index.php?page=products" class="btn btn-primary">
            <i class="fas fa-shopping-bag me-2"></i>Start Shopping
        </a>
    </div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
