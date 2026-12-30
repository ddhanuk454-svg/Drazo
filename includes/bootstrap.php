<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');

    $isHttps = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params(array(
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ));
    session_start();
}

require_once __DIR__ . '/../config/database.php';

$projectRoot = realpath(__DIR__ . '/..');
$documentRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
$projectUrl = '';
if ($projectRoot !== false && $documentRoot !== false) {
    $projectUrl = str_replace('\\', '/', substr($projectRoot, strlen($documentRoot)));
}
define('APP_BASE_URL', rtrim($projectUrl, '/'));

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function app_url(string $path = ''): string
{
    $base = APP_BASE_URL;
    $path = ltrim($path, '/');

    return $base . ($path === '' ? '' : '/' . $path);
}

function auth_return_url(?string $destination, bool $showWelcome = false): string
{
    if ($destination === 'cart.php') {
        return app_url('cart.php');
    }

    if (
        is_string($destination)
        && preg_match('/^checkout\.php(?:\?buy_now=[1-9][0-9]*(?:&quantity=[1-9][0-9]*)?)?$/D', $destination) === 1
    ) {
        return app_url($destination);
    }

    if (
        is_string($destination)
        && preg_match('/^order_confirmation\.php\?order=DRZ[0-9]{6}[A-F0-9]{16}$/D', $destination) === 1
    ) {
        return app_url($destination);
    }

    return app_url($showWelcome ? 'profile.php?welcome=1' : 'profile.php');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . h(csrf_token()) . '">';
}

function verify_csrf_token(?string $token): bool
{
    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}
