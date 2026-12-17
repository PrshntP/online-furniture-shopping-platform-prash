<?php
require_once __DIR__ . '/functions.php';
$pageTitle = $pageTitle ?? 'PRASH Furniture';
$navCats = categories($pdo);
$currentPage = basename($_SERVER['PHP_SELF'] ?? '');
$activeCategorySlug = $_GET['category'] ?? '';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="theme-color" content="#b3052b">
    <title><?= e($pageTitle) ?> | PRASH</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/responsive.css">
</head>
<body>
    <div class="topline">
        <span>Free Delivery in Hetauda</span>
        <span class="topline-dot">•</span>
        <span>eSewa, Khalti, Fonepay QR &amp; Cash on Delivery</span>
        <span class="topline-dot">•</span>
        <span>Custom Woodwork Available</span>
    </div>

    <header class="site-header">
        <a class="brand" href="index.php">
            <span class="brand-mark">P</span>
            <span>PRASH<small>FURNITURE STORE</small></span>
        </a>

        <form class="header-search" action="shop.php" method="get" role="search">
            <input type="search" name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="Search sofas, beds, wardrobes, dining tables…" aria-label="Search furniture">
            <button type="submit" aria-label="Search">Search</button>
        </form>

        <button class="menu-toggle" aria-label="Toggle navigation" aria-expanded="false">☰</button>

        <nav class="main-nav" aria-label="Primary navigation">
            <a class="<?= $currentPage === 'index.php' ? 'active' : '' ?>" href="index.php">Home</a>
            <a class="<?= $currentPage === 'shop.php' && $activeCategorySlug === '' ? 'active' : '' ?>" href="shop.php">Shop</a>

            <div class="nav-dropdown <?= in_array($currentPage, ['categories.php', 'shop.php'], true) && $activeCategorySlug !== '' ? 'is-current' : '' ?>">
                <a href="categories.php" class="nav-dropdown-trigger <?= $currentPage === 'categories.php' ? 'active' : '' ?>" aria-haspopup="true" aria-expanded="false">
                    Categories <span class="nav-caret" aria-hidden="true">▾</span>
                </a>
                <div class="nav-dropdown-menu" role="menu" aria-label="Furniture categories">
                    <a href="shop.php" role="menuitem" class="<?= ($currentPage === 'shop.php' && $activeCategorySlug === '') ? 'is-selected' : '' ?>">
                        All Furniture
                    </a>
                    <div class="nav-dropdown-divider"></div>
                    <?php if (!empty($navCats)): ?>
                        <?php foreach ($navCats as $nc): ?>
                            <a href="shop.php?category=<?= urlencode($nc['slug']) ?>" role="menuitem" class="<?= $activeCategorySlug === $nc['slug'] ? 'is-selected' : '' ?>">
                                <?= e($nc['name']) ?>
                            </a>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <?php
                        $defaultCats = [
                            ['name' => 'Beds', 'slug' => 'beds'],
                            ['name' => 'Chairs', 'slug' => 'chairs'],
                            ['name' => 'Cupboards', 'slug' => 'cupboards'],
                            ['name' => 'Custom Furniture', 'slug' => 'custom-furniture'],
                            ['name' => 'Dressing Tables', 'slug' => 'dressing-tables'],
                            ['name' => 'Sofas', 'slug' => 'sofas'],
                            ['name' => 'Tables', 'slug' => 'tables'],
                            ['name' => 'Wardrobes', 'slug' => 'wardrobes'],
                        ];
                        foreach ($defaultCats as $dc):
                        ?>
                            <a href="shop.php?category=<?= urlencode($dc['slug']) ?>" role="menuitem" class="<?= $activeCategorySlug === $dc['slug'] ? 'is-selected' : '' ?>">
                                <?= e($dc['name']) ?>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <a class="<?= $currentPage === 'about.php' ? 'active' : '' ?>" href="about.php">About</a>
            <a class="<?= $currentPage === 'contact.php' ? 'active' : '' ?>" href="contact.php">Contact</a>
        </nav>

        <div class="header-actions">
            <?php if (user()): ?>
                <?php if ((user()['role'] ?? '') === 'admin'): ?>
                    <a class="admin-pill" href="admin/index.php">Admin</a>
                <?php endif; ?>
                <a href="my-orders.php">Orders</a>
                <a class="logout-button" href="logout.php">Logout</a>
            <?php else: ?>
                <a href="login.php">Login</a>
            <?php endif; ?>
            <a class="cart-link" id="headerCartLink" href="cart.php" aria-label="Shopping cart">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <circle cx="9" cy="21" r="1"></circle>
                    <circle cx="20" cy="21" r="1"></circle>
                    <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                </svg>
                <span>Cart</span>
                <span class="cart-badge" id="cartBadge"><?= cart_count() ?></span>
            </a>
        </div>
    </header>

    <main class="page-shell">
        <?php show_flash(); ?>
