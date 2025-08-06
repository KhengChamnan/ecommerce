<?php
$page_title = 'Page Not Found';
require_once 'includes/header.php';
?>

<div class="text-center py-5">
    <div class="display-1 text-muted mb-4">
        <i class="fas fa-exclamation-triangle"></i>
    </div>
    <h1 class="display-4 mb-4">404 - Page Not Found</h1>
    <p class="lead mb-4">The page you are looking for might have been removed, had its name changed, or is temporarily unavailable.</p>
    
    <div class="d-flex justify-content-center gap-3">
        <a href="index.php" class="btn btn-primary">
            <i class="fas fa-home me-2"></i>Go to Homepage
        </a>
        <a href="index.php?page=products" class="btn btn-outline-primary">
            <i class="fas fa-shopping-bag me-2"></i>Browse Products
        </a>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
