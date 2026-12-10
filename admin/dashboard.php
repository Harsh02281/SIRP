<?php
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/portal_layout.php';
require_admin();
$pdo = get_db();

$counts = $pdo->query(
    "SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) AS pending,
        SUM(CASE WHEN status = 'In Progress' THEN 1 ELSE 0 END) AS in_progress,
        SUM(CASE WHEN status = 'Resolved' THEN 1 ELSE 0 END) AS resolved,
        SUM(CASE WHEN status = 'Rejected' THEN 1 ELSE 0 END) AS rejected
     FROM issues"
)->fetch() ?: ['total' => 0, 'pending' => 0, 'in_progress' => 0, 'resolved' => 0, 'rejected' => 0];

$totalStudents = (int)$pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
$activeCategories = (int)$pdo->query("SELECT COUNT(*) FROM categories WHERE is_active = 1")->fetchColumn();

$recentIssues = $pdo->query(
    "SELECT i.*, s.full_name AS student_name, s.roll_number, c.name AS category_name
     FROM issues i
     JOIN students s ON i.student_id = s.id
     JOIN categories c ON i.category_id = c.id
     ORDER BY i.created_at DESC
     LIMIT 8"
)->fetchAll();

$catSummary = $pdo->query(
    "SELECT c.name, COUNT(i.id) AS total_count,
            SUM(CASE WHEN i.status = 'Resolved' THEN 1 ELSE 0 END) AS resolved_count
     FROM categories c
     LEFT JOIN issues i ON c.id = i.category_id
     GROUP BY c.id, c.name
     ORDER BY total_count DESC, c.name ASC"
)->fetchAll();

render_portal_start('Admin Dashboard', 'admin', 'dashboard');
?>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-4 col-xl-3">
        <div class="stat-card p-3">
            <div class="d-flex justify-content-between align-items-center">
                <div><div class="text-muted small">Total Grievances</div><div class="fs-3 fw-bold"><?= (int)$counts['total'] ?></div></div>
                <div class="stat-icon"><i class="bi bi-inboxes"></i></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-3">
        <div class="stat-card p-3" style="border-left-color:#d97706;">
            <div class="d-flex justify-content-between align-items-center">
                <div><div class="text-muted small">Pending</div><div class="fs-3 fw-bold text-warning"><?= (int)$counts['pending'] ?></div></div>
                <div class="stat-icon text-warning"><i class="bi bi-hourglass-split"></i></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-3">
        <div class="stat-card p-3" style="border-left-color:#2563eb;">
            <div class="d-flex justify-content-between align-items-center">
                <div><div class="text-muted small">In Progress</div><div class="fs-3 fw-bold text-primary"><?= (int)$counts['in_progress'] ?></div></div>
                <div class="stat-icon text-primary"><i class="bi bi-arrow-repeat"></i></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-3">
        <div class="stat-card p-3" style="border-left-color:#059669;">
            <div class="d-flex justify-content-between align-items-center">
                <div><div class="text-muted small">Resolved</div><div class="fs-3 fw-bold text-success"><?= (int)$counts['resolved'] ?></div></div>
                <div class="stat-icon text-success"><i class="bi bi-check-circle"></i></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-4">
        <div class="stat-card p-3" style="border-left-color:#dc2626;">
            <div class="d-flex justify-content-between align-items-center">
                <div><div class="text-muted small">Rejected</div><div class="fs-3 fw-bold text-danger"><?= (int)$counts['rejected'] ?></div></div>
                <div class="stat-icon text-danger"><i class="bi bi-x-circle"></i></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-4">
        <div class="stat-card p-3" style="border-left-color:#0f766e;">
            <div class="d-flex justify-content-between align-items-center">
                <div><div class="text-muted small">Registered Students</div><div class="fs-3 fw-bold"><?= $totalStudents ?></div></div>
                <div class="stat-icon"><i class="bi bi-people"></i></div>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-4 col-xl-4">
        <div class="stat-card p-3" style="border-left-color:#4f46e5;">
            <div class="d-flex justify-content-between align-items-center">
                <div><div class="text-muted small">Active Categories</div><div class="fs-3 fw-bold"><?= $activeCategories ?></div></div>
                <div class="stat-icon"><i class="bi bi-tags"></i></div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="sirp-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0">Recent Grievances</h5>
                <a href="<?= e(BASE_URL) ?>/admin/grievances.php" class="btn btn-outline-primary btn-sm">View All</a>
            </div>
            <?php if (empty($recentIssues)): ?>
                <p class="text-muted mb-0">No grievances submitted yet.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Tracking ID</th>
                                <th>Student</th>
                                <th>Title</th>
                                <th>Status</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentIssues as $issue): ?>
                                <tr>
                                    <td class="fw-semibold text-primary"><?= e($issue['tracking_id']) ?></td>
                                    <td>
                                        <div><?= e($issue['student_name']) ?></div>
                                        <div class="small text-muted"><?= e($issue['roll_number']) ?></div>
                                    </td>
                                    <td><?= e($issue['title']) ?></td>
                                    <td><span class="badge <?= status_badge_class($issue['status']) ?>"><?= e($issue['status']) ?></span></td>
                                    <td class="text-end">
                                        <a href="<?= e(BASE_URL) ?>/admin/grievance_manage.php?id=<?= (int)$issue['id'] ?>" class="btn btn-navy btn-sm">Manage</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="sirp-card p-4 h-100">
            <h5 class="fw-bold mb-3">Category-wise Summary</h5>
            <div class="list-group list-group-flush">
                <?php foreach ($catSummary as $cs): ?>
                    <div class="list-group-item px-0 d-flex justify-content-between align-items-center">
                        <span><?= e($cs['name']) ?></span>
                        <span class="badge bg-light text-dark border">
                            <?= (int)$cs['total_count'] ?> total / <?= (int)$cs['resolved_count'] ?> resolved
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<?php render_portal_end(); ?>
