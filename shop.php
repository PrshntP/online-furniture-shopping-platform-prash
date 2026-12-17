<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Shop furniture';
$cats = categories($pdo);

$where = ['p.is_active = 1'];
$params = [];
$search = trim($_GET['q'] ?? '');
$cat = $_GET['category'] ?? '';
$min = $_GET['min'] ?? '';
$max = $_GET['max'] ?? '';
$sort = $_GET['sort'] ?? 'newest';

if ($search !== '') {
    $where[] = '(p.name LIKE ? OR p.material LIKE ? OR p.description LIKE ?)';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}
if ($cat !== '') {
    $where[] = 'c.slug = ?';
    $params[] = $cat;
}
if ($min !== '' && is_numeric($min)) {
    $where[] = 'p.price >= ?';
    $params[] = (float)$min;
}
if ($max !== '' && is_numeric($max)) {
    $where[] = 'p.price <= ?';
    $params[] = (float)$max;
}

$order = [
    'price_low'  => 'p.price ASC',
    'price_high' => 'p.price DESC',
    'newest'     => 'p.created_at DESC',
    'name'       => 'p.name ASC'
][$sort] ?? 'p.created_at DESC';

$st = $pdo->prepare('SELECT COUNT(*) FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE ' . implode(' AND ', $where));
$st->execute($params);
$total = (int)$st->fetchColumn();

$per = 12;
$pages = max(1, (int)ceil($total / $per));
$page = max(1, min($pages, (int)($_GET['page'] ?? 1)));

$st = $pdo->prepare('SELECT p.*, c.name category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE ' . implode(' AND ', $where) . " ORDER BY $order LIMIT $per OFFSET " . (($page - 1) * $per));
$st->execute($params);
$products = $st->fetchAll();

require 'includes/header.php';
?>

<div class="container">
    <div class="page-heading">
        <span class="eyebrow">The PRASH catalog</span>
        <h1>Furniture for real life.</h1>
        <p>Filter by room, price range, or keyword and add items directly to your shopping cart.</p>
    </div>

    <form class="filters" method="get">
        <input class="filter-input" name="q" value="<?= e($search) ?>" placeholder="Search furniture…" aria-label="Search products">
        <select class="filter-input" name="category">
            <option value="">All categories</option>
            <?php foreach ($cats as $c): ?>
                <option value="<?= e($c['slug']) ?>" <?= $cat === $c['slug'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <input class="filter-input" name="min" type="number" min="0" step="100" value="<?= e($min) ?>" placeholder="Min Rs.">
        <input class="filter-input" name="max" type="number" min="0" step="100" value="<?= e($max) ?>" placeholder="Max Rs.">
        <select class="filter-input" name="sort">
            <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest arrivals</option>
            <option value="price_low" <?= $sort === 'price_low' ? 'selected' : '' ?>>Price: low to high</option>
            <option value="price_high" <?= $sort === 'price_high' ? 'selected' : '' ?>>Price: high to low</option>
            <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Name A–Z</option>
        </select>
        <button class="btn" type="submit">Apply filters</button>
    </form>

    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px; flex-wrap: wrap; gap: 10px;">
        <p class="muted" style="margin: 0;">Showing <strong><?= count($products) ?></strong> of <strong><?= $total ?></strong> products</p>
        <?php if ($search !== '' || $cat !== '' || $min !== '' || $max !== ''): ?>
            <a class="text-link" href="shop.php">Clear all filters</a>
        <?php endif; ?>
    </div>

    <?php if ($products): ?>
        <div class="product-grid">
            <?php foreach ($products as $p): ?>
                <article class="product-card" data-product-card>
                    <a class="product-image" href="product-details.php?id=<?= $p['id'] ?>">
                        <img loading="lazy" src="<?= e(product_image($p)) ?>" alt="<?= e($p['name']) ?>" data-product-img>
                        <?php if ($p['stock'] < 1): ?>
                            <span class="product-tag out">Out of stock</span>
                        <?php elseif ($p['is_featured']): ?>
                            <span class="product-tag">Featured</span>
                        <?php endif; ?>
                    </a>
                    <div class="product-info">
                        <div class="product-meta-row">
                            <span class="product-category"><?= e($p['category_name'] ?? 'Furniture') ?></span>
                            <span class="stock-pill <?= $p['stock'] > 0 ? 'in' : 'out' ?>">
                                <?= $p['stock'] > 0 ? $p['stock'] . ' left' : 'Sold out' ?>
                            </span>
                        </div>
                        <h3><a href="product-details.php?id=<?= $p['id'] ?>"><?= e($p['name']) ?></a></h3>
                        <?php if (!empty($p['material'])): ?>
                            <p class="product-spec"><?= e($p['material']) ?></p>
                        <?php endif; ?>
                        <div class="product-price-row">
                            <span class="product-price"><?= money($p['price']) ?></span>
                        </div>
                        <div class="product-actions">
                            <a class="btn btn-outline btn-small" href="product-details.php?id=<?= $p['id'] ?>">Details</a>
                            <form method="post" action="cart.php" data-ajax-cart>
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="add">
                                <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                                <input type="hidden" name="quantity" value="1">
                                <button class="btn btn-small add-cart-btn" type="submit" <?= $p['stock'] < 1 ? 'disabled' : '' ?>>
                                    <span class="btn-label"><?= $p['stock'] < 1 ? 'Out of stock' : '+ Add to cart' ?></span>
                                </button>
                            </form>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <?php if ($pages > 1): ?>
            <div class="section" style="padding: 35px 0; text-align: center;">
                <?php for ($i = 1; $i <= $pages; $i++): ?>
                    <a class="btn <?= $i === $page ? '' : 'btn-outline' ?> btn-small" href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"><?= $i ?></a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <div class="empty-state">
            <h2>No pieces found</h2>
            <p>Try a different search or clear your filters.</p>
            <a class="btn" href="shop.php">View all furniture</a>
        </div>
    <?php endif; ?>
</div>

<?php require 'includes/footer.php'; ?>
