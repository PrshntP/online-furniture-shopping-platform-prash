<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();
ensure_orders_payment_columns($pdo);

$colStmt = $pdo->query("SHOW COLUMNS FROM orders");
$existingCols = array_column($colStmt->fetchAll(PDO::FETCH_ASSOC), 'Field');
$hasPaymentRef = in_array('payment_reference', $existingCols, true);
$hasVerifiedAt = in_array('payment_verified_at', $existingCols, true);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    $actionType = $_POST['action_type'] ?? 'status';

    try {
        $pdo->beginTransaction();

        $s = $pdo->prepare('SELECT * FROM orders WHERE id = ? FOR UPDATE');
        $s->execute([$id]);
        $order = $s->fetch();
        if (!$order) {
            throw new Exception('Order not found.');
        }

        if ($actionType === 'verify_payment') {
            $decision = $_POST['payment_decision'] ?? '';
            if (!in_array($decision, ['Verified', 'Rejected'], true)) {
                throw new Exception('Invalid payment decision.');
            }

            if ($decision === 'Verified') {
                $newOrderStatus = ($order['status'] === 'Pending') ? 'Confirmed' : $order['status'];
                $verifiedSql = $hasVerifiedAt ? ", payment_verified_at = NOW()" : "";
                $u = $pdo->prepare("UPDATE orders SET payment_status = 'Verified'{$verifiedSql}, status = ? WHERE id = ?");
                $u->execute([$newOrderStatus, $id]);
                $pdo->commit();

                $order['payment_status'] = 'Verified';
                $order['status'] = $newOrderStatus;
                if (function_exists('send_payment_verified_email')) {
                    send_payment_verified_email($order);
                }

                flash('success', 'Payment verified for ' . order_code($id) . ' and confirmation email sent to customer.');
            } else {
                $u = $pdo->prepare("UPDATE orders SET payment_status = 'Rejected' WHERE id = ?");
                $u->execute([$id]);
                $pdo->commit();
                flash('error', 'Payment marked as Rejected for ' . order_code($id) . '.');
            }
        } else {
            $status = $_POST['status'] ?? '';
            $allowed = ['Pending', 'Confirmed', 'Processing', 'Shipped', 'Delivered', 'Cancelled'];
            if (!in_array($status, $allowed, true)) {
                throw new Exception('Invalid status.');
            }

            $old = $order['status'];
            if ($old === 'Cancelled' && $status !== 'Cancelled') {
                throw new Exception('Cancelled orders cannot be reopened in this version.');
            }

            if ($status === 'Cancelled' && $old !== 'Cancelled') {
                $s = $pdo->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = ?');
                $s->execute([$id]);
                foreach ($s->fetchAll() as $it) {
                    if ($it['product_id']) {
                        $u = $pdo->prepare('UPDATE products SET stock = stock + ? WHERE id = ?');
                        $u->execute([$it['quantity'], $it['product_id']]);
                        if (function_exists('log_inventory')) {
                            log_inventory($pdo, $it['product_id'], (int)$it['quantity'], 'Order cancelled', $id);
                        }
                    }
                }
            }

            $s = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?');
            $s->execute([$status, $id]);
            $pdo->commit();

            if ($status === 'Confirmed' && $old !== 'Confirmed') {
                $order['status'] = 'Confirmed';
                if (function_exists('send_order_confirmed_email')) {
                    send_order_confirmed_email($order);
                }
                flash('success', 'Order confirmed & confirmation email sent to ' . $order['email'] . '.');
            } else {
                flash('success', 'Order status updated.');
            }
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash('error', $e->getMessage());
    }

    $back = ($_POST['redirect_to'] ?? '') === 'details' ? ('order-details.php?id=' . $id) : 'orders.php';
    redirect($back);
}

$filterPay = $_GET['payment_status'] ?? '';
$where = '';
$params = [];
if (in_array($filterPay, ['Unpaid', 'Pending Verification', 'Verified', 'Rejected', 'Pending', 'Paid'], true)) {
    $where = 'WHERE payment_status = ?';
    $params[] = $filterPay;
}

$selectCols = "id, customer_name, phone, email, total, payment_method, payment_status, "
    . ($hasPaymentRef ? "payment_reference, " : "NULL AS payment_reference, ")
    . "status, created_at";

$st = $pdo->prepare("SELECT {$selectCols} FROM orders {$where} ORDER BY created_at DESC");
$st->execute($params);
$rows = $st->fetchAll();

$adminTitle = 'Orders';
require '_header.php';
?>

