<?php
include 'profile_db.php';
$account_message = consume_flash_message();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ZMS Account</title>
    <link rel="stylesheet" href="Styles_Sheets/HeadStyles.css">
    <link rel="stylesheet" href="Styles_Sheets/HomeStyles.css">
    <link rel="stylesheet" href="Styles_Sheets/ProfileStyles.css">

    
</head>
<body class="landing-body">
    <?php include 'partials/header.php'; ?>

    <main class="account-shell">
        <div class="account-grid">
            <section class="account-hero">
                <div class="hero-copy">
                    <span class="landing-eyebrow"></span>
                    <h1>Welcome back, <?php echo htmlspecialchars($user['display_name'] ?: $user['username']); ?>.</h1>
                    <p>
                        Manage your profile, continue browsing inventory, and track every reservation from one clean dashboard.
                    </p>
                    <?php if (!empty($user['email'])): ?>
                        <p><?php echo htmlspecialchars($user['email']); ?></p>
                    <?php endif; ?>
                    <?php if ($account_message): ?>
                        <p class="status-message"><?php echo htmlspecialchars($account_message); ?></p>
                    <?php endif; ?>
                    <div class="hero-actions">
                        <a class="btn-primary" href="<?= htmlspecialchars(app_url('products.php')) ?>">Browse Inventory</a>
                        <a class="btn-secondary" href="<?= htmlspecialchars(app_url('cart.php')) ?>">Open Cart</a>
                        <a class="btn-secondary" href="<?= htmlspecialchars(app_url('logout_db.php')) ?>">Logout</a>
                    </div>
                    <div class="account-meta">
                        <div class="account-pill">
                            <strong><?php echo count($orders); ?></strong>
                            <span>Orders tracked</span>
                        </div>
                        <div class="account-pill">
                            <strong><?php echo !empty($user['email']) ? 'Email set' : 'Local account'; ?></strong>
                            <span>Account status</span>
                        </div>
                    </div>
                </div>

            </section>

            <section class="account-orders">
                <div class="section-heading">
                    <span class="landing-eyebrow">Order History</span>
                    <h2>Vehicle Orders</h2>
                </div>

                <?php if (!$order_history_ready): ?>
                    <div class="empty-orders">
                        <p>Order history tables are missing. Import the latest <a href="<?= htmlspecialchars(app_url('webapp.sql')) ?>">webapp.sql</a> schema in MySQL to enable checkout history.</p>
                    </div>
                <?php elseif (!$order_payment_schema_ready): ?>
                    <div class="empty-orders">
                        <p>Stripe payment columns are missing. Import the latest <a href="<?= htmlspecialchars(app_url('webapp.sql')) ?>">webapp.sql</a> schema in MySQL to enable paid status tracking.</p>
                    </div>
                <?php elseif (!empty($orders)): ?>
                    <div class="order-list">
                        <?php foreach ($orders as $order): ?>
                            <article class="order-card">
                                <div class="order-card-header">
                                    <div>
                                        <h3>Order #<?php echo (int) $order['id']; ?></h3>
                                        <div class="order-meta">
                                            Placed: <?php echo htmlspecialchars($order['created_at']); ?><br>
                                            Total: $<?php echo number_format((float) $order['total_amount'], 2); ?>
                                            <?php if (!empty($order['paid_at'])): ?><br>
                                                Paid at: <?php echo htmlspecialchars($order['paid_at']); ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <span class="payment-badge"><?php echo htmlspecialchars(strtoupper($order['payment_status'] ?? 'pending')); ?></span>
                                </div>

                                <?php foreach ($order_items_by_order[$order['id']] ?? [] as $item): ?>
                                    <?php $image_url = product_image_url($item['image_url'] ?? null); ?>
                                    <div class="order-item">
                                        <?php if ($image_url): ?>
                                            <img class="order-item-thumb" src="<?= htmlspecialchars($image_url) ?>" alt="<?= htmlspecialchars($item['name']) ?>" loading="lazy">
                                        <?php else: ?>
                                            <div class="order-item-fallback">🚘</div>
                                        <?php endif; ?>
                                        <div class="order-item-copy">
                                            <?php echo htmlspecialchars($item['name']); ?>
                                            x <?php echo (int) $item['quantity']; ?>
                                            at $<?php echo number_format((float) $item['unit_price'], 2); ?>
                                            = $<?php echo number_format((float) $item['line_total'], 2); ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-orders">
                        <p>No ZMS orders yet. Complete checkout to save your cart history.</p>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </main>
</body>
</html>
