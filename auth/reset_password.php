<?php
require_once __DIR__ . '/../includes/security.php';
start_secure_session();

$rawToken = trim((string)($_GET['token'] ?? $_POST['token'] ?? ''));
$tokenHash = $rawToken !== '' ? hash('sha256', $rawToken) : '';
$pdo = get_db();

$resetRecord = null;
$tokenError = '';

if ($tokenHash === '') {
    $tokenError = 'Missing or invalid password reset token.';
} else {
    $stmt = $pdo->prepare(
        "SELECT * FROM password_resets
         WHERE token = ? AND user_type = 'student' AND used_at IS NULL AND expires_at > NOW()
         LIMIT 1"
    );
    $stmt->execute([$tokenHash]);
    $resetRecord = $stmt->fetch();
    if (!$resetRecord) {
        $tokenError = 'This password reset link is invalid, expired, or has already been used.';
    }
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $resetRecord) {
    verify_csrf();
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');

    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    if (empty($errors)) {
        $pdo->beginTransaction();
        try {
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE students SET password_hash = ? WHERE email = ?")->execute([$newHash, $resetRecord['email']]);
            $pdo->prepare("UPDATE password_resets SET used_at = NOW() WHERE id = ?")->execute([$resetRecord['id']]);
            $pdo->commit();

            set_flash('success', 'Your password has been reset successfully. You can now log in.');
            redirect('auth/student_login.php');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Failed to reset password. Please try again.';
        }
    }
}

$pageTitle = 'Reset Password';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="sirp-card p-4 p-md-5">
                    <h2 class="fw-bold mb-1"><i class="bi bi-shield-lock text-primary me-2"></i>Reset Password</h2>
                    <p class="text-muted mb-4">Enter a new password for your student account.</p>

                    <?php if ($tokenError !== ''): ?>
                        <div class="alert alert-danger"><?= e($tokenError) ?></div>
                        <a href="<?= e(BASE_URL) ?>/auth/forgot_password.php" class="btn btn-outline-primary w-100">Request a New Reset Link</a>
                    <?php else: ?>
                        <?php if (!empty($errors)): ?>
                            <div class="alert alert-danger">
                                <ul class="mb-0">
                                    <?php foreach ($errors as $err): ?>
                                        <li><?= e($err) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="">
                            <?= csrf_field() ?>
                            <input type="hidden" name="token" value="<?= e($rawToken) ?>">
                            <div class="mb-3">
                                <label class="form-label fw-semibold">New Password (min 6 chars)</label>
                                <div class="input-group">
                                    <input type="password" name="password" id="resetPass" class="form-control" required minlength="6">
                                    <button class="btn btn-outline-secondary toggle-password" type="button" data-target="#resetPass" aria-label="Show or hide password">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="mb-4">
                                <label class="form-label fw-semibold">Confirm New Password</label>
                                <div class="input-group">
                                    <input type="password" name="confirm_password" id="resetConfirm" class="form-control" required minlength="6">
                                    <button class="btn btn-outline-secondary toggle-password" type="button" data-target="#resetConfirm" aria-label="Show or hide password">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-navy w-100 py-2 fw-semibold">
                                <i class="bi bi-check-circle me-2"></i>Update Password
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
