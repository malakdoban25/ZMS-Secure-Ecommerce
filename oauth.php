<?php
require_once 'db.php';

function oauth_config(): array
{
    static $config = null;

    if ($config !== null) {
        return $config;
    }

    $default = [
        'provider' => 'google',
        'client_id' => '',
        'client_secret' => '',
        'app_url' => app_base_url(),
    ];

    $local_path = __DIR__ . '/oauth.local.php';
    if (is_file($local_path)) {
        $loaded = require $local_path;
        $config = array_merge($default, is_array($loaded) ? $loaded : []);
        return $config;
    }

    $config = $default;
    return $config;
}

function oauth_google_is_configured(): bool
{
    $config = oauth_config();

    return $config['client_id'] !== ''
        && $config['client_secret'] !== ''
        && !str_contains($config['client_id'], 'your-google-client-id')
        && !str_contains($config['client_secret'], 'your-google-client-secret');
}

function oauth_google_redirect_uri(): string
{
    $config = oauth_config();
    return rtrim($config['app_url'], '/') . '/oauth_google_callback.php';
}

function oauth_http_get_json(string $url, array $headers = []): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_HTTPHEADER => $headers,
    ]);

    $response = curl_exec($ch);
    $error = curl_error($ch);
    $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);

    if ($response === false) {
        throw new RuntimeException('OAuth GET failed: ' . $error);
    }

    $decoded = json_decode($response, true);
    if (!is_array($decoded)) {
        throw new RuntimeException('OAuth GET returned invalid JSON.');
    }

    if ($status >= 400) {
        $message = $decoded['error_description'] ?? $decoded['error'] ?? 'OAuth GET failed.';
        throw new RuntimeException($message);
    }

    return $decoded;
}

function oauth_http_post_form(string $url, array $params): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query($params),
        CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
    ]);

    $response = curl_exec($ch);
    $error = curl_error($ch);
    $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);

    if ($response === false) {
        throw new RuntimeException('OAuth POST failed: ' . $error);
    }

    $decoded = json_decode($response, true);
    if (!is_array($decoded)) {
        throw new RuntimeException('OAuth POST returned invalid JSON.');
    }

    if ($status >= 400) {
        $message = $decoded['error_description'] ?? $decoded['error'] ?? 'OAuth POST failed.';
        throw new RuntimeException($message);
    }

    return $decoded;
}

function google_openid_configuration(): array
{
    return oauth_http_get_json('https://accounts.google.com/.well-known/openid-configuration');
}

