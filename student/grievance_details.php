<?php
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/portal_layout.php';
$studentId = require_student();
$pdo = get_db();

$issueId = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare(
    "SELECT i.*, c.name AS category_name
     FROM issues i
     JOIN categories c ON i.category_id = c.id
     WHERE i.id = ? AND i.student_id = ?"
);
$stmt->execute([$issueId, $studentId]);
$issue = $stmt->fetch();

if (!$issue) {
    set_flash('danger', 'Grievance not found or access denied.');
    redirect('student/my_grievances.php');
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

render_portal_start('Grievance Details: ' . $issue['tracking_id'], 'student', 'grievances');
?>

<div class="mb-3">
    <a href="<?= e(BASE_URL) ?>/student/my_grievances.php" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Back to My Grievances
    </a>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="sirp-card p-4 mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                <div>
                    <span class="badge bg-primary-subtle text-primary fw-semibold mb-2"><?= e($issue['tracking_id']) ?></span>
                    <h4 class="fw-bold mb-0"><?= e($issue['title']) ?></h4>
                </div>
                <span class="badge fs-6 <?= status_badge_class($issue['status']) ?>"><?= e($issue['status']) ?></span>
            </div>
            <div class="row g-3 mb-4 small text-muted">
                <div class="col-sm-4"><strong>Category:</strong> <?= e($issue['category_name']) ?></div>
                <div class="col-sm-4"><strong>Priority:</strong> <span class="badge <?= priority_badge_class($issue['priority']) ?>"><?= e($issue['priority']) ?></span></div>
                <div class="col-sm-4"><strong>Assigned Dept:</strong> <?= e($issue['assigned_department'] ?: 'Not Assigned') ?></div>
            </div>
            <h6 class="fw-bold">Description</h6>
            <p class="bg-light p-3 rounded border mb-3" style="white-space: pre-wrap;"><?= e($issue['description']) ?></p>

            <?php if (!empty($issue['attachment_path'])): ?>
                <div class="mb-3">
                    <h6 class="fw-bold">Uploaded Attachment</h6>
                    <a href="<?= e(BASE_URL) ?>/view_attachment.php?issue_id=<?= (int)$issue['id'] ?>" target="_blank" class="btn btn-outline-primary btn-sm">
                        <i class="bi bi-paperclip me-1"></i><?= e($issue['attachment_original_name'] ?: 'View Attachment') ?>
                    </a>
                </div>
            <?php endif; ?>

            <?php if (!empty($issue['admin_remarks'])): ?>
                <div class="alert alert-info mb-0">
                    <h6 class="fw-bold mb-1"><i class="bi bi-chat-left-text me-1"></i>Latest Admin Remarks</h6>
                    <p class="mb-0" style="white-space: pre-wrap;"><?= e($issue['admin_remarks']) ?></p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="sirp-card p-4">
            <h5 class="fw-bold mb-3"><i class="bi bi-clock-history text-primary me-2"></i>Status History</h5>
            <?php if (empty($history)): ?>
                <p class="text-muted small mb-0">No updates recorded yet.</p>
            <?php else: ?>
                <div>
                    <?php foreach ($history as $item): ?>
                        <div class="timeline-item">
                            <div class="timeline-dot"></div>
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="badge <?= status_badge_class($item['status']) ?>"><?= e($item['status']) ?></span>
                                <span class="small text-muted"><?= e(date('d M Y, h:i A', strtotime($item['created_at']))) ?></span>
                            </div>
                            <?php if (!empty($item['assigned_department'])): ?>
                                <div class="small text-muted mb-1">Dept: <?= e($item['assigned_department']) ?></div>
                            <?php endif; ?>
                            <div class="small"><?= e($item['remarks']) ?></div>
                            <?php if (!empty($item['admin_name'])): ?>
                                <div class="small text-muted mt-1">— <?= e($item['admin_name']) ?></div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php render_portal_end(); ?>
