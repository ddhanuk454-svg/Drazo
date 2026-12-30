<?php

require_once __DIR__ . '/cart_helpers.php';

function checkout_place_order(
    PDO $connection,
    int $customerId,
    array $address,
    ?int $directProductId,
    int $directQuantity
): string {
    if ($customerId < 1 || $directQuantity < 1 || $directQuantity > 65535) {
        throw new RuntimeException('Please choose a valid quantity.');
    }

    $connection->beginTransaction();
    try {
        if ($directProductId !== null) {
            $productStatement = $connection->prepare(
                'SELECT p.id, p.seller_id, p.name, p.sku, p.price, p.stock_quantity,
                        p.status, sp.status AS seller_status, sp.commission_rate
                 FROM products p
                 INNER JOIN seller_profiles sp ON sp.user_id = p.seller_id
                 WHERE p.id = :product_id
                 FOR UPDATE'
            );
            $productStatement->execute(array(':product_id' => $directProductId));
            $product = $productStatement->fetch();
            if (!$product || $product['status'] !== 'approved' || $product['seller_status'] !== 'approved') {
                throw new RuntimeException('This product is currently unavailable.');
            }
            $product['quantity'] = $directQuantity;
            $items = array($product);
        } else {
            $itemsStatement = $connection->prepare(
                'SELECT p.id, p.seller_id, p.name, p.sku, p.price, p.stock_quantity,
                        p.status, sp.status AS seller_status, sp.commission_rate, ci.quantity
                 FROM carts c
                 INNER JOIN cart_items ci ON ci.cart_id = c.id
                 INNER JOIN products p ON p.id = ci.product_id
                 INNER JOIN seller_profiles sp ON sp.user_id = p.seller_id
                 WHERE c.user_id = :user_id
                 ORDER BY p.id
                 FOR UPDATE'
            );
            $itemsStatement->execute(array(':user_id' => $customerId));
            $items = $itemsStatement->fetchAll();
            if (count($items) === 0) {
                throw new RuntimeException('Your cart is empty.');
            }
        }

        $subtotal = 0.0;
        $sellerTotals = array();
        foreach ($items as $item) {
            $quantity = (int) $item['quantity'];
            if (
                $item['status'] !== 'approved'
                || $item['seller_status'] !== 'approved'
                || (int) $item['stock_quantity'] < $quantity
            ) {
                throw new RuntimeException($item['name'] . ' is unavailable or has insufficient stock.');
            }

            $lineTotal = round((float) $item['price'] * $quantity, 2);
            $subtotal = round($subtotal + $lineTotal, 2);
            $sellerId = (int) $item['seller_id'];
            if (!isset($sellerTotals[$sellerId])) {
                $sellerTotals[$sellerId] = array(
                    'commission_rate' => (float) $item['commission_rate'],
                    'subtotal' => 0.0,
                );
            }
            $sellerTotals[$sellerId]['subtotal'] = round($sellerTotals[$sellerId]['subtotal'] + $lineTotal, 2);
        }

        $addressStatement = $connection->prepare(
            'INSERT INTO addresses (
                user_id, label, recipient_name, phone, address_line1, address_line2,
                city, state_region, postal_code, country_code
             ) VALUES (
                :user_id, :label, :recipient_name, :phone, :address_line1, :address_line2,
                :city, :state_region, :postal_code, :country_code
             )'
        );
        $addressStatement->execute(array(
            ':user_id' => $customerId,
            ':label' => 'Home',
            ':recipient_name' => $address['recipient_name'],
            ':phone' => $address['phone'],
            ':address_line1' => $address['address_line1'],
            ':address_line2' => $address['address_line2'] !== '' ? $address['address_line2'] : null,
            ':city' => $address['city'],
            ':state_region' => $address['state_region'],
            ':postal_code' => $address['postal_code'],
            ':country_code' => 'IN',
        ));
        $addressId = (int) $connection->lastInsertId();

        $orderNumber = 'DRZ' . date('ymd') . strtoupper(bin2hex(random_bytes(8)));
        $orderStatement = $connection->prepare(
            'INSERT INTO orders (
                order_number, customer_id, address_id, subtotal, shipping_total,
                tax_total, grand_total, currency, customer_note
             ) VALUES (
                :order_number, :customer_id, :address_id, :subtotal, 0.00,
                0.00, :grand_total, :currency, :customer_note
             )'
        );
        $orderStatement->execute(array(
            ':order_number' => $orderNumber,
            ':customer_id' => $customerId,
            ':address_id' => $addressId,
            ':subtotal' => number_format($subtotal, 2, '.', ''),
            ':grand_total' => number_format($subtotal, 2, '.', ''),
            ':currency' => 'INR',
            ':customer_note' => $address['customer_note'] !== '' ? $address['customer_note'] : null,
        ));
        $orderId = (int) $connection->lastInsertId();

        $sellerOrderIds = array();
        $sellerOrderStatement = $connection->prepare(
            'INSERT INTO seller_orders (
                order_id, seller_id, subtotal, commission_rate, commission_amount, seller_earnings
             ) VALUES (
                :order_id, :seller_id, :subtotal, :commission_rate, :commission_amount, :seller_earnings
             )'
        );
        foreach ($sellerTotals as $sellerId => $sellerTotal) {
            $sellerSubtotal = $sellerTotal['subtotal'];
            $commissionAmount = round($sellerSubtotal * $sellerTotal['commission_rate'] / 100, 2);
            $sellerOrderStatement->execute(array(
                ':order_id' => $orderId,
                ':seller_id' => $sellerId,
                ':subtotal' => number_format($sellerSubtotal, 2, '.', ''),
                ':commission_rate' => number_format($sellerTotal['commission_rate'], 2, '.', ''),
                ':commission_amount' => number_format($commissionAmount, 2, '.', ''),
                ':seller_earnings' => number_format($sellerSubtotal - $commissionAmount, 2, '.', ''),
            ));
            $sellerOrderIds[$sellerId] = (int) $connection->lastInsertId();
        }

        $orderItemStatement = $connection->prepare(
            'INSERT INTO order_items (
                seller_order_id, product_id, product_name, product_sku, unit_price, quantity, line_total
             ) VALUES (
                :seller_order_id, :product_id, :product_name, :product_sku, :unit_price, :quantity, :line_total
             )'
        );
        $stockStatement = $connection->prepare(
            'UPDATE products
             SET stock_quantity = stock_quantity - :decrement_quantity,
                 sales_count = sales_count + :sold_quantity
             WHERE id = :product_id AND stock_quantity >= :available_quantity'
        );
        foreach ($items as $item) {
            $quantity = (int) $item['quantity'];
            $lineTotal = round((float) $item['price'] * $quantity, 2);
            $orderItemStatement->execute(array(
                ':seller_order_id' => $sellerOrderIds[(int) $item['seller_id']],
                ':product_id' => (int) $item['id'],
                ':product_name' => $item['name'],
                ':product_sku' => $item['sku'],
                ':unit_price' => number_format((float) $item['price'], 2, '.', ''),
                ':quantity' => $quantity,
                ':line_total' => number_format($lineTotal, 2, '.', ''),
            ));
            $stockStatement->execute(array(
                ':decrement_quantity' => $quantity,
                ':sold_quantity' => $quantity,
                ':product_id' => (int) $item['id'],
                ':available_quantity' => $quantity,
            ));
            if ($stockStatement->rowCount() !== 1) {
                throw new RuntimeException($item['name'] . ' no longer has enough stock.');
            }
        }

        $paymentStatement = $connection->prepare(
            'INSERT INTO payments (order_id, method, provider, amount, currency, status)
             VALUES (:order_id, :method, :provider, :amount, :currency, :status)'
        );
        $paymentStatement->execute(array(
            ':order_id' => $orderId,
            ':method' => 'cod',
            ':provider' => 'Cash on delivery',
            ':amount' => number_format($subtotal, 2, '.', ''),
            ':currency' => 'INR',
            ':status' => 'pending',
        ));

        if ($directProductId === null) {
            $clearCart = $connection->prepare(
                'DELETE ci FROM cart_items ci
                 INNER JOIN carts c ON c.id = ci.cart_id
                 WHERE c.user_id = :user_id'
            );
            $clearCart->execute(array(':user_id' => $customerId));
        }

        $connection->commit();
        if ($directProductId === null) {
            $_SESSION['cart_count'] = 0;
        }

        return $orderNumber;
    } catch (Throwable $exception) {
        if ($connection->inTransaction()) {
            $connection->rollBack();
        }
        throw $exception;
    }
}
