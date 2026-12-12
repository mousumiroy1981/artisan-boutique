<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['full_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
        $error = 'Please enter a valid name, email, and a password of at least 6 characters.';
    } else {
        $check = $pdo->prepare("SELECT id FROM profiles WHERE email = :email");
        $check->execute([':email' => $email]);
        if ($check->fetch()) {
            $error = 'An account with this email already exists.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO profiles (full_name, email, password_hash, role) VALUES (:name, :email, :hash, 'customer')");
            $stmt->execute([':name' => $name, ':email' => $email, ':hash' => $hash]);

            loginUser(['id' => $pdo->lastInsertId(), 'full_name' => $name, 'email' => $email]);
            header('Location: /account.php');
            exit;
        }
    }
}

$pageTitle = 'Create Account | Artisan & Co.';
require_once __DIR__ . '/../includes/header.php';
?>
<section class="section">
    <div class="container">
        <div class="form-card">
            <h2 class="heading-serif mb-18">Create an Account</h2>
            <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
            <form method="POST">
                <?= csrfField() ?>
                <div class="form-group"><label>Full Name</label><input type="text" name="full_name" required></div>
                <div class="form-group"><label>Email Address</label><input type="email" name="email" required></div>
                <div class="form-group"><label>Password (min 6 characters)</label><input type="password" name="password" required></div>
                <button type="submit" class="btn btn-primary w-full">Register</button>
            </form>
            <p class="mt-14 text-note text-center">Already registered? <a class="text-accent fw-600" href="/login.php">Sign in</a></p>
        </div>
    </div>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
