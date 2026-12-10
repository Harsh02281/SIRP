<?php
require_once __DIR__ . '/../includes/security.php';
start_secure_session();

$pdo = get_db();
$adminCount = (int)$pdo->query("SELECT COUNT(*) FROM admins")->fetchColumn();

if ($adminCount > 0) {
    set_flash('info', 'An administrator account already exists. Please log in.');
    redirect('auth/admin_login.php');
}

$errors = [];
$fullName = '';
$username = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $fullName = trim((string)($_POST['full_name'] ?? ''));
    $username = trim((string)($_POST['username'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');

    if ($fullName === '') $errors[] = 'Full Name is required.';
    if (!preg_match('/^[a-zA-Z0-9_]{3,40}$/', $username)) $errors[] = 'Username must be 3-40 alphanumeric/underscore characters.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid Email is required.';
    if (strlen($password) < 8) $errors[] = 'Password must be at least 8 characters.';
    if ($password !== $confirm) $errors[] = 'Passwords do not match.';

    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO admins (full_name, username, email, password_hash, role) VALUES (?, ?, ?, ?, 'Super Admin')");
        $stmt->execute([$fullName, $username, $email, $hash]);
        set_flash('success', 'First administrator account created! You can now log in.');
        redirect('auth/admin_login.php');
    }
}

$pageTitle = 'First-Time Admin Setup';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-7 col-lg-6">
                <div class="sirp-card p-4 p-md-5">
                    <span class="badge bg-warning text-dark mb-2">One-Time Setup</span>
                    <h2 class="fw-bold mb-1">Create First Administrator</h2>
                    <p class="text-muted mb-4">This utility is only available when no administrator exists in the database.</p>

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
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Full Name</label>
                            <input type="text" name="full_name" class="form-control" value="<?= e($fullName) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Username</label>
                            <input type="text" name="username" class="form-control" value="<?= e($username) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Email Address</label>
                            <input type="email" name="email" class="form-control" value="<?= e($email) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Password (min 8 chars)</label>
                            <input type="password" name="password" class="form-control" required minlength="8">
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-semibold">Confirm Password</label>
                            <input type="password" name="confirm_password" class="form-control" required minlength="8">
                        </div>
                        <button type="submit" class="btn btn-navy w-100 py-2 fw-semibold">
                            <i class="bi bi-shield-plus me-2"></i>Create Administrator Account
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
