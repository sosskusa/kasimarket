<footer class="site-footer">
    <div class="container">
        <div class="footer-grid">
            <div>
                <h4><?= e(SITE_NAME) ?></h4>
                <p>A C2C marketplace built for South Africa's township and informal economies. Trade safely, build trust, grow your business.</p>
            </div>
            <div>
                <h4>Marketplace</h4>
                <ul>
                    <li><a href="<?= BASE_URL ?>/index.php">Browse all</a></li>
                    <li><a href="<?= BASE_URL ?>/search.php?category=electronics">Electronics</a></li>
                    <li><a href="<?= BASE_URL ?>/search.php?category=fashion">Fashion</a></li>
                    <li><a href="<?= BASE_URL ?>/search.php?category=home-living">Home &amp; Living</a></li>
                </ul>
            </div>
            <div>
                <h4>For sellers</h4>
                <ul>
                    <li><a href="<?= BASE_URL ?>/register.php">Start selling</a></li>
                    <li><a href="<?= BASE_URL ?>/seller/dashboard.php">Seller dashboard</a></li>
                </ul>
            </div>
            <div>
                <h4>Account</h4>
                <ul>
                    <li><a href="<?= BASE_URL ?>/login.php">Sign in</a></li>
                    <li><a href="<?= BASE_URL ?>/register.php">Create account</a></li>
                    <li><a href="<?= BASE_URL ?>/messages.php">Messages</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-copy">
            &copy; <?= date('Y') ?> <?= e(SITE_NAME) ?>. Academic prototype &middot;
            Built for ITECA3 Deliverable 2 &middot; Johannesburg, South Africa
        </div>
    </div>
</footer>

<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
</body>
</html>
