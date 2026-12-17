<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'
    ]);
    session_start();
}

require_once __DIR__ . '/../config/database.php';

function e($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function money($n) {
    return 'Rs. ' . number_format((float)$n, 2);
}

function order_code($id) {
    return '#PR' . str_pad((string)(int)$id, 6, '0', STR_PAD_LEFT);
}

function redirect($url) {
    header('Location: ' . $url);
    exit;
}

function flash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function show_flash() {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        echo '<div class="alert ' . e($f['type']) . '">' . e($f['message']) . '</div>';
        unset($_SESSION['flash']);
    }
}

function csrf_token() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_check() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $t = $_POST['csrf_token'] ?? '';
        if (!is_string($t) || !hash_equals($_SESSION['csrf'] ?? '', $t)) {
            http_response_code(403);
            exit('Invalid form token. Refresh and try again.');
        }
    }
}

function safe_local_redirect($target, $fallback = 'index.php') {
    if (!is_string($target)) {
        return $fallback;
    }
    $target = trim($target);
    if ($target === '' || preg_match('#^(?:https?:)?//#i', $target) || str_contains($target, "\r") || str_contains($target, "\n")) {
        return $fallback;
    }
    if (!preg_match('/^[a-zA-Z0-9_\-\.\/\?=&%]+$/', $target)) {
        return $fallback;
    }
    return $target;
}

function require_login($message = 'Please log in to continue.') {
    if (empty($_SESSION['user'])) {
        $reqUri = basename($_SERVER['PHP_SELF'] ?? '');
        if (!empty($_SERVER['QUERY_STRING'])) {
            $reqUri .= '?' . $_SERVER['QUERY_STRING'];
        }
        if ($reqUri !== '' && !in_array(basename($_SERVER['PHP_SELF'] ?? ''), ['login.php', 'register.php', 'logout.php'], true)) {
            $_SESSION['redirect_after_login'] = safe_local_redirect($reqUri, 'index.php');
        }
        flash('error', $message);
        redirect('login.php');
    }
}

