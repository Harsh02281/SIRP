<?php
require_once __DIR__ . '/includes/security.php';
start_secure_session();
http_response_code(404);
$pageTitle = '404 - Page Not Found';
require_once __DIR__ . '/includes/header.php';
?>
<section class="py-5">
    <div class="container text-center py-5">
        <div class="display-1 fw-bold text-primary">404</div>
        <h2 class="fw-bold mb-3">Page Not Found</h2>
        <p class="text-muted mb-4">The page you are looking for does not exist or has been moved.</p>
        <a href="<?= e(BASE_URL) ?>/index.php" class="btn btn-navy px-4">
            <i class="bi bi-house-door me-2"></i>Return to Home
        </a>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
