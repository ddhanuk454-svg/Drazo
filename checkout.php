<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/cart_helpers.php';
require_once __DIR__ . '/includes/order_helpers.php';

$pageTitle = 'Checkout | DRAZOE';
$categories = array();
$connection = null;
$databaseError = false;
$checkoutError = '';
$checkoutItems = array();
$subtotal = 0.0;
$itemsAvailable = true;
$account = array('full_name' => '', 'phone' => '');
$userId = cart_current_user_id();

$isBuyNowPost = $_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['checkout_action'])
    && is_string($_POST['checkout_action'])
    && $_POST['checkout_action'] === 'buy_now';
if ($isBuyNowPost) {
    $token = isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) ? $_POST['csrf_token'] : null;
    $productId = isset($_POST['product_id']) && is_string($_POST['product_id'])
        ? filter_var($_POST['product_id'], FILTER_VALIDATE_INT)
        : false;
    $quantity = isset($_POST['quantity']) && is_string($_POST['quantity'])
        ? filter_var($_POST['quantity'], FILTER_VALIDATE_INT)
        : false;

    if (!verify_csrf_token($token)) {
        http_response_code(400);
        $checkoutError = 'This request expired. Please refresh the product page and try again.';
    } elseif ($productId === false || $productId < 1 || $quantity === false || $quantity < 1 || $quantity > 65535) {
        http_response_code(400);
        $checkoutError = 'Please choose a valid product quantity.';
    } else {
        $returnPath = 'checkout.php?buy_now=' . (int) $productId . '&quantity=' . (int) $quantity;
        if ($userId === null) {
            header('Location: ' . app_url('login.php?next=' . rawurlencode($returnPath)));
            exit;
        }
        header('Location: ' . app_url($returnPath));
        exit;
    }
}

