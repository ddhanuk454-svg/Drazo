<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'About us | DRAZOE';
$categories = array();

try {
    $connection = db();
    $categoryStatement = $connection->query(
        'SELECT id, name, slug FROM categories WHERE is_active = 1 ORDER BY sort_order ASC, name ASC LIMIT 8'
    );
    $categories = $categoryStatement->fetchAll();
} catch (PDOException $exception) {
    error_log('DRAZOE about database error: ' . $exception->getMessage());
}

require __DIR__ . '/includes/header.php';
?>
<section class="info-page market-shell">
    <div class="info-heading">
        <span class="section-kicker">ABOUT DRAZOE</span>
        <h1>Good finds for everyday life</h1>
        <p>We bring fashion, home, beauty and lifestyle favourites together in one easy place, with exciting choices and great value.</p>
    </div>
    <div class="about-grid">
        <article class="about-card">
            <i class="fa-solid fa-bag-shopping" aria-hidden="true"></i>
            <h2>Thoughtful selection</h2>
            <p>Discover useful, stylish and trend-led products chosen to fit your everyday needs.</p>
        </article>
        <article class="about-card">
            <i class="fa-solid fa-tags" aria-hidden="true"></i>
            <h2>Great value</h2>
            <p>Enjoy attractive prices across popular categories without compromising on a great shopping experience.</p>
        </article>
        <article class="about-card">
            <i class="fa-solid fa-heart" aria-hidden="true"></i>
            <h2>Customer focused</h2>
            <p>Our goal is to make discovering and shopping for something new simple, friendly and enjoyable.</p>
        </article>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
