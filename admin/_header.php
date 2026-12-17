<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$adminTitle = $adminTitle ?? 'Admin';
$currentAdminPage = basename($_SERVER['PHP_SELF'] ?? '');

$navItems = [
    ['href' => 'index.php',      'file' => 'index.php',      'label' => 'Overview'],
    ['href' => 'orders.php',     'file' => 'orders.php',     'label' => 'Orders'],
    ['href' => 'products.php',   'file' => 'products.php',   'label' => 'Products'],
    ['href' => 'categories.php', 'file' => 'categories.php', 'label' => 'Categories'],
    ['href' => 'customers.php',  'file' => 'customers.php',  'label' => 'Customers'],
    ['href' => 'inventory.php',  'file' => 'inventory.php',  'label' => 'Inventory Logs'],
];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= e($adminTitle) ?> · PRASH Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/responsive.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="admin-body">
    <div class="admin-layout">
        <aside class="admin-sidebar" aria-label="Admin navigation">
            <div class="admin-brand">
                <a href="index.php" class="admin-brand-link">
                    <span class="admin-brand-mark">P</span>
                    <span>
                        <strong>PRASH</strong>
                        <small>ADMIN WORKSPACE</small>
                    </span>
                </a>
            </div>

            <nav class="admin-nav">
                <span class="admin-nav-label">Management</span>
                <?php foreach ($navItems as $item): ?>
                    <?php
                    $isActive = ($currentAdminPage === $item['file'])
                        || ($item['file'] === 'orders.php' && $currentAdminPage === 'order-details.php')
                        || ($item['file'] === 'products.php' && in_array($currentAdminPage, ['add-product.php', 'edit-product.php'], true));
                    ?>
                    <a href="<?= e($item['href']) ?>" class="<?= $isActive ? 'is-active' : '' ?>">
                        <?= e($item['label']) ?>
                    </a>
                <?php endforeach; ?>

                <span class="admin-nav-label">Account &amp; Store</span>
                <a href="../index.php" target="_blank" rel="noopener">View Website ↗</a>
                <a href="../logout.php" class="admin-logout">Log Out</a>
            </nav>

            <div class="admin-sidebar-footer">
                <span>Hetauda Showroom</span>
                <small><?= e(user()['name'] ?? 'Administrator') ?></small>
            </div>
        </aside>

        <main class="admin-main">
            <?php show_flash(); ?>
