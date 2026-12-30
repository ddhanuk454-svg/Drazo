<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'Contact us | DRAZOE';
$categories = array();
$formError = '';
$formSuccess = '';
$name = '';
$email = '';
$message = '';

try {
    $connection = db();
    $categoryStatement = $connection->query(
        'SELECT id, name, slug FROM categories WHERE is_active = 1 ORDER BY sort_order ASC, name ASC LIMIT 8'
    );
    $categories = $categoryStatement->fetchAll();
} catch (PDOException $exception) {
    error_log('DRAZOE contact database error: ' . $exception->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) ? $_POST['csrf_token'] : null;
    $name = isset($_POST['name']) && is_string($_POST['name']) ? trim($_POST['name']) : '';
    $email = isset($_POST['email']) && is_string($_POST['email']) ? trim($_POST['email']) : '';
    $message = isset($_POST['message']) && is_string($_POST['message']) ? trim($_POST['message']) : '';

    if (!verify_csrf_token($token)) {
        $formError = 'Please refresh the page and try again.';
    } elseif ($name === '' || $email === '' || $message === '') {
        $formError = 'Please complete all fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $formError = 'Please enter a valid email address.';
    } else {
        $formSuccess = 'Thank you! Your message has been received. We will get back to you soon.';
        $name = '';
        $email = '';
        $message = '';
    }
}

require __DIR__ . '/includes/header.php';
?>
<section class="info-page market-shell">
    <div class="info-heading">
        <span class="section-kicker">CONTACT DRAZOE</span>
        <h1>We would love to hear from you</h1>
        <p>Send us a message about products, orders or general questions.</p>
    </div>
    <div class="contact-layout">
        <aside class="contact-details">
            <h2>Get in touch</h2>
            <p>Our team is ready to help with your DRAZOE shopping experience.</p>
            <div class="contact-detail">
                <i class="fa-regular fa-envelope" aria-hidden="true"></i>
                <a href="mailto:support@drazoe.com">support@drazoe.com</a>
            </div>
            <div class="contact-detail">
                <i class="fa-solid fa-clock" aria-hidden="true"></i>
                <span>Monday - Saturday<br>9:00 AM - 6:00 PM</span>
            </div>
        </aside>
        <form class="contact-form" method="post" action="<?= h(app_url('contact.php')) ?>">
            <h2>Send a message</h2>
            <?php if ($formSuccess !== ''): ?><div class="contact-message contact-message-success" role="status"><?= h($formSuccess) ?></div><?php endif; ?>
            <?php if ($formError !== ''): ?><div class="contact-message contact-message-error" role="alert"><?= h($formError) ?></div><?php endif; ?>
            <?= csrf_field() ?>
            <div class="contact-form-grid">
                <div class="contact-field">
                    <label for="contact-name">Name</label>
                    <input id="contact-name" name="name" type="text" value="<?= h($name) ?>" required>
                </div>
                <div class="contact-field">
                    <label for="contact-email">Email</label>
                    <input id="contact-email" name="email" type="email" value="<?= h($email) ?>" required>
                </div>
                <div class="contact-field contact-field-full">
                    <label for="contact-message">Message</label>
                    <textarea id="contact-message" name="message" required><?= h($message) ?></textarea>
                </div>
            </div>
            <button class="contact-submit" type="submit">Send message</button>
        </form>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
