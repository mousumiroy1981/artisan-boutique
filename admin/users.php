<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$myId = currentUserId();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $targetId = (int)($_POST['user_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    try {
        if (!verifyCsrf()) {
            throw new RuntimeException('Your session expired. Please try again.');
        }
        if ($targetId === $myId) {
            throw new RuntimeException('You cannot change your own role. Ask another admin to do it.');
        }
        $stmt = $pdo->prepare("SELECT full_name, role FROM profiles WHERE id = :id");
        $stmt->execute([':id' => $targetId]);
        $target = $stmt->fetch();
        if (!$target) {
            throw new RuntimeException('User not found.');
        }

        if ($action === 'make_admin') {
            $pdo->prepare("UPDATE profiles SET role = 'admin' WHERE id = :id")->execute([':id' => $targetId]);
            setFlash("{$target['full_name']} is now an admin. They will see the Admin button on their next page load.");
        } elseif ($action === 'remove_admin') {
            $admins = (int)$pdo->query("SELECT COUNT(*) FROM profiles WHERE role = 'admin'")->fetchColumn();
            if ($admins <= 1) {
                throw new RuntimeException('The site must keep at least one admin.');
            }
            $pdo->prepare("UPDATE profiles SET role = 'customer' WHERE id = :id")->execute([':id' => $targetId]);
            setFlash("{$target['full_name']} is no longer an admin. Their admin access ended immediately.");
        } else {
            throw new RuntimeException('Unknown action.');
        }
    } catch (PDOException $e) {
        error_log('Admin users error: ' . $e->getMessage());
        setFlash('Could not update the user. Please try again.', 'error');
    } catch (RuntimeException $e) {
        setFlash($e->getMessage(), 'error');
    }
    header('Location: /admin/users.php');
    exit;
}

$pageTitle = 'Manage Users | Admin';
require_once __DIR__ . '/../includes/header.php';

$users = $pdo->query("
    SELECT p.id, p.full_name, p.email, p.role, p.created_at, COUNT(o.id) AS order_count
    FROM profiles p LEFT JOIN orders o ON o.user_id = p.id
    GROUP BY p.id, p.full_name, p.email, p.role, p.created_at
    ORDER BY (p.role = 'admin') DESC, p.created_at DESC
")->fetchAll();
$adminCount = count(array_filter($users, fn($u) => $u['role'] === 'admin'));
?>
<section class="section">
    <div class="container">
        <div class="section-header-row">
            <div>
                <h2>Manage Users</h2>
                <p style="color:var(--muted);"><?= count($users) ?> accounts · <?= $adminCount ?> admin<?= $adminCount === 1 ? '' : 's' ?></p>
            </div>
            <a href="/admin/index.php" class="btn btn-outline">&larr; Dashboard</a>
        </div>
        <?php renderFlash(); ?>
        <p style="color:var(--muted); font-size:0.88rem; margin-bottom:14px;">
            To add an admin, ask the person to register on the site first, then click <strong>Make admin</strong> next to their account.
        </p>

        <table class="data-table">
            <thead><tr><th>Name</th><th>Email</th><th>Joined</th><th>Orders</th><th>Role</th><th></th></tr></thead>
            <tbody>
                <?php foreach ($users as $u):
                    $uid = (int)$u['id'];
                    $isAdminUser = $u['role'] === 'admin';
                    $isMe = $uid === $myId;
                ?>
                    <tr>
                        <td><strong><?= e($u['full_name']) ?></strong><?= $isMe ? ' <small style="color:var(--muted);">(you)</small>' : '' ?></td>
                        <td><?= e($u['email']) ?></td>
                        <td><?= date('M j, Y', strtotime($u['created_at'])) ?></td>
                        <td><?= (int)$u['order_count'] ?></td>
                        <td>
                            <?php if ($isAdminUser): ?>
                                <span style="color:var(--amber); font-weight:700;">Admin</span>
                            <?php else: ?>
                                Customer
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($isMe): ?>
                                <small style="color:var(--muted);">—</small>
                            <?php elseif ($isAdminUser): ?>
                                <?php if ($adminCount > 1): ?>
                                    <form method="POST" onsubmit="return confirm(<?= e(json_encode('Remove admin rights from ' . $u['full_name'] . '?')) ?>);">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="remove_admin">
                                        <input type="hidden" name="user_id" value="<?= $uid ?>">
                                        <button type="submit" class="btn btn-outline btn-sm">Remove admin</button>
                                    </form>
                                <?php endif; ?>
                            <?php else: ?>
                                <form method="POST" onsubmit="return confirm(<?= e(json_encode('Make ' . $u['full_name'] . ' (' . $u['email'] . ') an admin? They will be able to manage products, orders, categories and users.')) ?>);">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="make_admin">
                                    <input type="hidden" name="user_id" value="<?= $uid ?>">
                                    <button type="submit" class="btn btn-primary btn-sm">Make admin</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
