<?php
require_once __DIR__ . '/../includes/security.php';
start_secure_session();

$message = '';
$devResetLink = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim((string)($_POST['email'] ?? ''));

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Please enter a valid email address.';
    } else {
        $pdo = get_db();
        $stmt = $pdo->prepare("SELECT id FROM students WHERE email = ? AND is_active = 1 LIMIT 1");
        $stmt->execute([$email]);
        $student = $stmt->fetch();

        if ($student) {
            $rawToken = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $rawToken);

            $ins = $pdo->prepare(
                "INSERT INTO password_resets (user_type, email, token, expires_at) VALUES ('student', ?, ?, DATE_ADD(NOW(), INTERVAL 30 MINUTE))"
            );
            $ins->execute([$email, $tokenHash]);

            if (APP_ENV === 'local') {
                $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
                $devResetLink = $scheme . '://' . $host . BASE_URL . '/auth/reset_password.php?token=' . urlencode($rawToken);
            }
        }

        // Generic message: never reveal whether the email exists
        $message = 'If an account with that email exists, a password reset link has been generated (valid for 30 minutes).';
    }
}

$pageTitle = 'Forgot Password';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="sirp-card p-4 p-md-5">
                    <h2 class="fw-bold mb-1"><i class="bi bi-key text-primary me-2"></i>Forgot Password</h2>
                    <p class="text-muted mb-4">Enter your registered student email address to receive a password reset link.</p>

                    <?php if ($message !== ''): ?>
                        <div class="alert alert-info"><?= e($message) ?></div>
                    <?php endif; ?>

                    <?php if ($devResetLink !== ''): ?>
                        <div class="alert alert-warning">
                            <div class="fw-bold mb-1"><i class="bi bi-laptop me-1"></i>Local XAMPP Reset Link</div>
                            <div class="small mb-2">SMTP is not required in local mode. Use the link below to reset your password:</div>
                            <a href="<?= e($devResetLink) ?>" class="btn btn-sm btn-navy">Open Password Reset Page</a>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="">
                        <?= csrf_field() ?>
                        <div class="mb-4">
                            <label class="form-label fw-semibold">Registered Email Address</label>
                            <input type="email" name="email" class="form-control" value="<?= e($email) ?>" required autofocus placeholder="student@sirp.com">
                        </div>
                        <button type="submit" class="btn btn-navy w-100 py-2 fw-semibold">
                            <i class="bi bi-envelope-check me-2"></i>Send Reset Link
                        </button>
                    </form>
                    <div class="text-center mt-3 small">
                        Remembered your password? <a href="<?= e(BASE_URL) ?>/auth/student_login.php">Back to Login</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
