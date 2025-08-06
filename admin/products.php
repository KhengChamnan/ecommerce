<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

requireAdmin();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_product']) && verifyCSRFToken($_POST['csrf_token'])) {
        $name = sanitizeInput($_POST['name']);
        $description = sanitizeInput($_POST['description']);
        $price = floatval($_POST['price']);
        $sku = sanitizeInput($_POST['sku']);
        $category_id = !empty($_POST['category_id']) ? intval($_POST['category_id']) : null;
        $stock_quantity = intval($_POST['stock_quantity']);
        $featured = isset($_POST['featured']) ? 1 : 0;
        
        // Handle image upload
        $image_name = '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $upload_dir = 'uploads/products/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            $file_extension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            
            if (in_array($file_extension, $allowed_types)) {
                $image_name = uniqid() . '.' . $file_extension;
                $upload_path = $upload_dir . $image_name;
                
                if (!move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                    $image_name = '';
                    setMessage("Error uploading image.", "error");
                }
            } else {
                setMessage("Invalid image format. Please use JPG, PNG, GIF, or WebP.", "error");
            }
        }
        
        $stmt = $conn->prepare("INSERT INTO products (name, description, price, sku, category_id, image, stock_quantity, featured) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssdsisii", $name, $description, $price, $sku, $category_id, $image_name, $stock_quantity, $featured);
        
        if ($stmt->execute()) {
            setMessage("Product added successfully!", "success");
        } else {
            setMessage("Error adding product: " . $conn->error, "error");
        }
        
        header('Location: index.php?page=admin-products');
        exit();
    }
    
    if (isset($_POST['update_product']) && verifyCSRFToken($_POST['csrf_token'])) {
        $product_id = intval($_POST['product_id']);
        $name = sanitizeInput($_POST['name']);
        $description = sanitizeInput($_POST['description']);
        $price = floatval($_POST['price']);
        $sku = sanitizeInput($_POST['sku']);
        $category_id = !empty($_POST['category_id']) ? intval($_POST['category_id']) : null;
        $stock_quantity = intval($_POST['stock_quantity']);
        $featured = isset($_POST['featured']) ? 1 : 0;
        $status = $_POST['status'];
        
        // Get current product data
        $current_product = $conn->query("SELECT image FROM products WHERE id = $product_id")->fetch_assoc();
        $image_name = $current_product['image'];
        
        // Handle image upload
        if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $upload_dir = 'uploads/products/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            $file_extension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            
            if (in_array($file_extension, $allowed_types)) {
                // Delete old image if exists
                if ($image_name && file_exists($upload_dir . $image_name)) {
                    unlink($upload_dir . $image_name);
                }
                
                $image_name = uniqid() . '.' . $file_extension;
                $upload_path = $upload_dir . $image_name;
                
                if (!move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                    $image_name = $current_product['image']; // Keep old image
                    setMessage("Error uploading new image.", "error");
                }
            } else {
                setMessage("Invalid image format. Please use JPG, PNG, GIF, or WebP.", "error");
            }
        }
        
        $stmt = $conn->prepare("UPDATE products SET name = ?, description = ?, price = ?, sku = ?, category_id = ?, image = ?, stock_quantity = ?, featured = ?, status = ? WHERE id = ?");
        $stmt->bind_param("ssdsisiisi", $name, $description, $price, $sku, $category_id, $image_name, $stock_quantity, $featured, $status, $product_id);
        
        if ($stmt->execute()) {
            setMessage("Product updated successfully!", "success");
        } else {
            setMessage("Error updating product: " . $conn->error, "error");
        }
        
        header('Location: index.php?page=admin-products');
        exit();
    }
    
    if (isset($_POST['delete_product']) && verifyCSRFToken($_POST['csrf_token'])) {
        $product_id = intval($_POST['product_id']);
        
        // Get product image to delete
        $product = $conn->query("SELECT image FROM products WHERE id = $product_id")->fetch_assoc();
        
        $stmt = $conn->prepare("UPDATE products SET status = 'inactive' WHERE id = ?");
        $stmt->bind_param("i", $product_id);
        
        if ($stmt->execute()) {
            setMessage("Product deleted successfully!", "success");
        } else {
            setMessage("Error deleting product: " . $conn->error, "error");
        }
        
        header('Location: index.php?page=admin-products');
        exit();
    }
    
    if (isset($_POST['permanent_delete']) && verifyCSRFToken($_POST['csrf_token'])) {
        $product_id = intval($_POST['product_id']);
        
        // Get product image to delete
        $product = $conn->query("SELECT image FROM products WHERE id = $product_id")->fetch_assoc();
        
        $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
        $stmt->bind_param("i", $product_id);
        
        if ($stmt->execute()) {
            // Delete image file if exists
            if ($product['image'] && file_exists('uploads/products/' . $product['image'])) {
                unlink('uploads/products/' . $product['image']);
            }
            setMessage("Product permanently deleted!", "success");
        } else {
            setMessage("Error permanently deleting product: " . $conn->error, "error");
        }
        
        header('Location: index.php?page=admin-products');
        exit();
    }
}

