<?php
require_once 'stripe.php';

$config = stripe_config();
$payload = @file_get_contents('php://input');
$sig_header = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';

if (!empty(stripe_missing_config(['webhook_secret']))) {
    http_response_code(500);
    exit('Stripe webhook secret is not configured');
}

if (!verify_stripe_signature($payload, $sig_header, $config['webhook_secret'])) {
    http_response_code(400);
    exit('Invalid signature');
}

$event = json_decode($payload, true);
if (!is_array($event)) {
    http_response_code(400);
    exit('Invalid payload');
}

if (($event['type'] ?? '') === 'checkout.session.completed') {
    $session = $event['data']['object'] ?? [];
    $order_id = (int) ($session['metadata']['order_id'] ?? 0);
    $session_id = $session['id'] ?? '';
    $payment_intent_id = $session['payment_intent'] ?? '';
    $payment_status = $session['payment_status'] ?? '';

    if ($order_id > 0 && $session_id !== '' && $payment_status === 'paid') {
        $conn = db();

        if (stripe_order_schema_ready($conn) && table_exists($conn, 'cart') && table_exists($conn, 'products')) {
            $conn->begin_transaction();

            try {
                $order_stmt = $conn->prepare("
                    SELECT user_id, payment_status, stripe_checkout_session_id
                    FROM orders
                    WHERE id = ?
                    LIMIT 1
                    FOR UPDATE
                ");
                $order_stmt->bind_param("i", $order_id);
                $order_stmt->execute();
                $order = $order_stmt->get_result()->fetch_assoc();
                $order_stmt->close();

                if ($order && $order['payment_status'] !== 'paid') {
                    if (!empty($order['stripe_checkout_session_id']) && $order['stripe_checkout_session_id'] !== $session_id) {
                        throw new RuntimeException('Session mismatch for order.');
                    }

                    $update_stmt = $conn->prepare("
                        UPDATE orders
                        SET payment_status = 'paid',
                            stripe_checkout_session_id = ?,
                            stripe_payment_intent_id = ?,
                            paid_at = NOW()
                        WHERE id = ?
                    ");
                    $update_stmt->bind_param("ssi", $session_id, $payment_intent_id, $order_id);
                    $update_stmt->execute();
                    $update_stmt->close();

                    $clear_stmt = $conn->prepare("DELETE FROM cart WHERE user_id = ?");
                    $clear_stmt->bind_param("i", $order['user_id']);
                    $clear_stmt->execute();
                    $clear_stmt->close();
                }

                $conn->commit();
            } catch (Throwable $e) {
                $conn->rollback();
                http_response_code(500);
                exit('Webhook handling failed');
            }
        }
    }
}

if (($event['type'] ?? '') === 'checkout.session.expired') {
    $session = $event['data']['object'] ?? [];
    $order_id = (int) ($session['metadata']['order_id'] ?? 0);
    $session_id = $session['id'] ?? '';

    if ($order_id > 0 && $session_id !== '') {
        $conn = db();

        if (stripe_order_schema_ready($conn)) {
            $conn->begin_transaction();

            try {
                $order_stmt = $conn->prepare("
                    SELECT payment_status, stripe_checkout_session_id
                    FROM orders
                    WHERE id = ?
                    LIMIT 1
                    FOR UPDATE
                ");
                $order_stmt->bind_param("i", $order_id);
                $order_stmt->execute();
                $order = $order_stmt->get_result()->fetch_assoc();
                $order_stmt->close();

                if (
                    $order
                    && $order['payment_status'] === 'pending'
                    && (!empty($order['stripe_checkout_session_id']) && $order['stripe_checkout_session_id'] === $session_id)
                ) {
                    stripe_restore_reserved_stock($conn, $order_id);

                    $expire_stmt = $conn->prepare("
                        UPDATE orders
                        SET payment_status = 'expired'
                        WHERE id = ? AND payment_status = 'pending'
                    ");
                    $expire_stmt->bind_param("i", $order_id);
                    $expire_stmt->execute();
                    $expire_stmt->close();
                }

                $conn->commit();
            } catch (Throwable $e) {
                $conn->rollback();
                http_response_code(500);
                exit('Webhook handling failed');
            }
        }
    }
}

http_response_code(200);
echo 'Webhook received';
