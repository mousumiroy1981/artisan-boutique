<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

// Categories linked from the top menu in includes/header.php
const MENU_CATEGORY_SLUGS = ['handmade-decor', 'diy-kits', 'handmade-gifts'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $slug = slugify(trim($_POST['slug'] ?? '') !== '' ? $_POST['slug'] : $name);
    $imageUrl = trim($_POST['image_url'] ?? '');
    $description = trim($_POST['description'] ?? '');

    try {
        if ($action === 'create' || $action === 'update') {
            if ($name === '') {
                throw new RuntimeException('Please enter a category name.');
            }
            $dupe = $pdo->prepare("SELECT id FROM categories WHERE slug = :slug AND id <> :id");
            $dupe->execute([':slug' => $slug, ':id' => $id]);
            if ($dupe->fetch()) {
                throw new RuntimeException("Another category already uses the web address \"{$slug}\". Please choose a different name or slug.");
            }
        }

        if ($action === 'create') {
            $pdo->prepare("INSERT INTO categories (name, slug, image_url, description) VALUES (:name, :slug, :img, :descr)")
                ->execute([':name' => $name, ':slug' => $slug, ':img' => $imageUrl, ':descr' => $description]);
            setFlash("Category \"{$name}\" added.");
        } elseif ($action === 'update') {
            $pdo->prepare("UPDATE categories SET name = :name, slug = :slug, image_url = :img, description = :descr WHERE id = :id")
                ->execute([':name' => $name, ':slug' => $slug, ':img' => $imageUrl, ':descr' => $description, ':id' => $id]);
            setFlash("Category \"{$name}\" updated.");
        } elseif ($action === 'delete') {
            $count = $pdo->prepare("SELECT COUNT(*) FROM products WHERE category_id = :id");
            $count->execute([':id' => $id]);
            $productCount = (int)$count->fetchColumn();
            // Products are kept; the database sets their category to none
            $pdo->prepare("DELETE FROM categories WHERE id = :id")->execute([':id' => $id]);
            setFlash($productCount > 0
                ? "Category deleted. Its {$productCount} product(s) now have no category; assign them a new one in Manage Products."
                : 'Category deleted.');
        }
    } catch (PDOException $e) {
        error_log('Admin category error: ' . $e->getMessage());
        setFlash('Could not save the category. Please try again.', 'error');
    } catch (RuntimeException $e) {
        setFlash($e->getMessage(), 'error');
        $back = $action === 'update' ? '?edit=' . $id : '';
        header('Location: /admin/categories.php' . $back);
        exit;
    }
    header('Location: /admin/categories.php');
    exit;
}

$editCategory = null;
if (isset($_GET['edit'])) {
    $editStmt = $pdo->prepare("SELECT * FROM categories WHERE id = :id");
    $editStmt->execute([':id' => (int)$_GET['edit']]);
    $editCategory = $editStmt->fetch() ?: null;
}

$pageTitle = 'Manage Categories | Admin';
require_once __DIR__ . '/../includes/header.php';

$categories = $pdo->query("
    SELECT c.*, COUNT(p.id) AS product_count
    FROM categories c LEFT JOIN products p ON p.category_id = c.id
    GROUP BY c.id, c.name, c.slug, c.image_url, c.description
    ORDER BY c.id
")->fetchAll();
?>
<section class="section">
    <div class="container">
        <div class="section-header-row">
            <h2>Manage Categories</h2>
            <a href="/admin/index.php" class="btn btn-outline">&larr; Dashboard</a>
        </div>
        <?php renderFlash(); ?>

        <div class="form-card" style="max-width:none; margin-bottom:36px;">
            <h3 style="font-family:var(--serif); color:var(--forest); margin-bottom:14px;">
                <?= $editCategory ? 'Edit Category: ' . e($editCategory['name']) : 'Add New Category' ?>
            </h3>
            <form method="POST" style="display:grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap:14px;">
                <input type="hidden" name="action" value="<?= $editCategory ? 'update' : 'create' ?>">
                <?php if ($editCategory): ?>
                    <input type="hidden" name="id" value="<?= (int)$editCategory['id'] ?>">
                <?php endif; ?>
                <div class="form-group">
                    <label>Category Name</label>
                    <input type="text" name="name" value="<?= e($editCategory['name'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Web address (slug) — leave empty to make it from the name</label>
                    <input type="text" name="slug" value="<?= e($editCategory['slug'] ?? '') ?>" placeholder="e.g. wall-art">
                </div>
                <div class="form-group" style="grid-column: 1 / -1;">
                    <label>Image URL (e.g. /assets/images/wall-art.jpg or https://…)</label>
                    <input type="text" name="image_url" value="<?= e($editCategory['image_url'] ?? '') ?>">
                </div>
                <div class="form-group" style="grid-column: 1 / -1;">
                    <label>Description</label>
                    <textarea name="description" rows="2"><?= e($editCategory['description'] ?? '') ?></textarea>
                </div>
                <?php if ($editCategory && in_array($editCategory['slug'], MENU_CATEGORY_SLUGS, true)): ?>
                    <p style="grid-column: 1 / -1; color:#b5651d; font-size:0.85rem;">
                        This category is linked from the top menu. If you change its slug, tell your developer so the menu link can be updated.
                    </p>
                <?php endif; ?>
                <div style="grid-column: 1 / -1; display:flex; justify-content:flex-end; gap:10px;">
                    <?php if ($editCategory): ?>
                        <a href="/admin/categories.php" class="btn btn-outline">Cancel</a>
                    <?php endif; ?>
                    <button type="submit" class="btn btn-primary"><?= $editCategory ? 'Update Category' : 'Save Category' ?></button>
                </div>
            </form>
        </div>

        <table class="data-table">
            <thead><tr><th>Image</th><th>Name</th><th>Slug</th><th>Products</th><th>Actions</th></tr></thead>
            <tbody>
                <?php foreach ($categories as $c):
                    $cid = (int)$c['id'];
                    $pc = (int)$c['product_count'];
                    $confirmText = $pc > 0
                        ? "Delete this category? Its {$pc} product(s) will be kept but will have no category."
                        : 'Delete this category?';
                ?>
                    <tr>
                        <td>
                            <?php if (!empty($c['image_url'])): ?>
                                <img src="<?= e($c['image_url']) ?>" alt="" style="width:56px; height:40px; object-fit:cover; border-radius:6px;">
                            <?php endif; ?>
                        </td>
                        <td>
                            <strong><?= e($c['name']) ?></strong>
                            <?php if (in_array($c['slug'], MENU_CATEGORY_SLUGS, true)): ?>
                                <br><small style="color:var(--muted);">In top menu</small>
                            <?php endif; ?>
                        </td>
                        <td><a href="/shop.php?category=<?= e($c['slug']) ?>" style="text-decoration:underline;"><?= e($c['slug']) ?></a></td>
                        <td><?= $pc ?></td>
                        <td style="display:flex; gap:8px;">
                            <a href="/admin/categories.php?edit=<?= $cid ?>" class="btn btn-outline btn-sm">Edit</a>
                            <form method="POST" onsubmit="return confirm(<?= e(json_encode($confirmText)) ?>);">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $cid ?>">
                                <button type="submit" class="btn btn-outline btn-sm">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
