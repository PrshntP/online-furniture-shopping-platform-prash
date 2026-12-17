<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Furniture that makes your house a home';
$featured = $pdo->query("SELECT p.*, c.name category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE p.is_active = 1 ORDER BY p.is_featured DESC, p.created_at DESC LIMIT 8")->fetchAll();
$cats = categories($pdo);
require 'includes/header.php';
?>

<section class="hero">
    <div class="hero-copy">
        <span class="eyebrow">Hetauda Showroom &amp; Online Store</span>
        <h1>Upgrade your home with beautiful furniture.</h1>
        <p>Honest hardwood, thoughtful joinery, and pieces tailored for Nepali living. Order online with QR Pay or Cash on Delivery.</p>
        <div style="display: flex; gap: 12px; flex-wrap: wrap;">
            <a class="btn" href="shop.php">Shop the collection <span>↗</span></a>
            <a class="btn btn-outline" href="categories.php">Browse rooms</a>
        </div>
    </div>
    <div class="hero-image">
        <img src="https://images.unsplash.com/photo-1600210492486-724fe5c67fb0?auto=format&fit=crop&w=1400&q=85" alt="Warm modern living room with carefully selected furniture">
    </div>
</section>

<div class="store-trust-bar">
    <div class="container store-trust-grid">
        <div class="trust-item">
            <strong>Seasoned Hardwood</strong>
            <span>Built in our Hetauda workshop</span>
        </div>
        <div class="trust-item">
            <strong>QR &amp; Cash on Delivery</strong>
            <span>eSewa, Khalti, Fonepay &amp; COD</span>
        </div>
        <div class="trust-item">
            <strong>Instant Printed Receipt</strong>
            <span>Digital &amp; thermal bill on every order</span>
        </div>
        <div class="trust-item">
            <strong>Custom Dimensions</strong>
            <span>Tailored sizes &amp; fabric finishes</span>
        </div>
    </div>
</div>

<section class="section container">
    <div class="section-head">
        <div>
            <span class="eyebrow">Find your starting point</span>
            <h2>Shop by category.</h2>
            <p>Pieces for the rooms where everyday life happens.</p>
        </div>
        <a class="text-link" href="categories.php">All categories ↗</a>
    </div>
    <div class="category-grid">
        <?php
        $catPics = [
            'Sofas'  => 'photo-1555041469-a586c61ea9bc',
            'Beds'   => 'photo-1505693416388-ac5ce068fe85',
            'Tables' => 'photo-1499933374294-4584851497cc',
            'Chairs' => 'photo-1503602642458-232111445657'
        ];
        foreach (array_slice($cats, 0, 4) as $c):
            $pic = $catPics[$c['name']] ?? 'photo-1600210492486-724fe5c67fb0';
        ?>
            <a class="category-tile" href="shop.php?category=<?= urlencode($c['slug']) ?>">
                <img loading="lazy" src="https://images.unsplash.com/<?= $pic ?>?auto=format&fit=crop&w=700&q=80" alt="<?= e($c['name']) ?> furniture">
                <span><?= e($c['name']) ?> ↗</span>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<section class="section" style="background: #faf7f1;">
    <div class="container">
        <div class="section-head">
            <div>
                <span class="eyebrow">Best Sellers &amp; New Arrivals</span>
                <h2>Featured furniture.</h2>
                <p>Everyday favourites chosen for comfort, durability, and finish.</p>
            </div>
            <a class="text-link" href="shop.php">Shop all furniture ↗</a>
        </div>

        <div class="product-grid">
            <?php foreach ($featured as $p): ?>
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
                                <?= $p['stock'] > 0 ? $p['stock'] . ' in stock' : 'Sold out' ?>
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
    </div>
</section>

<section class="section container">
    <div class="section-head">
        <div>
            <span class="eyebrow">The PRASH difference</span>
            <h2>Good furniture should feel good for years.</h2>
        </div>
    </div>
    <div class="why-grid">
        <div class="why-item">
            <span class="number">01</span>
            <h3>Quality, without shortcuts</h3>
            <p>We pay attention to seasoned wood, joinery, and finishing because the details decide how furniture lasts.</p>
        </div>
        <div class="why-item">
            <span class="number">02</span>
            <h3>Made around your home</h3>
            <p>Choose dimensions, fabrics, and practical details that suit your space and the way you use it.</p>
        </div>
        <div class="why-item">
            <span class="number">03</span>
            <h3>Here when you need us</h3>
            <p>From choosing a piece to asking about repairs, real support matters. We are based in Hetauda.</p>
        </div>
    </div>
</section>

<section class="section container">
    <div class="split-promo">
        <img loading="lazy" src="https://images.unsplash.com/photo-1616486338812-3dadae4b4ace?auto=format&fit=crop&w=1000&q=80" alt="Natural wood furniture and calm home interior">
        <div class="promo-copy">
            <span class="eyebrow">Your space, your way</span>
            <h2>Have something specific in mind?</h2>
            <p>Tell us what your room needs. We also take custom furniture and repair inquiries, with practical advice before work begins.</p>
            <a class="btn" href="contact.php#custom-order">Discuss a custom piece ↗</a>
        </div>
    </div>
</section>

<section class="testimonial">
    <span class="eyebrow">A note on how we work</span>
    <blockquote>“The best piece in a room is the one that fits your life, not just the photograph.”</blockquote>
    <small>PRASH Furniture · Hetauda, Nepal</small>
</section>

<?php require 'includes/footer.php'; ?>
