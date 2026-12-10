<footer class="sirp-footer py-4">
    <div class="container">
        <div class="row gy-3 align-items-center">
            <div class="col-md-6">
                <h6 class="text-white fw-bold mb-1">
                    <i class="bi bi-shield-check me-2"></i><?= e(APP_NAME) ?>
                </h6>
                <p class="small mb-0 text-white-50">
                    Transparent, accountable, and timely university grievance redressal system.
                </p>
            </div>
            <div class="col-md-6 text-md-end small">
                <a href="<?= e(BASE_URL) ?>/index.php" class="text-white-50 text-decoration-none me-3">Home</a>
                <a href="<?= e(BASE_URL) ?>/about.php" class="text-white-50 text-decoration-none me-3">About Us</a>
                <a href="<?= e(BASE_URL) ?>/contact.php" class="text-white-50 text-decoration-none me-3">Contact</a>
                <a href="<?= e(BASE_URL) ?>/auth/admin_login.php" class="text-white-50 text-decoration-none">Admin Portal</a>
                <div class="mt-2 text-white-50">&copy; <?= date('Y') ?> SIRP University Grievance Cell. All rights reserved.</div>
            </div>
        </div>
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(BASE_URL) ?>/assets/js/app.js"></script>
</body>
</html>
