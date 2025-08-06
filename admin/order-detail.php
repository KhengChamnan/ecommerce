<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

requireAdmin();

// Get order ID
$order_id = intval($_GET['id'] ?? 0);

if (!$order_id) {
    header('Location: index.php?page=admin-orders');
    exit();
}

// Handle status update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    if (verifyCSRFToken($_POST['csrf_token'])) {
        $status = $_POST['status'];
        
        $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $status, $order_id);
        
        if ($stmt->execute()) {
            setMessage("Order status updated successfully!", "success");
        } else {
            setMessage("Error updating order status: " . $conn->error, "error");
        }
        
        header("Location: index.php?page=admin-order-detail&id=$order_id");
        exit();
    }
}

// Get order details
$order_query = "SELECT o.*, u.username FROM orders o 
                LEFT JOIN users u ON o.user_id = u.id 
                WHERE o.id = ?";
$stmt = $conn->prepare($order_query);
$stmt->bind_param("i", $order_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

if (!$order) {
    header('Location: index.php?page=admin-orders');
    exit();
}

// Get order items
$items_query = "SELECT oi.*, p.name, p.image, p.sku 
                FROM order_items oi 
                LEFT JOIN products p ON oi.product_id = p.id 
                WHERE oi.order_id = ?";
$stmt = $conn->prepare($items_query);
$stmt->bind_param("i", $order_id);
$stmt->execute();
$order_items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$page_title = 'Order #' . $order['id'];
require_once 'header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>Order #<?php echo $order['id']; ?></h2>
    <div>
        <button class="btn btn-outline-info" onclick="window.print()">
            <i class="fas fa-print me-2"></i>Print Order
        </button>
        <a href="index.php?page=admin-orders" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-2"></i>Back to Orders
        </a>
    </div>
</div>

<div class="row">
    <!-- Order Information -->
    <div class="col-md-8">
        <!-- Order Status -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">Order Status</h5>
            </div>
            <div class="card-body">
                <form method="POST" class="row g-3">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <div class="col-md-6">
                        <label for="status" class="form-label">Current Status</label>
                        <select name="status" id="status" class="form-control">
                            <option value="pending" <?php echo $order['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="processing" <?php echo $order['status'] === 'processing' ? 'selected' : ''; ?>>Processing</option>
                            <option value="shipped" <?php echo $order['status'] === 'shipped' ? 'selected' : ''; ?>>Shipped</option>
                            <option value="delivered" <?php echo $order['status'] === 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                            <option value="cancelled" <?php echo $order['status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                    </div>
                    <div class="col-md-6 d-flex align-items-end">
                        <button type="submit" name="update_status" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i>Update Status
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Order Items -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">Order Items</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>SKU</th>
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
                                            <?php if ($item['image']): ?>
                                                <img src="uploads/products/<?php echo htmlspecialchars($item['image']); ?>" 
                                                     alt="<?php echo htmlspecialchars($item['name']); ?>"
                                                     style="width: 50px; height: 50px; object-fit: cover;" 
                                                     class="rounded me-3">
                                            <?php else: ?>
                                                <div class="bg-light d-flex align-items-center justify-content-center rounded me-3" 
                                                     style="width: 50px; height: 50px;">
                                                    <i class="fas fa-image text-muted"></i>
                                                </div>
                                            <?php endif; ?>
                                            <div>
                                                <strong><?php echo htmlspecialchars($item['product_name'] ?? $item['name'] ?? 'Product Deleted'); ?></strong>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo htmlspecialchars($item['sku'] ?? 'N/A'); ?></td>
                                    <td><?php echo formatCurrency($item['product_price']); ?></td>
                                    <td><?php echo $item['quantity']; ?></td>
                                    <td><strong><?php echo formatCurrency($item['subtotal']); ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="4" class="text-end">Total:</th>
                                <th><?php echo formatCurrency($order['total']); ?></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Customer & Shipping Information -->
    <div class="col-md-4">
        <!-- Customer Information -->
        <div class="card mb-4">
            <div class="card-header">
                <h6 class="mb-0">Customer Information</h6>
            </div>
            <div class="card-body">
                <p class="mb-2">
                    <strong><?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?></strong>
                </p>
                <p class="mb-2">
                    <i class="fas fa-envelope me-2"></i>
                    <?php echo htmlspecialchars($order['email']); ?>
                </p>
                <p class="mb-2">
                    <i class="fas fa-phone me-2"></i>
                    <?php echo htmlspecialchars($order['phone']); ?>
                </p>
                <?php if ($order['username']): ?>
                    <p class="mb-0">
                        <i class="fas fa-user me-2"></i>
                        @<?php echo htmlspecialchars($order['username']); ?>
                    </p>
                <?php else: ?>
                    <p class="mb-0">
                        <i class="fas fa-user-slash me-2"></i>
                        Guest Customer
                    </p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Shipping Information -->
        <div class="card mb-4">
            <div class="card-header">
                <h6 class="mb-0">Shipping Address</h6>
            </div>
            <div class="card-body">
                <address class="mb-0">
                    <?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?><br>
                    <?php echo htmlspecialchars($order['address']); ?><br>
                    <?php echo htmlspecialchars($order['city'] . ', ' . ($order['state'] ?? '') . ' ' . $order['postal_code']); ?><br>
                    <?php echo htmlspecialchars($order['country']); ?>
                </address>
            </div>
        </div>

        <!-- Order Summary -->
        <div class="card">
            <div class="card-header">
                <h6 class="mb-0">Order Summary</h6>
            </div>
            <div class="card-body">
                <div class="d-flex justify-content-between mb-2">
                    <span>Order Date:</span>
                    <span><?php echo date('M j, Y g:i A', strtotime($order['created_at'])); ?></span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span>Status:</span>
                    <span class="badge bg-<?php echo $order['status'] === 'pending' ? 'warning' : ($order['status'] === 'delivered' ? 'success' : 'info'); ?>">
                        <?php echo ucfirst($order['status']); ?>
                    </span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span>Payment Method:</span>
                    <span><?php echo htmlspecialchars($order['payment_method'] ?? 'N/A'); ?></span>
                </div>
                <hr>
                <div class="d-flex justify-content-between">
                    <strong>Total:</strong>
                    <strong><?php echo formatCurrency($order['total']); ?></strong>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'footer.php'; ?>
