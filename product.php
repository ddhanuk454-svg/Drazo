<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/cart_helpers.php';

$productId = isset($_GET['id']) && is_string($_GET['id'])
    ? filter_var($_GET['id'], FILTER_VALIDATE_INT)
    : false;
$product = null;
$categories = array();
$databaseError = false;

if ($productId === false || $productId < 1) {
    http_response_code(404);
    try {
        $connection = db();
        $categoryStatement = $connection->query(
            'SELECT id, name, slug FROM categories WHERE is_active = 1 ORDER BY sort_order ASC, name ASC LIMIT 8'
        );
        $categories = $categoryStatement->fetchAll();
    } catch (PDOException $exception) {
        error_log('DRAZOE product category lookup error: ' . $exception->getMessage());
        $databaseError = true;
    }
} else {
    try {
        $connection = db();
        $categoryStatement = $connection->query(
            'SELECT id, name, slug FROM categories WHERE is_active = 1 ORDER BY sort_order ASC, name ASC LIMIT 8'
        );
        $categories = $categoryStatement->fetchAll();

        $productStatement = $connection->prepare(
            'SELECT p.id, p.name, p.description, p.price, p.compare_at_price, p.primary_image,
                    p.stock_quantity, c.name AS category_name, c.slug AS category_slug,
                    sp.shop_name
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             INNER JOIN seller_profiles sp ON sp.user_id = p.seller_id
             WHERE p.id = :product_id
               AND p.status = :product_status
               AND p.stock_quantity > 0
               AND c.is_active = 1
               AND sp.status = :seller_status
             LIMIT 1'
        );
        $productStatement->execute(array(
            ':product_id' => $productId,
            ':product_status' => 'approved',
            ':seller_status' => 'approved',
        ));
        $product = $productStatement->fetch() ?: null;
        if ($product === null) {
            http_response_code(404);
        }
    } catch (PDOException $exception) {
        error_log('DRAZOE product detail lookup error: ' . $exception->getMessage());
        $databaseError = true;
    }
}

$pageTitle = $product !== null ? $product['name'] . ' | DRAZOE' : 'Product details | DRAZOE';
require __DIR__ . '/includes/header.php';
?>
<section class="product-detail-page market-shell">
    <?php if ($databaseError): ?>
        <div class="setup-notice" role="status"><i class="fa-solid fa-circle-info" aria-hidden="true"></i><span>Product details are temporarily unavailable. Please try again later.</span></div>
    <?php elseif ($product === null): ?>
        <div class="product-not-found">
            <span class="section-kicker">PRODUCT NOT AVAILABLE</span>
            <h1>We couldn't find that product</h1>
            <p>It may have sold out or the link may be incorrect.</p>
            <a class="account-primary-button" href="<?= h(app_url('shop.php')) ?>">Browse products <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
        </div>
    <?php else: ?>
        <nav class="shop-breadcrumb product-breadcrumb" aria-label="Breadcrumb">
            <a href="<?= h(app_url('index.php')) ?>">Home</a>
            <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
            <a href="<?= h(app_url('shop.php?category=' . rawurlencode($product['category_slug']))) ?>"><?= h($product['category_name']) ?></a>
            <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
            <span><?= h($product['name']) ?></span>
        </nav>

        <div class="product-detail-layout">
            <div class="product-detail-photo">
                <?php if (!empty($product['primary_image'])): ?>
                    <img src="<?= h($product['primary_image']) ?>" alt="<?= h($product['name']) ?>">
                <?php else: ?>
                    <span class="product-image-fallback"><i class="fa-regular fa-image" aria-hidden="true"></i><span>Image coming soon</span></span>
                <?php endif; ?>
            </div>

            <section class="product-detail-info" aria-labelledby="product-title">
                <span class="section-kicker"><?= h($product['category_name']) ?></span>
                <h1 id="product-title"><?= h($product['name']) ?></h1>
                <p class="product-detail-seller">Sold by <strong><?= h($product['shop_name']) ?></strong></p>
                <div class="product-detail-price">
                    <strong>₹<?= h(number_format((float) $product['price'], 2)) ?></strong>
                    <?php if ($product['compare_at_price'] !== null && (float) $product['compare_at_price'] > (float) $product['price']): ?>
                        <del>₹<?= h(number_format((float) $product['compare_at_price'], 2)) ?></del>
                        <span class="discount-label"><?= (int) round((1 - (float) $product['price'] / (float) $product['compare_at_price']) * 100) ?>% off</span>
                    <?php endif; ?>
                </div>
                <p class="product-stock-note"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> In stock — <?= (int) $product['stock_quantity'] ?> available</p>
                <div class="product-detail-description">
                    <h2>About this product</h2>
                    <p><?= nl2br(h($product['description'])) ?></p>
                </div>
                <div class="product-detail-delivery">
                    <i class="fa-solid fa-truck-fast" aria-hidden="true"></i>
                    <span><strong>Free delivery</strong><small>Cash on delivery available across India.</small></span>
                </div>

                <form class="product-purchase-form" method="post" action="<?= h(app_url('cart.php')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                    <input type="hidden" name="action" value="add">
                    <label for="product-quantity">Quantity</label>
                    <input id="product-quantity" name="quantity" type="number" min="1" max="<?= (int) $product['stock_quantity'] ?>" value="1" required>
                    <div class="product-detail-actions">
                        <button class="product-add-button" type="submit"><i class="fa-solid fa-bag-shopping" aria-hidden="true"></i> Add to cart</button>
                        <button class="product-buy-button" type="submit" name="checkout_action" value="buy_now" formaction="<?= h(app_url('checkout.php')) ?>"><i class="fa-solid fa-bolt" aria-hidden="true"></i> Buy now</button>
                    </div>
                </form>
                <p class="product-detail-note"><i class="fa-solid fa-lock" aria-hidden="true"></i> Secure checkout · Cash on delivery</p>
            </section>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
