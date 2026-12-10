<?php
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/portal_layout.php';
$adminId = require_admin();
$pdo = get_db();

$issueId = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare(
    "SELECT i.*, s.full_name AS student_name, s.roll_number, s.email AS student_email,
            s.mobile_number, s.course, s.semester, c.name AS category_name
     FROM issues i
     JOIN students s ON i.student_id = s.id
     JOIN categories c ON i.category_id = c.id
     WHERE i.id = ?"
);
$stmt->execute([$issueId]);
$issue = $stmt->fetch();

if (!$issue) {
    set_flash('danger', 'Grievance not found.');
    redirect('admin/grievances.php');
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $newStatus = (string)($_POST['status'] ?? $issue['status']);
    $newPriority = (string)($_POST['priority'] ?? $issue['priority']);
    $department = trim((string)($_POST['assigned_department'] ?? ''));
    $remarks = trim((string)($_POST['remarks'] ?? ''));

    if (!in_array($newStatus, STATUS_LIST, true)) $errors[] = 'Invalid status.';
    if (!in_array($newPriority, PRIORITY_LIST, true)) $errors[] = 'Invalid priority.';
    if ($department !== '' && !in_array($department, DEPARTMENT_LIST, true)) $errors[] = 'Invalid department selected.';
    if ($remarks === '') $errors[] = 'Official remarks are required when updating a grievance.';

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            $resolvedAt = $newStatus === 'Resolved' ? date('Y-m-d H:i:s') : $issue['resolved_at'];
            $upd = $pdo->prepare(
                "UPDATE issues
                 SET status = ?, priority = ?, assigned_department = ?, admin_remarks = ?, resolved_at = ?
                 WHERE id = ?"
            );
            $upd->execute([
                $newStatus,
                $newPriority,
                $department !== '' ? $department : null,
                $remarks,
                $resolvedAt,
                $issueId,
            ]);

            $hist = $pdo->prepare(
                "INSERT INTO issue_updates (issue_id, admin_id, status, assigned_department, remarks)
                 VALUES (?, ?, ?, ?, ?)"
            );
            $hist->execute([
                $issueId,
                $adminId,
                $newStatus,
                $department !== '' ? $department : null,
                $remarks,
            ]);
            $pdo->commit();

            set_flash('success', 'Grievance updated and logged in history.');
            redirect('admin/grievance_manage.php?id=' . $issueId);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Failed to update grievance.';
        }
    }
}

$histStmt = $pdo->prepare(
    "SELECT iu.*, a.full_name AS admin_name
     FROM issue_updates iu
     LEFT JOIN admins a ON iu.admin_id = a.id
     WHERE iu.issue_id = ?
     ORDER BY iu.created_at ASC, iu.id ASC"
);
$histStmt->execute([$issueId]);
$history = $histStmt->fetchAll();

render_portal_start('Manage Grievance: ' . $issue['tracking_id'], 'admin', 'grievances');
?>

<div class="mb-3">
    <a href="<?= e(BASE_URL) ?>/admin/grievances.php" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Back to Grievances
    </a>
