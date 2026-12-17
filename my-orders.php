<?php
require_once __DIR__ . '/includes/functions.php';
require_login();

ensure_orders_payment_columns($pdo);
$cols = table_columns_safe($pdo, 'orders');

$payMethodExpr = (empty($cols) || in_array('payment_method', $cols, true)) ? 'payment_method' : "'Cash on Delivery' AS payment_method";
$payStatusExpr = (empty($cols) || in_array('payment_status', $cols, true)) ? 'payment_status' : "'Pending' AS payment_status";
$payRefExpr    = (empty($cols) || in_array('payment_reference', $cols, true)) ? 'payment_reference' : 'NULL AS payment_reference';
$addrExpr      = (empty($cols) || in_array('delivery_address', $cols, true)) ? 'delivery_address' : "'' AS delivery_address";
$cityExpr      = (empty($cols) || in_array('city', $cols, true)) ? 'city' : "'' AS city";

$s = $pdo->prepare("SELECT id, created_at, total, status, {$payMethodExpr}, {$payStatusExpr}, {$payRefExpr}, {$addrExpr}, {$cityExpr} FROM orders WHERE user_id = ? ORDER BY created_at DESC");
$s->execute([user()['id']]);
$orders = $s->fetchAll();

$pageTitle = 'My orders';
require 'includes/header.php';
?>

<div class="container">
    <div class="page-heading">
        <span class="eyebrow">Your PRASH orders</span>
        <h1>Order history.</h1>
        <p>Check your orders, verify payment status, and print paper bills.</p>
    </div>

    <?php if (!$orders): ?>
        <div class="empty-state">
            <h2>No orders yet.</h2>
            <p>Your next favourite piece could be here.</p>
            <a class="btn" href="shop.php">Explore furniture</a>
        </div>
    <?php else: ?>
        <?php foreach ($orders as $o): ?>
            <?php
            $pm = $o['payment_method'] ?? 'Cash on Delivery';
            $ps = $o['payment_status'] ?? 'Pending';
            ?>
            <div class="order-card">
                <div>
                    <strong>Order <?= e(order_code($o['id'])) ?></strong>
                    <p class="muted" style="margin: 5px 0;">
                        <?= e(date('d M Y', strtotime($o['created_at']))) ?>
                        <?php if (!empty($o['city'])): ?> · <?= e($o['city']) ?><?php endif; ?>
                        · <strong><?= e($pm) ?></strong>
                        <?php if (!empty($o['payment_reference'])): ?> (Ref: <code><?= e($o['payment_reference']) ?></code>)<?php endif; ?>
                    </p>
                    <div style="display: flex; gap: 8px; flex-wrap: wrap; margin-top: 6px;">
                        <span class="status <?= e(strtolower($o['status'])) ?>"><?= e($o['status']) ?></span>
                        <span class="status <?= e(strtolower(str_replace(' ', '-', $ps))) ?>">
                            Payment: <?= e($ps) ?>
                        </span>
                    </div>
                </div>
                <div style="text-align: right;">
                    <strong style="font-size: 16px;"><?= money($o['total']) ?></strong>
                    <p style="margin: 8px 0 0; display: flex; gap: 14px; justify-content: flex-end; flex-wrap: wrap;">
                        <a class="text-link" href="order-success.php?id=<?= $o['id'] ?>">Paper Bill</a>
                        <a class="text-link" href="order-details.php?id=<?= $o['id'] ?>">View details ↗</a>
                    </p>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php require 'includes/footer.php'; ?>