function require_admin() {
    if (empty($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'admin') {
        http_response_code(403);
        exit('Administrator access required.');
    }
}

function user() {
    return $_SESSION['user'] ?? null;
}

function categories($pdo) {
    return $pdo->query('SELECT id, name, slug FROM categories WHERE is_active = 1 ORDER BY name')->fetchAll();
}

function product_image($p) {
    return !empty($p['image'])
        ? $p['image']
        : 'https://images.unsplash.com/photo-1555041469-a586c61ea9bc?auto=format&fit=crop&w=900&q=80';
}

function cart_count() {
    $n = 0;
    foreach (($_SESSION['cart'] ?? []) as $q) {
        $n += (int)$q;
    }
    return $n;
}

function cart_products($pdo) {
    $cart = $_SESSION['cart'] ?? [];
    if (!$cart) return [];
    $ids = array_values(array_filter(array_map('intval', array_keys($cart))));
    if (!$ids) return [];
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $st = $pdo->prepare("SELECT p.*, c.name category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE p.id IN ($marks) AND p.is_active = 1");
    $st->execute($ids);
    $rows = $st->fetchAll();
    foreach ($rows as &$r) {
        $r['quantity'] = max(1, (int)($cart[$r['id']] ?? 1));
        $r['line_total'] = $r['price'] * $r['quantity'];
    }
    return $rows;
}

function log_inventory($pdo, $productId, $change, $reason, $ref = null) {
    $s = $pdo->prepare('INSERT INTO inventory_logs(product_id, change_qty, reason, reference_id, changed_by) VALUES(?, ?, ?, ?, ?)');
    $s->execute([$productId, $change, $reason, $ref, user()['id'] ?? null]);
}

function site_base_url() {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $scriptDir = dirname($_SERVER['SCRIPT_NAME'] ?? '/');
    $scriptDir = preg_replace('#/admin$#', '', str_replace('\\', '/', $scriptDir));
    $scriptDir = rtrim($scriptDir, '/');
    return $scheme . '://' . $host . $scriptDir;
}

function send_store_mail($to, $subject, $textBody) {
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    $host = preg_replace('/[^a-zA-Z0-9.-]/', '', parse_url(site_base_url(), PHP_URL_HOST) ?: 'prashfurniture.com');
    if ($host === '' || $host === 'localhost') {
        $host = 'prashfurniture.local';
    }
    $headers = "From: PRASH Furniture <orders@{$host}>\r\n"
             . "Reply-To: hello@prashfurniture.com\r\n"
             . "MIME-Version: 1.0\r\n"
             . "Content-Type: text/plain; charset=UTF-8\r\n";
    return @mail($to, $subject, $textBody, $headers);
}

function send_order_placed_email(array $order, array $items) {
    $code = order_code($order['id']);
    $lines = [];
    foreach ($items as $it) {
        $lines[] = sprintf(
            "- %s x %d = %s",
            $it['product_name'],
            (int)$it['quantity'],
            money($it['line_total'])
        );
    }
    $isQr = ($order['payment_method'] ?? 'Cash on Delivery') !== 'Cash on Delivery';
    $paymentLine = $isQr
        ? "Payment Method: {$order['payment_method']} (Terminal / Ref ID: " . ($order['payment_reference'] ?: 'Pending') . ")\nPayment Status: Pending Admin Verification"
        : "Payment Method: Cash on Delivery (Pay upon arrival)";

    $body = "Namaste {$order['customer_name']},\n\n"
          . "Thank you for shopping with PRASH Furniture! Your order {$code} has been received.\n\n"
          . "Order Summary:\n"
          . implode("\n", $lines) . "\n"
          . "----------------------------------------\n"
          . "Grand Total: " . money($order['total']) . "\n"
          . $paymentLine . "\n\n"
          . "Delivery Address:\n"
          . "{$order['delivery_address']}, {$order['city']}\n"
          . "Phone: {$order['phone']}\n\n"
          . ($isQr
              ? "Our team is verifying your QR payment reference. Once verified, you will receive a payment confirmation email and dispatch schedule.\n\n"
              : "Our team in Hetauda will call you shortly to confirm delivery timing.\n\n")
          . "Warm regards,\n"
          . "PRASH Furniture\n"
          . "Shantinagar, Hetauda-5, Nepal";

    return send_store_mail($order['email'], "Order Received {$code} - PRASH Furniture", $body);
}

function send_payment_verified_email(array $order) {
    $code = order_code($order['id']);
    $body = "Namaste {$order['customer_name']},\n\n"
          . "Great news! Your payment for order {$code} has been verified and confirmed by our accounts team.\n\n"
          . "Order Number: {$code}\n"
          . "Amount Paid: " . money($order['total']) . "\n"
          . "Payment Method: {$order['payment_method']}\n"
          . "Verified Terminal / Ref ID: " . ($order['payment_reference'] ?: 'Verified') . "\n"
          . "Order Status: {$order['status']}\n\n"
          . "We are preparing your furniture for delivery to {$order['delivery_address']}, {$order['city']}.\n\n"
          . "Thank you for choosing PRASH Furniture!\n"
          . "Shantinagar, Hetauda-5, Nepal";

    return send_store_mail($order['email'], "Payment Verified & Order Confirmed {$code} - PRASH Furniture", $body);
}

function send_order_confirmed_email(array $order) {
    $code = order_code($order['id']);
    $body = "Namaste {$order['customer_name']},\n\n"
          . "Your PRASH Furniture order {$code} is now CONFIRMED!\n\n"
          . "Order Total: " . money($order['total']) . "\n"
          . "Payment Method: {$order['payment_method']} ({$order['payment_status']})\n"
          . "Delivery To: {$order['delivery_address']}, {$order['city']}\n\n"
          . "Our workshop & delivery team in Hetauda will coordinate with you at {$order['phone']}.\n\n"
          . "Warm regards,\n"
          . "PRASH Furniture";

    return send_store_mail($order['email'], "Order Confirmed {$code} - PRASH Furniture", $body);
}
function table_columns_safe($pdo, $table) {
    static $cache = [];
    $key = strtolower($table);
    if (isset($cache[$key])) {
        return $cache[$key];
    }
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM `{$table}`");
        $cols = array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'Field');
        $cache[$key] = $cols;
        return $cols;
    } catch (Throwable $e) {
        return [];
    }
}

function ensure_orders_payment_columns($pdo) {
    $cols = table_columns_safe($pdo, 'orders');
    if (empty($cols)) {
        return;
    }
    if (!in_array('payment_method', $cols, true)) {
        try {
            $pdo->exec("ALTER TABLE orders ADD COLUMN payment_method VARCHAR(50) NOT NULL DEFAULT 'Cash on Delivery' AFTER total");
        } catch (Throwable $ignore) {}
    } else {
        try {
            $pdo->exec("ALTER TABLE orders MODIFY COLUMN payment_method VARCHAR(50) NOT NULL DEFAULT 'Cash on Delivery'");
        } catch (Throwable $ignore) {}
    }
    if (!in_array('payment_status', $cols, true)) {
        try {
            $pdo->exec("ALTER TABLE orders ADD COLUMN payment_status VARCHAR(40) NOT NULL DEFAULT 'Unpaid' AFTER payment_method");
        } catch (Throwable $ignore) {}
    } else {
        try {
            $pdo->exec("ALTER TABLE orders MODIFY COLUMN payment_status VARCHAR(40) NOT NULL DEFAULT 'Unpaid'");
        } catch (Throwable $ignore) {}
    }
    if (!in_array('payment_reference', $cols, true)) {
        try {
            $pdo->exec("ALTER TABLE orders ADD COLUMN payment_reference VARCHAR(60) NULL DEFAULT NULL AFTER payment_status");
        } catch (Throwable $ignore) {}
    }
    if (!in_array('payment_verified_at', $cols, true)) {
        try {
            $pdo->exec("ALTER TABLE orders ADD COLUMN payment_verified_at DATETIME NULL DEFAULT NULL AFTER payment_reference");
        } catch (Throwable $ignore) {}
    }
}
