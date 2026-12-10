<?php
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/portal_layout.php';
$studentId = require_student();
$pdo = get_db();

$search = trim((string)($_GET['q'] ?? ''));
$status = (string)($_GET['status'] ?? '');

$sql = "SELECT i.*, c.name AS category_name
        FROM issues i
        JOIN categories c ON i.category_id = c.id
        WHERE i.student_id = ?";
$params = [$studentId];

if ($search !== '') {
    $sql .= " AND (i.tracking_id LIKE ? OR i.title LIKE ?)";
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}
if ($status !== '' && in_array($status, STATUS_LIST, true)) {
    $sql .= " AND i.status = ?";
    $params[] = $status;
}
$sql .= " ORDER BY i.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$issues = $stmt->fetchAll();

render_portal_start('My Grievances', 'student', 'grievances');
?>

<div class="sirp-card p-4 mb-4">
    <form method="GET" action="" class="row g-3 align-items-end">
        <div class="col-md-5">
            <label class="form-label small fw-semibold">Search by Tracking ID or Title</label>
            <input type="text" name="q" class="form-control" placeholder="e.g. #SIRP-0001 or Wi-Fi" value="<?= e($search) ?>">
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold">Filter by Status</label>
            <select name="status" class="form-select">
                <option value="">All Statuses</option>
                <?php foreach (STATUS_LIST as $s): ?>
                    <option value="<?= e($s) ?>" <?= $status === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-navy flex-grow-1"><i class="bi bi-funnel me-1"></i>Filter</button>
            <a href="<?= e(BASE_URL) ?>/student/my_grievances.php" class="btn btn-outline-secondary">Reset</a>
        </div>
    </form>
</div>

<div class="sirp-card p-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0">Submitted Complaints (<?= count($issues) ?>)</h5>
        <a href="<?= e(BASE_URL) ?>/student/submit_grievance.php" class="btn btn-navy btn-sm">
            <i class="bi bi-plus-circle me-1"></i>New Grievance
        </a>
    </div>
    <?php if (empty($issues)): ?>
        <div class="text-center py-5 text-muted">
            <i class="bi bi-inbox fs-1 d-block mb-2"></i>
            No grievances match your criteria.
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
                        <th>Submitted On</th>
                        <th class="text-end">Details</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($issues as $issue): ?>
                        <tr>
                            <td class="fw-semibold text-primary"><?= e($issue['tracking_id']) ?></td>
                            <td><?= e($issue['title']) ?></td>
                            <td><?= e($issue['category_name']) ?></td>
                            <td><span class="badge <?= priority_badge_class($issue['priority']) ?>"><?= e($issue['priority']) ?></span></td>
                            <td><span class="badge <?= status_badge_class($issue['status']) ?>"><?= e($issue['status']) ?></span></td>
                            <td class="small text-muted"><?= e(date('d M Y, h:i A', strtotime($issue['created_at']))) ?></td>
                            <td class="text-end">
                                <a href="<?= e(BASE_URL) ?>/student/grievance_details.php?id=<?= (int)$issue['id'] ?>" class="btn btn-outline-primary btn-sm">
                                    <i class="bi bi-eye me-1"></i>View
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
