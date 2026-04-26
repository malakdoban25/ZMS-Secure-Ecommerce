<?php
require_once 'db.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ZMS Logout</title>
    <link rel="stylesheet" href="Styles_Sheets/HeadStyles.css">
    <link rel="stylesheet" href="Styles_Sheets/HomeStyles.css">
    <link rel="stylesheet" href="Styles_Sheets/Logout.css">
    
</head>
<body class="landing-body">
    <?php include 'partials/header.php'; ?>

    <main class="logout-shell">
        <section class="logout-card">
            <span class="landing-eyebrow">Goodbye</span>
            <h1 class="logout-title">You have logged out of ZMS.</h1>
            <p class="logout-copy">
                Your session has been ended safely. You can sign back in anytime to continue browsing cars,
                manage your cart, or review your account activity.
            </p>

            <div class="logout-actions">
                <a class="btn-primary" href="<?= htmlspecialchars(app_url('login.php')) ?>">Login Again</a>
                <a class="btn-secondary" href="<?= htmlspecialchars(app_url('register.php')) ?>">Create Account</a>
                <a class="btn-secondary" href="<?= htmlspecialchars(app_url('products.php')) ?>">Browse Inventory</a>
            </div>

        </section>
    </main>
</body>
</html>