function base64url_encode_string(string $data): string
{
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function base64url_decode_string(string $data): string
{
    $remainder = strlen($data) % 4;
    if ($remainder > 0) {
        $data .= str_repeat('=', 4 - $remainder);
    }

    return base64_decode(strtr($data, '-_', '+/')) ?: '';
}

function oauth_random_token(int $bytes = 32): string
{
    return base64url_encode_string(random_bytes($bytes));
}

function asn1_length(string $value): string
{
    $length = strlen($value);
    if ($length <= 0x7f) {
        return chr($length);
    }

    $temp = '';
    while ($length > 0) {
        $temp = chr($length & 0xff) . $temp;
        $length >>= 8;
    }

    return chr(0x80 | strlen($temp)) . $temp;
}

function asn1_integer(string $value): string
{
    if ($value === '') {
        $value = "\x00";
    }

    if (ord($value[0]) > 0x7f) {
        $value = "\x00" . $value;
    }

    return "\x02" . asn1_length($value) . $value;
}

function asn1_sequence(string $value): string
{
    return "\x30" . asn1_length($value) . $value;
}

function jwk_to_pem(array $jwk): string
{
    $modulus = base64url_decode_string($jwk['n'] ?? '');
    $exponent = base64url_decode_string($jwk['e'] ?? '');

    if ($modulus === '' || $exponent === '') {
        throw new RuntimeException('Invalid JWK key material.');
    }

    $rsa_public_key = asn1_sequence(
        asn1_integer($modulus) .
        asn1_integer($exponent)
    );

    $algorithm = asn1_sequence(
        "\x06\x09\x2a\x86\x48\x86\xf7\x0d\x01\x01\x01" .
        "\x05\x00"
    );

    $bit_string = "\x03" . asn1_length("\x00" . $rsa_public_key) . "\x00" . $rsa_public_key;
    $subject_public_key_info = asn1_sequence($algorithm . $bit_string);

    return "-----BEGIN PUBLIC KEY-----\n"
        . chunk_split(base64_encode($subject_public_key_info), 64, "\n")
        . "-----END PUBLIC KEY-----\n";
}

function verify_google_id_token(string $id_token, string $expected_nonce): array
{
    $parts = explode('.', $id_token);
    if (count($parts) !== 3) {
        throw new RuntimeException('Invalid ID token format.');
    }

    [$encoded_header, $encoded_payload, $encoded_signature] = $parts;
    $header = json_decode(base64url_decode_string($encoded_header), true);
    $payload = json_decode(base64url_decode_string($encoded_payload), true);
    $signature = base64url_decode_string($encoded_signature);

    if (!is_array($header) || !is_array($payload) || $signature === '') {
        throw new RuntimeException('Invalid ID token contents.');
    }

    $config = oauth_config();
    $issuer = $payload['iss'] ?? '';
    $audience = $payload['aud'] ?? '';
    $expires_at = (int) ($payload['exp'] ?? 0);
    $nonce = $payload['nonce'] ?? '';

    if (!in_array($issuer, ['https://accounts.google.com', 'accounts.google.com'], true)) {
        throw new RuntimeException('Unexpected token issuer.');
    }

    if ($audience !== $config['client_id']) {
        throw new RuntimeException('Unexpected token audience.');
    }

    if ($expires_at < time()) {
        throw new RuntimeException('ID token has expired.');
    }

    if ($nonce !== $expected_nonce) {
        throw new RuntimeException('Invalid nonce.');
    }

    $openid = google_openid_configuration();
    $jwks = oauth_http_get_json($openid['jwks_uri']);
    $kid = $header['kid'] ?? '';
    $matching_key = null;

    foreach ($jwks['keys'] ?? [] as $key) {
        if (($key['kid'] ?? '') === $kid) {
            $matching_key = $key;
            break;
        }
    }

    if (!$matching_key) {
        throw new RuntimeException('Unable to find matching Google signing key.');
    }

    $public_key = openssl_pkey_get_public(jwk_to_pem($matching_key));
    if ($public_key === false) {
        throw new RuntimeException('Unable to load Google public key.');
    }

    $verified = openssl_verify(
        $encoded_header . '.' . $encoded_payload,
        $signature,
        $public_key,
        OPENSSL_ALGO_SHA256
    );

    if ($verified !== 1) {
        throw new RuntimeException('ID token signature verification failed.');
    }

    return $payload;
}

function oauth_make_unique_username(mysqli $conn, string $email, string $name, string $subject): string
{
    $seed = '';

    if ($email !== '') {
        $seed = explode('@', $email)[0];
    } elseif ($name !== '') {
        $seed = preg_replace('/[^a-z0-9]+/i', '', strtolower($name)) ?: 'googleuser';
    } else {
        $seed = 'googleuser';
    }

    $seed = strtolower(substr($seed, 0, 24));
    if ($seed === '') {
        $seed = 'googleuser';
    }

    $candidate = $seed;
    $counter = 1;

    while (true) {
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
        $stmt->bind_param("s", $candidate);
        $stmt->execute();
        $exists = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$exists) {
            return $candidate;
        }

        $candidate = substr($seed, 0, 20) . $counter;
        $counter++;
    }
}

function oauth_login_or_register_google_user(mysqli $conn, array $claims): int
{
    $subject = $claims['sub'] ?? '';
    $email = strtolower(trim($claims['email'] ?? ''));
    $name = trim($claims['name'] ?? '');
    $email_verified = !empty($claims['email_verified']);

    if ($subject === '' || $email === '' || !$email_verified) {
        throw new RuntimeException('Google did not return a verified email address.');
    }

    $provider = 'google';

    if (!table_exists($conn, 'users')
        || !column_exists($conn, 'users', 'email')
        || !column_exists($conn, 'users', 'display_name')
        || !column_exists($conn, 'users', 'oauth_provider')
        || !column_exists($conn, 'users', 'oauth_subject')) {
        throw new RuntimeException('OAuth database columns are missing. Import the latest webapp.sql schema first.');
    }

    $stmt = $conn->prepare("
        SELECT id
        FROM users
        WHERE oauth_provider = ? AND oauth_subject = ?
        LIMIT 1
    ");
    $stmt->bind_param("ss", $provider, $subject);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($user) {
        $user_id = (int) $user['id'];
        $update_stmt = $conn->prepare("
            UPDATE users
            SET email = ?, display_name = ?
            WHERE id = ?
        ");
        $update_stmt->bind_param("ssi", $email, $name, $user_id);
        $update_stmt->execute();
        $update_stmt->close();

        return $user_id;
    }

    $stmt = $conn->prepare("
        SELECT id
        FROM users
        WHERE email = ?
        LIMIT 1
    ");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($user) {
        $user_id = (int) $user['id'];
        $link_stmt = $conn->prepare("
            UPDATE users
            SET display_name = COALESCE(NULLIF(display_name, ''), ?),
                oauth_provider = ?,
                oauth_subject = ?
            WHERE id = ?
        ");
        $link_stmt->bind_param("sssi", $name, $provider, $subject, $user_id);
        $link_stmt->execute();
        $link_stmt->close();

        return $user_id;
    }

    $username = oauth_make_unique_username($conn, $email, $name, $subject);
    $random_password = password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT);

    $insert_stmt = $conn->prepare("
        INSERT INTO users (username, password, email, display_name, oauth_provider, oauth_subject)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $insert_stmt->bind_param("ssssss", $username, $random_password, $email, $name, $provider, $subject);
    $insert_stmt->execute();
    $user_id = $insert_stmt->insert_id;
    $insert_stmt->close();

    return (int) $user_id;
}
