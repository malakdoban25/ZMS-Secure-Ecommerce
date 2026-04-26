<?php
require_once 'db.php';
$conn = db();

// Cart item count for badge
$cart_count = 0;
if (isset($_SESSION['user_id']) && table_exists($conn, 'cart')) {
    $session_user_id = (int) $_SESSION['user_id'];
    $cc = $conn->prepare("SELECT SUM(quantity) as total FROM cart WHERE user_id = ?");
    $cc->bind_param("i", $session_user_id);
    $cc->execute();
    $cart_count = $cc->get_result()->fetch_assoc()['total'] ?? 0;
    $cc->close();
}

// Toast message
if (isset($_SESSION['cart_msg'])) {
    $toast_message = $_SESSION['cart_msg'];
    unset($_SESSION['cart_msg']);
}

$products_available = table_exists($conn, 'products');
$cart_ready = table_exists($conn, 'cart');
$result = $products_available ? $conn->query("SELECT * FROM products ORDER BY id ASC") : false;
$cart_add_endpoint = app_absolute_url('cart_db.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ZMS Inventory</title>
    <link rel="stylesheet" href="Styles_Sheets/HeadStyles.css">
    <link rel="stylesheet" href="Styles_Sheets/HomeStyles.css">
    <link rel="stylesheet" href="Styles_Sheets/ProdStyles.css">
    
</head>
<body>
<?php if (isset($toast_message)): ?>
    <div class="toast"><?= htmlspecialchars($toast_message) ?></div>
<?php endif; ?>

    <?php include 'partials/header.php'; ?>

    <!-- Cart icon -->
    <a href="<?= htmlspecialchars(app_url('cart.php')) ?>" class="cart-link">
        🛒 Cart
        <?php if ($cart_count > 0): ?>
            <span class="cart-badge"><?= $cart_count ?></span>
        <?php endif; ?>
    </a>

    <h1 class="hero-title">ZMS INVENTORY</h1>
    <h1 class="hero-copy">// EXCLUSIVE SHOWROOM STOCK //</h1>

    <div class="products-grid">
    <?php
    if ($result && $result->num_rows > 0):
        $i = 0;
        while ($p = $result->fetch_assoc()):
            $icon = '🚗';
            $delay = $i * 0.08;
            $image_url = product_image_url($p['image_url'] ?? null);
            $i++;
    ?>
        <div class="product-card" style="animation-delay: <?= $delay ?>s">
            <div class="product-media">
                <?php if ($image_url): ?>
                    <img
                        class="product-image"
                        src="<?= htmlspecialchars($image_url) ?>"
                        alt="<?= htmlspecialchars($p['name']) ?>"
                        loading="lazy"
                        onerror="this.remove(); this.nextElementSibling.style.display='flex';"
                    >
                <?php endif; ?>
                <div class="product-icon<?= $image_url ? ' has-image' : '' ?>"><?= $icon ?></div>
            </div>
            <div class="product-body">
                <h3 class="product-name"><?= htmlspecialchars($p['name']) ?></h3>
                <p class="product-desc"><?= htmlspecialchars($p['description']) ?></p>
                <div class="product-footer">
                    <span class="product-price">$<?= number_format($p['price'], 2) ?></span>
                    <span class="product-stock"><?= (int) $p['stock'] ?> available</span>
                </div>
                <p class="product-stock" style="margin-top:10px;">
                    <?= htmlspecialchars((string) ($p['model_year'] ?? '')) ?>
                    <?= !empty($p['brand']) ? ' • ' . htmlspecialchars($p['brand']) : '' ?>
                    <?= !empty($p['mileage_km']) ? ' • ' . number_format((int) $p['mileage_km']) . ' km' : '' ?>
                </p>
                <p class="product-stock">
                    <?= !empty($p['fuel_type']) ? htmlspecialchars($p['fuel_type']) : '' ?>
                    <?= !empty($p['transmission']) ? ' • ' . htmlspecialchars($p['transmission']) : '' ?>
                    <?= !empty($p['condition_status']) ? ' • ' . htmlspecialchars($p['condition_status']) : '' ?>
                </p>

                <?php if ($p['stock'] > 0 && isset($_SESSION['user_id']) && $cart_ready): ?>
                <form class="add-form" action="<?= htmlspecialchars(app_absolute_url('cart_db.php')) ?>" method="POST">
                    <?= csrf_input() ?>
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                    <input class="qty-input" type="number" name="quantity" value="1" min="1" max="<?= $p['stock'] ?>">
                    <button class="btn-add" type="submit">ADD TO CART</button>
                </form>
                <?php elseif (isset($_SESSION['user_id']) && !$cart_ready): ?>
                    <div class="out-of-stock">CART STORAGE NOT READY</div>
                <?php elseif (!isset($_SESSION['user_id'])): ?>
                    <div class="out-of-stock"><a href="<?= htmlspecialchars(app_url('login.php')) ?>" style="color:#CA3E47;">Login to purchase</a></div>
                <?php else: ?>
                    <div class="out-of-stock">OUT OF STOCK</div>
                <?php endif; ?>
            </div>
        </div>
    <?php endwhile; else: ?>
        <div class="empty-state">
            <p style="font-size:40px">📦</p>
            <p>No vehicles are currently listed in the catalog.</p>
        </div>
    <?php endif; ?>
    </div>
    <script>
        const cartAddEndpoint = <?= json_encode($cart_add_endpoint, JSON_UNESCAPED_SLASHES) ?>;
        const cartLink = document.querySelector('.cart-link');
        const ensureBadge = () => {
            let badge = cartLink.querySelector('.cart-badge');
            if (!badge) {
                badge = document.createElement('span');
                badge.className = 'cart-badge';
                cartLink.appendChild(badge);
            }
            return badge;
        };

        const showToast = (message, isError = false) => {
            const existing = document.querySelector('.toast.live-toast');
            if (existing) {
                existing.remove();
            }

            const toast = document.createElement('div');
            toast.className = `toast live-toast${isError ? ' error' : ''}`;
            toast.textContent = message;
            document.body.appendChild(toast);
            setTimeout(() => toast.remove(), 3000);
        };

        document.querySelectorAll('.add-form').forEach((form) => {
            form.addEventListener('submit', async (event) => {
                event.preventDefault();

                const button = form.querySelector('.btn-add');
                const originalText = button.textContent;
                button.disabled = true;
                button.textContent = 'ADDING...';

                try {
                    const response = await fetch(cartAddEndpoint, {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                        },
                        body: new FormData(form),
                        credentials: 'same-origin',
                    });

                    const contentType = response.headers.get('content-type') || '';
                    if (!contentType.includes('application/json')) {
                        const rawText = await response.text();
                        throw new Error(`Server returned HTML instead of JSON. Response starts with: ${rawText.slice(0, 80)}`);
                    }

                    const data = await response.json();
                    if (!response.ok || !data.ok) {
                        throw new Error(data.message || 'Unable to add vehicle to cart.');
                    }

                    const badge = ensureBadge();
                    badge.textContent = data.cart_count;
                    showToast(data.message || 'Vehicle added to cart.');
                } catch (error) {
                    showToast(error.message || 'Unable to add vehicle to cart.', true);
                } finally {
                    button.disabled = false;
                    button.textContent = originalText;
                }
            });
        });
    </script>
</body>
</html>
