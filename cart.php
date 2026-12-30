<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/cart_helpers.php';

$pageTitle = 'Your cart | DRAZOE';
$categories = array();
$items = array();
$cartError = '';
$cartNotice = '';
$subtotal = 0.0;
$connection = null;

try {
    $connection = db();
    $categoryStatement = $connection->query(
        'SELECT id, name, slug FROM categories WHERE is_active = 1 ORDER BY sort_order ASC, name ASC LIMIT 8'
    );
    $categories = $categoryStatement->fetchAll();
} catch (PDOException $exception) {
    error_log('DRAZOE cart database error: ' . $exception->getMessage());
    $cartError = 'Your cart could not be loaded right now. Please try again later.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) ? $_POST['csrf_token'] : null;
    $action = isset($_POST['action']) && is_string($_POST['action']) ? $_POST['action'] : '';
    $productId = isset($_POST['product_id']) && is_string($_POST['product_id'])
        ? filter_var($_POST['product_id'], FILTER_VALIDATE_INT)
        : false;

    if (!verify_csrf_token($token)) {
        http_response_code(400);
        $cartError = 'This request expired. Please refresh the page and try again.';
    } elseif ($connection === null) {
        $cartError = 'Your cart could not be updated because the database is unavailable.';
    } elseif ($productId === false || $productId < 1) {
        http_response_code(400);
        $cartError = 'That cart item is not valid.';
    } else {
        try {
            if ($action === 'add') {
                $quantity = isset($_POST['quantity']) && is_string($_POST['quantity'])
                    ? filter_var($_POST['quantity'], FILTER_VALIDATE_INT)
                    : 1;
                if ($quantity === false) {
                    throw new RuntimeException('Please choose a valid quantity.');
                }
                cart_add_item($connection, (int) $productId, (int) $quantity);
                $cartNotice = 'Item added to your cart.';
            } elseif ($action === 'update') {
                $quantity = isset($_POST['quantity']) && is_string($_POST['quantity'])
                    ? filter_var($_POST['quantity'], FILTER_VALIDATE_INT)
                    : false;
                if ($quantity === false) {
                    throw new RuntimeException('Please choose a valid quantity.');
                }
                cart_update_item($connection, (int) $productId, (int) $quantity);
                $cartNotice = 'Cart quantity updated.';
            } elseif ($action === 'remove') {
                cart_remove_item($connection, (int) $productId);
                $cartNotice = 'Item removed from your cart.';
            } else {
                http_response_code(400);
                $cartError = 'That cart action is not available.';
            }

            if ($cartNotice !== '') {
                $_SESSION['cart_notice'] = $cartNotice;
                header('Location: ' . app_url('cart.php'));
                exit;
            }
        } catch (RuntimeException $exception) {
            $cartError = $exception->getMessage();
        } catch (PDOException $exception) {
            error_log('DRAZOE cart update error: ' . $exception->getMessage());
            $cartError = 'Your cart could not be updated right now. Please try again.';
        }
    }
}

if (isset($_SESSION['cart_notice']) && is_string($_SESSION['cart_notice'])) {
    $cartNotice = $_SESSION['cart_notice'];
    unset($_SESSION['cart_notice']);
}

if ($connection !== null) {
    try {
        $items = cart_fetch_items($connection);
        foreach ($items as $item) {
            $isAvailable = $item['status'] === 'approved'
                && $item['seller_status'] === 'approved'
                && (int) $item['stock_quantity'] >= (int) $item['quantity'];
            if ($isAvailable) {
                $subtotal += (float) $item['price'] * (int) $item['quantity'];
            }
        }
    } catch (PDOException $exception) {
        error_log('DRAZOE cart item lookup error: ' . $exception->getMessage());
        $cartError = 'Your cart could not be loaded right now. Please try again later.';
    }
}

