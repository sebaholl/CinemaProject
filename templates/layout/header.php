<?php
// Page layout: top part. Expects $pageTitle and $currentPage to be set by the page.

$navUser = null;

if (!empty($_SESSION['auth'])) {
    $navAuth = new Auth(Database::getInstance()->getConnection());
    $navUser = $navAuth->currentUser();
}

$navItems = [
    'home'    => ['Home',    'index.php'],
    'movies'  => ['Movies',  'movies.php'],
    'news'    => ['News',    'news.php'],
    'contact' => ['Contact', 'contact.php'],
];
$navActive = 'transition-colors bg-primary-container text-on-primary font-body-bold px-space-md py-space-xs rounded-full';
$navIdle   = 'font-body-regular text-body-regular text-on-surface-variant hover:text-on-surface transition-colors py-space-xs px-space-sm';
?>
<!DOCTYPE html>
<html class="dark" lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | <?= e(SITE_NAME) ?></title>

    <?php if ($currentPage === 'home' && !empty($featured['backdrop'])): ?>
        <link rel="preload" as="image" href="<?= e($featured['backdrop']) ?>" fetchpriority="high">
    <?php endif; ?>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&amp;display=swap">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap">

    <script src="https://cdn.tailwindcss.com"></script>
    <script src="<?= e(asset('js/tailwind-config.js')) ?>"></script>
    <link rel="stylesheet" href="<?= e(asset('css/site.css')) ?>">
</head>
<body class="bg-surface-container-lowest font-body-regular text-body-regular text-on-surface antialiased">

<header class="fixed top-0 left-0 right-0 w-full z-50 bg-surface-container-lowest/85 backdrop-blur-md shadow-[0_1px_8px_rgba(0,0,0,0.6)]">
    <div class="h-20 w-full px-margin-mobile md:px-margin flex items-center justify-between gap-space-lg">
        <div class="flex items-center gap-space-md">
            <a href="<?= e(url('index.php')) ?>">
                <img alt="<?= e(SITE_NAME) ?> Logo" class="site-logo h-10 md:h-12 w-auto object-contain" src="<?= e(asset('img/logo.png')) ?>" width="1067" height="180">
            </a>
        </div>

        <nav class="hidden md:flex items-center gap-space-lg">
            <?php foreach ($navItems as $key => [$label, $page]): ?>
                <a href="<?= e(url($page)) ?>"
                   class="<?= $key === $currentPage ? $navActive : $navIdle ?>"
                   <?= $key === $currentPage ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>

        <details class="mobile-menu">
            <summary aria-label="Open navigation menu"><span class="material-symbols-outlined" aria-hidden="true">menu</span><span class="sr-only">Menu</span></summary>
            <nav aria-label="Mobile navigation">
                <?php foreach ($navItems as $key => [$label, $page]): ?>
                    <a href="<?= e(url($page)) ?>" <?= $key === $currentPage ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
                <?php endforeach; ?>
                <?php if ($navUser !== null && $navUser['role'] === 'customer'): ?>
                    <a href="<?= e(url('profile.php')) ?>">My profile</a>
                <?php endif; ?>
            </nav>
        </details>

        <div class="flex items-center gap-space-md">
            <div class="flex items-center gap-space-sm">
    <?php if ($navUser !== null): ?>
        <?php if ($navUser['role'] === 'customer'): ?>
            <a href="<?= e(url('profile.php')) ?>" class="desktop-profile-link px-space-md py-space-xs text-on-surface">
                My profile
            </a>
        <?php endif; ?>

        <form method="post" action="<?= e(url('logout.php')) ?>">
            <?= csrf_field() ?>
            <button type="submit"
                    class="header-auth-action px-space-md py-space-xs rounded-full bg-primary-container text-on-primary">
                Log out
            </button>
        </form>
    <?php else: ?>
        <a href="<?= e(url('login.php')) ?>"
           class="header-auth-action px-space-md py-space-xs rounded-full bg-primary-container text-on-primary">
            Log in
        </a>
    <?php endif; ?>
</div>
        </div>
    </div>
</header>

<main class="w-full pt-20 bg-surface-container-lowest min-h-screen">
