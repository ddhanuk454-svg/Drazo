<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/cart_helpers.php';

$pageTitle = 'Create an account | DRAZOE';
$categories = array();
$connection = null;
$databaseError = false;
$formError = '';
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
    error_log('DRAZOE registration database error: ' . $exception->getMessage());
    $databaseError = true;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) ? $_POST['csrf_token'] : null;
    if (!verify_csrf_token($token)) {
        http_response_code(400);
        $formError = 'This request expired. Please refresh the page and try again.';
    } elseif ($submittedAction !== 'register') {
        http_response_code(400);
        $formError = 'That account action is not available.';
    } elseif ($connection === null) {
        $formError = 'Account services are unavailable right now. Please try again later.';
    } else {
        $fullName = isset($_POST['full_name']) && is_string($_POST['full_name'])
            ? trim($_POST['full_name'])
            : '';
        $email = isset($_POST['email']) && is_string($_POST['email'])
            ? strtolower(trim($_POST['email']))
            : '';
        $password = isset($_POST['password']) && is_string($_POST['password'])
            ? $_POST['password']
            : '';
        $confirmPassword = isset($_POST['confirm_password']) && is_string($_POST['confirm_password'])
            ? $_POST['confirm_password']
            : '';
        $nameLength = function_exists('mb_strlen') ? mb_strlen($fullName, 'UTF-8') : strlen($fullName);

        if ($fullName === '' || $nameLength > 120) {
            $formError = 'Enter your name using 1 to 120 characters.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            $formError = 'Enter a valid email address.';
        } elseif (strlen($password) < 8 || strlen($password) > 1024) {
            $formError = 'Choose a password between 8 and 1024 characters.';
        } elseif ($password !== $confirmPassword) {
            $formError = 'The passwords do not match.';
        } else {
            try {
                $connection->beginTransaction();
                $statement = $connection->prepare(
                    'INSERT INTO users (full_name, email, password_hash, role, status)
                     VALUES (:full_name, :email, :password_hash, :role, :status)'
                );
                $statement->execute(array(
                    ':full_name' => $fullName,
                    ':email' => $email,
                    ':password_hash' => password_hash($password, PASSWORD_DEFAULT),
                    ':role' => 'customer',
                    ':status' => 'active',
                ));
                $userId = (int) $connection->lastInsertId();
                $unavailableCount = cart_merge_guest_items($connection, $userId);
                cart_refresh_count($connection, $userId);
                $connection->commit();

                unset($_SESSION['cart']);
                session_regenerate_id(true);
                $_SESSION['user_id'] = $userId;
                if ($unavailableCount > 0) {
                    $_SESSION['profile_notice'] = 'Some unavailable items were removed from your cart.';
                }
                header('Location: ' . auth_return_url($returnDestination));
                exit;
            } catch (PDOException $exception) {
                if ($connection->inTransaction()) {
                    $connection->rollBack();
                }
                if ($exception->getCode() === '23000') {
                    $formError = 'An account with that email already exists.';
                } else {
                    error_log('DRAZOE customer registration error: ' . $exception->getMessage());
                    $formError = 'We could not create your account right now. Please try again.';
                }
            }
        }
    }
}

require __DIR__ . '/includes/header.php';
?>
<section class="account-page market-shell">
    <div class="account-heading">
        <span class="section-kicker">JOIN DRAZOE</span>
        <h1>Create your account</h1>
        <p>Set up your account to keep your shopping in one place.</p>
    </div>

    <?php if ($formError !== ''): ?><div class="account-message account-message-error" role="alert"><?= h($formError) ?></div><?php endif; ?>
    <?php if ($databaseError): ?><div class="account-message account-message-error" role="status">Account services are temporarily unavailable. Please check the database connection and try again.</div><?php endif; ?>

    <section class="account-card account-single-card">
        <div class="account-card-heading">
            <span class="account-icon"><i class="fa-solid fa-user-plus" aria-hidden="true"></i></span>
            <div><h2>Create account</h2><p>It only takes a moment to join.</p></div>
        </div>
        <form class="account-form" method="post" action="<?= h(app_url('register.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="register">
            <?php if ($returnDestination !== null): ?><input type="hidden" name="next" value="<?= h($returnDestination) ?>"><?php endif; ?>
            <label for="register-name">Full name</label>
            <input id="register-name" name="full_name" type="text" autocomplete="name" maxlength="120" required value="<?= $submittedAction === 'register' && isset($_POST['full_name']) && is_string($_POST['full_name']) ? h($_POST['full_name']) : '' ?>">
            <label for="register-email">Email address</label>
            <input id="register-email" name="email" type="email" autocomplete="email" maxlength="190" required value="<?= $submittedAction === 'register' && isset($_POST['email']) && is_string($_POST['email']) ? h($_POST['email']) : '' ?>">
            <label for="register-password">Password <span>At least 8 characters</span></label>
            <input id="register-password" name="password" type="password" autocomplete="new-password" minlength="8" maxlength="1024" required>
            <label for="register-confirm-password">Confirm password</label>
            <input id="register-confirm-password" name="confirm_password" type="password" autocomplete="new-password" minlength="8" maxlength="1024" required>
            <button class="account-primary-button" type="submit">Create account <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>
        </form>
        <p class="account-switch-link">Already have an account? <a href="<?= h(app_url('login.php' . ($returnDestination !== null ? '?next=' . rawurlencode($returnDestination) : ''))) ?>">Sign in</a></p>
    </section>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
