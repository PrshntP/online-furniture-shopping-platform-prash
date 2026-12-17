<?php
require_once __DIR__ . '/includes/functions.php';

$id = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare('SELECT p.*, c.name category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE p.id = ? AND p.is_active = 1');
$st->execute([$id]);
$p = $st->fetch();

if (!$p) {
    http_response_code(404);
    $pageTitle = 'Product not found';
    require 'includes/header.php';
    echo '<div class="container empty-state"><h2>We could not find that piece.</h2><a class="btn" href="shop.php">Back to shop</a></div>';
    require 'includes/footer.php';
    exit;
}

$st = $pdo->prepare('SELECT image_path FROM product_images WHERE product_id = ? ORDER BY sort_order, id');
$st->execute([$id]);
$images = $st->fetchAll();

$related = $pdo->prepare('SELECT p.*, c.name category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE p.category_id = ? AND p.id <> ? AND p.is_active = 1 LIMIT 4');
$related->execute([$p['category_id'], $id]);
$related = $related->fetchAll();

$pageTitle = $p['name'];
require 'includes/header.php';
?>

<div class="container">
    <div class="detail-grid" data-product-card>
        <div>
            <img class="detail-main-image" src="<?= e($images[0]['image_path'] ?? product_image($p)) ?>" alt="<?= e($p['name']) ?>" data-product-img>
            <?php if (count($images) > 1): ?>
                <div style="display: flex; gap: 10px; margin-top: 10px; flex-wrap: wrap;">
                    <?php foreach ($images as $im): ?>
                        <img src="<?= e($im['image_path']) ?>" alt="<?= e($p['name']) ?>" style="width: 80px; height: 80px; object-fit: cover; border: 1px solid var(--line); border-radius: 4px; cursor: pointer;" onclick="document.querySelector('.detail-main-image').src=this.src;">
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="detail-copy">
            <span class="eyebrow"><?= e($p['category_name'] ?? 'Furniture') ?></span>
            <h1><?= e($p['name']) ?></h1>
            <div class="detail-price"><?= money($p['price']) ?></div>
            <p><?= nl2br(e($p['description'])) ?></p>

            <div class="spec-box">
                <div><strong>Material:</strong> <?= e($p['material'] ?: 'Seasoned hardwood') ?></div>
                <div><strong>Dimensions:</strong> <?= e($p['dimensions'] ?: 'Custom sizes available') ?></div>
                <div><strong>Payment:</strong> eSewa QR, Khalti QR, Fonepay QR &amp; Cash on Delivery</div>
            </div>

            <p class="stock">
                <?= $p['stock'] > 0 ? '● In stock · ' . $p['stock'] . ' available' : '● Currently out of stock' ?>
            </p>

            <?php if ($p['stock'] > 0): ?>
                <form method="post" action="cart.php" data-ajax-cart style="display: flex; gap: 12px; align-items: flex-end; flex-wrap: wrap;">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="product_id" value="<?= $p['id'] ?>">

                    <div class="field" style="max-width: 110px; margin-bottom: 0;">
                        <label for="quantity">Quantity</label>
                        <input id="quantity" class="quantity" type="number" name="quantity" value="1" min="1" max="<?= $p['stock'] ?>" required>
                    </div>

                    <button class="btn add-cart-btn" type="submit" style="min-width: 190px;">
                        <span class="btn-label">+ Add to cart</span>
                    </button>
                </form>
            <?php endif; ?>

            <p style="margin-top: 25px;">
                <a class="text-link" href="contact.php?product=<?= urlencode($p['name']) ?>#custom-order">Ask about a custom size or finish ↗</a>
            </p>
            <p class="notice">Every order includes a printable thermal store receipt and email confirmation.</p>
        </div>
    </div>

    <?php if ($related): ?>
        <section class="section">
            <div class="section-head">
                <div>
                    <span class="eyebrow">Keep exploring</span>
                    <h2>Related pieces</h2>
                </div>
            </div>
            <div class="product-grid">
                <?php foreach ($related as $r): ?>
                    <article class="product-card" data-product-card>
                        <a class="product-image" href="product-details.php?id=<?= $r['id'] ?>">
                            <img src="<?= e(product_image($r)) ?>" alt="<?= e($r['name']) ?>" data-product-img>
                        </a>
                        <div class="product-info">
                            <span class="product-category"><?= e($r['category_name']) ?></span>
                            <h3><a href="product-details.php?id=<?= $r['id'] ?>"><?= e($r['name']) ?></a></h3>
                            <span class="product-price"><?= money($r['price']) ?></span>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</div>

<?php require 'includes/footer.php'; ?>
