</main>
<footer class="site-footer" id="newsletter">
    <div class="market-shell footer-grid">
        <div class="footer-brand">
            <a class="wordmark footer-wordmark" href="<?= h(app_url('index.php')) ?>">DRAZOE<span>.</span></a>
            <p>Discover fashion, home, beauty and everyday favourites at prices you'll love.</p>
        </div>
        <div class="footer-column">
            <h2>Explore</h2>
            <a href="<?= h(app_url('index.php#categories')) ?>">Shop categories <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
            <a href="<?= h(app_url('index.php#collection')) ?>">Trending products <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
            <a href="<?= h(app_url('index.php#our-story')) ?>">Sell with us <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
            <a href="<?= h(app_url('about.php')) ?>">About us <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
            <a href="<?= h(app_url('contact.php')) ?>">Contact us <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
        </div>
        <div class="footer-column">
            <h2><i class="fa-regular fa-envelope" aria-hidden="true"></i> Stay in the know</h2>
            <p>Get updates on new finds, fresh styles and special offers.</p>
            <span class="footer-coming-soon"><i class="fa-solid fa-sparkles" aria-hidden="true"></i> More exciting finds, coming soon.</span>
        </div>
    </div>
    <div class="market-shell footer-bottom">
        <span>&copy; <?= date('Y') ?> DRAZOE. All rights reserved.</span>
        <span><i class="fa-solid fa-heart" aria-hidden="true"></i> Good finds. Great prices. Delivered with care.</span>
    </div>
</footer>
<script src="<?= h(app_url('assets/js/main.js')) ?>?v=<?= (int) filemtime(__DIR__ . '/../assets/js/main.js') ?>" defer></script>
</body>
</html>
