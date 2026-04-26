<?php
require_once 'oauth.php';
redirect_if_logged_in();
$oauth_google_ready = oauth_google_is_configured();
$register_message = $_SESSION['cart_msg'] ?? null;
unset($_SESSION['cart_msg']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ZMS Register</title>
    <link rel="stylesheet" href="Styles_Sheets/HeadStyles.css">
    <link rel="stylesheet" href="Styles_Sheets/RegStyles.css">
</head>
<body>
    <?php include 'partials/header.php'; ?>

    <main class="auth-shell">
        <section class="auth-card">
            <div class="auth-form-wrap">
                <form class="auth-form" action="<?= htmlspecialchars(app_url('register_db.php')) ?>" method="POST">
                    <h1>Create ZMS Account</h1>
                    <?php if ($register_message): ?>
                        <p class="auth-message"><?= htmlspecialchars($register_message) ?></p>
                    <?php endif; ?>
                    <?= csrf_input() ?>

                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required>

                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>

                    <div class="auth-actions">
                        <button class="btn-primary" type="submit">Register</button>
                        <button class="btn-secondary" type="reset">Clear</button>
                    </div>

                    <div class="oauth-divider">or</div>
                    <?php if ($oauth_google_ready): ?>
                        <a class="btn-google" href="<?= htmlspecialchars(app_url('oauth_google_start.php')) ?>">Register with Google</a>
                    <?php else: ?>
                        <p class="oauth-hint">Add Google credentials in <code>oauth.local.php</code> to enable Google registration.</p>
                    <?php endif; ?>

                    <p class="auth-link">Already registered? <a href="<?= htmlspecialchars(app_url('login.php')) ?>">Go to ZMS login</a>.</p>
                </form>
            </div>

            <div class="auth-copy">
                <span class="eyebrow"></span>
                <h2>Join ZMS and secure your next vehicle purchase.</h2>
               
            </div>
        </section>
    </main>
</body>
</html>