<style>
    .orders-filter-bar {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
    }
    .orders-filter-bar .btn.is-active {
        background: #b3052b;
        border-color: #b3052b;
        color: #fff;
    }
    .orders-ref-code {
        background: #f3ece4;
        border: 1px solid #e5dbd1;
        color: #211c1a;
        padding: 2px 6px;
        border-radius: 3px;
        font-weight: 700;
    }
    .orders-action-group {
        display: flex;
        gap: 6px;
        flex-wrap: wrap;
        align-items: center;
    }
    .orders-approve-btn {
        background: #2f6f3e;
        border-color: #2f6f3e;
        color: #fff;
    }
    .orders-approve-btn:hover {
        background: #23542e;
        border-color: #23542e;
        color: #fff;
    }
    .orders-verified-note {
        color: #2f6f3e;
        font-weight: 700;
        font-size: 11px;
    }
</style>

<div class="admin-top">
    <div>
        <span class="eyebrow">Sales &amp; Payment Verification</span>
        <h1>Orders</h1>
    </div>
    <div class="orders-filter-bar">
        <a class="btn btn-small <?= $filterPay === '' ? 'is-active' : 'btn-outline' ?>" href="orders.php">All</a>
        <a class="btn btn-small <?= $filterPay === 'Pending Verification' ? 'is-active' : 'btn-outline' ?>" href="orders.php?payment_status=Pending+Verification">Pending QR Verification</a>
        <a class="btn btn-small <?= $filterPay === 'Verified' ? 'is-active' : 'btn-outline' ?>" href="orders.php?payment_status=Verified">Verified</a>
    </div>
</div>

<div class="table-wrap">
    <table class="admin-table">
        <thead>
            <tr>
                <th>Order</th>
                <th>Customer</th>
                <th>Total</th>
                <th>Payment &amp; Terminal ID</th>
                <th>Verify Payment</th>
                <th>Order Status</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $o): ?>
                <?php
                $payStat = $o['payment_status'] ?? 'Pending';
                $payClass = strtolower(str_replace(' ', '-', $payStat));
                ?>
                <tr>
                    <td>
                        <a class="text-link" href="order-details.php?id=<?= $o['id'] ?>"><strong><?= e(order_code($o['id'])) ?></strong></a>
                        <div class="muted" style="font-size: 11px; margin-top: 4px;"><?= e(date('d M Y, h:i A', strtotime($o['created_at']))) ?></div>
                        <div style="margin-top: 4px;"><a class="text-link" style="font-size: 11px;" href="../order-success.php?id=<?= $o['id'] ?>" target="_blank">Bill ↗</a></div>
                    </td>
                    <td>
                        <strong><?= e($o['customer_name']) ?></strong><br>
                        <?= e($o['phone']) ?><br>
                        <span class="muted" style="font-size: 11px;"><?= e($o['email']) ?></span>
                    </td>
                    <td><strong><?= money($o['total']) ?></strong></td>
                    <td>
                        <div><strong><?= e($o['payment_method']) ?></strong></div>
                        <?php if (!empty($o['payment_reference'])): ?>
                            <div style="margin: 4px 0;">
                                Terminal ID: <code class="orders-ref-code"><?= e($o['payment_reference']) ?></code>
                            </div>
                        <?php endif; ?>
                        <span class="status <?= e($payClass) ?>">
                            <?= e($payStat) ?>
                        </span>
                    </td>
                    <td>
                        <?php if ($o['payment_method'] !== 'Cash on Delivery' && $payStat === 'Pending Verification'): ?>
                            <div class="orders-action-group">
                                <form method="post">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action_type" value="verify_payment">
                                    <input type="hidden" name="payment_decision" value="Verified">
                                    <input type="hidden" name="id" value="<?= $o['id'] ?>">
                                    <button class="btn btn-small orders-approve-btn" type="submit">Approve &amp; Mail</button>
                                </form>
                                <form method="post">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action_type" value="verify_payment">
                                    <input type="hidden" name="payment_decision" value="Rejected">
                                    <input type="hidden" name="id" value="<?= $o['id'] ?>">
                                    <button class="btn btn-small btn-outline danger-btn" type="submit" data-confirm="Mark this payment reference as invalid/rejected?">Reject</button>
                                </form>
                            </div>
                        <?php elseif ($payStat === 'Verified'): ?>
                            <span class="orders-verified-note">✓ Verified &amp; Mailed</span>
                        <?php else: ?>
                            <span class="muted" style="font-size: 11px;">—</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <form class="inline-form" method="post">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="action_type" value="status">
                            <input type="hidden" name="id" value="<?= $o['id'] ?>">
                            <select name="status">
                                <?php foreach (['Pending', 'Confirmed', 'Processing', 'Shipped', 'Delivered', 'Cancelled'] as $statusOption): ?>
                                    <option value="<?= e($statusOption) ?>" <?= $o['status'] === $statusOption ? 'selected' : '' ?>><?= e($statusOption) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button class="btn btn-small" type="submit">Save</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?>
                <tr><td colspan="6" class="muted" style="text-align: center; padding: 20px;">No orders found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require '_footer.php'; ?>
