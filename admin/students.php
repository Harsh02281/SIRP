<?php
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/portal_layout.php';
require_admin();
$pdo = get_db();

$q = trim((string)($_GET['q'] ?? ''));
$viewStudentId = (int)($_GET['student_id'] ?? 0);

$sql = "SELECT s.*,
               COUNT(i.id) AS total_issues,
               SUM(CASE WHEN i.status = 'Resolved' THEN 1 ELSE 0 END) AS resolved_issues
        FROM students s
        LEFT JOIN issues i ON s.id = i.student_id
        WHERE 1=1";
$params = [];
if ($q !== '') {
    $sql .= " AND (s.full_name LIKE ? OR s.roll_number LIKE ? OR s.email LIKE ? OR s.course LIKE ?)";
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like);
}
$sql .= " GROUP BY s.id ORDER BY s.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$students = $stmt->fetchAll();

$studentHistory = [];
$selectedStudent = null;
if ($viewStudentId > 0) {
    $sStmt = $pdo->prepare("SELECT * FROM students WHERE id = ?");
    $sStmt->execute([$viewStudentId]);
    $selectedStudent = $sStmt->fetch();
    if ($selectedStudent) {
        $hStmt = $pdo->prepare(
            "SELECT i.*, c.name AS category_name
             FROM issues i
             JOIN categories c ON i.category_id = c.id
             WHERE i.student_id = ?
             ORDER BY i.created_at DESC"
        );
        $hStmt->execute([$viewStudentId]);
        $studentHistory = $hStmt->fetchAll();
    }
}

render_portal_start('Manage Students', 'admin', 'students');
?>

<div class="sirp-card p-4 mb-4">
    <form method="GET" action="" class="d-flex gap-2">
        <input type="text" name="q" class="form-control" placeholder="Search by name, roll number, email, or course..." value="<?= e($q) ?>">
        <button type="submit" class="btn btn-navy"><i class="bi bi-search me-1"></i>Search</button>
        <?php if ($q !== ''): ?>
            <a href="<?= e(BASE_URL) ?>/admin/students.php" class="btn btn-outline-secondary">Reset</a>
        <?php endif; ?>
    </form>
</div>

<?php if ($selectedStudent): ?>
    <div class="sirp-card p-4 mb-4 border-primary">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold mb-0">
                Grievance History: <?= e($selectedStudent['full_name']) ?> (<?= e($selectedStudent['roll_number']) ?>)
            </h5>
            <a href="<?= e(BASE_URL) ?>/admin/students.php" class="btn btn-outline-secondary btn-sm">Close</a>
        </div>
        <?php if (empty($studentHistory)): ?>
            <p class="text-muted mb-0">This student has not submitted any grievances.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Tracking ID</th>
                            <th>Title</th>
                            <th>Category</th>
                            <th>Status</th>
                            <th>Submitted</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($studentHistory as $h): ?>
                            <tr>
                                <td class="fw-semibold text-primary"><?= e($h['tracking_id']) ?></td>
                                <td><?= e($h['title']) ?></td>
                                <td><?= e($h['category_name']) ?></td>
                                <td><span class="badge <?= status_badge_class($h['status']) ?>"><?= e($h['status']) ?></span></td>
                                <td class="small text-muted"><?= e(date('d M Y', strtotime($h['created_at']))) ?></td>
                                <td class="text-end">
                                    <a href="<?= e(BASE_URL) ?>/admin/grievance_manage.php?id=<?= (int)$h['id'] ?>" class="btn btn-navy btn-sm">Manage</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<div class="sirp-card p-4">
    <h5 class="fw-bold mb-3">Registered Students (<?= count($students) ?>)</h5>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Name</th>
                    <th>Roll Number</th>
                    <th>Course &amp; Sem</th>
                    <th>Contact</th>
                    <th>Grievances</th>
                    <th class="text-end">History</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($students as $st): ?>
                    <tr>
                        <td class="fw-semibold"><?= e($st['full_name']) ?></td>
                        <td><?= e($st['roll_number']) ?></td>
                        <td><?= e($st['course']) ?> (Sem <?= (int)$st['semester'] ?>)</td>
                        <td class="small">
                            <div><?= e($st['email']) ?></div>
                            <div class="text-muted"><?= e($st['mobile_number']) ?></div>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border">
                                <?= (int)$st['total_issues'] ?> total / <?= (int)$st['resolved_issues'] ?> resolved
                            </span>
                        </td>
                        <td class="text-end">
                            <a href="<?= e(BASE_URL) ?>/admin/students.php?student_id=<?= (int)$st['id'] ?>" class="btn btn-outline-primary btn-sm">
                                View History
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php render_portal_end(); ?>
