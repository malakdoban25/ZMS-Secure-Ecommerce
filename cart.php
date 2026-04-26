<?php
require_once 'db.php';

$conn = db();
$user_id = require_login();
$cart_ready = table_exists($conn, 'cart') && table_exists($conn, 'products');
$items = [];

if ($cart_ready) {
    $stmt = $conn->prepare("
        SELECT c.product_id, c.quantity, p.name, p.price, p.stock, p.image_url
        FROM cart c
        JOIN products p ON c.product_id = p.id
        WHERE c.user_id = ?
        ORDER BY c.added_at DESC
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

$grand_total = array_sum(array_map(fn($i) => $i['price'] * $i['quantity'], $items));
$item_count  = array_sum(array_column($items, 'quantity'));
$cart_message = $_SESSION['cart_msg'] ?? null;
unset($_SESSION['cart_msg']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your ZMS Cart</title>
    <link rel="stylesheet" href="Styles_Sheets/HeadStyles.css">
    <link rel="stylesheet" href="Styles_Sheets/HomeStyles.css">
    <link rel="stylesheet" href="Styles_Sheets/CartStyles.css">
</head>
<body>

    <?php include 'partials/header.php'; ?>

    <h1 class="hero-title">YOUR CART</h1>
    <p class="hero-copy">// <?= $item_count ?> VEHICLE<?= $item_count !== 1 ? 'S' : '' ?> SELECTED //</p>

    <div class="cart-wrapper">
    <?php if ($cart_message): ?>
        <p style="color:#CA3E47;font-family:'chakra', monospace;margin-bottom:18px;">
            <?= htmlspecialchars($cart_message) ?>
        </p>
    <?php endif; ?>

    <?php if (!$cart_ready): ?>
        <div class="empty-cart">
            <div class="icon">🛒</div>
            <h2>CART STORAGE IS NOT READY</h2>
            <a href="<?= htmlspecialchars(app_url('products.php')) ?>">← Browse Inventory</a>
        </div>
    <?php elseif (empty($items)): ?>
        <div class="empty-cart">
            <div class="icon">🛒</div>
            <h2>YOUR CART IS EMPTY</h2>
            <a href="<?= htmlspecialchars(app_url('products.php')) ?>">← Browse Inventory</a>
        </div>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>VEHICLE</th>
                    <th>UNIT PRICE</th>
                    <th>QUANTITY</th>
                    <th>SUBTOTAL</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($items as $item): ?>
                <?php $image_url = product_image_url($item['image_url'] ?? null); ?>
                <tr>
                    <td class="td-name">
                        <div class="vehicle-cell">
                            <?php if ($image_url): ?>
                                <img class="vehicle-thumb" src="<?= htmlspecialchars($image_url) ?>" alt="<?= htmlspecialchars($item['name']) ?>" loading="lazy">
                            <?php else: ?>
                                <div class="vehicle-thumb-fallback">🚘</div>
                            <?php endif; ?>
                            <span><?= htmlspecialchars($item['name']) ?></span>
                        </div>
                    </td>
                    <td class="td-price">$<?= number_format($item['price'], 2) ?></td>
                    <td>
                        <form class="qty-form" action="<?= htmlspecialchars(app_url('cart_db.php')) ?>" method="POST">
                            <?= csrf_input() ?>
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="product_id" value="<?= $item['product_id'] ?>">
                            <input class="qty-input" type="number" name="quantity"
                                   value="<?= $item['quantity'] ?>"
                                   min="0" max="<?= $item['stock'] ?>">
                            <button class="btn-update" type="submit">↵</button>
                        </form>
                    </td>
                    <td class="td-subtotal">$<?= number_format($item['price'] * $item['quantity'], 2) ?></td>
                    <td>
                        <form action="<?= htmlspecialchars(app_url('cart_db.php')) ?>" method="POST">
                            <?= csrf_input() ?>
                            <input type="hidden" name="action" value="remove">
                            <input type="hidden" name="product_id" value="<?= $item['product_id'] ?>">
                            <button class="btn-remove" type="submit">✕ Remove</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <div class="cart-summary">
            <div class="summary-row">
                <span class="summary-label">Items:</span>
                <span class="summary-value"><?= $item_count ?></span>
            </div>
            <div class="divider"></div>
            <div class="summary-row summary-total">
                <span class="summary-label">TOTAL:</span>
                <span class="summary-value">$<?= number_format($grand_total, 2) ?></span>
            </div>
            <div class="action-row">
                <form action="<?= htmlspecialchars(app_url('cart_db.php')) ?>" method="POST">
                    <?= csrf_input() ?>
                    <input type="hidden" name="action" value="clear">
                    <button class="btn-clear" type="submit">Clear Cart</button>
                </form>
                <form action="<?= htmlspecialchars(app_url('create_checkout_session.php')) ?>" method="POST">
                    <?= csrf_input() ?>
                    <button class="btn-checkout" type="submit">RESERVE VEHICLE →</button>
                </form>
            </div>
        </div>
    <?php endif; ?>
    </div>
</body>
</html>
