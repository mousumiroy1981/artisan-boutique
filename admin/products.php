<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $name = trim($_POST['name'] ?? '');
        $catId = (int)($_POST['category_id'] ?? 1);
        $price = (float)($_POST['price'] ?? 0);
        $origPrice = !empty($_POST['original_price']) ? (float)$_POST['original_price'] : null;
        $stock = (int)($_POST['stock'] ?? 10);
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
    } elseif ($action === 'delete') {
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = :id");
        $stmt->execute([':id' => (int)($_POST['id'] ?? 0)]);
    }
    header('Location: /admin/products.php');
    exit;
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
            <h3 style="font-family:var(--serif); color:var(--forest); margin-bottom:14px;">Add New Product</h3>
            <form method="POST" style="display:grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap:14px;">
                <input type="hidden" name="action" value="create">
                <div class="form-group"><label>Product Name</label><input type="text" name="name" required></div>
                <div class="form-group">
                    <label>Category</label>
                    <select name="category_id">
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label>Sale Price (₹)</label><input type="number" step="1" name="price" required></div>
                <div class="form-group"><label>Original MRP (₹)</label><input type="number" step="1" name="original_price"></div>
                <div class="form-group"><label>Stock</label><input type="number" name="stock" value="15" required></div>
                <div class="form-group" style="grid-column: 1 / -1;"><label>Image URL</label><input type="text" name="image_url" required></div>
                <div class="form-group" style="grid-column: 1 / -1;"><label>Description</label><textarea name="description" rows="2" required></textarea></div>
                <div style="grid-column: 1 / -1; display:flex; justify-content:space-between; align-items:center;">
                    <label><input type="checkbox" name="is_featured" value="1"> Feature on Homepage</label>
                    <button type="submit" class="btn btn-primary">Save Product</button>
                </div>
            </form>
        </div>

        <table class="data-table">
            <thead><tr><th>ID</th><th>Name</th><th>Category</th><th>Sale Price</th><th>Stock</th><th>Action</th></tr></thead>
            <tbody>
                <?php foreach ($products as $p): ?>
                    <tr>
                        <td><?= (int)$p['id'] ?></td>
                        <td><?= e($p['name']) ?></td>
                        <td><?= e($p['category_name'] ?? '-') ?></td>
                        <td><?= formatPrice((float)$p['price']) ?></td>
                        <td><?= (int)$p['stock'] ?></td>
                        <td>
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
