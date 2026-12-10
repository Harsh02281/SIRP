<?php
require_once __DIR__ . '/includes/security.php';
start_secure_session();

$stats = [
    'total' => 0,
    'resolved' => 0,
    'in_progress' => 0,
    'students' => 0,
];
try {
    $pdo = get_db();
    $stats['total'] = (int)$pdo->query("SELECT COUNT(*) FROM issues")->fetchColumn();
    $stats['resolved'] = (int)$pdo->query("SELECT COUNT(*) FROM issues WHERE status = 'Resolved'")->fetchColumn();
    $stats['in_progress'] = (int)$pdo->query("SELECT COUNT(*) FROM issues WHERE status = 'In Progress'")->fetchColumn();
    $stats['students'] = (int)$pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
} catch (Throwable $e) {
    // Keep zeroed stats if DB is not yet initialized
}

$pageTitle = 'Home';
require_once __DIR__ . '/includes/header.php';
?>

<section class="sirp-hero">
    <div class="container">
        <div class="row align-items-center gy-4">
            <div class="col-lg-7">
                <span class="badge bg-light text-primary fw-semibold px-3 py-2 mb-3">
                    <i class="bi bi-mortarboard-fill me-1"></i>Official University Grievance Cell
                </span>
                <h1 class="display-5 fw-bold mb-3">Student Grievance Resolution Portal (SIRP)</h1>
                <p class="lead text-white-50 mb-4">
                    A transparent, accountable, and structured digital platform for students to submit academic, hostel,
                    infrastructure, and administrative grievances and track their resolution in real time.
                </p>
                <div class="d-flex flex-wrap gap-3">
                    <a href="<?= e(BASE_URL) ?>/auth/student_register.php" class="btn btn-light btn-lg fw-semibold text-primary px-4">
                        <i class="bi bi-person-plus me-2"></i>Register as Student
                    </a>
                    <a href="<?= e(BASE_URL) ?>/auth/student_login.php" class="btn btn-outline-light btn-lg px-4">
                        <i class="bi bi-box-arrow-in-right me-2"></i>Student Login
                    </a>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="sirp-hero-card">
                    <h5 class="fw-bold mb-3"><i class="bi bi-activity me-2"></i>Live Portal Statistics</h5>
                    <div class="row g-3">
                        <div class="col-6">
                            <div class="p-3 rounded bg-white bg-opacity-10">
                                <div class="fs-2 fw-bold"><?= $stats['total'] ?></div>
                                <div class="small text-white-50">Total Grievances</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 rounded bg-white bg-opacity-10">
                                <div class="fs-2 fw-bold"><?= $stats['resolved'] ?></div>
                                <div class="small text-white-50">Resolved</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 rounded bg-white bg-opacity-10">
                                <div class="fs-2 fw-bold"><?= $stats['in_progress'] ?></div>
                                <div class="small text-white-50">In Progress</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 rounded bg-white bg-opacity-10">
                                <div class="fs-2 fw-bold"><?= $stats['students'] ?></div>
                                <div class="small text-white-50">Registered Students</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="py-5 bg-white">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="fw-bold text-dark">How SIRP Works</h2>
            <p class="text-muted">Four simple steps from submission to verified resolution</p>
        </div>
        <div class="row g-4">
            <div class="col-md-6 col-lg-3">
                <div class="sirp-card sirp-card-hover p-4 h-100 text-center">
                    <div class="stat-icon mx-auto mb-3"><i class="bi bi-person-check"></i></div>
                    <h5 class="fw-bold">1. Register &amp; Login</h5>
                    <p class="text-muted small mb-0">Create your student account using your college roll number and university email.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="sirp-card sirp-card-hover p-4 h-100 text-center">
                    <div class="stat-icon mx-auto mb-3"><i class="bi bi-file-earmark-plus"></i></div>
                    <h5 class="fw-bold">2. Submit Grievance</h5>
                    <p class="text-muted small mb-0">Select category, priority, describe the issue, and attach supporting documents.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="sirp-card sirp-card-hover p-4 h-100 text-center">
                    <div class="stat-icon mx-auto mb-3"><i class="bi bi-search"></i></div>
                    <h5 class="fw-bold">3. Track Progress</h5>
                    <p class="text-muted small mb-0">Receive a unique <code>#SIRP-XXXX</code> tracking ID and monitor status updates.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="sirp-card sirp-card-hover p-4 h-100 text-center">
                    <div class="stat-icon mx-auto mb-3"><i class="bi bi-check2-circle"></i></div>
                    <h5 class="fw-bold">4. Timely Resolution</h5>
                    <p class="text-muted small mb-0">Concerned departments review, act, and record official remarks in your history.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="fw-bold text-dark">Key Portal Features</h2>
            <p class="text-muted">Designed for security, accountability, and ease of use</p>
        </div>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="sirp-card p-4 h-100">
                    <h5 class="fw-bold mb-2"><i class="bi bi-shield-lock text-primary me-2"></i>Role-Based Security</h5>
                    <p class="text-muted small mb-0">Strict separation between student and administrator portals with CSRF protection, prepared statements, and encrypted passwords.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="sirp-card p-4 h-100">
                    <h5 class="fw-bold mb-2"><i class="bi bi-clock-history text-primary me-2"></i>Complete Audit Trail</h5>
                    <p class="text-muted small mb-0">Every status change, department assignment, and official remark is logged chronologically for full transparency.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="sirp-card p-4 h-100">
                    <h5 class="fw-bold mb-2"><i class="bi bi-file-earmark-spreadsheet text-primary me-2"></i>Analytics &amp; CSV Reports</h5>
                    <p class="text-muted small mb-0">Administrators can filter grievances by date, category, or status and export printable or CSV reports.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="py-5 bg-white border-top">
    <div class="container">
        <div class="row align-items-center gy-4">
            <div class="col-lg-8">
                <h3 class="fw-bold mb-2">Need Assistance or Have Questions?</h3>
                <p class="text-muted mb-0">Reach out to the University Grievance Redressal Cell directly through our contact page.</p>
            </div>
            <div class="col-lg-4 text-lg-end">
                <a href="<?= e(BASE_URL) ?>/contact.php" class="btn btn-navy btn-lg px-4">
                    <i class="bi bi-envelope me-2"></i>Contact Us
                </a>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
