<?php
require_once __DIR__ . '/includes/functions.php';

$isAjax = (
    (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
    || (isset($_POST['ajax']) && $_POST['ajax'] === '1')
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['product_id'] ?? 0);

    if ($action === 'add') {
        $qty = max(1, (int)($_POST['quantity'] ?? 1));
        $s = $pdo->prepare('SELECT id, name, stock, is_active FROM products WHERE id = ?');
        $s->execute([$id]);
        $p = $s->fetch();

        if (!$p || !$p['is_active']) {
            if ($isAjax) {
                header('Content-Type: application/json');
                http_response_code(400);
                echo json_encode(['ok' => false, 'message' => 'That product is not available.']);
                exit;
            }
            flash('error', 'That product is not available.');
        } elseif ($p['stock'] < 1) {
            if ($isAjax) {
                header('Content-Type: application/json');
                http_response_code(400);
                echo json_encode(['ok' => false, 'message' => 'This product is out of stock.']);
                exit;
            }
            flash('error', 'This product is out of stock.');
        } else {
            $_SESSION['cart'][$id] = min((int)$p['stock'], (int)($_SESSION['cart'][$id] ?? 0) + $qty);
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode([
                    'ok'         => true,
                    'message'    => $p['name'] . ' added to cart',
                    'cart_count' => cart_count(),
                    'item_qty'   => $_SESSION['cart'][$id]
                ]);
                exit;
            }
            flash('success', 'Added to your cart.');
        }
    } elseif ($action === 'remove') {
        unset($_SESSION['cart'][$id]);
        flash('success', 'Item removed from cart.');
    } elseif ($action === 'update') {
        foreach (($_POST['qty'] ?? []) as $pid => $qty) {
            $pid = (int)$pid;
            $qty = (int)$qty;
            $s = $pdo->prepare('SELECT stock, is_active FROM products WHERE id = ?');
            $s->execute([$pid]);
            $p = $s->fetch();
            if (!$p || !$p['is_active'] || $qty < 1) {
                unset($_SESSION['cart'][$pid]);
            } else {
                $_SESSION['cart'][$pid] = min($qty, (int)$p['stock']);
            }
        }
        flash('success', 'Cart updated.');
    }
    redirect('cart.php');
}

$items = cart_products($pdo);
$subtotal = array_sum(array_column($items, 'line_total'));
$pageTitle = 'Your cart';
require 'includes/header.php';
?>

<div class="container">
    <div class="page-heading">
        <span class="eyebrow">Step 1 of 2 · Shopping Bag</span>
        <h1>Your cart.</h1>
        <p>Review your furniture pieces before proceeding to delivery and QR / Cash on Delivery payment.</p>
    </div>

    <?php if (!$items): ?>
        <div class="empty-state">
            <h2>Your cart is taking a breather.</h2>
            <p>Explore our handcrafted sofas, beds, wardrobes, and tables.</p>
            <a class="btn" href="shop.php">Continue shopping</a>
        </div>
    <?php else: ?>
        <div class="cart-layout">
            <div class="table-wrap">
                <form method="post" id="cartUpdate">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="update">
                    <table class="cart-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Price</th>
                                <th>Quantity</th>
                                <th>Total</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $it): ?>
                                <tr>
                                    <td>
                                        <div class="cart-product">
                                            <img src="<?= e(product_image($it)) ?>" alt="<?= e($it['name']) ?>">
                                            <div>
                                                <strong><a href="product-details.php?id=<?= $it['id'] ?>"><?= e($it['name']) ?></a></strong>
                                                <div class="muted"><?= e($it['category_name']) ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?= money($it['price']) ?></td>
                                    <td>
                                        <div class="qty-stepper">
                                            <button type="button" data-qty-step="-1" data-target="#qty_<?= $it['id'] ?>" aria-label="Decrease quantity">−</button>
                                            <input id="qty_<?= $it['id'] ?>" type="number" min="1" max="<?= $it['stock'] ?>" name="qty[<?= $it['id'] ?>]" value="<?= $it['quantity'] ?>" aria-label="Quantity for <?= e($it['name']) ?>">
                                            <button type="button" data-qty-step="1" data-target="#qty_<?= $it['id'] ?>" aria-label="Increase quantity">+</button>
                                        </div>
                                    </td>
                                    <td><strong><?= money($it['line_total']) ?></strong></td>
                                    <td>
                                        <button class="text-link" form="remove<?= $it['id'] ?>" type="submit">Remove</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <div style="padding: 14px 16px; text-align: right; background: #faf6f1;">
                        <button class="btn btn-outline btn-small" type="submit">Update cart</button>
                    </div>
                </form>

                <?php foreach ($items as $it): ?>
                    <form id="remove<?= $it['id'] ?>" method="post">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="remove">
                        <input type="hidden" name="product_id" value="<?= $it['id'] ?>">
                    </form>
                <?php endforeach; ?>
            </div>

            <aside class="summary-card">
                <h2 style="font: 28px Georgia, serif; margin-top: 0;">Order summary</h2>
                <div class="summary-line">
                    <span>Items (<?= cart_count() ?>)</span>
                    <strong><?= money($subtotal) ?></strong>
                </div>
                <div class="summary-line">
                    <span>Delivery</span>
                    <span>Confirmed after order</span>
                </div>
                <div class="summary-line summary-total">
                    <span>Total Payable</span>
                    <span><?= money($subtotal) ?></span>
                </div>
                <p class="notice">Supports eSewa QR, Khalti QR, Fonepay QR &amp; Cash on Delivery.</p>
                <?php if (user()): ?>
                    <a class="btn" style="width: 100%;" href="checkout.php">Proceed to checkout ↗</a>
                <?php else: ?>
                    <p class="notice" style="color: #87021f; font-weight: 600; margin-bottom: 10px;">Account required to place an order.</p>
                    <a class="btn" style="width: 100%;" href="checkout.php">Log in to checkout ↗</a>
                <?php endif; ?>
                <p style="text-align: center; margin-top: 14px;">
                    <a class="text-link" href="shop.php">Continue shopping</a>
                </p>
            </aside>
        </div>
    <?php endif; ?>
</div>

<?php require 'includes/footer.php'; ?>
