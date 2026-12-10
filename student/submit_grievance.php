<?php
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/portal_layout.php';
$studentId = require_student();
$pdo = get_db();

$categories = $pdo->query("SELECT id, name FROM categories WHERE is_active = 1 ORDER BY name ASC")->fetchAll();
$errors = [];
$title = '';
$categoryId = '';
$priority = 'Medium';
$description = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $title = trim((string)($_POST['title'] ?? ''));
    $categoryId = (int)($_POST['category_id'] ?? 0);
    $priority = (string)($_POST['priority'] ?? 'Medium');
    $description = trim((string)($_POST['description'] ?? ''));

    if ($title === '' || mb_strlen($title) > 200) {
        $errors[] = 'Grievance Title is required (max 200 characters).';
    }
    if ($categoryId <= 0) {
        $errors[] = 'Please select a valid category.';
    }
    if (!in_array($priority, PRIORITY_LIST, true)) {
        $errors[] = 'Invalid priority selected.';
    }
    if ($description === '') {
        $errors[] = 'Detailed description is required.';
    }

    $uploadResult = ['path' => null, 'original_name' => null, 'error' => null];
    if (empty($errors) && isset($_FILES['attachment'])) {
        $uploadResult = handle_issue_upload($_FILES['attachment']);
        if ($uploadResult['error'] !== null) {
            $errors[] = $uploadResult['error'];
        }
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            $trackingId = generate_tracking_id($pdo);
            $stmt = $pdo->prepare(
                "INSERT INTO issues (tracking_id, student_id, category_id, title, priority, description, attachment_path, attachment_original_name, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Pending')"
            );
            $stmt->execute([
                $trackingId,
                $studentId,
                $categoryId,
                $title,
                $priority,
                $description,
                $uploadResult['path'],
                $uploadResult['original_name'],
            ]);
            $issueId = (int)$pdo->lastInsertId();

            $hist = $pdo->prepare(
                "INSERT INTO issue_updates (issue_id, admin_id, status, assigned_department, remarks)
                 VALUES (?, NULL, 'Pending', NULL, 'Grievance submitted by student.')"
            );
            $hist->execute([$issueId]);
            $pdo->commit();

            set_flash('success', "Grievance submitted successfully! Your Tracking ID is {$trackingId}.");
            redirect('student/grievance_details.php?id=' . $issueId);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Failed to submit grievance. Please try again.';
        }
    }
}

render_portal_start('Submit Grievance', 'student', 'submit');
?>

<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="sirp-card p-4">
            <h5 class="fw-bold mb-1">Submit a New Grievance</h5>
            <p class="text-muted small mb-4">Provide clear details so the concerned department can resolve your issue quickly.</p>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach ($errors as $err): ?>
                            <li><?= e($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" action="" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label fw-semibold">Grievance Title</label>
                        <input type="text" name="title" class="form-control" value="<?= e($title) ?>" required maxlength="200" placeholder="Brief summary of your issue">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Category</label>
                        <select name="category_id" class="form-select" required>
                            <option value="">-- Select Category --</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int)$cat['id'] ?>" <?= (int)$categoryId === (int)$cat['id'] ? 'selected' : '' ?>>
                                    <?= e($cat['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Priority</label>
                        <select name="priority" class="form-select" required>
                            <?php foreach (PRIORITY_LIST as $p): ?>
                                <option value="<?= e($p) ?>" <?= $priority === $p ? 'selected' : '' ?>><?= e($p) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">Detailed Description</label>
                        <textarea name="description" rows="5" class="form-control" required placeholder="Describe what happened, when, and any relevant details..."><?= e($description) ?></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">Attachment (Optional)</label>
                        <input type="file" name="attachment" class="form-control" accept=".jpg,.jpeg,.png,.pdf,.doc,.docx">
                        <div class="form-text">Allowed formats: JPG, JPEG, PNG, PDF, DOC, DOCX. Max size: 2 MB.</div>
                    </div>
                    <div class="col-12 mt-3">
                        <button type="submit" class="btn btn-navy px-4">
                            <i class="bi bi-send me-2"></i>Submit Grievance
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<?php render_portal_end(); ?>