$directProductId = null;
$directQuantity = 1;
$requestedProductId = isset($_GET['buy_now']) && is_string($_GET['buy_now'])
    ? filter_var($_GET['buy_now'], FILTER_VALIDATE_INT)
    : false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$isBuyNowPost) {
    $requestedProductId = isset($_POST['buy_now_product_id']) && is_string($_POST['buy_now_product_id'])
        ? filter_var($_POST['buy_now_product_id'], FILTER_VALIDATE_INT)
        : false;
}
if ($requestedProductId !== false && $requestedProductId !== null) {
    if ($requestedProductId < 1) {
        $checkoutError = 'That product link is not valid.';
    } else {
        $directProductId = (int) $requestedProductId;
        $quantityValue = $_SERVER['REQUEST_METHOD'] === 'POST'
            ? ($_POST['quantity'] ?? null)
            : ($_GET['quantity'] ?? null);
        $directQuantity = $quantityValue === null
            ? 1
            : (is_string($quantityValue) ? filter_var($quantityValue, FILTER_VALIDATE_INT) : false);
        if ($directQuantity === false || $directQuantity < 1 || $directQuantity > 65535) {
            $directQuantity = 1;
            $checkoutError = 'Please choose a valid product quantity.';
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['buy_now'])) {
    $checkoutError = 'That product link is not valid.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && !$isBuyNowPost && isset($_POST['buy_now_product_id'])) {
    $checkoutError = 'That product link is not valid.';
}

$deliveryValues = array(
    'recipient_name' => '',
    'phone' => '',
    'address_line1' => '',
    'address_line2' => '',
    'city' => '',
    'state_region' => '',
    'postal_code' => '',
    'customer_note' => '',
);
foreach ($deliveryValues as $field => $value) {
    if (isset($_POST[$field]) && is_string($_POST[$field])) {
        $deliveryValues[$field] = trim($_POST[$field]);
    }
}

try {
    $connection = db();
    $categoryStatement = $connection->query(
        'SELECT id, name, slug FROM categories WHERE is_active = 1 ORDER BY sort_order ASC, name ASC LIMIT 8'
    );
    $categories = $categoryStatement->fetchAll();
} catch (PDOException $exception) {
    error_log('DRAZOE checkout database error: ' . $exception->getMessage());
    $databaseError = true;
}

if ($userId !== null && $connection !== null) {
    try {
        $accountStatement = $connection->prepare(
            'SELECT full_name, phone FROM users
             WHERE id = :user_id AND role = :role AND status = :status
             LIMIT 1'
        );
        $accountStatement->execute(array(
            ':user_id' => $userId,
            ':role' => 'customer',
            ':status' => 'active',
        ));
        $account = $accountStatement->fetch() ?: array('full_name' => '', 'phone' => '');
        if ($account['full_name'] === '' && $account['phone'] === '') {
            $userId = null;
            unset($_SESSION['user_id'], $_SESSION['cart_count']);
            session_regenerate_id(true);
        }
    } catch (PDOException $exception) {
        error_log('DRAZOE checkout account lookup error: ' . $exception->getMessage());
        $checkoutError = 'Your account could not be verified right now. Please try again.';
    }
}

if ($deliveryValues['recipient_name'] === '' && $account['full_name'] !== '') {
    $deliveryValues['recipient_name'] = $account['full_name'];
}
if ($deliveryValues['phone'] === '' && is_string($account['phone']) && $account['phone'] !== '') {
    $deliveryValues['phone'] = $account['phone'];
}

if ($userId !== null && $connection !== null && $checkoutError === '') {
    try {
        if ($directProductId !== null) {
            $productStatement = $connection->prepare(
                'SELECT p.id, p.name, p.primary_image, p.price, p.stock_quantity,
                        p.status, sp.status AS seller_status
                 FROM products p
                 INNER JOIN seller_profiles sp ON sp.user_id = p.seller_id
                 WHERE p.id = :product_id
                 LIMIT 1'
            );
            $productStatement->execute(array(':product_id' => $directProductId));
            $product = $productStatement->fetch();
            if (!$product) {
                $itemsAvailable = false;
                $checkoutError = 'This product could not be found.';
            } else {
                $product['quantity'] = $directQuantity;
                $checkoutItems[] = $product;
                if (
                    $product['status'] !== 'approved'
                    || $product['seller_status'] !== 'approved'
                    || (int) $product['stock_quantity'] < $directQuantity
                ) {
                    $itemsAvailable = false;
                    $checkoutError = 'This product is unavailable or does not have enough stock.';
                } else {
                    $subtotal = round((float) $product['price'] * $directQuantity, 2);
                }
            }
        } else {
            $checkoutItems = cart_fetch_items($connection);
            if (count($checkoutItems) === 0) {
                $itemsAvailable = false;
                $checkoutError = 'Your cart is empty.';
            }
            foreach ($checkoutItems as $item) {
                $itemAvailable = $item['status'] === 'approved'
                    && $item['seller_status'] === 'approved'
                    && (int) $item['stock_quantity'] >= (int) $item['quantity'];
                if (!$itemAvailable) {
                    $itemsAvailable = false;
                    $checkoutError = 'Some cart items are unavailable or have insufficient stock. Please review your cart.';
                } else {
                    $subtotal = round(
                        $subtotal + (float) $item['price'] * (int) $item['quantity'],
                        2
                    );
                }
            }
        }
    } catch (PDOException $exception) {
        error_log('DRAZOE checkout item lookup error: ' . $exception->getMessage());
        $checkoutError = 'Your items could not be loaded right now. Please try again.';
    }
}

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && !$isBuyNowPost
    && isset($_POST['action'])
    && is_string($_POST['action'])
    && $_POST['action'] === 'place_order'
) {
    $token = isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) ? $_POST['csrf_token'] : null;
    if (!verify_csrf_token($token)) {
        http_response_code(400);
        $checkoutError = 'This request expired. Please refresh the page and try again.';
    } elseif ($userId === null) {
        $returnPath = $directProductId !== null
            ? 'checkout.php?buy_now=' . $directProductId . '&quantity=' . $directQuantity
            : 'checkout.php';
        header('Location: ' . app_url('login.php?next=' . rawurlencode($returnPath)));
        exit;
    } elseif ($connection === null || $databaseError) {
        $checkoutError = 'Checkout is temporarily unavailable. Please try again later.';
    } elseif (!$itemsAvailable || count($checkoutItems) === 0) {
        if ($checkoutError === '') {
            $checkoutError = 'Please review your items before placing the order.';
        }
    } else {
        $nameLength = function_exists('mb_strlen')
            ? mb_strlen($deliveryValues['recipient_name'], 'UTF-8')
            : strlen($deliveryValues['recipient_name']);
        $phoneDigits = preg_replace('/[\s()-]/', '', $deliveryValues['phone']);
        if (is_string($phoneDigits) && strpos($phoneDigits, '+91') === 0) {
            $phoneDigits = substr($phoneDigits, 3);
        }

        if ($nameLength < 1 || $nameLength > 120) {
            $checkoutError = 'Enter a recipient name using 1 to 120 characters.';
        } elseif (!is_string($phoneDigits) || preg_match('/^[6-9][0-9]{9}$/', $phoneDigits) !== 1) {
            $checkoutError = 'Enter a valid 10-digit Indian mobile number.';
        } elseif ($deliveryValues['address_line1'] === '' || strlen($deliveryValues['address_line1']) > 190) {
            $checkoutError = 'Enter your street address using no more than 190 characters.';
        } elseif (strlen($deliveryValues['address_line2']) > 190) {
            $checkoutError = 'Address line 2 must be no more than 190 characters.';
        } elseif ($deliveryValues['city'] === '' || strlen($deliveryValues['city']) > 100) {
            $checkoutError = 'Enter a city using 1 to 100 characters.';
        } elseif ($deliveryValues['state_region'] === '' || strlen($deliveryValues['state_region']) > 100) {
            $checkoutError = 'Enter a state using 1 to 100 characters.';
        } elseif (preg_match('/^[1-9][0-9]{5}$/', $deliveryValues['postal_code']) !== 1) {
            $checkoutError = 'Enter a valid 6-digit Indian PIN code.';
        } elseif (strlen($deliveryValues['customer_note']) > 1000) {
            $checkoutError = 'Delivery instructions must be no more than 1000 characters.';
        } else {
            $address = $deliveryValues;
            $address['phone'] = '+91' . $phoneDigits;
            try {
                $orderNumber = checkout_place_order(
                    $connection,
                    $userId,
                    $address,
                    $directProductId,
                    $directQuantity
                );
                header('Location: ' . app_url('order_confirmation.php?order=' . rawurlencode($orderNumber)));
                exit;
            } catch (RuntimeException $exception) {
                $checkoutError = $exception->getMessage();
            } catch (PDOException $exception) {
                error_log('DRAZOE order placement error: ' . $exception->getMessage());
                $checkoutError = 'We could not place your order right now. Please try again.';
            }
        }
    }
}

