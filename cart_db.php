<?php
require_once 'db.php';

$conn = db();
$user_id = require_login();
$action     = $_POST['action'] ?? $_GET['action'] ?? '';
$product_id = intval($_POST['product_id'] ?? $_GET['product_id'] ?? 0);

if (in_array($action, ['add', 'remove', 'update', 'clear', 'checkout'], true)) {
    $fallback = $action === 'add' ? 'products.php' : 'cart.php';
    require_valid_csrf($fallback);
}

function cart_item_count(mysqli $conn, int $user_id): int
{
    $count_stmt = $conn->prepare("SELECT COALESCE(SUM(quantity), 0) AS total FROM cart WHERE user_id = ?");
    $count_stmt->bind_param("i", $user_id);
    $count_stmt->execute();
    $total = (int) ($count_stmt->get_result()->fetch_assoc()['total'] ?? 0);
    $count_stmt->close();

    return $total;
}

try {
switch ($action) {

    // ── ADD ITEM ──────────────────────────────────────────────────────────────
    case 'add':
        if (!table_exists($conn, 'cart') || !table_exists($conn, 'products')) {
            redirect_with_message("products.php", "Cart storage is not ready yet.");
        }

        $qty = max(1, intval($_POST['quantity'] ?? 1));

        // Check stock and current cart quantity so we never exceed available items.
        $stock_stmt = $conn->prepare("
            SELECT p.stock, COALESCE(c.quantity, 0) AS current_quantity
            FROM products p
            LEFT JOIN cart c ON c.product_id = p.id AND c.user_id = ?
            WHERE p.id = ?
        ");
        $stock_stmt->bind_param("ii", $user_id, $product_id);
        $stock_stmt->execute();
        $stock_result = $stock_stmt->get_result()->fetch_assoc();
        $stock_stmt->close();

        if (!$stock_result) {
            if (request_wants_json()) {
                json_response(['ok' => false, 'message' => 'Vehicle not found.'], 404);
            }
            redirect_with_message("products.php", "Vehicle not found.");
        }

        if (($stock_result['current_quantity'] + $qty) > $stock_result['stock']) {
            if (request_wants_json()) {
                json_response(['ok' => false, 'message' => 'Not enough vehicle stock for that quantity.'], 400);
            }
            redirect_with_message("products.php", "Not enough vehicle stock for that quantity.");
        }

        $stmt = $conn->prepare("
            INSERT INTO cart (user_id, product_id, quantity)
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity)
        ");
        $stmt->bind_param("iii", $user_id, $product_id, $qty);
        $stmt->execute();
        $stmt->close();

        if (request_wants_json()) {
            json_response([
                'ok' => true,
                'message' => 'Vehicle added to cart.',
                'cart_count' => cart_item_count($conn, $user_id),
            ]);
        }

        redirect_with_message("products.php", "Vehicle added to cart.");

    // ── REMOVE ITEM ───────────────────────────────────────────────────────────
    case 'remove':
        if (!table_exists($conn, 'cart')) {
            redirect_with_message("cart.php", "Cart storage is not ready yet.");
        }

        $stmt = $conn->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ?");
        $stmt->bind_param("ii", $user_id, $product_id);
        $stmt->execute();
        $stmt->close();

        redirect_with_message("cart.php", "Vehicle removed from cart.");

    // ── UPDATE QUANTITY ───────────────────────────────────────────────────────
    case 'update':
        if (!table_exists($conn, 'cart') || !table_exists($conn, 'products')) {
            redirect_with_message("cart.php", "Cart storage is not ready yet.");
        }

        $qty = intval($_POST['quantity'] ?? 1);

        if ($qty <= 0) {
            $stmt = $conn->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ?");
            $stmt->bind_param("ii", $user_id, $product_id);
            $stmt->execute();
            $stmt->close();

            redirect_with_message("cart.php", "Vehicle removed from cart.");
        }

        $stock_stmt = $conn->prepare("SELECT stock FROM products WHERE id = ?");
        $stock_stmt->bind_param("i", $product_id);
        $stock_stmt->execute();
        $stock_result = $stock_stmt->get_result()->fetch_assoc();
        $stock_stmt->close();

        if (!$stock_result || $stock_result['stock'] < $qty) {
            redirect_with_message("cart.php", "Requested quantity exceeds available stock.");
        }

        $stmt = $conn->prepare("UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?");
        $stmt->bind_param("iii", $qty, $user_id, $product_id);
        $stmt->execute();
        $stmt->close();

        redirect_with_message("cart.php", "Cart updated.");

    // ── CLEAR CART ────────────────────────────────────────────────────────────
    case 'clear':
        if (!table_exists($conn, 'cart')) {
            redirect_with_message("cart.php", "Cart storage is not ready yet.");
        }

        $stmt = $conn->prepare("DELETE FROM cart WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $stmt->close();

        redirect_with_message("cart.php", "Cart cleared.");

    // ── CHECKOUT ──────────────────────────────────────────────────────────────
    case 'checkout':
        header("Location: create_checkout_session.php");
        exit();

    default:
        header("Location: cart.php");
        exit();
}
} catch (Throwable $e) {
    if (request_wants_json()) {
        json_response([
            'ok' => false,
            'message' => 'Cart request failed: ' . $e->getMessage(),
        ], 500);
    }

    $_SESSION['cart_msg'] = 'Cart request failed. Please try again.';
    header('Location: products.php');
    exit();
}
?>
