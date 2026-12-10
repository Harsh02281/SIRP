<?php
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/portal_layout.php';
$studentId = require_student();
$pdo = get_db();

$stmt = $pdo->prepare("SELECT * FROM students WHERE id = ?");
$stmt->execute([$studentId]);
$student = $stmt->fetch();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $fullName = trim((string)($_POST['full_name'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $mobile = trim((string)($_POST['mobile_number'] ?? ''));
        $course = trim((string)($_POST['course'] ?? ''));
        $semester = (int)($_POST['semester'] ?? 1);

        if ($fullName === '') $errors[] = 'Full Name is required.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid Email is required.';
        if (!preg_match('/^[0-9+\-\s]{7,20}$/', $mobile)) $errors[] = 'Valid Mobile Number is required.';
        if ($course === '') $errors[] = 'Course is required.';
        if ($semester < 1 || $semester > 12) $errors[] = 'Semester must be between 1 and 12.';

        if (empty($errors)) {
            $chkEmail = $pdo->prepare("SELECT id FROM students WHERE email = ? AND id != ? LIMIT 1");
            $chkEmail->execute([$email, $studentId]);
            if ($chkEmail->fetch()) {
                $errors[] = 'That email address is already in use by another student.';
            } else {
                $upd = $pdo->prepare("UPDATE students SET full_name = ?, email = ?, mobile_number = ?, course = ?, semester = ? WHERE id = ?");
                $upd->execute([$fullName, $email, $mobile, $course, $semester, $studentId]);
                $_SESSION['user_name'] = $fullName;
                set_flash('success', 'Profile updated successfully.');
                redirect('student/profile.php');
            }
        }
    } elseif ($action === 'change_password') {
        $current = (string)($_POST['current_password'] ?? '');
        $newPass = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');

        if (!password_verify($current, $student['password_hash'])) {
            $errors[] = 'Current password is incorrect.';
        }
        if (strlen($newPass) < 6) {
            $errors[] = 'New password must be at least 6 characters.';
        }
        if ($newPass !== $confirm) {
            $errors[] = 'New passwords do not match.';
        }

        if (empty($errors)) {
            $hash = password_hash($newPass, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE students SET password_hash = ? WHERE id = ?")->execute([$hash, $studentId]);
            set_flash('success', 'Password changed successfully.');
            redirect('student/profile.php');
        }
    }
}

render_portal_start('My Profile', 'student', 'profile');
?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <ul class="mb-0">
            <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="sirp-card p-4">
            <h5 class="fw-bold mb-3">Personal Details</h5>
            <form method="POST" action="">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update_profile">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Full Name</label>
                        <input type="text" name="full_name" class="form-control" value="<?= e($student['full_name']) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Roll Number</label>
                        <input type="text" class="form-control" value="<?= e($student['roll_number']) ?>" disabled>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Email</label>
                        <input type="email" name="email" class="form-control" value="<?= e($student['email']) ?>" required maxlength="150">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Mobile Number</label>
                        <input type="text" name="mobile_number" class="form-control" value="<?= e($student['mobile_number']) ?>" required>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label fw-semibold">Course</label>
                        <input type="text" name="course" class="form-control" value="<?= e($student['course']) ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Semester</label>
                        <select name="semester" class="form-select" required>
                            <?php for ($i = 1; $i <= 12; $i++): ?>
                                <option value="<?= $i ?>" <?= (int)$student['semester'] === $i ? 'selected' : '' ?>>Semester <?= $i ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-navy"><i class="bi bi-save me-1"></i>Save Changes</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="sirp-card p-4">
            <h5 class="fw-bold mb-3">Change Password</h5>
            <form method="POST" action="">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="change_password">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Current Password</label>
                    <input type="password" name="current_password" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">New Password</label>
                    <input type="password" name="new_password" class="form-control" required minlength="6">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Confirm New Password</label>
                    <input type="password" name="confirm_password" class="form-control" required minlength="6">
                </div>
                <button type="submit" class="btn btn-outline-primary"><i class="bi bi-key me-1"></i>Update Password</button>
            </form>
        </div>
    </div>
</div>

<?php render_portal_end(); ?>
