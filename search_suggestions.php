<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$query = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$queryLength = function_exists('mb_strlen') ? mb_strlen($query, 'UTF-8') : strlen($query);

if ($queryLength < 2) {
    echo json_encode(array('results' => array()));
    exit;
}
if ($queryLength > 100) {
    http_response_code(400);
    echo json_encode(array('error' => 'Search text is too long.'));
    exit;
}

try {
    $connection = db();
    $statement = $connection->prepare(
        'SELECT p.name, p.price, c.name AS category_name, c.slug AS category_slug
         FROM products p
         INNER JOIN categories c ON c.id = p.category_id
         INNER JOIN seller_profiles sp ON sp.user_id = p.seller_id
         WHERE p.status = :product_status
           AND p.stock_quantity > 0
           AND sp.status = :seller_status
           AND (
               p.name LIKE :name_query
               OR p.description LIKE :description_query
               OR c.name LIKE :category_query
           )
         ORDER BY p.sales_count DESC, p.name ASC
         LIMIT 8'
    );
    $searchPattern = '%' . $query . '%';
    $statement->execute(array(
        ':product_status' => 'approved',
        ':seller_status' => 'approved',
        ':name_query' => $searchPattern,
        ':description_query' => $searchPattern,
        ':category_query' => $searchPattern,
    ));

    $results = array();
    foreach ($statement->fetchAll() as $product) {
        $results[] = array(
            'name' => $product['name'],
            'category' => $product['category_name'],
            'price' => number_format((float) $product['price'], 2),
            'url' => app_url(
                'shop.php?category=' . rawurlencode($product['category_slug'])
                . '&q=' . rawurlencode($query)
            ),
        );
    }

    echo json_encode(array('results' => $results), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (PDOException $exception) {
    error_log('DRAZOE live search error: ' . $exception->getMessage());
    http_response_code(503);
    echo json_encode(array('error' => 'Live search is temporarily unavailable.'));
}
