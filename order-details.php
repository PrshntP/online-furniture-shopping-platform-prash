<?php
require_once __DIR__ . '/includes/functions.php';
require_login();

$id = (int)($_GET['id'] ?? 0);
$s = $pdo->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ?');
$s->execute([$id, user()['id']]);
$o = $s->fetch();

if (!$o) {
    http_response_code(404);
    exit('Order not found.');
}

$s = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
$s->execute([$id]);
$items = $s->fetchAll();

$code = order_code($id);
$pageTitle = 'Order ' . $code;
require 'includes/header.php';
?>

<div class="container">
    <div class="page-heading" style="display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 16px;">
        <div>
            <span class="eyebrow">Order details</span>
            <h1>Order <?= e($code) ?></h1>
            <p>
                Placed on <?= e(date('d M Y, g:i a', strtotime($o['created_at']))) ?> ·
                <span class="status <?= e(strtolower($o['status'])) ?>"><?= e($o['status']) ?></span>
            </p>
        </div>
        <a class="btn btn-outline" href="order-success.php?id=<?= $id ?>">View / Print Paper Bill</a>
    </div>

    <div class="cart-layout">
        <div>
            <h2 style="font: 26px Georgia, serif;">Items in your order</h2>
            <div class="table-wrap">
                <table class="cart-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Qty</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $it): ?>
                            <tr>
                                <td>
                                    <?= e($it['product_name']) ?>
                                    <div class="muted"><?= money($it['unit_price']) ?> each</div>
                                </td>
                                <td><?= (int)$it['quantity'] ?></td>
                                <td><?= money($it['line_total']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <aside class="summary-card">
            <h2 style="font: 26px Georgia, serif; margin-top: 0;">Delivery &amp; Payment</h2>
            <p>
                <strong><?= e($o['customer_name']) ?></strong><br>
                <?= e($o['phone']) ?><br>
                <?= e($o['email']) ?>
            </p>
            <p>
                <?= nl2br(e($o['delivery_address'])) ?><br>
                <?= e($o['city']) ?>
            </p>
            <p>
                <strong>Payment Method:</strong> <?= e($o['payment_method']) ?><br>
                <strong>Payment Status:</strong>
                <span class="status <?= e(strtolower(str_replace(' ', '-', $o['payment_status']))) ?>">
                    <?= e($o['payment_status']) ?>
                </span>
                <?php if (!empty($o['payment_reference'])): ?>
                    <br><strong>Terminal / Ref ID:</strong> <code><?= e($o['payment_reference']) ?></code>
                <?php endif; ?>
            </p>
            <div class="summary-line summary-total">
                <span>Total</span>
                <span><?= money($o['total']) ?></span>
            </div>
        </aside>
    </div>

    <p style="margin-top: 24px;"><a class="text-link" href="my-orders.php">← Back to my orders</a></p>
</div>

<?php require 'includes/footer.php'; ?>
