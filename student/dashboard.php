<?php
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/portal_layout.php';
$studentId = require_student();
$pdo = get_db();

$countsStmt = $pdo->prepare(
    "SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) AS pending,
        SUM(CASE WHEN status = 'In Progress' THEN 1 ELSE 0 END) AS in_progress,
        SUM(CASE WHEN status = 'Resolved' THEN 1 ELSE 0 END) AS resolved,
        SUM(CASE WHEN status = 'Rejected' THEN 1 ELSE 0 END) AS rejected
     FROM issues WHERE student_id = ?"
);
$countsStmt->execute([$studentId]);
$counts = $countsStmt->fetch() ?: ['total' => 0, 'pending' => 0, 'in_progress' => 0, 'resolved' => 0, 'rejected' => 0];

$searchTrack = trim((string)($_GET['tracking_id'] ?? ''));
if ($searchTrack !== '') {
    $recentStmt = $pdo->prepare(
        "SELECT i.*, c.name AS category_name
         FROM issues i
         JOIN categories c ON i.category_id = c.id
         WHERE i.student_id = ? AND i.tracking_id LIKE ?
         ORDER BY i.created_at DESC"
    );
    $recentStmt->execute([$studentId, '%' . $searchTrack . '%']);
} else {
    $recentStmt = $pdo->prepare(
        "SELECT i.*, c.name AS category_name
         FROM issues i
         JOIN categories c ON i.category_id = c.id
         WHERE i.student_id = ?
         ORDER BY i.created_at DESC
         LIMIT 6"
    );
    $recentStmt->execute([$studentId]);
}
$recentIssues = $recentStmt->fetchAll();

render_portal_start('Student Dashboard', 'student', 'dashboard');
?>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-4 col-xl">
        <div class="stat-card p-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small">Total Grievances</div>
                    <div class="fs-3 fw-bold"><?= (int)$counts['total'] ?></div>
                </div>
                <div class="stat-icon"><i class="bi bi-folder2-open"></i></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl">
        <div class="stat-card p-3" style="border-left-color:#d97706;">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small">Pending</div>
                    <div class="fs-3 fw-bold text-warning"><?= (int)$counts['pending'] ?></div>
                </div>
                <div class="stat-icon text-warning"><i class="bi bi-hourglass-split"></i></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl">
        <div class="stat-card p-3" style="border-left-color:#2563eb;">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small">In Progress</div>
                    <div class="fs-3 fw-bold text-primary"><?= (int)$counts['in_progress'] ?></div>
                </div>
                <div class="stat-icon text-primary"><i class="bi bi-arrow-repeat"></i></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-6 col-xl">
        <div class="stat-card p-3" style="border-left-color:#059669;">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small">Resolved</div>
                    <div class="fs-3 fw-bold text-success"><?= (int)$counts['resolved'] ?></div>
                </div>
                <div class="stat-icon text-success"><i class="bi bi-check-circle"></i></div>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-6 col-xl">
        <div class="stat-card p-3" style="border-left-color:#dc2626;">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small">Rejected</div>
                    <div class="fs-3 fw-bold text-danger"><?= (int)$counts['rejected'] ?></div>
                </div>
                <div class="stat-icon text-danger"><i class="bi bi-x-circle"></i></div>
            </div>
        </div>
    </div>
</div>

<div class="sirp-card p-4 mb-4">
    <div class="row align-items-center g-3">
        <div class="col-md-6">
            <h5 class="fw-bold mb-1">Track Grievance by ID</h5>
            <p class="text-muted small mb-0">Enter your tracking ID (e.g., <code>#SIRP-0001</code>) to locate a complaint.</p>
        </div>
        <div class="col-md-6">
            <form method="GET" action="" class="d-flex gap-2">
                <input type="text" name="tracking_id" class="form-control" placeholder="#SIRP-0001" value="<?= e($searchTrack) ?>">
                <button type="submit" class="btn btn-navy"><i class="bi bi-search me-1"></i>Track</button>
                <?php if ($searchTrack !== ''): ?>
                    <a href="<?= e(BASE_URL) ?>/student/dashboard.php" class="btn btn-outline-secondary">Reset</a>
                <?php endif; ?>
            </form>
        </div>
    </div>
</div>

<div class="sirp-card p-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0"><?= $searchTrack !== '' ? 'Search Results' : 'Recent Grievances' ?></h5>
        <a href="<?= e(BASE_URL) ?>/student/submit_grievance.php" class="btn btn-navy btn-sm">
            <i class="bi bi-plus-circle me-1"></i>Submit New Grievance
        </a>
    </div>
    <?php if (empty($recentIssues)): ?>
        <div class="text-center py-4 text-muted">
            <i class="bi bi-inbox fs-1 d-block mb-2"></i>
            No grievances found.
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Tracking ID</th>
                        <th>Title</th>
                        <th>Category</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Submitted</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentIssues as $issue): ?>
                        <tr>
                            <td class="fw-semibold text-primary"><?= e($issue['tracking_id']) ?></td>
                            <td><?= e($issue['title']) ?></td>
                            <td><?= e($issue['category_name']) ?></td>
                            <td><span class="badge <?= priority_badge_class($issue['priority']) ?>"><?= e($issue['priority']) ?></span></td>
                            <td><span class="badge <?= status_badge_class($issue['status']) ?>"><?= e($issue['status']) ?></span></td>
                            <td class="small text-muted"><?= e(date('d M Y', strtotime($issue['created_at']))) ?></td>
                            <td class="text-end">
                                <a href="<?= e(BASE_URL) ?>/student/grievance_details.php?id=<?= (int)$issue['id'] ?>" class="btn btn-outline-primary btn-sm">
                                    View Details
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php render_portal_end(); ?>
