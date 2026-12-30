<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/cart_helpers.php';

$orderNumber = isset($_GET['order']) && is_string($_GET['order']) ? $_GET['order'] : '';
if (preg_match('/^DRZ[0-9]{6}[A-F0-9]{16}$/D', $orderNumber) !== 1) {
    http_response_code(404);
}

$userId = cart_current_user_id();
if ($userId === null && http_response_code() !== 404) {
    $returnPath = 'order_confirmation.php?order=' . $orderNumber;
    header('Location: ' . app_url('login.php?next=' . rawurlencode($returnPath)));
    exit;
}

$pageTitle = 'Order confirmation | DRAZOE';
$categories = array();
$order = null;
$orderItems = array();
$databaseError = false;
if ($userId !== null && http_response_code() !== 404) {
    try {
        $connection = db();
        $categoryStatement = $connection->query(
            'SELECT id, name, slug FROM categories WHERE is_active = 1 ORDER BY sort_order ASC, name ASC LIMIT 8'
        );
        $categories = $categoryStatement->fetchAll();

        $orderStatement = $connection->prepare(
            'SELECT o.id, o.order_number, o.status, o.payment_status, o.subtotal,
                    o.shipping_total, o.tax_total, o.grand_total, o.currency, o.placed_at,
                    a.recipient_name, a.phone, a.address_line1, a.address_line2,
                    a.city, a.state_region, a.postal_code
             FROM orders o
             LEFT JOIN addresses a ON a.id = o.address_id
             WHERE o.order_number = :order_number AND o.customer_id = :customer_id
             LIMIT 1'
        );
        $orderStatement->execute(array(
            ':order_number' => $orderNumber,
            ':customer_id' => $userId,
        ));
        $order = $orderStatement->fetch() ?: null;
        if ($order === null) {
            http_response_code(404);
        } else {
            $itemsStatement = $connection->prepare(
                'SELECT oi.product_name, oi.unit_price, oi.quantity, oi.line_total
                 FROM order_items oi
                 INNER JOIN seller_orders so ON so.id = oi.seller_order_id
                 WHERE so.order_id = :order_id
                 ORDER BY oi.id ASC'
            );
            $itemsStatement->execute(array(':order_id' => $order['id']));
            $orderItems = $itemsStatement->fetchAll();
        }
    } catch (PDOException $exception) {
        error_log('DRAZOE order confirmation lookup error: ' . $exception->getMessage());
        $databaseError = true;
    }
}

require __DIR__ . '/includes/header.php';
?>
<section class="order-confirmation-page market-shell">
    <?php if ($databaseError): ?>
        <div class="account-message account-message-error" role="status">Your order confirmation is temporarily unavailable. Please try again later.</div>
    <?php elseif ($order === null): ?>
        <div class="product-not-found">
            <span class="section-kicker">ORDER NOT FOUND</span>
            <h1>We couldn't find this order</h1>
            <p>Check the order link or return to the shop.</p>
            <a class="account-primary-button" href="<?= h(app_url('shop.php')) ?>">Continue shopping <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
        </div>
    <?php else: ?>
        <div class="order-confirmation-card">
            <span class="order-confirmation-icon"><i class="fa-solid fa-check" aria-hidden="true"></i></span>
            <span class="section-kicker">THANK YOU FOR YOUR ORDER</span>
            <h1>Your order is placed</h1>
            <p>We’ll prepare your items and collect payment when they arrive.</p>
            <div class="order-number-line"><span>Order number</span><strong><?= h($order['order_number']) ?></strong></div>
            <span class="order-cod-label"><i class="fa-solid fa-money-bill-wave" aria-hidden="true"></i> Cash on delivery</span>
        </div>

        <div class="order-confirmation-layout">
            <section class="checkout-card order-confirmation-items">
                <h2>Items ordered</h2>
                <?php foreach ($orderItems as $item): ?>
                    <div class="order-confirmation-item">
                        <div><strong><?= h($item['product_name']) ?></strong><span>Qty <?= (int) $item['quantity'] ?> · ₹<?= h(number_format((float) $item['unit_price'], 2)) ?> each</span></div>
                        <strong>₹<?= h(number_format((float) $item['line_total'], 2)) ?></strong>
                    </div>
                <?php endforeach; ?>
                <div class="order-confirmation-total"><span>Total payable on delivery</span><strong>₹<?= h(number_format((float) $order['grand_total'], 2)) ?></strong></div>
            </section>

            <aside class="checkout-card order-delivery-address">
                <h2>Delivering to</h2>
                <?php if ($order['recipient_name'] !== null): ?>
                    <strong><?= h($order['recipient_name']) ?></strong>
                    <span><?= h($order['phone']) ?></span>
                    <span><?= h($order['address_line1']) ?></span>
                    <?php if ($order['address_line2'] !== null && $order['address_line2'] !== ''): ?><span><?= h($order['address_line2']) ?></span><?php endif; ?>
                    <span><?= h($order['city']) ?>, <?= h($order['state_region']) ?> <?= h($order['postal_code']) ?></span>
                    <span>India</span>
                <?php else: ?>
                    <p>The delivery address is no longer available.</p>
                <?php endif; ?>
            </aside>
        </div>

        <div class="order-confirmation-actions">
            <a class="account-primary-button" href="<?= h(app_url('shop.php')) ?>">Continue shopping <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
            <a class="account-secondary-button" href="<?= h(app_url('profile.php')) ?>">My account</a>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
