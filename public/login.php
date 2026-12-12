<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM profiles WHERE email = :email");
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        loginUser($user);
        header($user['role'] === 'admin' ? 'Location: /admin/index.php' : 'Location: /account.php');
        exit;
    } else {
        $error = 'Invalid email or password.';
    }
}

$pageTitle = 'Sign In | Artisan & Co.';
require_once __DIR__ . '/../includes/header.php';
?>
<section class="section">
    <div class="container">
        <div class="form-card">
            <h2 class="heading-serif mb-18">Welcome Back</h2>
            <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
            <form method="POST">
                <?= csrfField() ?>
                <div class="form-group"><label>Email Address</label><input type="email" name="email" required></div>
                <div class="form-group"><label>Password</label><input type="password" name="password" required></div>
                <button type="submit" class="btn btn-primary w-full">Sign In</button>
            </form>
            <p class="mt-14 text-note text-center">New here? <a class="text-accent fw-600" href="/register.php">Create an account</a></p>
        </div>
    </div>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
