<?php
require_once 'stripe.php';

$conn = db();
$user_id = require_login();
require_valid_csrf('cart.php');

$missing_config = stripe_missing_config(['secret_key', 'app_url']);
if (!empty($missing_config)) {
    redirect_with_message(
        'cart.php',
        'Stripe is not configured yet. Add your Stripe keys to stripe.local.php.'
    );
}

if (!stripe_order_schema_ready($conn)) {
    redirect_with_message('cart.php', 'Stripe payment columns are not ready. Import the latest webapp.sql schema first.');
}

if (!table_exists($conn, 'products') || !table_exists($conn, 'cart')) {
    redirect_with_message('cart.php', 'Vehicle catalog tables are not ready.');
}

$items_stmt = $conn->prepare("
    SELECT c.product_id, c.quantity, p.name, p.description, p.price, p.stock
    FROM cart c
    JOIN products p ON p.id = c.product_id
    WHERE c.user_id = ?
    ORDER BY c.added_at ASC
");
$items_stmt->bind_param("i", $user_id);
$items_stmt->execute();
$items = $items_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$items_stmt->close();

if (empty($items)) {
    redirect_with_message('cart.php', 'Your cart is empty.');
}

$grand_total = 0.0;
foreach ($items as $item) {
    if ((int) $item['quantity'] <= 0) {
        redirect_with_message('cart.php', 'Your cart contains an invalid quantity.');
    }

    if ((int) $item['quantity'] > (int) $item['stock']) {
        redirect_with_message('cart.php', 'One or more vehicles no longer have enough stock.');
    }

    $grand_total += (float) $item['price'] * (int) $item['quantity'];
}

$stripe_max_unit_amount = 99999999;
foreach ($items as $item) {
    $unit_amount = (int) round(((float) $item['price']) * 100);
    if ($unit_amount <= 0) {
        redirect_with_message('cart.php', 'One or more vehicle prices are invalid for Stripe checkout.');
    }

    if ($unit_amount > $stripe_max_unit_amount) {
        redirect_with_message(
            'cart.php',
            'The price for "' . $item['name'] . '" is too high for Stripe Checkout. Update the database price before trying again.'
        );
    }
}

$conn->begin_transaction();

try {
    $order_stmt = $conn->prepare("
        INSERT INTO orders (user_id, total_amount, payment_status)
        VALUES (?, ?, 'pending')
    ");
    $order_stmt->bind_param("id", $user_id, $grand_total);
    $order_stmt->execute();
    $order_id = $order_stmt->insert_id;
    $order_stmt->close();

    $item_stmt = $conn->prepare("
        INSERT INTO order_items (order_id, product_id, quantity, unit_price, line_total)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stock_update_stmt = $conn->prepare("
        UPDATE products
        SET stock = stock - ?
        WHERE id = ? AND stock >= ?
    ");

    foreach ($items as $item) {
        $checkout_product_id = (int) $item['product_id'];
        $checkout_quantity = (int) $item['quantity'];
        $checkout_unit_price = (float) $item['price'];
        $line_total = $checkout_unit_price * $checkout_quantity;

        $item_stmt->bind_param(
            "iiidd",
            $order_id,
            $checkout_product_id,
            $checkout_quantity,
            $checkout_unit_price,
            $line_total
        );
        $item_stmt->execute();

        $stock_update_stmt->bind_param(
            "iii",
            $checkout_quantity,
            $checkout_product_id,
            $checkout_quantity
        );
        $stock_update_stmt->execute();

        if ($stock_update_stmt->affected_rows !== 1) {
            throw new RuntimeException('Stock changed during Stripe checkout creation.');
        }
    }

    $item_stmt->close();
    $stock_update_stmt->close();
    $conn->commit();
} catch (Throwable $e) {
    $conn->rollback();
    redirect_with_message('cart.php', 'Unable to create your Stripe checkout session.');
}

$config = stripe_config();
$success_url = $config['app_url'] . '/payment_success.php?session_id={CHECKOUT_SESSION_ID}';
$cancel_url = $config['app_url'] . '/payment_cancel.php?order_id=' . $order_id;

$payload = [
    'mode' => 'payment',
    'success_url' => $success_url,
    'cancel_url' => $cancel_url,
    'metadata[order_id]' => (string) $order_id,
    'metadata[user_id]' => (string) $user_id,
];

foreach ($items as $index => $item) {
    $payload["line_items[$index][quantity]"] = (int) $item['quantity'];
    $payload["line_items[$index][price_data][currency]"] = $config['currency'];
    $payload["line_items[$index][price_data][unit_amount]"] = (int) round(((float) $item['price']) * 100);
    $payload["line_items[$index][price_data][product_data][name]"] = $item['name'];
    $payload["line_items[$index][price_data][product_data][description]"] = mb_substr($item['description'], 0, 255);
}

try {
    $session = stripe_api_request('POST', 'checkout/sessions', $payload);

    $session_id = $session['id'] ?? '';
    $checkout_url = $session['url'] ?? '';

    if ($session_id === '' || $checkout_url === '') {
        throw new RuntimeException('Stripe did not return a usable checkout session.');
    }

    $update_stmt = $conn->prepare("
        UPDATE orders
        SET stripe_checkout_session_id = ?
        WHERE id = ? AND user_id = ?
    ");
    $update_stmt->bind_param("sii", $session_id, $order_id, $user_id);
    $update_stmt->execute();
    $update_stmt->close();

    header('Location: ' . $checkout_url);
    exit();
} catch (Throwable $e) {
    $conn->begin_transaction();

    try {
        stripe_restore_reserved_stock($conn, $order_id);

        $fail_stmt = $conn->prepare("
            UPDATE orders
            SET payment_status = 'failed'
            WHERE id = ? AND user_id = ?
        ");
        $fail_stmt->bind_param("ii", $order_id, $user_id);
        $fail_stmt->execute();
        $fail_stmt->close();

        $conn->commit();
    } catch (Throwable $rollback_error) {
        $conn->rollback();
    }

    redirect_with_message('cart.php', 'Stripe checkout could not be started: ' . $e->getMessage());
}
