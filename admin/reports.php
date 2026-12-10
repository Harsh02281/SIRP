<?php
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/portal_layout.php';
require_admin();
$pdo = get_db();

$fromDate = trim((string)($_GET['from'] ?? ''));
$toDate = trim((string)($_GET['to'] ?? ''));

$where = " WHERE 1=1";
$params = [];
if ($fromDate !== '') {
    $where .= " AND DATE(i.created_at) >= ?";
    $params[] = $fromDate;
}
if ($toDate !== '') {
    $where .= " AND DATE(i.created_at) <= ?";
    $params[] = $toDate;
}

$issuesStmt = $pdo->prepare(
    "SELECT i.tracking_id, i.title, c.name AS category_name, i.priority, i.status,
            i.assigned_department, s.full_name AS student_name, s.roll_number,
            i.created_at, i.resolved_at
     FROM issues i
     JOIN students s ON i.student_id = s.id
     JOIN categories c ON i.category_id = c.id
     {$where}
     ORDER BY i.created_at DESC"
);
$issuesStmt->execute($params);
$issues = $issuesStmt->fetchAll();

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="sirp_grievance_report_' . date('Ymd_His') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Tracking ID', 'Title', 'Category', 'Priority', 'Status', 'Department', 'Student Name', 'Roll Number', 'Submitted At', 'Resolved At']);
    foreach ($issues as $row) {
        fputcsv($out, [
            $row['tracking_id'],
            $row['title'],
            $row['category_name'],
            $row['priority'],
            $row['status'],
            $row['assigned_department'] ?: '',
            $row['student_name'],
            $row['roll_number'],
            $row['created_at'],
            $row['resolved_at'] ?: '',
        ]);
    }
    fclose($out);
    exit;
}

$statusStmt = $pdo->prepare("SELECT i.status, COUNT(*) AS cnt FROM issues i {$where} GROUP BY i.status");
$statusStmt->execute($params);
$statusReport = $statusStmt->fetchAll();

$catStmt = $pdo->prepare(
    "SELECT c.name, COUNT(i.id) AS cnt
     FROM categories c
     LEFT JOIN issues i ON c.id = i.category_id " . ($fromDate !== '' ? "AND DATE(i.created_at) >= ? " : "") . ($toDate !== '' ? "AND DATE(i.created_at) <= ? " : "") .
    "GROUP BY c.id, c.name ORDER BY cnt DESC"
);
$catStmt->execute($params);
$catReport = $catStmt->fetchAll();

render_portal_start('Reports & Analytics', 'admin', 'reports');
?>

<div class="sirp-card p-4 mb-4 no-print">
    <form method="GET" action="" class="row g-3 align-items-end">
        <div class="col-md-3">
            <label class="form-label small fw-semibold">From Date</label>
            <input type="date" name="from" class="form-control" value="<?= e($fromDate) ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">To Date</label>
            <input type="date" name="to" class="form-control" value="<?= e($toDate) ?>">
        </div>
        <div class="col-md-6 d-flex flex-wrap gap-2">
            <button type="submit" class="btn btn-navy"><i class="bi bi-funnel me-1"></i>Apply Filter</button>
            <a href="<?= e(BASE_URL) ?>/admin/reports.php" class="btn btn-outline-secondary">Reset</a>
            <button type="button" onclick="window.print()" class="btn btn-outline-primary"><i class="bi bi-printer me-1"></i>Print Report</button>
            <a href="<?= e(BASE_URL) ?>/admin/reports.php?from=<?= e($fromDate) ?>&to=<?= e($toDate) ?>&export=csv" class="btn btn-success">
                <i class="bi bi-file-earmark-spreadsheet me-1"></i>Download CSV
            </a>
        </div>
    </form>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-6">
        <div class="sirp-card p-4 h-100">
            <h5 class="fw-bold mb-3">Status-wise Report</h5>
            <table class="table table-sm mb-0">
                <thead class="table-light"><tr><th>Status</th><th class="text-end">Count</th></tr></thead>
                <tbody>
                    <?php foreach ($statusReport as $sr): ?>
                        <tr>
                            <td><span class="badge <?= status_badge_class($sr['status']) ?>"><?= e($sr['status']) ?></span></td>
                            <td class="text-end fw-bold"><?= (int)$sr['cnt'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="col-md-6">
        <div class="sirp-card p-4 h-100">
            <h5 class="fw-bold mb-3">Category-wise Report</h5>
            <table class="table table-sm mb-0">
                <thead class="table-light"><tr><th>Category</th><th class="text-end">Count</th></tr></thead>
                <tbody>
                    <?php foreach ($catReport as $cr): ?>
                        <tr>
                            <td><?= e($cr['name']) ?></td>
                            <td class="text-end fw-bold"><?= (int)$cr['cnt'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="sirp-card p-4">
    <h5 class="fw-bold mb-3">Detailed Grievance Report (<?= count($issues) ?>)</h5>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Tracking ID</th>
                    <th>Student</th>
                    <th>Title</th>
                    <th>Category</th>
                    <th>Status</th>
                    <th>Department</th>
                    <th>Submitted</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($issues as $row): ?>
                    <tr>
                        <td class="fw-semibold text-primary"><?= e($row['tracking_id']) ?></td>
                        <td><?= e($row['student_name']) ?> (<?= e($row['roll_number']) ?>)</td>
                        <td><?= e($row['title']) ?></td>
                        <td><?= e($row['category_name']) ?></td>
                        <td><span class="badge <?= status_badge_class($row['status']) ?>"><?= e($row['status']) ?></span></td>
                        <td><?= e($row['assigned_department'] ?: '-') ?></td>
                        <td class="small text-muted"><?= e(date('d M Y', strtotime($row['created_at']))) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php render_portal_end(); ?>
