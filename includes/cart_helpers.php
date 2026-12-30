<?php

function cart_current_user_id(): ?int
{
    $userId = $_SESSION['user_id'] ?? null;

    return is_int($userId) && $userId > 0 ? $userId : null;
}

function cart_session_items(): array
{
    $cart = $_SESSION['cart'] ?? array();
    if (!is_array($cart)) {
        return array();
    }

    $items = array();
    foreach ($cart as $productId => $quantity) {
        $productId = filter_var($productId, FILTER_VALIDATE_INT);
        $quantity = filter_var($quantity, FILTER_VALIDATE_INT);
        if ($productId !== false && $productId > 0 && $quantity !== false && $quantity > 0) {
            $items[(int) $productId] = min((int) $quantity, 65535);
        }
    }

    return $items;
}

function cart_count(): int
{
    if (cart_current_user_id() !== null && isset($_SESSION['cart_count'])) {
        return max(0, (int) $_SESSION['cart_count']);
    }

    return array_sum(cart_session_items());
}

function cart_refresh_count(PDO $connection, ?int $userId = null): int
{
    $userId = $userId ?? cart_current_user_id();
    if ($userId === null) {
        $count = array_sum(cart_session_items());
    } else {
        $statement = $connection->prepare(
            'SELECT COALESCE(SUM(ci.quantity), 0)
             FROM cart_items ci
             INNER JOIN carts c ON c.id = ci.cart_id
             WHERE c.user_id = :user_id'
        );
        $statement->execute(array(':user_id' => $userId));
        $count = (int) $statement->fetchColumn();
    }

    $_SESSION['cart_count'] = $count;

    return $count;
}

function cart_user_cart_id(PDO $connection, int $userId): int
{
    $statement = $connection->prepare(
        'INSERT INTO carts (user_id) VALUES (:user_id)
         ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)'
    );
    $statement->execute(array(':user_id' => $userId));

    return (int) $connection->lastInsertId();
}

function cart_find_available_product(PDO $connection, int $productId): ?array
{
    $statement = $connection->prepare(
        'SELECT p.id, p.stock_quantity
         FROM products p
         INNER JOIN seller_profiles sp ON sp.user_id = p.seller_id
         WHERE p.id = :product_id
           AND p.status = :product_status
           AND sp.status = :seller_status'
    );
    $statement->execute(array(
        ':product_id' => $productId,
        ':product_status' => 'approved',
        ':seller_status' => 'approved',
    ));
    $product = $statement->fetch();

    return $product ?: null;
}

function cart_fetch_items(PDO $connection): array
{
    $userId = cart_current_user_id();
    if ($userId !== null) {
        $statement = $connection->prepare(
            'SELECT ci.product_id, ci.quantity, p.name, p.primary_image, p.price,
                    p.stock_quantity, p.status, sp.status AS seller_status
             FROM cart_items ci
             INNER JOIN carts c ON c.id = ci.cart_id
             INNER JOIN products p ON p.id = ci.product_id
             INNER JOIN seller_profiles sp ON sp.user_id = p.seller_id
             WHERE c.user_id = :user_id
             ORDER BY ci.created_at DESC'
        );
        $statement->execute(array(':user_id' => $userId));
        $items = $statement->fetchAll();
        cart_refresh_count($connection, $userId);

        return $items;
    }

    $sessionItems = cart_session_items();
    if (count($sessionItems) === 0) {
        $_SESSION['cart_count'] = 0;
        return array();
    }

    $placeholders = implode(',', array_fill(0, count($sessionItems), '?'));
    $statement = $connection->prepare(
        'SELECT p.id AS product_id, p.name, p.primary_image, p.price, p.stock_quantity,
                p.status, sp.status AS seller_status
         FROM products p
         INNER JOIN seller_profiles sp ON sp.user_id = p.seller_id
         WHERE p.id IN (' . $placeholders . ')'
    );
    $statement->execute(array_keys($sessionItems));
    $products = array();
    foreach ($statement->fetchAll() as $product) {
        $products[(int) $product['product_id']] = $product;
    }

    $items = array();
    foreach ($sessionItems as $productId => $quantity) {
        if (!isset($products[$productId])) {
            unset($_SESSION['cart'][$productId]);
            continue;
        }
        $product = $products[$productId];
        $product['quantity'] = $quantity;
        $items[] = $product;
    }
    cart_refresh_count($connection);

    return $items;
}

function cart_add_item(PDO $connection, int $productId, int $quantity): void
{
    if ($quantity < 1 || $quantity > 65535) {
        throw new RuntimeException('Please choose a valid quantity.');
    }

    $product = cart_find_available_product($connection, $productId);
    if ($product === null || (int) $product['stock_quantity'] < 1) {
        throw new RuntimeException('This item is currently unavailable.');
    }

    $stock = (int) $product['stock_quantity'];
    $userId = cart_current_user_id();
    if ($userId === null) {
        $cart = cart_session_items();
        $_SESSION['cart'] = $cart;
        $_SESSION['cart'][$productId] = min($stock, ($cart[$productId] ?? 0) + $quantity);
        cart_refresh_count($connection);
        return;
    }

    $connection->beginTransaction();
    try {
        $cartId = cart_user_cart_id($connection, $userId);
        $itemStatement = $connection->prepare(
            'SELECT quantity FROM cart_items
             WHERE cart_id = :cart_id AND product_id = :product_id
             FOR UPDATE'
        );
        $itemStatement->execute(array(':cart_id' => $cartId, ':product_id' => $productId));
        $currentQuantity = $itemStatement->fetchColumn();
        $newQuantity = min($stock, (int) $currentQuantity + $quantity);

        if ($currentQuantity === false) {
            $insert = $connection->prepare(
                'INSERT INTO cart_items (cart_id, product_id, quantity)
                 VALUES (:cart_id, :product_id, :quantity)'
            );
            $insert->execute(array(
                ':cart_id' => $cartId,
                ':product_id' => $productId,
                ':quantity' => $newQuantity,
            ));
        } else {
            $update = $connection->prepare(
                'UPDATE cart_items SET quantity = :quantity
                 WHERE cart_id = :cart_id AND product_id = :product_id'
            );
            $update->execute(array(
                ':quantity' => $newQuantity,
                ':cart_id' => $cartId,
                ':product_id' => $productId,
            ));
        }
        $connection->commit();
    } catch (Throwable $exception) {
        if ($connection->inTransaction()) {
            $connection->rollBack();
        }
        throw $exception;
    }

    cart_refresh_count($connection, $userId);
}

