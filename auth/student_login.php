<?php
require_once __DIR__ . '/../includes/security.php';
start_secure_session();

if (!empty($_SESSION['user_id']) && ($_SESSION['user_role'] ?? '') === 'student') {
    redirect('student/dashboard.php');
}

$error = '';
$identifier = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $identifier = trim((string)($_POST['identifier'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($identifier === '' || $password === '') {
        $error = 'Please enter your Email or Roll Number and Password.';
    } else {
        $pdo = get_db();
        $stmt = $pdo->prepare("SELECT id, full_name, password_hash, is_active FROM students WHERE email = ? OR roll_number = ? LIMIT 1");
        $stmt->execute([$identifier, $identifier]);
        $student = $stmt->fetch();

        if ($student && password_verify($password, $student['password_hash'])) {
            if ((int)$student['is_active'] !== 1) {
                $error = 'Your account is currently inactive. Please contact the administrator.';
            } else {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int)$student['id'];
                $_SESSION['user_role'] = 'student';
                $_SESSION['user_name'] = $student['full_name'];
                $_SESSION['last_activity'] = time();
                if (!empty($_POST['remember_me'])) {
                    issue_remember_me_token($pdo, (int)$student['id']);
                }
                set_flash('success', 'Welcome back, ' . $student['full_name'] . '!');
                redirect('student/dashboard.php');
            }
        } else {
            $error = 'Invalid credentials. Please check your Email/Roll Number and Password.';
        }
    }
}

$pageTitle = 'Student Login';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="sirp-card p-4 p-md-5">
                    <h2 class="fw-bold mb-1"><i class="bi bi-box-arrow-in-right text-primary me-2"></i>Student Login</h2>
                    <p class="text-muted mb-4">Sign in with your Email or College Roll Number.</p>

                    <?php if ($error !== ''): ?>
                        <div class="alert alert-danger"><?= e($error) ?></div>
                    <?php endif; ?>

                    <form method="POST" action="">
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Email or Roll Number</label>
                            <input type="text" name="identifier" class="form-control" value="<?= e($identifier) ?>" required autofocus>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Password</label>
                            <div class="input-group">
                                <input type="password" name="password" id="studentLoginPass" class="form-control" required>
                                <button class="btn btn-outline-secondary toggle-password" type="button" data-target="#studentLoginPass" aria-label="Show or hide password">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="remember_me" id="rememberMe" value="1">
                                <label class="form-check-label small" for="rememberMe">Remember Me</label>
                            </div>
                            <a href="<?= e(BASE_URL) ?>/auth/forgot_password.php" class="small text-decoration-none">Forgot Password?</a>
                        </div>
                        <button type="submit" class="btn btn-navy w-100 py-2 fw-semibold">
                            <i class="bi bi-box-arrow-in-right me-2"></i>Login to Student Portal
                        </button>
                    </form>
                    <div class="text-center mt-3 small">
                        New student? <a href="<?= e(BASE_URL) ?>/auth/student_register.php">Create an account</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
