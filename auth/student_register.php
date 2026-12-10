<?php
require_once __DIR__ . '/../includes/security.php';
start_secure_session();

if (!empty($_SESSION['user_id']) && ($_SESSION['user_role'] ?? '') === 'student') {
    redirect('student/dashboard.php');
}

$errors = [];
$form = [
    'full_name' => '',
    'roll_number' => '',
    'email' => '',
    'mobile_number' => '',
    'course' => '',
    'semester' => '1',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    foreach ($form as $key => $val) {
        $form[$key] = trim((string)($_POST[$key] ?? ''));
    }
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');

    if ($form['full_name'] === '') $errors[] = 'Full Name is required.';
    if ($form['roll_number'] === '') $errors[] = 'College Roll Number is required.';
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid Email is required.';
    if (!preg_match('/^[0-9+\-\s]{7,20}$/', $form['mobile_number'])) $errors[] = 'Valid Mobile Number is required.';
    if ($form['course'] === '') $errors[] = 'Course is required.';
    $sem = (int)$form['semester'];
    if ($sem < 1 || $sem > 12) $errors[] = 'Semester must be between 1 and 12.';
    if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';
    if ($password !== $confirm) $errors[] = 'Passwords do not match.';

    if (empty($errors)) {
        $pdo = get_db();
        $check = $pdo->prepare("SELECT id FROM students WHERE email = ? OR roll_number = ?");
        $check->execute([$form['email'], $form['roll_number']]);
        if ($check->fetch()) {
            $errors[] = 'An account with this Email or Roll Number already exists.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare(
                "INSERT INTO students (full_name, roll_number, email, mobile_number, course, semester, password_hash)
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([
                $form['full_name'],
                $form['roll_number'],
                $form['email'],
                $form['mobile_number'],
                $form['course'],
                $sem,
                $hash,
            ]);
            set_flash('success', 'Registration successful! You can now log in.');
            redirect('auth/student_login.php');
        }
    }
}

$pageTitle = 'Student Registration';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-7">
                <div class="sirp-card p-4 p-md-5">
                    <h2 class="fw-bold mb-1"><i class="bi bi-person-plus text-primary me-2"></i>Student Registration</h2>
                    <p class="text-muted mb-4">Create your SIRP account to submit and track grievances.</p>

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
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Full Name</label>
                                <input type="text" name="full_name" class="form-control" value="<?= e($form['full_name']) ?>" required maxlength="120">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">College Roll Number</label>
                                <input type="text" name="roll_number" class="form-control" value="<?= e($form['roll_number']) ?>" required maxlength="40">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Email Address</label>
                                <input type="email" name="email" class="form-control" value="<?= e($form['email']) ?>" required maxlength="150">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Mobile Number</label>
                                <input type="text" name="mobile_number" class="form-control" value="<?= e($form['mobile_number']) ?>" required maxlength="20">
                            </div>
                            <div class="col-md-8">
                                <label class="form-label fw-semibold">Course / Program</label>
                                <input type="text" name="course" class="form-control" placeholder="e.g. B.Tech CSE, BCA, MBA" value="<?= e($form['course']) ?>" required maxlength="100">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Semester (1–12)</label>
                                <select name="semester" class="form-select" required>
                                    <?php for ($i = 1; $i <= 12; $i++): ?>
                                        <option value="<?= $i ?>" <?= (int)$form['semester'] === $i ? 'selected' : '' ?>>Semester <?= $i ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Password</label>
                                <input type="password" name="password" class="form-control" required minlength="6">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Confirm Password</label>
                                <input type="password" name="confirm_password" class="form-control" required minlength="6">
                            </div>
                            <div class="col-12 mt-4">
                                <button type="submit" class="btn btn-navy w-100 py-2 fw-semibold">
                                    <i class="bi bi-check-circle me-2"></i>Create Student Account
                                </button>
                            </div>
                        </div>
                    </form>
                    <div class="text-center mt-3 small">
                        Already registered? <a href="<?= e(BASE_URL) ?>/auth/student_login.php">Login here</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