require __DIR__ . '/includes/header.php';
?>
<section class="cart-page market-shell">
    <div class="cart-heading">
        <div>
            <span class="section-kicker">YOUR EVERYDAY FINDS</span>
            <h1>Your cart <span><?= count($items) ?></span></h1>
        </div>
        <a class="cart-continue-link" href="<?= h(app_url('shop.php')) ?>"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Continue shopping</a>
    </div>

    <?php if ($cartNotice !== ''): ?><div class="account-message account-message-success" role="status"><?= h($cartNotice) ?></div><?php endif; ?>
    <?php if ($cartError !== ''): ?><div class="account-message account-message-error" role="alert"><?= h($cartError) ?></div><?php endif; ?>

    <?php if (count($items) > 0): ?>
        <div class="cart-layout">
            <div class="cart-items">
                <?php foreach ($items as $item): ?>
                    <?php
                    $isAvailable = $item['status'] === 'approved'
                        && $item['seller_status'] === 'approved'
                        && (int) $item['stock_quantity'] > 0;
                    $quantityExceedsStock = (int) $item['quantity'] > (int) $item['stock_quantity'];
                    ?>
                    <article class="cart-item">
                        <div class="cart-item-image">
                            <?php if (!empty($item['primary_image'])): ?>
                                <img src="<?= h($item['primary_image']) ?>" alt="<?= h($item['name']) ?>">
                            <?php else: ?>
                                <i class="fa-regular fa-image" aria-hidden="true"></i>
                            <?php endif; ?>
                        </div>
                        <div class="cart-item-info">
                            <h2><?= h($item['name']) ?></h2>
                            <span class="cart-item-price">₹<?= h(number_format((float) $item['price'], 2)) ?></span>
                            <?php if (!$isAvailable || $quantityExceedsStock): ?>
                                <span class="cart-stock-warning">This item is currently unavailable or has limited stock.</span>
                            <?php endif; ?>
                            <div class="cart-item-actions">
                                <?php if ($isAvailable): ?>
                                    <form class="cart-quantity-form" method="post" action="<?= h(app_url('cart.php')) ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="update">
                                        <input type="hidden" name="product_id" value="<?= (int) $item['product_id'] ?>">
                                        <label class="sr-only" for="quantity-<?= (int) $item['product_id'] ?>">Quantity for <?= h($item['name']) ?></label>
                                        <input id="quantity-<?= (int) $item['product_id'] ?>" name="quantity" type="number" min="1" max="<?= (int) $item['stock_quantity'] ?>" value="<?= (int) $item['quantity'] ?>" required>
                                        <button type="submit">Update</button>
                                    </form>
                                <?php endif; ?>
                                <form method="post" action="<?= h(app_url('cart.php')) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="remove">
                                    <input type="hidden" name="product_id" value="<?= (int) $item['product_id'] ?>">
                                    <button class="cart-remove-button" type="submit"><i class="fa-regular fa-trash-can" aria-hidden="true"></i> Remove</button>
                                </form>
                            </div>
                        </div>
                        <strong class="cart-line-total">₹<?= h(number_format((float) $item['price'] * (int) $item['quantity'], 2)) ?></strong>
                    </article>
                <?php endforeach; ?>
            </div>
            <aside class="cart-summary">
                <h2>Order summary</h2>
                <div><span>Subtotal</span><strong>₹<?= h(number_format($subtotal, 2)) ?></strong></div>
                <div><span>Delivery</span><span>Free</span></div>
                <p>Free delivery and cash on delivery are available for this order.</p>
                <a class="account-primary-button cart-checkout-button" href="<?= h(app_url('checkout.php')) ?>">Proceed to checkout <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
                <?php if (cart_current_user_id() === null): ?>
                    <a class="cart-login-link" href="<?= h(app_url('login.php')) ?>">Sign in to save your cart</a>
                <?php else: ?>
                    <a class="cart-login-link" href="<?= h(app_url('profile.php')) ?>">View your account</a>
                <?php endif; ?>
            </aside>
        </div>
    <?php elseif ($cartError === ''): ?>
        <div class="cart-empty">
            <span><i class="fa-solid fa-bag-shopping" aria-hidden="true"></i></span>
            <h2>Your cart is waiting for something lovely</h2>
            <p>Explore the latest finds and add your favourites here.</p>
            <a class="account-primary-button" href="<?= h(app_url('shop.php')) ?>">Explore products <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
