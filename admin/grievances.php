<?php
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/portal_layout.php';
require_admin();
$pdo = get_db();

$categories = $pdo->query("SELECT id, name FROM categories ORDER BY name ASC")->fetchAll();

$q = trim((string)($_GET['q'] ?? ''));
$catId = (int)($_GET['category_id'] ?? 0);
$status = (string)($_GET['status'] ?? '');
$department = trim((string)($_GET['department'] ?? ''));
$date = trim((string)($_GET['date'] ?? ''));

$sql = "SELECT i.*, s.full_name AS student_name, s.roll_number, c.name AS category_name
        FROM issues i
        JOIN students s ON i.student_id = s.id
        JOIN categories c ON i.category_id = c.id
        WHERE 1=1";
$params = [];

if ($q !== '') {
    $sql .= " AND (i.tracking_id LIKE ? OR s.full_name LIKE ? OR s.roll_number LIKE ? OR i.title LIKE ?)";
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like);
}
if ($catId > 0) {
    $sql .= " AND i.category_id = ?";
    $params[] = $catId;
}
if ($status !== '' && in_array($status, STATUS_LIST, true)) {
    $sql .= " AND i.status = ?";
    $params[] = $status;
}
if ($department !== '' && in_array($department, DEPARTMENT_LIST, true)) {
    $sql .= " AND i.assigned_department = ?";
    $params[] = $department;
}
if ($date !== '') {
    $sql .= " AND DATE(i.created_at) = ?";
    $params[] = $date;
}

$sql .= " ORDER BY i.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$issues = $stmt->fetchAll();

render_portal_start('Manage Grievances', 'admin', 'grievances');
?>

<div class="sirp-card p-4 mb-4">
    <form method="GET" action="" class="row g-3 align-items-end">
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Search (Tracking ID, Student, Roll No)</label>
            <input type="text" name="q" class="form-control" value="<?= e($q) ?>" placeholder="#SIRP-0001, Name, or Roll No">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Category</label>
            <select name="category_id" class="form-select">
                <option value="0">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int)$cat['id'] ?>" <?= $catId === (int)$cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Department</label>
            <select name="department" class="form-select">
                <option value="">All Departments</option>
                <?php foreach (DEPARTMENT_LIST as $dept): ?>
                    <option value="<?= e($dept) ?>" <?= $department === $dept ? 'selected' : '' ?>><?= e($dept) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Status</label>
            <select name="status" class="form-select">
                <option value="">All</option>
                <?php foreach (STATUS_LIST as $s): ?>
                    <option value="<?= e($s) ?>" <?= $status === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <div class="flex-grow-1">
                <label class="form-label small fw-semibold">Date</label>
                <input type="date" name="date" class="form-control" value="<?= e($date) ?>">
            </div>
            <button type="submit" class="btn btn-navy align-self-end"><i class="bi bi-search"></i></button>
            <a href="<?= e(BASE_URL) ?>/admin/grievances.php" class="btn btn-outline-secondary align-self-end">Reset</a>
        </div>
    </form>
</div>

<div class="sirp-card p-4">
    <h5 class="fw-bold mb-3">All Grievances (<?= count($issues) ?>)</h5>
    <?php if (empty($issues)): ?>
        <p class="text-muted mb-0">No grievances match the selected filters.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Tracking ID</th>
                        <th>Student</th>
                        <th>Title</th>
                        <th>Category</th>
                        <th>Department</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Submitted</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($issues as $issue): ?>
                        <tr>
                            <td class="fw-semibold text-primary"><?= e($issue['tracking_id']) ?></td>
                            <td>
                                <div><?= e($issue['student_name']) ?></div>
                                <div class="small text-muted"><?= e($issue['roll_number']) ?></div>
                            </td>
                            <td><?= e($issue['title']) ?></td>
                            <td><?= e($issue['category_name']) ?></td>
                            <td><?= e($issue['assigned_department'] ?: 'Not Assigned') ?></td>
                            <td><span class="badge <?= priority_badge_class($issue['priority']) ?>"><?= e($issue['priority']) ?></span></td>
                            <td><span class="badge <?= status_badge_class($issue['status']) ?>"><?= e($issue['status']) ?></span></td>
                            <td class="small text-muted"><?= e(date('d M Y', strtotime($issue['created_at']))) ?></td>
                            <td class="text-end">
                                <a href="<?= e(BASE_URL) ?>/admin/grievance_manage.php?id=<?= (int)$issue['id'] ?>" class="btn btn-navy btn-sm">
                                    Manage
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
