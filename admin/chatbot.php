<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $stmt = $pdo->prepare("INSERT INTO chatbot_faq (keyword, question, answer) VALUES (:kw, :q, :a)");
        $stmt->execute([
            ':kw' => strtolower(trim($_POST['keyword'] ?? '')),
            ':q' => trim($_POST['question'] ?? ''),
            ':a' => trim($_POST['answer'] ?? '')
        ]);
    } elseif ($action === 'delete') {
        $stmt = $pdo->prepare("DELETE FROM chatbot_faq WHERE id = :id");
        $stmt->execute([':id' => (int)($_POST['id'] ?? 0)]);
    }
    header('Location: /admin/chatbot.php');
    exit;
}

$pageTitle = 'Manage Chatbot FAQs | Admin';
require_once __DIR__ . '/../includes/header.php';
$faqs = $pdo->query("SELECT * FROM chatbot_faq ORDER BY id DESC")->fetchAll();
?>
<section class="section">
    <div class="container">
        <div class="section-header-row">
            <h2>Manage Chatbot FAQs</h2>
            <a href="/admin/index.php" class="btn btn-outline">&larr; Dashboard</a>
        </div>
        <div class="form-card" style="max-width:none; margin-bottom:36px;">
            <form method="POST" style="display:grid; grid-template-columns: 1fr 2fr; gap:14px;">
                <input type="hidden" name="action" value="create">
                <div class="form-group"><label>Keyword</label><input type="text" name="keyword" required></div>
                <div class="form-group"><label>Question</label><input type="text" name="question" required></div>
                <div class="form-group" style="grid-column:1/-1;"><label>Answer</label><textarea name="answer" rows="2" required></textarea></div>
                <div style="grid-column:1/-1; text-align:right;"><button type="submit" class="btn btn-primary">Save FAQ</button></div>
            </form>
        </div>
        <table class="data-table">
            <thead><tr><th>Keyword</th><th>Question</th><th>Answer</th><th>Action</th></tr></thead>
            <tbody>
                <?php foreach ($faqs as $f): ?>
                    <tr>
                        <td><strong><?= e($f['keyword']) ?></strong></td>
                        <td><?= e($f['question']) ?></td>
                        <td><?= e($f['answer']) ?></td>
                        <td>
                            <form method="POST">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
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
