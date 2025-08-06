<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

$query = isset($_GET['q']) ? sanitizeInput($_GET['q']) : '';

if (strlen($query) < 2) {
    echo json_encode(['results' => []]);
    exit;
}

$sql = "SELECT id, name, price, image FROM products 
        WHERE status = 'active' AND (name LIKE ? OR description LIKE ?) 
        ORDER BY name LIMIT 10";

$search_term = "%$query%";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $search_term, $search_term);
$stmt->execute();
$result = $stmt->get_result();

$products = [];
while ($row = $result->fetch_assoc()) {
    $products[] = [
        'id' => $row['id'],
        'name' => $row['name'],
        'price' => number_format($row['price'], 2),
        'image' => $row['image']
    ];
}

echo json_encode(['results' => $products]);
?>
