<?php
require_once 'stripe.php';

$conn = db();
$user_id = require_login();
$order_id = (int) ($_GET['order_id'] ?? 0);
$order = null;

if ($order_id > 0 && stripe_order_schema_ready($conn)) {
    $conn->begin_transaction();

    try {
        $stmt = $conn->prepare("
            SELECT id, total_amount, payment_status, created_at
            FROM orders
            WHERE id = ? AND user_id = ?
            LIMIT 1
            FOR UPDATE
        ");
        $stmt->bind_param("ii", $order_id, $user_id);
        $stmt->execute();
        $order = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($order && $order['payment_status'] === 'pending') {
            stripe_restore_reserved_stock($conn, $order_id);

            $cancel_stmt = $conn->prepare("
                UPDATE orders
                SET payment_status = 'cancelled'
                WHERE id = ? AND user_id = ? AND payment_status = 'pending'
            ");
            $cancel_stmt->bind_param("ii", $order_id, $user_id);
            $cancel_stmt->execute();
            $cancel_stmt->close();
            $order['payment_status'] = 'cancelled';
        }

        $conn->commit();
    } catch (Throwable $e) {
        $conn->rollback();
        $order = null;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ZMS Reservation Cancelled</title>
    <link rel="stylesheet" href="Styles_Sheets/HeadStyles.css">
    <style>
        body {
            background:
                radial-gradient(circle at top, rgba(202, 62, 71, 0.2), transparent 30%),
                linear-gradient(180deg, #070707 0%, #000 100%);
        }
        .status-shell {
            flex: 1;
            display: grid;
            place-items: center;
            padding: 30px 20px 60px;
        }
        .status-card {
            width: min(720px, 100%);
            background: rgba(10, 10, 10, 0.96);
            border: 1px solid rgba(202, 62, 71, 0.35);
            border-radius: 18px;
            padding: 36px;
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.45);
            text-align: center;
        }
        .status-card h1 {
            margin-top: 0;
            font-size: clamp(28px, 5vw, 42px);
        }
        .status-card p {
            color: #d7d7d7;
            line-height: 1.7;
        }
        .status-meta {
            margin: 24px auto;
            max-width: 420px;
            text-align: left;
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 12px;
            padding: 18px;
            background: rgba(255, 255, 255, 0.03);
        }
        .status-actions {
            display: flex;
            justify-content: center;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 24px;
        }
        .status-actions a {
            color: #fff;
            border-radius: 10px;
            padding: 12px 18px;
            font-family: 'OCR A Extended', monospace;
        }
        .btn-primary { background: #ca3e47; }
        .btn-secondary { background: #262626; }
    </style>
</head>
<body>
    <?php include 'partials/header.php'; ?>

    <main class="status-shell">
        <section class="status-card">
            <h1>ZMS payment cancelled.</h1>
            <p>Your Stripe checkout was cancelled. Your cart stays in place so you can review your selected vehicles and try again when you are ready.</p>
            <?php if ($order): ?>
                <div class="status-meta">
                    <p>Order: #<?= (int) $order['id'] ?></p>
                    <p>Status: <?= htmlspecialchars(strtoupper($order['payment_status'])) ?></p>
                    <p>Total: $<?= number_format((float) $order['total_amount'], 2) ?></p>
                </div>
            <?php endif; ?>

            <div class="status-actions">
                <a class="btn-primary" href="<?= htmlspecialchars(app_url('cart.php')) ?>">Return to Cart</a>
                <a class="btn-secondary" href="<?= htmlspecialchars(app_url('profile.php')) ?>">View Orders</a>
            </div>
        </section>
    </main>
</body>
</html>