$page_title = 'Manage Products';
require_once 'header.php';

// Get filter parameters
$status_filter = $_GET['status'] ?? 'active';
$search = $_GET['search'] ?? '';
$category_filter = $_GET['category'] ?? '';

// Build query
$where_conditions = [];
$params = [];
$types = '';

if ($status_filter && $status_filter !== 'all') {
    $where_conditions[] = "p.status = ?";
    $params[] = $status_filter;
    $types .= 's';
}

if ($search) {
    $where_conditions[] = "(p.name LIKE ? OR p.description LIKE ? OR p.sku LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= 'sss';
}

if ($category_filter) {
    $where_conditions[] = "p.category_id = ?";
    $params[] = intval($category_filter);
    $types .= 'i';
}

$where_clause = '';
if (!empty($where_conditions)) {
    $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
}

$query = "SELECT p.*, c.name as category_name FROM products p 
          LEFT JOIN categories c ON p.category_id = c.id 
          $where_clause 
          ORDER BY p.created_at DESC";

if (!empty($params)) {
    $stmt = $conn->prepare($query);
    if (!empty($types)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $products = $result->fetch_all(MYSQLI_ASSOC);
} else {
    $products = $conn->query($query)->fetch_all(MYSQLI_ASSOC);
}

// Get categories for dropdown
$categories = getCategories();

// Get product for editing if ID is provided
$edit_product = null;
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->bind_param("i", $edit_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $edit_product = $result->fetch_assoc();
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>Manage Products</h2>
    <div>
        <button class="btn btn-primary me-2" data-bs-toggle="modal" data-bs-target="#addProductModal">
            <i class="fas fa-plus me-2"></i>Add Product
        </button>
        <a href="index.php?page=admin-categories" class="btn btn-outline-secondary">
            <i class="fas fa-tags me-2"></i>Manage Categories
        </a>
    </div>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <input type="hidden" name="page" value="admin-products">
            
            <div class="col-md-3">
                <label for="search" class="form-label">Search</label>
                <input type="text" class="form-control" id="search" name="search" 
                       value="<?php echo htmlspecialchars($search); ?>" 
                       placeholder="Name, description, or SKU">
            </div>
            
            <div class="col-md-3">
                <label for="status" class="form-label">Status</label>
                <select class="form-control" id="status" name="status">
                    <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All</option>
                    <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="inactive" <?php echo $status_filter === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                </select>
            </div>
            
            <div class="col-md-3">
                <label for="category" class="form-label">Category</label>
                <select class="form-control" id="category" name="category">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo $category['id']; ?>" 
                                <?php echo $category_filter == $category['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($category['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="col-md-3 d-flex align-items-end">
                <button type="submit" class="btn btn-outline-primary me-2">
                    <i class="fas fa-search me-1"></i>Filter
                </button>
                <a href="index.php?page=admin-products" class="btn btn-outline-secondary">
                    <i class="fas fa-times me-1"></i>Clear
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Products Table -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Products (<?php echo count($products); ?>)</h5>
        <div class="btn-group btn-group-sm">
            <a href="?page=admin-products&status=active" class="btn btn-outline-success <?php echo $status_filter === 'active' ? 'active' : ''; ?>">
                Active
            </a>
            <a href="?page=admin-products&status=inactive" class="btn btn-outline-warning <?php echo $status_filter === 'inactive' ? 'active' : ''; ?>">
                Inactive
            </a>
            <a href="?page=admin-products&status=all" class="btn btn-outline-secondary <?php echo $status_filter === 'all' ? 'active' : ''; ?>">
                All
            </a>
        </div>
    </div>
    <div class="card-body">
        <?php if (empty($products)): ?>
            <div class="text-center py-5">
                <i class="fas fa-box-open fa-3x text-muted mb-3"></i>
                <h5 class="text-muted">No products found</h5>
                <p class="text-muted">Get started by adding your first product.</p>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addProductModal">
                    <i class="fas fa-plus me-2"></i>Add Product
                </button>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th style="width: 80px;">Image</th>
                            <th>Product Details</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Stock</th>
                            <th>Status</th>
                            <th>Featured</th>
                            <th style="width: 200px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $product): ?>
                            <tr>
                                <td>
                                    <?php if ($product['image']): ?>
                                        <img src="uploads/products/<?php echo htmlspecialchars($product['image']); ?>" 
                                             alt="<?php echo htmlspecialchars($product['name']); ?>"
                                             style="width: 60px; height: 60px; object-fit: cover;" 
                                             class="rounded border">
                                    <?php else: ?>
                                        <div class="bg-light d-flex align-items-center justify-content-center rounded border" 
                                             style="width: 60px; height: 60px;">
                                            <i class="fas fa-image text-muted"></i>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div>
                                        <strong class="d-block"><?php echo htmlspecialchars($product['name']); ?></strong>
                                        <?php if ($product['sku']): ?>
                                            <small class="text-muted d-block">SKU: <?php echo htmlspecialchars($product['sku']); ?></small>
                                        <?php endif; ?>
                                        <?php if ($product['description']): ?>
                                            <small class="text-muted d-block"><?php echo htmlspecialchars(substr($product['description'], 0, 80)); ?>...</small>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($product['category_name']): ?>
                                        <span class="badge bg-secondary"><?php echo htmlspecialchars($product['category_name']); ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">Uncategorized</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong><?php echo formatCurrency($product['price']); ?></strong>
                                </td>
                                <td>
                                    <span class="badge bg-<?php echo $product['stock_quantity'] > 10 ? 'success' : ($product['stock_quantity'] > 0 ? 'warning' : 'danger'); ?>">
                                        <?php echo $product['stock_quantity']; ?> units
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-<?php echo $product['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                        <?php echo ucfirst($product['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($product['featured']): ?>
                                        <i class="fas fa-star text-warning" title="Featured"></i>
                                    <?php else: ?>
                                        <i class="far fa-star text-muted" title="Not Featured"></i>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm" role="group">
                                        <a href="index.php?page=product&id=<?php echo $product['id']; ?>" 
                                           class="btn btn-outline-info" target="_blank" title="View">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="index.php?page=admin-products&edit=<?php echo $product['id']; ?>" 
                                           class="btn btn-outline-primary" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <?php if ($product['status'] === 'active'): ?>
                                            <form method="POST" class="d-inline" 
                                                  onsubmit="return confirm('Are you sure you want to deactivate this product?')">
                                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                                <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                                <button type="submit" name="delete_product" class="btn btn-outline-warning" title="Deactivate">
                                                    <i class="fas fa-eye-slash"></i>
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <form method="POST" class="d-inline" 
                                                  onsubmit="return confirm('Are you sure you want to permanently delete this product?')">
                                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                                <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                                <button type="submit" name="permanent_delete" class="btn btn-outline-danger" title="Delete Permanently">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Add Product Modal -->
<div class="modal fade" id="addProductModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Product</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <div class="row">
                        <div class="col-md-8">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="name" class="form-label">Product Name *</label>
                                    <input type="text" class="form-control" id="name" name="name" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="sku" class="form-label">SKU</label>
                                    <input type="text" class="form-control" id="sku" name="sku" 
                                           placeholder="e.g., PROD-001">
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="description" class="form-label">Description</label>
                                <textarea class="form-control" id="description" name="description" rows="4" 
                                          placeholder="Detailed product description"></textarea>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label for="price" class="form-label">Price *</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><?php echo CURRENCY_SYMBOL; ?></span>
                                        <input type="number" class="form-control" id="price" name="price" 
                                               step="0.01" min="0" required>
                                    </div>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label for="category_id" class="form-label">Category</label>
                                    <select class="form-control" id="category_id" name="category_id">
                                        <option value="">Select Category</option>
                                        <?php foreach ($categories as $category): ?>
                                            <option value="<?php echo $category['id']; ?>">
                                                <?php echo htmlspecialchars($category['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label for="stock_quantity" class="form-label">Stock Quantity</label>
                                    <input type="number" class="form-control" id="stock_quantity" 
                                           name="stock_quantity" min="0" value="0">
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="image" class="form-label">Product Image</label>
                                <input type="file" class="form-control" id="image" name="image" accept="image/*">
                                <div class="form-text">Supported formats: JPG, PNG, GIF, WebP</div>
                            </div>
                            
                            <div class="mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="featured" name="featured">
                                    <label class="form-check-label" for="featured">
                                        <i class="fas fa-star text-warning me-1"></i>Featured Product
                                    </label>
                                </div>
                            </div>
                            
                            <div class="alert alert-info">
                                <small>
                                    <i class="fas fa-info-circle me-1"></i>
                                    Featured products will be highlighted on the homepage and product listings.
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_product" class="btn btn-primary">
                        <i class="fas fa-plus me-1"></i>Add Product
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Product Modal -->
<div class="modal fade" id="editProductModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Product</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" enctype="multipart/form-data" id="editProductForm">
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="product_id" id="edit_product_id">
                    
                    <div class="row">
                        <div class="col-md-8">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="edit_name" class="form-label">Product Name *</label>
                                    <input type="text" class="form-control" id="edit_name" name="name" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="edit_sku" class="form-label">SKU</label>
                                    <input type="text" class="form-control" id="edit_sku" name="sku">
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="edit_description" class="form-label">Description</label>
                                <textarea class="form-control" id="edit_description" name="description" rows="4"></textarea>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-3 mb-3">
                                    <label for="edit_price" class="form-label">Price *</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><?php echo CURRENCY_SYMBOL; ?></span>
                                        <input type="number" class="form-control" id="edit_price" name="price" 
                                               step="0.01" min="0" required>
                                    </div>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label for="edit_category_id" class="form-label">Category</label>
                                    <select class="form-control" id="edit_category_id" name="category_id">
                                        <option value="">Select Category</option>
                                        <?php foreach ($categories as $category): ?>
                                            <option value="<?php echo $category['id']; ?>">
                                                <?php echo htmlspecialchars($category['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label for="edit_stock_quantity" class="form-label">Stock Quantity</label>
                                    <input type="number" class="form-control" id="edit_stock_quantity" 
                                           name="stock_quantity" min="0">
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label for="edit_status" class="form-label">Status</label>
                                    <select class="form-control" id="edit_status" name="status">
                                        <option value="active">Active</option>
                                        <option value="inactive">Inactive</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="edit_image" class="form-label">Product Image</label>
                                <input type="file" class="form-control" id="edit_image" name="image" accept="image/*">
                                <div class="form-text">Leave empty to keep current image</div>
                                <div id="currentImagePreview" class="mt-2"></div>
                            </div>
                            
                            <div class="mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="edit_featured" name="featured">
                                    <label class="form-check-label" for="edit_featured">
                                        <i class="fas fa-star text-warning me-1"></i>Featured Product
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="update_product" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i>Update Product
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Auto-show edit modal if editing
<?php if ($edit_product): ?>
document.addEventListener('DOMContentLoaded', function() {
    // Populate form fields with edit data
    document.getElementById('edit_product_id').value = <?php echo json_encode($edit_product['id']); ?>;
    document.getElementById('edit_name').value = <?php echo json_encode($edit_product['name']); ?>;
    document.getElementById('edit_sku').value = <?php echo json_encode($edit_product['sku'] ?? ''); ?>;
    document.getElementById('edit_description').value = <?php echo json_encode($edit_product['description'] ?? ''); ?>;
    document.getElementById('edit_price').value = <?php echo json_encode($edit_product['price']); ?>;
    document.getElementById('edit_category_id').value = <?php echo json_encode($edit_product['category_id'] ?? ''); ?>;
    document.getElementById('edit_stock_quantity').value = <?php echo json_encode($edit_product['stock_quantity']); ?>;
    document.getElementById('edit_status').value = <?php echo json_encode($edit_product['status']); ?>;
    document.getElementById('edit_featured').checked = <?php echo $edit_product['featured'] ? 'true' : 'false'; ?>;
    
    // Show current image
    const imagePreview = document.getElementById('currentImagePreview');
    <?php if ($edit_product['image']): ?>
        imagePreview.innerHTML = `
            <img src="uploads/products/<?php echo htmlspecialchars($edit_product['image']); ?>" 
                 alt="Current image" 
                 style="width: 100px; height: 100px; object-fit: cover;" 
                 class="rounded border">
            <div class="small text-muted mt-1">Current image</div>
        `;
    <?php else: ?>
        imagePreview.innerHTML = '<div class="small text-muted">No image</div>';
    <?php endif; ?>
    
    // Show modal
    new bootstrap.Modal(document.getElementById('editProductModal')).show();
});
<?php endif; ?>

// Function to edit product (redirect approach)
function editProduct(id) {
    window.location.href = `index.php?page=admin-products&edit=${id}`;
}

// Image preview for add form
document.getElementById('image').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            // Create preview element if it doesn't exist
            let preview = document.getElementById('imagePreview');
            if (!preview) {
                preview = document.createElement('div');
                preview.id = 'imagePreview';
                preview.className = 'mt-2';
                e.target.parentNode.appendChild(preview);
            }
            preview.innerHTML = `
                <img src="${e.target.result}" 
                     alt="Preview" 
                     style="width: 100px; height: 100px; object-fit: cover;" 
                     class="rounded border">
                <div class="small text-muted mt-1">Preview</div>
            `;
        };
        reader.readAsDataURL(file);
    }
});
</script>

<?php require_once 'footer.php'; ?>
