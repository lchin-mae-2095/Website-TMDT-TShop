<?php
include '../includes/config.php';

header('Content-Type: application/json');

if (isset($_GET['q']) && !empty(trim($_GET['q']))) {
    $search_query = trim($_GET['q']);
    
    // Tìm kiếm sản phẩm với giới hạn 5 kết quả cho gợi ý
    $stmt = $pdo->prepare("
        SELECT p.id, p.name, p.price, p.sale_price, p.image 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE (p.name LIKE ? OR p.description LIKE ? OR c.name LIKE ?)
        AND p.status = 1 
        ORDER BY 
            CASE 
                WHEN p.name LIKE ? THEN 1
                WHEN p.description LIKE ? THEN 2
                ELSE 3
            END,
            p.created_at DESC
        LIMIT 5
    ");
    
    $search_term = "%$search_query%";
    $stmt->execute([$search_term, $search_term, $search_term, $search_term, $search_term]);
    $products = $stmt->fetchAll();
    
    echo json_encode($products);
} else {
    echo json_encode([]);
}
?>