<?php
require_once 'includes/db.php';

error_log('fetch_catalog.php called with GET: ' . print_r($_GET, true));

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$category = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$price = isset($_GET['price']) ? $_GET['price'] : '';

$product_query = "SELECT p.*, c.name as category FROM products p JOIN categories c ON p.category_id = c.id WHERE 1=1";
$service_query = "SELECT s.*, c.name as category FROM services s JOIN categories c ON s.category_id = c.id WHERE 1=1";
$params = [];

if ($search) {
    $product_query .= " AND p.name LIKE ?";
    $service_query .= " AND s.name LIKE ?";
    $params[] = "%$search%";
}

if ($category) {
    $product_query .= " AND p.category_id = ?";
    $service_query .= " AND s.category_id = ?";
    $params[] = $category;
}

if ($price) {
    $order = $price === 'asc' ? 'ASC' : 'DESC';
    $product_query .= " ORDER BY p.price $order";
    $service_query .= " ORDER BY s.price $order";
}

try {
    $stmt_products = $pdo->prepare($product_query);
    $stmt_services = $pdo->prepare($service_query);
    $stmt_products->execute($params);
    $stmt_services->execute($params);
    $products = $stmt_products->fetchAll(PDO::FETCH_ASSOC);
    $services = $stmt_services->fetchAll(PDO::FETCH_ASSOC);

    error_log('Products fetched: ' . print_r($products, true));
    error_log('Services fetched: ' . print_r($services, true));

    $products_html = '';
    if (empty($products)) {
        $products_html = '<p>Товари не знайдено</p>';
    } else {
        foreach ($products as $product) {
            $image = !empty($product['image']) && file_exists(__DIR__ . '/assets/images/products/' . $product['image']) 
                ? '/assets/images/products/' . htmlspecialchars($product['image']) 
                : '/assets/images/products/placeholder.jpg';
            error_log('Product image path for ' . $product['name'] . ': ' . $image);
            $inStock = (int)$product['stock'] > 0;
            $availabilityText = $inStock ? '✓ В наявності' : 'Немає в наявності';
            $availabilityColor = $inStock ? '#28a745' : '#dc3545'; 
            $products_html .= '<div class="col-md-4">
                <a href="item.php?type=product&id=' . (int)$product['id'] . '" class="text-decoration-none">
                    <div class="card mb-4 clickable-card" style="height: 350px;">
                        <img src="' . $image . '" class="card-img-top" alt="' . htmlspecialchars($product['name']) . '" style="padding: 10px;">
                        <div class="card-body d-flex flex-column justify-content-between" style="height: calc(100% - 200px);">
                            <h5 class="card-title text-center">' . htmlspecialchars($product['name']) . '</h5>
                            <div class="text-center">
                                <p class="mb-1" style="color: ' . $availabilityColor . '; font-weight: bold;">' . $availabilityText . '</p>
                                <p class="card-text text-center">Вартість:<strong>' . (int)$product['price'] . '₴</strong></p>
                            </div>
                        </div>
                    </div>
                </a>
            </div>';
        }
    }

    $services_html = '';
    if (empty($services)) {
        $services_html = '<p>Послуги не знайдено</p>';
    } else {
        $color_index = 0;
        foreach ($services as $service) {
            $services_html .= '<div class="col-md-4">
                <a href="item.php?type=service&id=' . (int)$service['id'] . '" class="text-decoration-none">
                    <div class="card mb-4 clickable-card service-card" data-color-index="' . ($color_index % 3) . '">
                        <div class="card-body text-center d-flex flex-column justify-content-between" style="height: 400px;">
                            <div>
                                <i class="bi bi-wifi" style="font-size: 2.5rem; color: #B0BEC5;"></i>
                                <h5 class="card-title mt-3 text-primary">' . htmlspecialchars($service['name']) . '</h5>
                                <p class="card-text">Безлімітний інтернет</p>
                                <p class="card-text small"> ' . htmlspecialchars($service['description']) . ' </p>
                            </div>
                            <div>
                                <p class="card-text">Ціна: ' . number_format($service['price'], 2) . ' грн (' . ($service['frequency'] == 'monthly' ? 'щомісяця' : 'одноразово') . ')</p>
                            </div>
                        </div>
                    </div>
                </a>
            </div>';
            $color_index++;
        }
    }

    header('Content-Type: application/json');
    echo json_encode(['products' => $products_html, 'services' => $services_html]);
} catch (PDOException $e) {
    error_log('Database error in fetch_catalog.php: ' . $e->getMessage());
    header('Content-Type: application/json');
    echo json_encode(['products' => '<p>Помилка бази даних</p>', 'services' => '<p>Помилка бази даних</p>']);
}
?>