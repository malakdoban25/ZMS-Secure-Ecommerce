<?php
require_once 'oauth.php';
redirect_if_logged_in();
$oauth_google_ready = oauth_google_is_configured();
$auth_message = $_SESSION['cart_msg'] ?? null;
unset($_SESSION['cart_msg']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ZMS Login</title>
    <link rel="stylesheet" href="Styles_Sheets/HeadStyles.css">
    <link rel="stylesheet" href="Styles_Sheets/Login2Styles.css">
    
</head>
<body>
    <?php include 'partials/header.php'; ?>

    <main class="auth-shell">
        <section class="auth-card">
            <div class="auth-copy">
                <h1 class="eyebrow">ZMS</h1>
                <h1>Return to your dashboard.</h1>
                <p>Sign in to manage your account, keep your vehicle cart across the session, and continue through secure checkout without losing your selected cars.</p>
                <div class="auth-points">
                 
                </div>
            </div>

            <div class="auth-form-wrap">
                <form class="auth-form" method="post" action="<?= htmlspecialchars(app_url('login_db.php')) ?>">
                    <h2>ZMS Login</h2>
                    <?php if ($auth_message): ?>
                        <p class="auth-message"><?= htmlspecialchars($auth_message) ?></p>
                    <?php endif; ?>
                    <?= csrf_input() ?>

                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required>

                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>

                    <div class="auth-actions">
                        <button class="btn-primary" type="submit">Login</button>
                        <button class="btn-secondary" type="reset">Clear</button>
                    </div>

                    <div class="oauth-divider">or</div>
                    <?php if ($oauth_google_ready): ?>
                        <a class="btn-google" href="<?= htmlspecialchars(app_url('oauth_google_start.php')) ?>">Login with Google</a>
                    <?php else: ?>
                        <p class="oauth-hint">Add Google credentials in <code>oauth.local.php</code> to enable OpenID login.</p>
                    <?php endif; ?>

                    <p class="auth-link">Need a ZMS account? <a href="<?= htmlspecialchars(app_url('register.php')) ?>">Create one here</a>.</p>
                </form>
            </div>
        </section>
    </main>
</body>
</html>
