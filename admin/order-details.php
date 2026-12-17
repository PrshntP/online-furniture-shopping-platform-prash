<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$id = (int)($_GET['id'] ?? 0);
$s = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
$s->execute([$id]);
$o = $s->fetch();
if (!$o) {
    exit('Order not found.');
}

$s = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
$s->execute([$id]);
$items = $s->fetchAll();

$adminTitle = 'Order ' . order_code($id);
require '_header.php';
?>

<div class="admin-top">
    <div>
        <span class="eyebrow">Order Inspection</span>
        <h1>Order <?= e(order_code($id)) ?></h1>
    </div>
    <div style="display: flex; gap: 12px; align-items: center;">
        <a class="btn btn-outline btn-small" href="../order-success.php?id=<?= $id ?>" target="_blank">Print Paper Bill ↗</a>
        <a class="text-link" href="orders.php">← Back to Orders</a>
    </div>
</div>

<div class="cart-layout">
    <div>
        <h2>Items</h2>
        <div class="table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Unit price</th>
                        <th>Qty</th>
                        <th>Line total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $it): ?>
                        <tr>
                            <td><?= e($it['product_name']) ?></td>
                            <td><?= money($it['unit_price']) ?></td>
                            <td><?= (int)$it['quantity'] ?></td>
                            <td><?= money($it['line_total']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <aside class="summary-card">
        <h2>Customer &amp; Payment</h2>
        <p>
            <strong><?= e($o['customer_name']) ?></strong><br>
            <?= e($o['phone']) ?><br>
            <?= e($o['email']) ?>
        </p>
        <p>
            <?= nl2br(e($o['delivery_address'])) ?><br>
            <?= e($o['city']) ?>
        </p>
        <?php if (!empty($o['notes'])): ?>
            <p class="muted"><strong>Notes:</strong> <?= e($o['notes']) ?></p>
        <?php endif; ?>

        <hr style="border: 0; border-top: 1px solid #d5c8b9; margin: 16px 0;">

        <p>
            <strong>Payment Method:</strong> <?= e($o['payment_method']) ?><br>
            <strong>Payment Status:</strong>
            <span class="status <?= e(strtolower(str_replace(' ', '-', $o['payment_status']))) ?>">
                <?= e($o['payment_status']) ?>
            </span>
            <?php if (!empty($o['payment_reference'])): ?>
                <br><strong>Terminal / Ref ID:</strong>
                <code style="background: #fff; padding: 3px 7px; border: 1px solid #d5c8b9; border-radius: 3px; font-weight: 700;">
                    <?= e($o['payment_reference']) ?>
                </code>
            <?php endif; ?>
        </p>

        <?php if ($o['payment_method'] !== 'Cash on Delivery' && $o['payment_status'] === 'Pending Verification'): ?>
            <div style="display: flex; gap: 8px; margin: 14px 0;">
                <form method="post" action="orders.php">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action_type" value="verify_payment">
                    <input type="hidden" name="payment_decision" value="Verified">
                    <input type="hidden" name="redirect_to" value="details">
                    <input type="hidden" name="id" value="<?= $id ?>">
                    <button class="btn btn-small" type="submit" style="background: #2f6f3e; border-color: #2f6f3e;">Approve Payment &amp; Send Email</button>
                </form>
                <form method="post" action="orders.php">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action_type" value="verify_payment">
                    <input type="hidden" name="payment_decision" value="Rejected">
                    <input type="hidden" name="redirect_to" value="details">
                    <input type="hidden" name="id" value="<?= $id ?>">
                    <button class="btn btn-small btn-outline" type="submit">Reject</button>
                </form>
            </div>
        <?php endif; ?>

        <p>Order Status: <strong><?= e($o['status']) ?></strong></p>
        <div class="summary-line summary-total">
            <span>Total</span>
            <span><?= money($o['total']) ?></span>
        </div>
    </aside>
</div>

<?php require '_footer.php'; ?>
