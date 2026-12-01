<?php
$pageTitle = 'Contact Us | Artisan & Co.';
require_once __DIR__ . '/includes/header.php';
$sent = ($_SERVER['REQUEST_METHOD'] === 'POST');
?>
<section class="section">
    <div class="container">
        <div class="form-card">
            <h2 style="font-family:var(--serif); color:var(--forest); margin-bottom:10px;">Contact Our Studio</h2>
            <p style="color:var(--muted); margin-bottom:18px;">Have a question about custom gifts, bulk orders, or shipping? Send us a message.</p>
            <?php if ($sent): ?><div class="alert">Thank you! Our team will reply within 24 hours.</div><?php endif; ?>
            <form method="POST">
                <div class="form-group"><label>Your Name</label><input type="text" name="name" required></div>
                <div class="form-group"><label>Email Address</label><input type="email" name="email" required></div>
                <div class="form-group"><label>Message</label><textarea name="message" rows="4" required></textarea></div>
                <button type="submit" class="btn btn-primary" style="width:100%;">Send Message</button>
            </form>
        </div>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
