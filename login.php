<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$pdo = Database::getInstance()->getConnection();
$auth = new Auth($pdo);
$limiter = new RateLimiter($pdo);

$error = null;
$identifier = '';

$returnValue = $_POST['return'] ?? $_GET['return'] ?? '';
$returnTo = url('profile.php');

if (is_string($returnValue)
    && strlen($returnValue) <= 1024
    && !preg_match('/[\x00-\x1F\x7F\\\\#]/', $returnValue)) {
    $path = explode('?', $returnValue, 2)[0];

    if (in_array($path, [
        url('profile.php'),
        url('invoice.php'),
        url('booking.php'),
        url('admin/index.php'),
    ], true)) {
        $returnTo = $returnValue;
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!csrf_check()) {
        http_response_code(400);
        $error = 'The form expired. Refresh the page and try again.';
    } else {
        $identifier = is_string($_POST['identifier'] ?? null)
            ? trim($_POST['identifier'])
            : '';
        $password = is_string($_POST['password'] ?? null)
            ? $_POST['password']
            : '';

        // Rate limit BEFORE touching the password. Two counters: one per IP (one
        // machine trying many accounts) and one per account name (many machines
        // trying one account). Whichever is full blocks the attempt.
        // Unknown names are counted too, so the block says nothing about
        // whether an account exists.
        $ip = client_ip();
        $wait = max(
            $limiter->secondsUntilAllowed('login_ip', $ip, RateLimiter::LOGIN_PER_IP),
            $limiter->secondsUntilAllowed('login_account', $identifier, RateLimiter::LOGIN_PER_ACCOUNT)
        );

        if ($wait > 0) {
            http_response_code(429);
            header('Retry-After: ' . $wait);
            $error = 'Too many failed log-in attempts. Please wait '
                . RateLimiter::describeWait($wait) . ' and try again.';
        } elseif ($auth->login($identifier, $password)) {
            // Success: this account starts fresh. The IP counter is NOT cleared,
            // otherwise an attacker could log into their own account to reset it.
            $limiter->clear('login_account', $identifier);

            $user = $auth->currentUser();

            if ($user['role'] === 'admin') {
                $destination = url('admin/index.php');
            } elseif (
                explode('?', $returnTo, 2)[0] === url('admin/index.php')
            ) {
                $destination = url('profile.php');
            } else {
                $destination = $returnTo;
            }

            header('Location: ' . $destination, true, 303);
            exit;
        } else {
            // Wrong credentials: count the failure against both counters.
            $limiter->hit('login_ip', $ip);
            $limiter->hit('login_account', $identifier);

            $error = 'Wrong email or password.';
        }
    }
}

$pageTitle = 'Log In';
$currentPage = 'login';

require __DIR__ . '/templates/layout/header.php';
require __DIR__ . '/templates/login.php';
require __DIR__ . '/templates/layout/footer.php';
