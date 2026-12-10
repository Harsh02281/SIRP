<?php
require_once __DIR__ . '/includes/security.php';
start_secure_session();

$pageTitle = 'About Us';
require_once __DIR__ . '/includes/header.php';
?>

<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-9">
                <div class="sirp-card p-4 p-md-5">
                    <span class="badge bg-primary-subtle text-primary fw-semibold mb-2">About SIRP</span>
                    <h1 class="fw-bold mb-3">Student Grievance Resolution Portal</h1>
                    <p class="lead text-muted mb-4">
                        SIRP is a centralized university grievance management system built to ensure every student concern
                        is heard, tracked, and resolved fairly.
                    </p>
                    <hr class="my-4">
                    <div class="row g-4">
                        <div class="col-md-6">
                            <h5 class="fw-bold"><i class="bi bi-bullseye text-primary me-2"></i>Our Mission</h5>
                            <p class="text-muted small">
                                To provide a transparent, paperless, and accountable channel between students and university
                                administration, reducing resolution turnaround times across all departments.
                            </p>
                        </div>
                        <div class="col-md-6">
                            <h5 class="fw-bold"><i class="bi bi-diagram-3 text-primary me-2"></i>Departments Covered</h5>
                            <p class="text-muted small">
                                Academic Affairs, Hostel &amp; Mess, Central Library, Accounts &amp; Fees, Transportation,
                                IT &amp; Campus Wi-Fi, Infrastructure, and Examination Cell.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