</div>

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
        <div class="sirp-card p-4 mb-4">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                    <span class="badge bg-primary-subtle text-primary fw-semibold mb-2"><?= e($issue['tracking_id']) ?></span>
                    <h4 class="fw-bold mb-0"><?= e($issue['title']) ?></h4>
                </div>
                <span class="badge fs-6 <?= status_badge_class($issue['status']) ?>"><?= e($issue['status']) ?></span>
            </div>
            <div class="row g-2 small text-muted mb-3">
                <div class="col-sm-6"><strong>Category:</strong> <?= e($issue['category_name']) ?></div>
                <div class="col-sm-6"><strong>Priority:</strong> <span class="badge <?= priority_badge_class($issue['priority']) ?>"><?= e($issue['priority']) ?></span></div>
                <div class="col-sm-6"><strong>Assigned Department:</strong> <?= e($issue['assigned_department'] ?: 'Not Assigned') ?></div>
                <div class="col-sm-6"><strong>Submitted:</strong> <?= e(date('d M Y', strtotime($issue['created_at']))) ?></div>
            </div>
            <h6 class="fw-bold">Description</h6>
            <p class="bg-light p-3 rounded border mb-3" style="white-space: pre-wrap;"><?= e($issue['description']) ?></p>

            <?php if (!empty($issue['attachment_path'])): ?>
                <div class="mb-3">
                    <h6 class="fw-bold">Attachment</h6>
                    <a href="<?= e(BASE_URL) ?>/view_attachment.php?issue_id=<?= (int)$issue['id'] ?>" target="_blank" class="btn btn-outline-primary btn-sm">
                        <i class="bi bi-paperclip me-1"></i><?= e($issue['attachment_original_name'] ?: 'View Attachment') ?>
                    </a>
                </div>
            <?php endif; ?>

            <hr>
            <h6 class="fw-bold mb-2">Student Information</h6>
            <div class="row g-2 small">
                <div class="col-sm-6"><strong>Name:</strong> <?= e($issue['student_name']) ?></div>
                <div class="col-sm-6"><strong>Roll No:</strong> <?= e($issue['roll_number']) ?></div>
                <div class="col-sm-6"><strong>Email:</strong> <?= e($issue['student_email']) ?></div>
                <div class="col-sm-6"><strong>Mobile:</strong> <?= e($issue['mobile_number']) ?></div>
                <div class="col-sm-6"><strong>Course:</strong> <?= e($issue['course']) ?></div>
                <div class="col-sm-6"><strong>Semester:</strong> <?= (int)$issue['semester'] ?></div>
            </div>
        </div>

        <div class="sirp-card p-4">
            <h5 class="fw-bold mb-3"><i class="bi bi-clock-history text-primary me-2"></i>Chronological History</h5>
            <?php foreach ($history as $item): ?>
                <div class="timeline-item">
                    <div class="timeline-dot"></div>
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="badge <?= status_badge_class($item['status']) ?>"><?= e($item['status']) ?></span>
                        <span class="small text-muted"><?= e(date('d M Y, h:i A', strtotime($item['created_at']))) ?></span>
                    </div>
                    <?php if (!empty($item['assigned_department'])): ?>
                        <div class="small text-muted">Department: <?= e($item['assigned_department']) ?></div>
                    <?php endif; ?>
                    <div class="small"><?= e($item['remarks']) ?></div>
                    <?php if (!empty($item['admin_name'])): ?>
                        <div class="small text-muted mt-1">— <?= e($item['admin_name']) ?></div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="sirp-card p-4">
            <h5 class="fw-bold mb-3">Update Grievance</h5>
            <form method="POST" action="">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Status</label>
                    <select name="status" class="form-select" required>
                        <?php foreach (STATUS_LIST as $s): ?>
                            <option value="<?= e($s) ?>" <?= $issue['status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Priority</label>
                    <select name="priority" class="form-select" required>
                        <?php foreach (PRIORITY_LIST as $p): ?>
                            <option value="<?= e($p) ?>" <?= $issue['priority'] === $p ? 'selected' : '' ?>><?= e($p) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Assigned Department</label>
                    <select name="assigned_department" class="form-select">
                        <option value="">Select Responsible Department</option>
                        <?php foreach (DEPARTMENT_LIST as $dept): ?>
                            <option value="<?= e($dept) ?>" <?= $issue['assigned_department'] === $dept ? 'selected' : '' ?>>
                                <?= e($dept) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Official Remarks</label>
                    <textarea name="remarks" rows="4" class="form-control" required placeholder="Enter action taken or update for the student..."></textarea>
                </div>
                <button type="submit" class="btn btn-navy w-100">
                    <i class="bi bi-save me-1"></i>Save Changes
                </button>
            </form>
        </div>
    </div>
</div>

<?php render_portal_end(); ?>
