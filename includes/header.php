<?php
$pageTitle = isset($pageTitle) ? $pageTitle : 'DRAZOE — Shop fashion, electronics, home & more';
$currentQuery = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$searchAction = isset($searchAction) ? $searchAction : 'index.php';
$searchCategory = isset($searchCategory) ? $searchCategory : '';
$currentPage = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
$isHomePage = $currentPage === 'index.php';
require_once __DIR__ . '/cart_helpers.php';
$headerCartCount = cart_count();
$headerProfileUrl = cart_current_user_id() !== null ? 'profile.php' : 'login.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#ffffff">
    <meta name="description" content="Discover fashion, home, beauty, electronics and more at DRAZOE.">
    <title><?= h($pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="<?= h(app_url('assets/css/storefront.css')) ?>?v=<?= (int) filemtime(__DIR__ . '/../assets/css/storefront.css') ?>">
</head>
<body>
<div class="topline">
    <div class="market-shell topline-inner">
        <span>Welcome to DRAZOE — your everyday shopping destination</span>
        <div><a href="<?= h(app_url('index.php#our-story')) ?>">Become a Supplier</a><span class="topline-divider"></span><a class="topline-admin-link" href="<?= h(app_url('laravel-app/public/admin/login')) ?>"><i class="fa-solid fa-lock" aria-hidden="true"></i> Admin</a></div>
    </div>
</div>
<header class="site-header">
    <div class="header-main market-shell">
        <button class="menu-toggle" type="button" aria-label="Open navigation" aria-expanded="false">
            <i class="fa-solid fa-bars" aria-hidden="true"></i>
        </button>
        <a class="wordmark" href="<?= h(app_url('index.php')) ?>" aria-label="DRAZOE home"><span class="wordmark-mark">D</span>DRAZOE</a>
        <form class="header-search" action="<?= h(app_url($searchAction)) ?>" method="get" role="search">
            <label class="sr-only" for="site-search">Search products</label>
            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
            <input id="site-search" type="search" name="q" value="<?= h($currentQuery) ?>" placeholder="Search products or categories" autocomplete="off" aria-autocomplete="list" aria-controls="search-suggestions" aria-expanded="false" data-suggestions-url="<?= h(app_url('search_suggestions.php')) ?>">
            <div class="search-suggestions" id="search-suggestions" role="listbox" aria-label="Live product suggestions" aria-live="polite" hidden></div>
            <?php if ($searchCategory !== ''): ?><input type="hidden" name="category" value="<?= h($searchCategory) ?>"><?php endif; ?>
            <button type="submit" aria-label="Search"><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>
        </form>
        <div class="header-actions">
            <a class="header-action" href="<?= h(app_url($headerProfileUrl)) ?>"><i class="fa-regular fa-user" aria-hidden="true"></i><span>Profile</span></a>
            <a class="header-action cart-header-action" href="<?= h(app_url('cart.php')) ?>" aria-label="Cart<?= $headerCartCount > 0 ? ' (' . $headerCartCount . ' items)' : '' ?>">
                <i class="fa-solid fa-bag-shopping" aria-hidden="true"></i><span>Cart</span>
                <?php if ($headerCartCount > 0): ?><span class="cart-count" aria-hidden="true"><?= $headerCartCount > 99 ? '99+' : $headerCartCount ?></span><?php endif; ?>
            </a>
        </div>
    </div>
    <nav class="main-nav" aria-label="Main navigation">
        <div class="market-shell nav-inner">
            <a class="nav-link<?= $isHomePage ? ' active' : '' ?>" href="<?= h(app_url('index.php')) ?>"<?= $isHomePage ? ' aria-current="page"' : '' ?>>For You</a>
            <?php foreach ($categories as $category): ?>
                <?php $isActiveCategory = $currentPage === 'shop.php' && isset($categorySlug) && $categorySlug === $category['slug']; ?>
                <a class="nav-link<?= $isActiveCategory ? ' active' : '' ?>" href="<?= h(app_url('shop.php?category=' . rawurlencode($category['slug']))) ?>"<?= $isActiveCategory ? ' aria-current="page"' : '' ?>><?= h($category['name']) ?></a>
            <?php endforeach; ?>
        </div>
    </nav>
</header>
<main>