$returnPath = $directProductId !== null
    ? 'checkout.php?buy_now=' . $directProductId . '&quantity=' . $directQuantity
    : 'checkout.php';
$loginUrl = app_url('login.php?next=' . rawurlencode($returnPath));
$registerUrl = app_url('register.php?next=' . rawurlencode($returnPath));
require __DIR__ . '/includes/header.php';
?>
<section class="checkout-page market-shell">
    <div class="checkout-heading">
        <span class="section-kicker">ALMOST YOURS</span>
        <h1>Checkout</h1>
        <p>Delivery in India · Cash on delivery</p>
    </div>

    <?php if ($checkoutError !== ''): ?><div class="account-message account-message-error" role="alert"><?= h($checkoutError) ?></div><?php endif; ?>
    <?php if ($databaseError): ?><div class="account-message account-message-error" role="status">Checkout is temporarily unavailable. Please check the database connection and try again.</div><?php endif; ?>

    <?php if ($userId === null): ?>
        <div class="checkout-signin account-card">
            <span class="account-icon"><i class="fa-solid fa-lock" aria-hidden="true"></i></span>
            <h2>Sign in to continue</h2>
            <p>Orders are placed through a customer account. Sign in or create an account to continue; your cart will be kept.</p>
            <div class="checkout-auth-actions">
                <a class="account-primary-button" href="<?= h($loginUrl) ?>">Sign in</a>
                <a class="account-secondary-button" href="<?= h($registerUrl) ?>">Create account</a>
            </div>
        </div>
    <?php elseif (!$databaseError && count($checkoutItems) === 0): ?>
        <div class="cart-empty">
            <span><i class="fa-solid fa-bag-shopping" aria-hidden="true"></i></span>
            <h2><?= $directProductId !== null ? 'This product is unavailable' : 'Your cart is empty' ?></h2>
            <p><?= $directProductId !== null ? 'Choose another item to continue shopping.' : 'Add a product before continuing to checkout.' ?></p>
            <a class="account-primary-button" href="<?= h(app_url('shop.php')) ?>">Explore products <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
        </div>
    <?php elseif (!$databaseError && !$itemsAvailable): ?>
        <div class="cart-empty">
            <span><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i></span>
            <h2>Review item availability</h2>
            <p>Please go back and choose an available quantity before placing your order.</p>
            <a class="account-primary-button" href="<?= h(app_url($directProductId !== null ? 'product.php?id=' . $directProductId : 'cart.php')) ?>"><?= $directProductId !== null ? 'Back to product' : 'Review cart' ?> <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
        </div>
    <?php elseif (!$databaseError && count($checkoutItems) > 0): ?>
        <form class="checkout-form" method="post" action="<?= h(app_url('checkout.php' . ($directProductId !== null ? '?buy_now=' . $directProductId . '&quantity=' . $directQuantity : ''))) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="place_order">
            <?php if ($directProductId !== null): ?><input type="hidden" name="buy_now_product_id" value="<?= $directProductId ?>"><input type="hidden" name="quantity" value="<?= $directQuantity ?>"><?php endif; ?>

            <div class="checkout-main">
                <section class="checkout-card">
                    <div class="checkout-card-heading">
                        <span class="checkout-step">1</span>
                        <div><h2>Delivery address</h2><p>Where should we deliver your order?</p></div>
                    </div>
                    <div class="checkout-address-fields">
                        <div class="checkout-field">
                            <label for="delivery-name">Recipient name</label>
                            <input id="delivery-name" name="recipient_name" type="text" autocomplete="name" maxlength="120" required value="<?= h($deliveryValues['recipient_name']) ?>">
                        </div>
                        <div class="checkout-field">
                            <label for="delivery-phone">Mobile number</label>
                            <input id="delivery-phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" maxlength="18" placeholder="10-digit Indian mobile number" required value="<?= h($deliveryValues['phone']) ?>">
                        </div>
                        <div class="checkout-field checkout-field-wide">
                            <label for="delivery-address1">Address line 1</label>
                            <input id="delivery-address1" name="address_line1" type="text" autocomplete="address-line1" maxlength="190" required value="<?= h($deliveryValues['address_line1']) ?>">
                        </div>
                        <div class="checkout-field checkout-field-wide">
                            <label for="delivery-address2">Address line 2 <span>Optional</span></label>
                            <input id="delivery-address2" name="address_line2" type="text" autocomplete="address-line2" maxlength="190" value="<?= h($deliveryValues['address_line2']) ?>">
                        </div>
                        <div class="checkout-field">
                            <label for="delivery-city">City</label>
                            <input id="delivery-city" name="city" type="text" autocomplete="address-level2" maxlength="100" required value="<?= h($deliveryValues['city']) ?>">
                        </div>
                        <div class="checkout-field">
                            <label for="delivery-state">State</label>
                            <input id="delivery-state" name="state_region" type="text" autocomplete="address-level1" maxlength="100" required value="<?= h($deliveryValues['state_region']) ?>">
                        </div>
                        <div class="checkout-field">
                            <label for="delivery-pin">PIN code</label>
                            <input id="delivery-pin" name="postal_code" type="text" inputmode="numeric" autocomplete="postal-code" maxlength="6" pattern="[1-9][0-9]{5}" required value="<?= h($deliveryValues['postal_code']) ?>">
                        </div>
                        <div class="checkout-field">
                            <label for="delivery-country">Country</label>
                            <input id="delivery-country" type="text" value="India" readonly>
                        </div>
                        <div class="checkout-field checkout-field-wide">
                            <label for="delivery-note">Delivery instructions <span>Optional</span></label>
                            <textarea id="delivery-note" name="customer_note" maxlength="1000" rows="3"><?= h($deliveryValues['customer_note']) ?></textarea>
                        </div>
                    </div>
                </section>

                <section class="checkout-card checkout-payment-card">
                    <div class="checkout-card-heading">
                        <span class="checkout-step">2</span>
                        <div><h2>Payment method</h2><p>Pay when your order arrives.</p></div>
                    </div>
                    <div class="checkout-cod-option">
                        <i class="fa-solid fa-money-bill-wave" aria-hidden="true"></i>
                        <span><strong>Cash on delivery</strong><small>Pay in cash when your package is delivered.</small></span>
                        <i class="fa-solid fa-circle-check checkout-cod-check" aria-hidden="true"></i>
                    </div>
                </section>
            </div>

            <aside class="checkout-summary cart-summary">
                <h2>Order summary</h2>
                <div class="checkout-summary-items">
                    <?php foreach ($checkoutItems as $item): ?>
                        <div class="checkout-summary-item">
                            <span><?= h($item['name']) ?> <small>× <?= (int) $item['quantity'] ?></small></span>
                            <strong>₹<?= h(number_format((float) $item['price'] * (int) $item['quantity'], 2)) ?></strong>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div><span>Subtotal</span><strong>₹<?= h(number_format($subtotal, 2)) ?></strong></div>
                <div><span>Delivery</span><strong>Free</strong></div>
                <div class="checkout-grand-total"><span>Total</span><strong>₹<?= h(number_format($subtotal, 2)) ?></strong></div>
                <p>By placing your order, you agree to pay the total in cash when it is delivered.</p>
                <button class="account-primary-button checkout-place-order" type="submit"<?= !$itemsAvailable ? ' disabled' : '' ?>>Place COD order <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>
                <a class="checkout-back-link" href="<?= h(app_url($directProductId !== null ? 'product.php?id=' . $directProductId : 'cart.php')) ?>"><?= $directProductId !== null ? 'Back to product' : 'Back to cart' ?></a>
            </aside>
        </form>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
