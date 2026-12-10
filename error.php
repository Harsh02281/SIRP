<?php
require_once __DIR__ . '/includes/security.php';
start_secure_session();
http_response_code(500);
$pageTitle = 'Error';
require_once __DIR__ . '/includes/header.php';
?>
<section class="py-5">
    <div class="container text-center py-5">
        <div class="display-3 fw-bold text-danger"><i class="bi bi-exclamation-triangle"></i></div>
        <h2 class="fw-bold mb-3">Something Went Wrong</h2>
        <p class="text-muted mb-4">An unexpected error occurred. Please try again or return to the homepage.</p>
        <a href="<?= e(BASE_URL) ?>/index.php" class="btn btn-navy px-4">
            <i class="bi bi-house-door me-2"></i>Return to Home
        </a>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
