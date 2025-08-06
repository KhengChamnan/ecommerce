<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['product_id']) || !isset($input['csrf_token'])) {
    echo json_encode(['success' => false, 'message' => 'Missing required parameters']);
    exit;
}

if (!verifyCSRFToken($input['csrf_token'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
    exit;
}

$product_id = intval($input['product_id']);
$quantity = max(1, intval($input['quantity'] ?? 1));

// Verify product exists
$product = getProductById($product_id);
if (!$product) {
    echo json_encode(['success' => false, 'message' => 'Product not found']);
    exit;
}

// Check stock
if ($product['stock_quantity'] < $quantity) {
    echo json_encode(['success' => false, 'message' => 'Insufficient stock']);
    exit;
}

// Add to cart
addToCart($product_id, $quantity);

echo json_encode([
    'success' => true,
    'message' => 'Product added to cart',
    'cart_count' => getCartItemCount()
]);
?>
