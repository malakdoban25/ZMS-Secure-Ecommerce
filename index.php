<?php
require_once 'db.php';

$account_link = isset($_SESSION['user_id']) ? 'profile.php' : 'register.php';
$account_label = isset($_SESSION['user_id']) ? 'Open Account' : 'Create Account';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ZMS</title>
    <link rel="stylesheet" href="Styles_Sheets/HeadStyles.css">
    <link rel="stylesheet" href="Styles_Sheets/HomeStyles.css">
</head>
<body class="landing-body">
    <div class="intro-screen" id="introScreen" aria-hidden="true">
        <div class="intro-mark">
            <span class="intro-ring"></span>
            <span class="intro-ring intro-ring-delay"></span>
            <strong>ZMS</strong>
        </div>
    </div>

    <?php include 'partials/header.php'; ?>

    <main class="landing-shell">
        <section class="hero-panel">
            <div class="hero-center">
                <span class="landing-eyebrow">ZMS Auto</span>
                <h3 class="hero-title">Modern cars, honest details, and a faster way to choose your next ride.</h3>
                <p class="hero-copy">
                    Browse confidently, book a visit in seconds, and keep your buying journey simple from the first click.
                </p>
            </div>

            <div class="dynamic-grid">
                <a class="dynamic-card dynamic-card-primary" href="<?= htmlspecialchars(app_url('products.php')) ?>">
                    <span class="dynamic-label">Inventory</span>
                    <strong>Explore Inventory</strong>
                    <p>Browse available cars with pricing, year, mileage, transmission, and condition.</p>
                </a>

                <a class="dynamic-card" href="<?= htmlspecialchars(app_url('contact.php')) ?>">
                    <span class="dynamic-label">Showroom</span>
                    <strong>Schedule Visit</strong>
                    <p>Book a visit, ask about financing, or contact the showroom before you decide.</p>
                </a>

                <a class="dynamic-card" href="<?= htmlspecialchars(app_url($account_link)) ?>">
                    <span class="dynamic-label">Account</span>
                    <strong><?= htmlspecialchars($account_label) ?></strong>
                    <p>Sign in or create an account to save your cart and continue checkout smoothly.</p>
                </a>
            </div>
        </section>

        <section class="steps-panel">
            <div class="section-heading section-heading-centered">
                <span class="landing-eyebrow">Simple Process</span>
                <h2>How ZMS keeps it easy</h2>
            </div>

            <div class="steps-grid">
                <article class="step-card">
                    <div class="step-number">01</div>
                    <h3>Explore the inventory</h3>
                    <p>Start with a clean list of available cars and compare the details that actually matter.</p>
                </article>

                <article class="step-card">
                    <div class="step-number">02</div>
                    <h3>Choose what fits</h3>
                    <p>Add the cars you like to your cart and narrow your options without losing your progress.</p>
                </article>

                <article class="step-card">
                    <div class="step-number">03</div>
                    <h3>Visit or reserve</h3>
                    <p>Schedule a visit with the showroom or continue through checkout when you are ready.</p>
                </article>
            </div>
        </section>
    </main>

    <script>
        window.addEventListener('load', () => {
            const intro = document.getElementById('introScreen');
            if (!intro) {
                return;
            }

            window.setTimeout(() => {
                intro.classList.add('is-hidden');
            }, 1500);
        });
    </script>
</body>
</html>
