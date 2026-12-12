<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $name = trim($_POST['name'] ?? '');
        $catId = (int)($_POST['category_id'] ?? 0) ?: null;
        $price = (float)($_POST['price'] ?? 0);
        $origPrice = !empty($_POST['original_price']) ? (float)$_POST['original_price'] : null;
        $stock = max(0, (int)($_POST['stock'] ?? 10));
        $imageUrl = trim($_POST['image_url'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $featured = isset($_POST['is_featured']) ? 1 : 0;
        $slug = slugify($name) . '-' . rand(100, 999);

        $stmt = $pdo->prepare("
            INSERT INTO products (category_id, name, slug, description, price, original_price, stock, image_url, is_featured)
            VALUES (:cat, :name, :slug, :desc, :price, :orig, :stock, :img, :feat)
        ");
        $stmt->execute([
            ':cat' => $catId, ':name' => $name, ':slug' => $slug, ':desc' => $desc,
            ':price' => $price, ':orig' => $origPrice, ':stock' => $stock,
            ':img' => $imageUrl, ':feat' => $featured
        ]);
    } elseif ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $catId = (int)($_POST['category_id'] ?? 0) ?: null;
        $price = (float)($_POST['price'] ?? 0);
        $origPrice = !empty($_POST['original_price']) ? (float)$_POST['original_price'] : null;
        $stock = max(0, (int)($_POST['stock'] ?? 0));
        $imageUrl = trim($_POST['image_url'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $featured = isset($_POST['is_featured']) ? 1 : 0;

        $stmt = $pdo->prepare("
            UPDATE products
            SET category_id = :cat, name = :name, description = :desc,
                price = :price, original_price = :orig, stock = :stock,
                image_url = :img, is_featured = :feat
            WHERE id = :id
        ");
        $stmt->execute([
            ':cat' => $catId, ':name' => $name, ':desc' => $desc,
            ':price' => $price, ':orig' => $origPrice, ':stock' => $stock,
            ':img' => $imageUrl, ':feat' => $featured, ':id' => $id
        ]);
    } elseif ($action === 'delete') {
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = :id");
        $stmt->execute([':id' => (int)($_POST['id'] ?? 0)]);
    }
    header('Location: /admin/products.php');
    exit;
}

$editProduct = null;
if (isset($_GET['edit'])) {
    $editStmt = $pdo->prepare("SELECT * FROM products WHERE id = :id");
    $editStmt->execute([':id' => (int)$_GET['edit']]);
    $editProduct = $editStmt->fetch();
}

$pageTitle = 'Manage Products | Admin';
require_once __DIR__ . '/../includes/header.php';

$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$products = $pdo->query("SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.id DESC")->fetchAll();
?>
<section class="section">
    <div class="container">
        <div class="section-header-row">
            <h2>Manage Products</h2>
            <a href="/admin/index.php" class="btn btn-outline">&larr; Dashboard</a>
        </div>

        <div class="form-card" style="max-width:none; margin-bottom:36px;">
            <h3 style="font-family:var(--serif); color:var(--forest); margin-bottom:14px;">
                <?= $editProduct ? 'Edit Product #' . (int)$editProduct['id'] : 'Add New Product' ?>
            </h3>
            <form method="POST" style="display:grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap:14px;">
                <input type="hidden" name="action" value="<?= $editProduct ? 'update' : 'create' ?>">
                <?php if ($editProduct): ?>
                    <input type="hidden" name="id" value="<?= (int)$editProduct['id'] ?>">
                <?php endif; ?>

                <div class="form-group">
                    <label>Product Name</label>
                    <input type="text" name="name" value="<?= e($editProduct['name'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Category</label>
                    <select name="category_id">
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= (int)$c['id'] ?>" <?= ($editProduct && (int)$editProduct['category_id'] === (int)$c['id']) ? 'selected' : '' ?>>
                                <?= e($c['name']) ?>
                            </option>
                        <?php endforeach; ?>
                        <option value="0" <?= ($editProduct && $editProduct['category_id'] === null) ? 'selected' : '' ?>>— No category —</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Sale Price (₹)</label>
                    <input type="number" step="1" name="price" value="<?= $editProduct ? (int)$editProduct['price'] : '' ?>" required>
                </div>
                <div class="form-group">
                    <label>Original MRP (₹)</label>
                    <input type="number" step="1" name="original_price" value="<?= ($editProduct && $editProduct['original_price']) ? (int)$editProduct['original_price'] : '' ?>">
                </div>
                <div class="form-group">
                    <label>Stock (0 = Out of Stock)</label>
                    <input type="number" min="0" name="stock" value="<?= $editProduct ? (int)$editProduct['stock'] : 15 ?>" required>
                </div>
                <div class="form-group" style="grid-column: 1 / -1;">
                    <label>Image URL</label>
                    <input type="text" name="image_url" value="<?= e($editProduct['image_url'] ?? '') ?>" required>
                </div>
                <div class="form-group" style="grid-column: 1 / -1;">
                    <label>Description</label>
                    <textarea name="description" rows="2" required><?= e($editProduct['description'] ?? '') ?></textarea>
                </div>
                <div style="grid-column: 1 / -1; display:flex; justify-content:space-between; align-items:center; gap:10px;">
                    <label>
                        <input type="checkbox" name="is_featured" value="1" <?= ($editProduct && (int)$editProduct['is_featured'] === 1) ? 'checked' : '' ?>>
                        Feature on Homepage
                    </label>
                    <div style="display:flex; gap:10px;">
                        <?php if ($editProduct): ?>
                            <a href="/admin/products.php" class="btn btn-outline">Cancel</a>
                        <?php endif; ?>
                        <button type="submit" class="btn btn-primary"><?= $editProduct ? 'Update Product' : 'Save Product' ?></button>
                    </div>
                </div>
            </form>
        </div>

        <table class="data-table">
            <thead><tr><th>ID</th><th>Name</th><th>Category</th><th>Sale Price</th><th>Stock</th><th>Actions</th></tr></thead>
            <tbody>
                <?php foreach ($products as $p): $st = (int)$p['stock']; ?>
                    <tr>
                        <td><?= (int)$p['id'] ?></td>
                        <td><?= e($p['name']) ?></td>
                        <td><?= e($p['category_name'] ?? '-') ?></td>
                        <td><?= formatPrice((float)$p['price']) ?></td>
                        <td>
                            <?php if ($st <= 0): ?>
                                <span style="color:#8b2635; font-weight:600;">0 (Out of Stock)</span>
                            <?php else: ?>
                                <?= $st ?>
                            <?php endif; ?>
                        </td>
                        <td style="display:flex; gap:8px;">
                            <a href="/admin/products.php?edit=<?= (int)$p['id'] ?>" class="btn btn-outline" style="padding:5px 10px;">Edit</a>
                            <form method="POST" onsubmit="return confirm('Delete product?');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                                <button type="submit" class="btn btn-outline" style="padding:5px 10px;">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