function cart_update_item(PDO $connection, int $productId, int $quantity): void
{
    if ($quantity < 1 || $quantity > 65535) {
        throw new RuntimeException('Please choose a valid quantity.');
    }

    $product = cart_find_available_product($connection, $productId);
    if ($product === null || (int) $product['stock_quantity'] < 1) {
        throw new RuntimeException('This item is currently unavailable. Remove it from your cart to continue.');
    }
    if ($quantity > (int) $product['stock_quantity']) {
        throw new RuntimeException('The requested quantity is higher than the available stock.');
    }

    $userId = cart_current_user_id();
    if ($userId === null) {
        $cart = cart_session_items();
        if (!isset($cart[$productId])) {
            throw new RuntimeException('That item is no longer in your cart.');
        }
        $cart[$productId] = $quantity;
        $_SESSION['cart'] = $cart;
    } else {
        $statement = $connection->prepare(
            'UPDATE cart_items ci
             INNER JOIN carts c ON c.id = ci.cart_id
             SET ci.quantity = :quantity
             WHERE c.user_id = :user_id AND ci.product_id = :product_id'
        );
        $statement->execute(array(
            ':quantity' => $quantity,
            ':user_id' => $userId,
            ':product_id' => $productId,
        ));
        if ($statement->rowCount() === 0) {
            $exists = $connection->prepare(
                'SELECT 1 FROM cart_items ci
                 INNER JOIN carts c ON c.id = ci.cart_id
                 WHERE c.user_id = :user_id AND ci.product_id = :product_id'
            );
            $exists->execute(array(':user_id' => $userId, ':product_id' => $productId));
            if ($exists->fetchColumn() === false) {
                throw new RuntimeException('That item is no longer in your cart.');
            }
        }
    }

    cart_refresh_count($connection, $userId);
}

function cart_remove_item(PDO $connection, int $productId): void
{
    $userId = cart_current_user_id();
    if ($userId === null) {
        $cart = cart_session_items();
        unset($cart[$productId]);
        $_SESSION['cart'] = $cart;
    } else {
        $statement = $connection->prepare(
            'DELETE ci FROM cart_items ci
             INNER JOIN carts c ON c.id = ci.cart_id
             WHERE c.user_id = :user_id AND ci.product_id = :product_id'
        );
        $statement->execute(array(':user_id' => $userId, ':product_id' => $productId));
    }

    cart_refresh_count($connection, $userId);
}

function cart_merge_guest_items(PDO $connection, int $userId): int
{
    $guestItems = cart_session_items();
    if (count($guestItems) === 0) {
        cart_refresh_count($connection, $userId);
        return 0;
    }

    $unavailableCount = 0;
    $ownsTransaction = !$connection->inTransaction();
    if ($ownsTransaction) {
        $connection->beginTransaction();
    }
    try {
        $cartId = cart_user_cart_id($connection, $userId);
        $itemStatement = $connection->prepare(
            'SELECT quantity FROM cart_items
             WHERE cart_id = :cart_id AND product_id = :product_id
             FOR UPDATE'
        );
        foreach ($guestItems as $productId => $guestQuantity) {
            $product = cart_find_available_product($connection, (int) $productId);
            if ($product === null || (int) $product['stock_quantity'] < 1) {
                $unavailableCount++;
                continue;
            }

            $itemStatement->execute(array(':cart_id' => $cartId, ':product_id' => $productId));
            $currentQuantity = $itemStatement->fetchColumn();
            $quantity = min((int) $product['stock_quantity'], (int) $currentQuantity + $guestQuantity);
            if ($currentQuantity === false) {
                $insert = $connection->prepare(
                    'INSERT INTO cart_items (cart_id, product_id, quantity)
                     VALUES (:cart_id, :product_id, :quantity)'
                );
                $insert->execute(array(
                    ':cart_id' => $cartId,
                    ':product_id' => $productId,
                    ':quantity' => $quantity,
                ));
            } else {
                $update = $connection->prepare(
                    'UPDATE cart_items SET quantity = :quantity
                     WHERE cart_id = :cart_id AND product_id = :product_id'
                );
                $update->execute(array(
                    ':quantity' => $quantity,
                    ':cart_id' => $cartId,
                    ':product_id' => $productId,
                ));
            }
        }
        if ($ownsTransaction) {
            $connection->commit();
        }
    } catch (Throwable $exception) {
        if ($ownsTransaction && $connection->inTransaction()) {
            $connection->rollBack();
        }
        throw $exception;
    }

    return $unavailableCount;
}
