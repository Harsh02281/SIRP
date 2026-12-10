<?php
require_once __DIR__ . '/../includes/security.php';
start_secure_session();

if (!empty($_SESSION['user_id']) && ($_SESSION['user_role'] ?? '') === 'admin') {
    redirect('admin/dashboard.php');
}

$pdo = get_db();
$adminCount = (int)$pdo->query("SELECT COUNT(*) FROM admins")->fetchColumn();

$error = '';
$identifier = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $identifier = trim((string)($_POST['identifier'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($identifier === '' || $password === '') {
        $error = 'Please enter your Username/Email and Password.';
    } else {
        $stmt = $pdo->prepare("SELECT id, full_name, password_hash, is_active FROM admins WHERE username = ? OR email = ? LIMIT 1");
        $stmt->execute([$identifier, $identifier]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password_hash'])) {
            if ((int)$admin['is_active'] !== 1) {
                $error = 'This administrator account is disabled.';
            } else {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int)$admin['id'];
                $_SESSION['user_role'] = 'admin';
                $_SESSION['user_name'] = $admin['full_name'];
                $pdo->prepare("UPDATE admins SET last_login_at = NOW() WHERE id = ?")->execute([$admin['id']]);
                set_flash('success', 'Welcome to the Admin Portal, ' . $admin['full_name'] . '.');
                redirect('admin/dashboard.php');
            }
        } else {
            $error = 'Invalid administrator credentials.';
        }
    }
}

$pageTitle = 'Admin Login';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="sirp-card p-4 p-md-5">
                    <h2 class="fw-bold mb-1"><i class="bi bi-shield-lock text-primary me-2"></i>Admin Login</h2>
                    <p class="text-muted mb-4">Authorized Grievance Cell Administrators only.</p>

                    <?php if ($adminCount === 0): ?>
                        <div class="alert alert-info">
                            <strong>First-Time Setup:</strong> No administrator account exists yet.
                            <a href="<?= e(BASE_URL) ?>/setup/create_admin.php" class="alert-link">Create the first administrator account</a>.
                        </div>
                    <?php endif; ?>

                    <?php if ($error !== ''): ?>
                        <div class="alert alert-danger"><?= e($error) ?></div>
                    <?php endif; ?>

                    <form method="POST" action="">
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Username or Email</label>
                            <input type="text" name="identifier" class="form-control" value="<?= e($identifier) ?>" required autofocus>
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-semibold">Password</label>
                            <div class="input-group">
                                <input type="password" name="password" id="adminLoginPass" class="form-control" required>
                                <button class="btn btn-outline-secondary toggle-password" type="button" data-target="#adminLoginPass" aria-label="Show or hide password">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-navy w-100 py-2 fw-semibold">
                            <i class="bi bi-shield-check me-2"></i>Login to Admin Portal
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
