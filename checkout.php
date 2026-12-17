<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/config/payment.php';

require_login('Please log in or create an account before placing an order.');

if (!cart_products($pdo)) {
    flash('error', 'Your cart is empty.');
    redirect('cart.php');
}

ensure_orders_payment_columns($pdo);
$orderCols = table_columns_safe($pdo, 'orders');

$allowedMethods = ['Cash on Delivery', 'eSewa QR', 'Khalti QR', 'Fonepay / Bank QR'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $name = trim($_POST['customer_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    $paymentMethod = trim((string)($_POST['payment_method'] ?? 'Cash on Delivery'));
    $paymentRef = strtoupper(trim((string)($_POST['payment_reference'] ?? '')));

    $errors = [];
    if (strlen($name) < 2) $errors[] = 'Enter your full name.';
    if (!preg_match('/^[0-9+()\-\s]{7,20}$/', $phone)) $errors[] = 'Enter a valid phone number.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
    if (strlen($address) < 5) $errors[] = 'Enter your delivery address.';
    if (strlen($city) < 2) $errors[] = 'Enter your city.';
    if (!in_array($paymentMethod, $allowedMethods, true)) {
        $errors[] = 'Select a valid payment method.';
    }

    $isQr = ($paymentMethod !== 'Cash on Delivery');
    if ($isQr) {
        if (!preg_match('/^[A-Z0-9\-_]{4,40}$/', $paymentRef)) {
            $errors[] = 'Enter a valid Terminal / Transaction Reference ID (4–40 letters or numbers) after scanning the QR code.';
        }
    } else {
        $paymentRef = null;
    }

    if ($errors) {
        flash('error', implode(' ', $errors));
    } else {
        try {
            $pdo->beginTransaction();

            $cart = $_SESSION['cart'] ?? [];
            if (!$cart) {
                throw new Exception('Your cart is empty.');
            }

            $ids = array_values(array_map('intval', array_keys($cart)));
            $marks = implode(',', array_fill(0, count($ids), '?'));
            $s = $pdo->prepare("SELECT id, name, price, stock, is_active FROM products WHERE id IN ($marks) FOR UPDATE");
            $s->execute($ids);

            $products = [];
            foreach ($s->fetchAll() as $pr) {
                $products[$pr['id']] = $pr;
            }

            $total = 0;
            foreach ($cart as $pid => $qty) {
                $pid = (int)$pid;
                $qty = (int)$qty;
                if (!isset($products[$pid]) || !$products[$pid]['is_active']) {
                    throw new Exception('A product in your cart is no longer available.');
                }
                if ($qty < 1 || $qty > $products[$pid]['stock']) {
                    throw new Exception('Stock changed for ' . $products[$pid]['name'] . '. Please update your cart.');
                }
                $total += $products[$pid]['price'] * $qty;
            }

            $paymentStatus = $isQr ? 'Pending Verification' : 'Unpaid';

            $insertCols = ['user_id', 'customer_name', 'phone', 'email', 'delivery_address', 'city', 'notes', 'total'];
            $insertVals = [
                user()['id'] ?? null,
                $name,
                $phone,
                $email,
                $address,
                $city,
                $notes,
                $total,
            ];

            if (empty($orderCols) || in_array('payment_method', $orderCols, true)) {
                $insertCols[] = 'payment_method';
                $insertVals[] = $paymentMethod;
            }
            if (empty($orderCols) || in_array('payment_status', $orderCols, true)) {
                $insertCols[] = 'payment_status';
                $insertVals[] = $paymentStatus;
            }
            if (empty($orderCols) || in_array('payment_reference', $orderCols, true)) {
                $insertCols[] = 'payment_reference';
                $insertVals[] = $paymentRef;
            }

            $insertCols[] = 'status';
            $insertVals[] = 'Pending';

            $colListSql = implode(', ', $insertCols);
            $placeholdersSql = implode(', ', array_fill(0, count($insertCols), '?'));

            $s = $pdo->prepare("INSERT INTO orders({$colListSql}) VALUES({$placeholdersSql})");
            $s->execute($insertVals);
            $orderId = (int)$pdo->lastInsertId();

            $itemStmt = $pdo->prepare('INSERT INTO order_items(order_id, product_id, product_name, unit_price, quantity, line_total) VALUES(?, ?, ?, ?, ?, ?)');
            $stockStmt = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?');
            $orderedItems = [];

            foreach ($cart as $pid => $qty) {
                $pr = $products[(int)$pid];
                $line = $pr['price'] * (int)$qty;
                $itemStmt->execute([$orderId, $pr['id'], $pr['name'], $pr['price'], $qty, $line]);
                $stockStmt->execute([$qty, $pr['id'], $qty]);
                if ($stockStmt->rowCount() !== 1) {
                    throw new Exception('Stock changed while placing your order. Please retry.');
                }
                log_inventory($pdo, $pr['id'], -(int)$qty, 'Order placed', $orderId);
                $orderedItems[] = [
                    'product_name' => $pr['name'],
                    'unit_price'   => $pr['price'],
                    'quantity'     => (int)$qty,
                    'line_total'   => $line
                ];
            }

            $pdo->commit();

            if (function_exists('send_order_placed_email')) {
                send_order_placed_email([
                    'id'                => $orderId,
                    'customer_name'     => $name,
                    'phone'             => $phone,
                    'email'             => $email,
                    'delivery_address'  => $address,
                    'city'              => $city,
                    'total'             => $total,
                    'payment_method'    => $paymentMethod,
                    'payment_reference' => $paymentRef,
                ], $orderedItems);
            }

            unset($_SESSION['cart']);
            $_SESSION['last_order_id'] = $orderId;
            redirect('order-success.php?id=' . $orderId);
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($ex instanceof PDOException) {
                flash('error', 'Could not save the order: ' . $ex->getMessage());
            } else {
                flash('error', $ex->getMessage());
            }
        }
    }
}

$items = cart_products($pdo);
$total = array_sum(array_column($items, 'line_total'));
$selectedMethod = $_POST['payment_method'] ?? 'Cash on Delivery';
$pageTitle = 'Checkout';
require 'includes/header.php';
?>

<div class="container">
    <div class="page-heading">
        <span class="eyebrow">Step 2 of 2 · Secure Checkout</span>
        <h1>Delivery &amp; Payment.</h1>
        <p>Choose Cash on Delivery or scan our QR (eSewa, Khalti, Fonepay) and enter your Terminal / Reference ID.</p>
    </div>

    <div class="cart-layout">
        <form class="form-card" method="post" data-validate id="checkoutForm">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <h3 style="font: 22px Georgia, serif; margin: 0 0 16px;">1. Delivery Information</h3>
            <div class="form-grid">
                <div class="field">
                    <label for="customer_name">Full name *</label>
                    <input id="customer_name" name="customer_name" required minlength="2" value="<?= e($_POST['customer_name'] ?? (user()['name'] ?? '')) ?>">
                </div>
                <div class="field">
                    <label for="phone">Phone number *</label>
                    <input id="phone" name="phone" required pattern="[0-9+()\-\s]{7,20}" value="<?= e($_POST['phone'] ?? (user()['phone'] ?? '')) ?>">
                </div>
                <div class="field full">
                    <label for="email">Email address (for order receipt &amp; confirmation) *</label>
                    <input id="email" name="email" type="email" required value="<?= e($_POST['email'] ?? (user()['email'] ?? '')) ?>">
                </div>
                <div class="field full">
                    <label for="address">Delivery address *</label>
                    <textarea id="address" name="address" required minlength="5" placeholder="Tole, street, ward no., nearest landmark…"><?= e($_POST['address'] ?? '') ?></textarea>
                </div>
                <div class="field">
                    <label for="city">City *</label>
                    <input id="city" name="city" required value="<?= e($_POST['city'] ?? 'Hetauda') ?>">
                </div>
                <div class="field">
                    <label for="notes">Delivery notes (optional)</label>
                    <input id="notes" name="notes" placeholder="Preferred call time, floor, gate code…" value="<?= e($_POST['notes'] ?? '') ?>">
                </div>
            </div>

            <h3 style="font: 22px Georgia, serif; margin: 22px 0 12px;">2. Payment Method</h3>
            <div class="pay-method-grid" role="radiogroup" aria-label="Payment method">
                <label class="pay-option <?= $selectedMethod === 'Cash on Delivery' ? 'active' : '' ?>">
                    <input type="radio" name="payment_method" value="Cash on Delivery" <?= $selectedMethod === 'Cash on Delivery' ? 'checked' : '' ?>>
                    <span class="pay-badge cod">COD</span>
                    <div>
                        <strong>Cash on Delivery</strong>
                        <small>Pay in cash when furniture arrives</small>
                    </div>
                </label>

                <label class="pay-option <?= $selectedMethod === 'eSewa QR' ? 'active' : '' ?>">
                    <input type="radio" name="payment_method" value="eSewa QR" <?= $selectedMethod === 'eSewa QR' ? 'checked' : '' ?>>
                    <span class="pay-badge esewa">eSewa</span>
                    <div>
                        <strong>eSewa QR Pay</strong>
                        <small>Scan QR &amp; submit Terminal ID</small>
                    </div>
                </label>

                <label class="pay-option <?= $selectedMethod === 'Khalti QR' ? 'active' : '' ?>">
                    <input type="radio" name="payment_method" value="Khalti QR" <?= $selectedMethod === 'Khalti QR' ? 'checked' : '' ?>>
                    <span class="pay-badge khalti">Khalti</span>
                    <div>
                        <strong>Khalti QR Pay</strong>
                        <small>Scan QR &amp; submit Terminal ID</small>
                    </div>
                </label>

                <label class="pay-option <?= $selectedMethod === 'Fonepay / Bank QR' ? 'active' : '' ?>">
                    <input type="radio" name="payment_method" value="Fonepay / Bank QR" <?= $selectedMethod === 'Fonepay / Bank QR' ? 'checked' : '' ?>>
                    <span class="pay-badge bank">QR</span>
                    <div>
                        <strong>Fonepay / Bank QR</strong>
                        <small>Any mobile banking app QR</small>
                    </div>
                </label>
            </div>

            <div id="qrPaymentPanel" class="qr-panel <?= $selectedMethod === 'Cash on Delivery' ? 'is-hidden' : '' ?>">
                <?php foreach (PAYMENT_QR_CONFIG as $methodKey => $cfg): ?>
                    <div class="qr-card <?= $selectedMethod === $methodKey ? '' : 'is-hidden' ?>" data-qr-for="<?= e($methodKey) ?>">
                        <div class="qr-image-box">
                            <img src="<?= e($cfg['qr_image']) ?>" alt="<?= e($cfg['label']) ?>">
                        </div>
                        <div class="qr-instructions">
                            <span class="eyebrow" style="color: <?= e($cfg['badge_color']) ?>;"><?= e($cfg['label']) ?></span>
                            <h4>Pay Exactly <?= money($total) ?></h4>
                            <p class="muted" style="margin: 6px 0 10px; font-size: 13px;"><?= e($cfg['hint']) ?></p>
                            <div class="qr-meta">
                                <span><strong>Merchant:</strong> <?= e($cfg['account_name']) ?></span>
                                <span><strong>ID / Number:</strong> <?= e($cfg['account_id']) ?></span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>

                <div class="field" style="margin-top: 16px; margin-bottom: 0;">
                    <label for="payment_reference">Terminal ID / Transaction Reference Code *</label>
                    <input id="payment_reference"
                           name="payment_reference"
                           maxlength="40"
                           placeholder="e.g. 0A9B8C7D or TRM-482910"
                           value="<?= e($_POST['payment_reference'] ?? '') ?>"
                           style="text-transform: uppercase; font-family: monospace; letter-spacing: .08em;">
                    <small class="muted">Our admin team checks this Terminal ID against our bank/wallet statement and sends your payment confirmation email.</small>
                </div>
            </div>

            <button class="btn" type="submit" style="width: 100%; margin-top: 22px;">
                Place Order · <?= money($total) ?>
            </button>
        </form>

        <aside class="summary-card">
            <h2 style="font: 26px Georgia, serif; margin-top: 0;">Order Summary</h2>
            <?php foreach ($items as $it): ?>
                <div class="summary-line">
                    <span><?= e($it['name']) ?> × <?= $it['quantity'] ?></span>
                    <strong><?= money($it['line_total']) ?></strong>
                </div>
            <?php endforeach; ?>
            <div class="summary-line">
                <span>Delivery (Hetauda)</span>
                <span style="color: var(--sage); font-weight: 600;">Calculated / Free local</span>
            </div>
            <div class="summary-line summary-total">
                <span>Total Payable</span>
                <span><?= money($total) ?></span>
            </div>
            <div class="trust-box">
                <div>✓ Instant printed thermal receipt</div>
                <div>✓ Email confirmation to your inbox</div>
                <div>✓ Solid hardwood craftsmanship</div>
            </div>
        </aside>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
