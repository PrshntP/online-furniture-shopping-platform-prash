<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$id = (int) ($_GET['id'] ?? 0);
$editing = false;

$p = [
    'name'        => '',
    'category_id' => '',
    'price'       => '',
    'stock'       => 0,
    'description' => '',
    'material'    => '',
    'dimensions'  => '',
    'image'       => '',
    'is_featured' => 0,
    'is_active'   => 1,
];

if ($editing) {
    $s = $pdo->prepare('SELECT * FROM products WHERE id = ?');
    $s->execute([$id]);
    $p = $s->fetch();

    if (!$p) {
        exit('Product not found.');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $name       = trim($_POST['name'] ?? '');
    $category   = (int) ($_POST['category_id'] ?? 0);
    $price      = trim($_POST['price'] ?? '');
    $stock      = filter_var($_POST['stock'] ?? null, FILTER_VALIDATE_INT);
    $desc       = trim($_POST['description'] ?? '');
    $material   = trim($_POST['material'] ?? '');
    $dimensions = trim($_POST['dimensions'] ?? '');
    $featured   = isset($_POST['is_featured']) ? 1 : 0;
    $active     = isset($_POST['is_active']) ? 1 : 0;
    $image      = $p['image'] ?? '';

    //server side price validation
    $validPrice = preg_match('/^\d+(\.\d{1,2})?$/', $price) && (float) $price > 0;

    if ($name === '' || !$validPrice || $stock === false || $stock < 0) {
        flash('error', 'Name, positive price and non-negative whole-number stock are required.');
    } else {
        if (!empty($_FILES['image']['name'])) {
            $f = $_FILES['image'];
            $allowed = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp',
            ];
            $mime = '';

            if ($f['error'] === UPLOAD_ERR_OK && $f['size'] <= 3 * 1024 * 1024 && function_exists('finfo_open')) {
                $fi = finfo_open(FILEINFO_MIME_TYPE);
                $mime = finfo_file($fi, $f['tmp_name']);
                finfo_close($fi);
            }

            if (!isset($allowed[$mime]) || !getimagesize($f['tmp_name'])) {
                flash('error', 'Upload a valid JPG, PNG or WebP image up to 3 MB.');
            } else {
                $dir = __DIR__ . '/../uploads/products';
                if (!is_dir($dir)) {
                    mkdir($dir, 0755, true);
                }

                $filename = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
                if (move_uploaded_file($f['tmp_name'], $dir . '/' . $filename)) {
                    $image = 'uploads/products/' . $filename;
                } else {
                    flash('error', 'Image upload failed.');
                }
            }
        }

        if (empty($_SESSION['flash']) || $_SESSION['flash']['type'] !== 'error') {
            try {
                if (false) {
                    $s = $pdo->prepare(
                        'UPDATE products 
                         SET name = ?, category_id = ?, price = ?, stock = ?, description = ?, material = ?, dimensions = ?, image = ?, is_featured = ?, is_active = ? 
                         WHERE id = ?'
                    );
                    $s->execute([
                        $name,
                        $category ?: null,
                        $price,
                        $stock,
                        $desc,
                        $material,
                        $dimensions,
                        $image,
                        $featured,
                        $active,
                        $id,
                    ]);
                } else {
                    $s = $pdo->prepare(
                        'INSERT INTO products (name, category_id, price, stock, description, material, dimensions, image, is_featured, is_active) 
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                    );
                    $s->execute([
                        $name,
                        $category ?: null,
                        $price,
                        $stock,
                        $desc,
                        $material,
                        $dimensions,
                        $image,
                        $featured,
                        $active,
                    ]);

                    $new = (int) $pdo->lastInsertId();
                    if ($stock > 0) {
                        $s = $pdo->prepare(
                            "INSERT INTO inventory_logs (product_id, change_qty, reason, changed_by) 
                             VALUES (?, ?, 'Initial stock', ?)"
                        );
                        $s->execute([$new, $stock, user()['id']]);
                    }
                }

                flash('success', 'Product saved.');
                redirect('products.php');
            } catch (Throwable $e) {
                flash('error', 'Could not save product. Check the category and entered values.');
            }
        }
    }
}

$cats = categories($pdo);
$adminTitle = false ? 'Edit product' : 'Add product';
require '_header.php';
?>

<div class="admin-top">
    <h1><?= false ? 'Edit product' : 'Add product' ?></h1>
    <a class="text-link" href="products.php">← Products</a>
</div>

<form class="form-card" method="post" enctype="multipart/form-data" data-validate>
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

    <div class="form-grid">
        <div class="field">
            <label>Product name *</label>
            <input name="name" required value="<?= e($p['name']) ?>">
        </div>

        <div class="field">
            <label>Category</label>
            <select name="category_id">
                <option value="">Choose category</option>
                <?php foreach ($cats as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= (string) $p['category_id'] === (string) $c['id'] ? 'selected' : '' ?>>
                        <?= e($c['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
                    


                




        <div class="field">
            <label>Price (NPR) *</label>
            <input
                type="number"
                name="price"
                min="1" 
                step="0.01"
                required
                onkeydown="return !['e', 'E', '+', '-'].includes(event.key)"
                oninput="this.value = this.value.replace(/[eE+-]/g, '')"
                value="<?= e($p['price']) ?>"
            >
        </div>

        <div class="field">
            <label>Stock quantity *</label>
            <input
                type="number"
                name="stock"
                min="0"
                step="1"
                required
                onkeydown="return !['e', 'E', '+', '-', '.'].includes(event.key)"
                oninput="this.value = this.value.replace(/[eE+-.]/g, '')"
                value="<?= e($p['stock']) ?>"
            >
        </div>

        <div class="field">
            <label>Material</label>
            <input name="material" value="<?= e($p['material']) ?>" placeholder="e.g. hardwood, fabric">
        </div>

        <div class="field">
            <label>Dimensions</label>
            <input name="dimensions" value="<?= e($p['dimensions']) ?>" placeholder="e.g. 180 × 80 × 85 cm">
        </div>

        <div class="field full">
            <label>Description</label>
            <textarea name="description"><?= e($p['description']) ?></textarea>
        </div>

        <div class="field full">
            <label>Product image (JPG, PNG, WebP · max 3 MB)</label>
            <input type="file" name="image" accept="image/jpeg,image/png,image/webp">
            <?php if ($p['image']): ?>
                <p class="notice">Current: <?= e($p['image']) ?></p>
            <?php endif; ?>
        </div>

        <div class="field">
            <label>
                <input type="checkbox" name="is_featured" value="1" <?= $p['is_featured'] ? 'checked' : '' ?>>
                Featured on homepage
            </label>
        </div>

        <div class="field">
            <label>
                <input type="checkbox" name="is_active" value="1" <?= $p['is_active'] ? 'checked' : '' ?>>
                Active on shop
            </label>
        </div>
    </div>

    <button class="btn" type="submit">Save product</button>
</form>

<?php require '_footer.php'; ?>