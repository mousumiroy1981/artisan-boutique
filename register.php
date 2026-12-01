<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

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

            $_SESSION['user_id'] = $pdo->lastInsertId();
            $_SESSION['user_name'] = $name;
            $_SESSION['user_email'] = $email;
            $_SESSION['user_role'] = 'customer';
            header('Location: /account.php');
            exit;
        }
    }
}

$pageTitle = 'Create Account | Artisan & Co.';
require_once __DIR__ . '/includes/header.php';
?>
<section class="section">
    <div class="container">
        <div class="form-card">
            <h2 style="font-family:var(--serif); color:var(--forest); margin-bottom:18px;">Create an Account</h2>
            <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
            <form method="POST">
                <div class="form-group"><label>Full Name</label><input type="text" name="full_name" required></div>
                <div class="form-group"><label>Email Address</label><input type="email" name="email" required></div>
                <div class="form-group"><label>Password (min 6 characters)</label><input type="password" name="password" required></div>
                <button type="submit" class="btn btn-primary" style="width:100%;">Register</button>
            </form>
            <p style="margin-top:14px; font-size:0.88rem; text-align:center;">Already registered? <a href="/login.php" style="color:var(--terracotta); font-weight:600;">Sign in</a></p>
        </div>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
