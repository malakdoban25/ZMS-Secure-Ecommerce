<?php $is_logged_in = isset($_SESSION['user_id']); ?>
<header>
    <style>
        .nav-inline-form {
            display: block;
            margin: 0;
        }

        .nav-inline-button {
            width: 100%;
            padding: 8px;
            font-size: 36px;
            color: #818181;
            display: block;
            transition: 0.3s;
            background: none;
            border: none;
            text-align: center;
            cursor: pointer;
            font-family: inherit;
        }

        .nav-inline-button img {
            width: 25px;
            height: 25px;
            margin-right: 5px;
            vertical-align: middle;
        }

        .nav-inline-button:hover,
        .nav-inline-button:focus {
            color: #f1f1f1;
        }
    </style>
    <div id="myNav" class="overlay">
        <a href="#" class="closebtn" onclick="closeNav()">&times;</a>
        <div class="overlay-content">
            <div class="head">
                <a href="<?= htmlspecialchars(app_url('index.php')) ?>"><img src="<?= htmlspecialchars(app_url('Icons/Home/Home.svg')) ?>" alt="Home">ZMS</a>
                <a href="<?= htmlspecialchars(app_url('products.php')) ?>"><img src="<?= htmlspecialchars(app_url('Icons/Home/Search.png')) ?>" alt="Inventory">Inventory</a>
                <a href="<?= htmlspecialchars(app_url('cart.php')) ?>"><img src="<?= htmlspecialchars(app_url('Icons/Home/cart.png')) ?>" alt="Cart">Cart</a>
                <a href="<?= htmlspecialchars(app_url('contact.php')) ?>"><img src="<?= htmlspecialchars(app_url('Icons/Home/Contact.png')) ?>" alt="Contact">Book a Visit</a>
                <?php if ($is_logged_in): ?>
                    <a href="<?= htmlspecialchars(app_url('profile.php')) ?>"><img src="<?= htmlspecialchars(app_url('Icons/Home/Login.png')) ?>" alt="Profile">Account</a>
                    <form class="nav-inline-form" action="<?= htmlspecialchars(app_url('logout_db.php')) ?>" method="POST">
                        <?= csrf_input() ?>
                        <button class="nav-inline-button" type="submit"><img src="<?= htmlspecialchars(app_url('Icons/Home/Login.png')) ?>" alt="Logout">Logout</button>
                    </form>
                <?php else: ?>
                    <a href="<?= htmlspecialchars(app_url('login.php')) ?>"><img src="<?= htmlspecialchars(app_url('Icons/Home/Login.png')) ?>" alt="Login">Login</a>
                    <a href="<?= htmlspecialchars(app_url('register.php')) ?>"><img src="<?= htmlspecialchars(app_url('Icons/Home/register.png')) ?>" alt="Register">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <h1 id="navIcon" onclick="openNav()">ZMS</h1>
</header>
<script src="<?= htmlspecialchars(app_url('Scripts/NavMenu.js')) ?>"></script>
