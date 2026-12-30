<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/cart_helpers.php';

if (cart_current_user_id() === null) {
    header('Location: ' . app_url('login.php'));
    exit;
}

$pageTitle = 'Your account | DRAZOE';
$categories = array();
$connection = null;
$databaseError = false;
$formError = '';
$notice = '';
$account = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) && is_string($_POST['action']) ? $_POST['action'] : '';
    $token = isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) ? $_POST['csrf_token'] : null;

    if (!verify_csrf_token($token)) {
        http_response_code(400);
        $formError = 'This request expired. Please refresh the page and try again.';
    } elseif ($action !== 'logout') {
        http_response_code(400);
        $formError = 'That account action is not available.';
    } else {
        unset($_SESSION['user_id'], $_SESSION['cart_count']);
        session_regenerate_id(true);
        header('Location: ' . app_url('login.php?logged_out=1'));
        exit;
    }
}

try {
    $connection = db();
    $categoryStatement = $connection->query(
        'SELECT id, name, slug FROM categories WHERE is_active = 1 ORDER BY sort_order ASC, name ASC LIMIT 8'
    );
    $categories = $categoryStatement->fetchAll();

    $statement = $connection->prepare(
        'SELECT id, full_name, email, phone
         FROM users
         WHERE id = :user_id AND role = :role AND status = :status
         LIMIT 1'
    );
    $statement->execute(array(
        ':user_id' => cart_current_user_id(),
        ':role' => 'customer',
        ':status' => 'active',
    ));
    $account = $statement->fetch() ?: null;
    if ($account === null) {
        unset($_SESSION['user_id'], $_SESSION['cart_count']);
        session_regenerate_id(true);
        header('Location: ' . app_url('login.php'));
        exit;
    }
} catch (PDOException $exception) {
    error_log('DRAZOE profile database error: ' . $exception->getMessage());
    $databaseError = true;
}

if (isset($_SESSION['profile_notice']) && is_string($_SESSION['profile_notice'])) {
    $notice = $_SESSION['profile_notice'];
    unset($_SESSION['profile_notice']);
}
if (isset($_GET['welcome'])) {
    $notice = 'Welcome to your DRAZOE account.' . ($notice !== '' ? ' ' . $notice : '');
}

$avatarLetter = '';
if ($account !== null) {
    $avatarLetter = function_exists('mb_substr')
        ? mb_substr($account['full_name'], 0, 1, 'UTF-8')
        : substr($account['full_name'], 0, 1);
}

require __DIR__ . '/includes/header.php';
?>
<section class="account-page market-shell">
    <div class="account-heading">
        <span class="section-kicker">YOUR DRAZOE</span>
        <h1>Your account</h1>
        <p>Manage your account and keep discovering everyday favourites.</p>
    </div>

    <?php if ($notice !== ''): ?><div class="account-message account-message-success" role="status"><?= h($notice) ?></div><?php endif; ?>
    <?php if ($formError !== ''): ?><div class="account-message account-message-error" role="alert"><?= h($formError) ?></div><?php endif; ?>
    <?php if ($databaseError): ?><div class="account-message account-message-error" role="status">Account details are temporarily unavailable. Please try again later.</div><?php endif; ?>

    <?php if ($account !== null): ?>
        <div class="account-card account-summary">
            <div class="account-avatar" aria-hidden="true"><?= h($avatarLetter) ?></div>
            <div class="account-details">
                <span class="section-kicker">CUSTOMER ACCOUNT</span>
                <h2><?= h($account['full_name']) ?></h2>
                <p><?= h($account['email']) ?></p>
                <?php if (!empty($account['phone'])): ?><p><?= h($account['phone']) ?></p><?php endif; ?>
                <a class="account-cart-link" href="<?= h(app_url('cart.php')) ?>">View your cart <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
            </div>
            <form method="post" action="<?= h(app_url('profile.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="logout">
                <button class="account-secondary-button" type="submit">Sign out</button>
            </form>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
