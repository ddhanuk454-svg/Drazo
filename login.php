<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/cart_helpers.php';

$pageTitle = 'Sign in | DRAZOE';
$categories = array();
$connection = null;
$databaseError = false;
$formError = '';
$notice = isset($_GET['logged_out']) ? 'You have been signed out.' : '';
$submittedAction = isset($_POST['action']) && is_string($_POST['action']) ? $_POST['action'] : '';
$returnDestination = isset($_POST['next']) && is_string($_POST['next'])
    ? $_POST['next']
    : (isset($_GET['next']) && is_string($_GET['next']) ? $_GET['next'] : null);

if (cart_current_user_id() !== null) {
    header('Location: ' . auth_return_url($returnDestination, true));
    exit;
}

try {
    $connection = db();
    $categoryStatement = $connection->query(
        'SELECT id, name, slug FROM categories WHERE is_active = 1 ORDER BY sort_order ASC, name ASC LIMIT 8'
    );
    $categories = $categoryStatement->fetchAll();
} catch (PDOException $exception) {
    error_log('DRAZOE login database error: ' . $exception->getMessage());
    $databaseError = true;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) ? $_POST['csrf_token'] : null;
    if (!verify_csrf_token($token)) {
        http_response_code(400);
        $formError = 'This request expired. Please refresh the page and try again.';
    } elseif ($submittedAction !== 'login') {
        http_response_code(400);
        $formError = 'That sign-in action is not available.';
    } elseif ($connection === null) {
        $formError = 'Account services are unavailable right now. Please try again later.';
    } else {
        $email = isset($_POST['email']) && is_string($_POST['email'])
            ? strtolower(trim($_POST['email']))
            : '';
        $password = isset($_POST['password']) && is_string($_POST['password'])
            ? $_POST['password']
            : '';

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            $formError = 'Enter a valid email address and password.';
        } else {
            try {
                $statement = $connection->prepare(
                    'SELECT id, password_hash
                     FROM users
                     WHERE email = :email AND role = :role AND status = :status
                     LIMIT 1'
                );
                $statement->execute(array(
                    ':email' => $email,
                    ':role' => 'customer',
                    ':status' => 'active',
                ));
                $user = $statement->fetch();

                if (!$user || !password_verify($password, $user['password_hash'])) {
                    $formError = 'Email or password is incorrect.';
                } else {
                    $userId = (int) $user['id'];
                    $lastLogin = $connection->prepare(
                        'UPDATE users SET last_login_at = CURRENT_TIMESTAMP WHERE id = :user_id'
                    );
                    $lastLogin->execute(array(':user_id' => $userId));
                    $unavailableCount = cart_merge_guest_items($connection, $userId);
                    unset($_SESSION['cart']);
                    cart_refresh_count($connection, $userId);
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = $userId;

                    if ($unavailableCount > 0) {
                        $_SESSION['profile_notice'] = 'Some unavailable items were removed from your cart.';
                    }
                    header('Location: ' . auth_return_url($returnDestination));
                    exit;
                }
            } catch (PDOException $exception) {
                error_log('DRAZOE customer login error: ' . $exception->getMessage());
                $formError = 'We could not sign you in right now. Please try again.';
            }
        }
    }
}

require __DIR__ . '/includes/header.php';
?>
<section class="account-page market-shell">
    <div class="account-heading">
        <span class="section-kicker">YOUR DRAZOE</span>
        <h1>Welcome back</h1>
        <p>Sign in to keep your shopping in one place.</p>
    </div>

    <?php if ($notice !== ''): ?><div class="account-message account-message-success" role="status"><?= h($notice) ?></div><?php endif; ?>
    <?php if ($formError !== ''): ?><div class="account-message account-message-error" role="alert"><?= h($formError) ?></div><?php endif; ?>
    <?php if ($databaseError): ?><div class="account-message account-message-error" role="status">Account services are temporarily unavailable. Please check the database connection and try again.</div><?php endif; ?>

    <section class="account-card account-single-card">
        <div class="account-card-heading">
            <span class="account-icon"><i class="fa-regular fa-user" aria-hidden="true"></i></span>
            <div><h2>Sign in</h2><p>Already have a DRAZOE account?</p></div>
        </div>
        <form class="account-form" method="post" action="<?= h(app_url('login.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="login">
            <?php if ($returnDestination !== null): ?><input type="hidden" name="next" value="<?= h($returnDestination) ?>"><?php endif; ?>
            <label for="login-email">Email address</label>
            <input id="login-email" name="email" type="email" autocomplete="email" maxlength="190" required value="<?= $submittedAction === 'login' && isset($_POST['email']) && is_string($_POST['email']) ? h($_POST['email']) : '' ?>">
            <label for="login-password">Password</label>
            <input id="login-password" name="password" type="password" autocomplete="current-password" required>
            <button class="account-primary-button" type="submit">Sign in <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>
        </form>
        <p class="account-switch-link">New to DRAZOE? <a href="<?= h(app_url('register.php' . ($returnDestination !== null ? '?next=' . rawurlencode($returnDestination) : ''))) ?>">Create an account</a></p>
    </section>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
