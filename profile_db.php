<?php
require_once 'db.php';

$conn = db();
$user_id = require_login();

// 2. Fetch user data using the $conn variable from your separate file
$sql = "SELECT * FROM users WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

// 3. Define the $user variable
if ($row = $result->fetch_assoc()) {
    $user = $row; // Now $user is defined and contains DB data
} else {
    echo "User not found in database.";
    exit();
}

$stmt->close();

$orders = [];
$order_item_rows = [];
$order_items_by_order = [];
$order_history_ready = table_exists($conn, 'orders') && table_exists($conn, 'order_items');
$order_payment_schema_ready = $order_history_ready
    && column_exists($conn, 'orders', 'payment_status')
    && column_exists($conn, 'orders', 'paid_at');

if ($order_payment_schema_ready) {
    $orders_stmt = $conn->prepare("
        SELECT id, total_amount, payment_status, paid_at, created_at
        FROM orders
        WHERE user_id = ?
        ORDER BY created_at DESC, id DESC
    ");
    $orders_stmt->bind_param("i", $user_id);
    $orders_stmt->execute();
    $orders = $orders_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $orders_stmt->close();

    $order_items_stmt = $conn->prepare("
        SELECT oi.order_id, p.name, p.image_url, oi.quantity, oi.unit_price, oi.line_total
        FROM order_items oi
        JOIN products p ON p.id = oi.product_id
        JOIN orders o ON o.id = oi.order_id
        WHERE o.user_id = ?
        ORDER BY oi.order_id DESC, oi.id ASC
    ");
    $order_items_stmt->bind_param("i", $user_id);
    $order_items_stmt->execute();
    $order_item_rows = $order_items_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $order_items_stmt->close();

    foreach ($order_item_rows as $item) {
        $order_items_by_order[$item['order_id']][] = $item;
    }
}
?>
