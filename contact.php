<?php
require_once 'db.php';
$contact_message = consume_flash_message();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book a ZMS Visit</title>
    <link rel="stylesheet" href="Styles_Sheets/HeadStyles.css">
    <link rel="stylesheet" href="Styles_Sheets/Login2Styles.css">

</head>
<body>
    <?php include 'partials/header.php'; ?>

    <main class="auth-shell">
        <section class="auth-card">
            <div class="auth-copy">
                <h1 class="eyebrow">ZMS</h1>
                <h1>Let us help you choose the right car.</h1>
                <p>Reach out for vehicle availability, trade-ins, financing, test drives, or a showroom appointment with the ZMS team.</p>
            </div>

            <div class="auth-form-wrap">
                <form class="auth-form" method="post" action="<?= htmlspecialchars(app_url('contact_db.php')) ?>">
                    <h2>Contact Us</h2>
                    <?php if ($contact_message): ?>
                        <p class="auth-message"><?= htmlspecialchars($contact_message) ?></p>
                    <?php endif; ?>
                    <?= csrf_input() ?>

                    <label for="fname">First Name</label>
                    <input type="text" id="fname" name="fname" required>

                    <label for="lname">Last Name</label>
                    <input type="text" id="lname" name="lname" required>

                    <label for="mail">Email</label>
                    <input type="email" id="mail" name="mail" required>

                    <label for="subject">Subject</label>
                    <input type="text" id="subject" name="subject" placeholder="Showroom visit, financing, trade-in...">

                    <label for="message">Message</label>
                    <textarea id="message" name="message" placeholder="Tell us what vehicle or visit you have in mind." required></textarea>

                    <div class="auth-actions">
                        <button class="btn-primary" type="submit">Send Request</button>
                        <button class="btn-secondary" type="reset">Clear</button>
                    </div>
                </form>
            </div>
        </section>
    </main>
</body>
</html>
