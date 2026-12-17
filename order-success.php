<?php
require_once __DIR__ . '/includes/functions.php';
require_login('Please log in to view your order receipt.');

$id = (int)($_GET['id'] ?? 0);
$s = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
$s->execute([$id]);
$o = $s->fetch();

$canView = $o && (
    ((int)$o['user_id'] === (int)user()['id'])
    || ((user()['role'] ?? '') === 'admin')
);

if (!$canView) {
    http_response_code(404);
    exit('Order not found.');
}

$justPlaced = (!empty($_SESSION['last_order_id']) && $_SESSION['last_order_id'] === $id);
unset($_SESSION['last_order_id']);

$itStmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
$itStmt->execute([$id]);
$items = $itStmt->fetchAll();

$code = order_code($id);
$isQr = ($o['payment_method'] !== 'Cash on Delivery');
$pageTitle = 'Order Receipt ' . $code;
require 'includes/header.php';
?>

<div class="container" style="padding: 40px 0 70px;">
    <div class="receipt-experience">
        <div class="receipt-status-banner">
            <span class="eyebrow"><?= $justPlaced ? 'Order & Receipt Generated' : 'Official Store Receipt' ?></span>
            <h1><?= $justPlaced ? 'Thank you, ' . e($o['customer_name']) . '.' : 'Order ' . e($code) ?></h1>
            <p class="muted">
                <?php if ($isQr): ?>
                    Your order <strong><?= e($code) ?></strong> is recorded with <strong><?= e($o['payment_method']) ?></strong>
                    (Terminal ID: <code><?= e($o['payment_reference'] ?? '—') ?></code>).
                    <?php if ($o['payment_status'] === 'Verified'): ?>
                        Your payment is <strong>Verified</strong>!
                    <?php else: ?>
                        Our admin will verify your Terminal ID shortly and email your payment confirmation to <strong><?= e($o['email']) ?></strong>.
                    <?php endif; ?>
                <?php else: ?>
                    Your order <strong><?= e($code) ?></strong> is confirmed for <strong>Cash on Delivery</strong>.
                    A confirmation email has been sent to <strong><?= e($o['email']) ?></strong>.
                <?php endif; ?>
            </p>
            <div class="receipt-actions no-print">
                <button type="button" class="btn" onclick="window.print()">Print Paper Bill</button>
                <?php if (user()): ?>
                    <a class="btn btn-outline" href="order-details.php?id=<?= $id ?>">Order Details</a>
                <?php else: ?>
                    <a class="btn btn-outline" href="shop.php">Continue Shopping</a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Realistic POS Thermal Receipt Printer -->
        <div class="pos-printer-stage">
            <div class="pos-printer-head no-print" aria-hidden="true">
                <div class="pos-printer-top">
                    <span class="pos-brand-label">PRASH POS-80 THERMAL</span>
                    <span class="pos-led-group">
                        <i class="pos-led power"></i>
                        <i class="pos-led feed" id="printerFeedLed"></i>
                    </span>
                </div>
                <div class="pos-paper-slot"></div>
            </div>

            <div class="thermal-paper-wrap" id="thermalPaperWrap">
                <article class="thermal-bill" id="printableBill">
                    <div class="bill-serrated-top"></div>

                    <div class="bill-header">
                        <div class="bill-logo">PRASH FURNITURE</div>
                        <div class="bill-sub">A Unit of Hamro Kastha Udhyog</div>
                        <div class="bill-sub">Shantinagar, Hetauda-5, Makawanpur</div>
                        <div class="bill-sub">Phone: +977-98XXXXXXXX | PAN: 60XXXXXXX</div>
                    </div>

                    <div class="bill-divider">========================================</div>
                    <div class="bill-title">TAX / ORDER RECEIPT</div>
                    <div class="bill-divider">========================================</div>

                    <div class="bill-meta">
                        <div><span>BILL NO:</span> <strong><?= e($code) ?></strong></div>
                        <div><span>DATE:</span> <span><?= e(date('Y-m-d h:i A', strtotime($o['created_at']))) ?></span></div>
                        <div><span>CUSTOMER:</span> <span><?= e($o['customer_name']) ?></span></div>
                        <div><span>PHONE:</span> <span><?= e($o['phone']) ?></span></div>
                        <div><span>ADDRESS:</span> <span><?= e($o['delivery_address']) ?>, <?= e($o['city']) ?></span></div>
                        <div><span>PAYMENT:</span> <strong><?= e(strtoupper($o['payment_method'])) ?></strong></div>
                        <?php if ($isQr): ?>
                            <div><span>TERM/REF ID:</span> <strong><?= e($o['payment_reference'] ?: 'PENDING') ?></strong></div>
                            <div><span>PAY STATUS:</span> <strong><?= e(strtoupper($o['payment_status'])) ?></strong></div>
                        <?php endif; ?>
                        <div><span>ORDER STATUS:</span> <strong><?= e(strtoupper($o['status'])) ?></strong></div>
                    </div>

                    <div class="bill-divider">----------------------------------------</div>

                    <table class="bill-items">
                        <thead>
                            <tr>
                                <th>ITEM DESCRIPTION</th>
                                <th class="r">QTY</th>
                                <th class="r">RATE</th>
                                <th class="r">AMT</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $it): ?>
                                <tr>
                                    <td><?= e($it['product_name']) ?></td>
                                    <td class="r"><?= (int)$it['quantity'] ?></td>
                                    <td class="r"><?= number_format((float)$it['unit_price'], 0) ?></td>
                                    <td class="r"><?= number_format((float)$it['line_total'], 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <div class="bill-divider">----------------------------------------</div>

                    <div class="bill-totals">
                        <div><span>SUBTOTAL</span><span>Rs. <?= number_format((float)$o['total'], 2) ?></span></div>
                        <div><span>DELIVERY CHARGE</span><span>Rs. 0.00</span></div>
                        <div class="bill-grand"><span>GRAND TOTAL</span><span>Rs. <?= number_format((float)$o['total'], 2) ?></span></div>
                    </div>

                    <div class="bill-divider">========================================</div>

                    <div class="bill-barcode" aria-hidden="true">
                        <div class="barcode-bars"></div>
                        <div class="barcode-text"><?= e(str_replace('#', '', $code)) ?>-<?= date('Ymd', strtotime($o['created_at'])) ?></div>
                    </div>

                    <div class="bill-footer">
                        <p>Thank you for choosing PRASH Furniture!</p>
                        <p>Keep this slip for delivery &amp; warranty verification.</p>
                        <p>** COMPUTER GENERATED RECEIPT **</p>
                    </div>

                    <div class="bill-serrated-bottom"></div>
                </article>
            </div>
        </div>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
