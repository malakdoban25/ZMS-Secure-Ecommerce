<?php
require_once 'db.php';

function stripe_config(): array
{
    static $config = null;

    if ($config !== null) {
        return $config;
    }

    $local_config = [];
    $local_config_path = __DIR__ . '/stripe.local.php';
    if (is_file($local_config_path)) {
        $loaded_config = require $local_config_path;
        if (is_array($loaded_config)) {
            $local_config = $loaded_config;
        }
    }

    $config = [
        'secret_key' => trim((string) (getenv('STRIPE_SECRET_KEY') ?: ($local_config['secret_key'] ?? ''))),
        'publishable_key' => trim((string) (getenv('STRIPE_PUBLISHABLE_KEY') ?: ($local_config['publishable_key'] ?? ''))),
        'webhook_secret' => trim((string) (getenv('STRIPE_WEBHOOK_SECRET') ?: ($local_config['webhook_secret'] ?? ''))),
        'currency' => trim((string) (getenv('STRIPE_CURRENCY') ?: ($local_config['currency'] ?? 'usd'))),
        'app_url' => rtrim((string) (getenv('APP_URL') ?: ($local_config['app_url'] ?? app_base_url())), '/'),
        'webhook_tolerance' => (int) (getenv('STRIPE_WEBHOOK_TOLERANCE') ?: ($local_config['webhook_tolerance'] ?? 300)),
    ];

    return $config;
}

function stripe_api_request(string $method, string $path, array $params = []): array
{
    $config = stripe_config();

    if ($config['secret_key'] === '') {
        throw new RuntimeException('Stripe secret key is not configured.');
    }

    $url = 'https://api.stripe.com/v1/' . ltrim($path, '/');
    $ch = curl_init();
    $headers = [
        'Authorization: Bearer ' . $config['secret_key'],
    ];

    if ($method === 'GET' && !empty($params)) {
        $url .= '?' . http_build_query($params);
    }

    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => strtoupper($method),
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 30,
    ]);

    if ($method !== 'GET') {
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
    }

    $response = curl_exec($ch);
    $curl_error = curl_error($ch);
    $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);

    if ($response === false) {
        throw new RuntimeException('Stripe request failed: ' . $curl_error);
    }

    $decoded = json_decode($response, true);
    if (!is_array($decoded)) {
        throw new RuntimeException('Stripe returned an unreadable response.');
    }

    if ($status >= 400) {
        $message = $decoded['error']['message'] ?? 'Stripe request failed.';
        throw new RuntimeException($message);
    }

    return $decoded;
}

function verify_stripe_signature(string $payload, string $signature_header, string $secret): bool
{
    $config = stripe_config();

    if ($payload === '' || $signature_header === '' || $secret === '') {
        return false;
    }

    $parts = [];
    foreach (explode(',', $signature_header) as $part) {
        [$key, $value] = array_pad(explode('=', trim($part), 2), 2, null);
        if ($key !== null && $value !== null) {
            $parts[$key][] = $value;
        }
    }

    $timestamp = $parts['t'][0] ?? null;
    $signatures = $parts['v1'] ?? [];

    if ($timestamp === null || empty($signatures)) {
        return false;
    }

    if (abs(time() - (int) $timestamp) > max(0, (int) $config['webhook_tolerance'])) {
        return false;
    }

    $signed_payload = $timestamp . '.' . $payload;
    $expected_signature = hash_hmac('sha256', $signed_payload, $secret);

    foreach ($signatures as $signature) {
        if (hash_equals($expected_signature, $signature)) {
            return true;
        }
    }

    return false;
}

function stripe_tables_ready(mysqli $conn): bool
{
    return table_exists($conn, 'orders') && table_exists($conn, 'order_items');
}

function stripe_order_schema_ready(mysqli $conn): bool
{
    return stripe_tables_ready($conn)
        && column_exists($conn, 'orders', 'payment_status')
        && column_exists($conn, 'orders', 'stripe_checkout_session_id')
        && column_exists($conn, 'orders', 'stripe_payment_intent_id')
        && column_exists($conn, 'orders', 'paid_at');
}

function stripe_missing_config(array $required_keys): array
{
    $config = stripe_config();
    $missing = [];

    foreach ($required_keys as $key) {
        if (!array_key_exists($key, $config) || trim((string) $config[$key]) === '') {
            $missing[] = $key;
        }
    }

    return $missing;
}

function stripe_restore_reserved_stock(mysqli $conn, int $order_id): void
{
    $items_stmt = $conn->prepare("
        SELECT product_id, quantity
        FROM order_items
        WHERE order_id = ?
        FOR UPDATE
    ");
    $items_stmt->bind_param("i", $order_id);
    $items_stmt->execute();
    $items = $items_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $items_stmt->close();

    if (empty($items)) {
        return;
    }

    $restore_stmt = $conn->prepare("
        UPDATE products
        SET stock = stock + ?
        WHERE id = ?
    ");

    foreach ($items as $item) {
        $quantity = (int) $item['quantity'];
        $product_id = (int) $item['product_id'];
        $restore_stmt->bind_param("ii", $quantity, $product_id);
        $restore_stmt->execute();
    }

    $restore_stmt->close();
}
