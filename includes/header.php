<?php
if (!isset($pageTitle)) {
    $pageTitle = APP_NAME;
}
$currentScript = basename($_SERVER['PHP_SELF'] ?? '');
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | <?= e(APP_SHORT) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(BASE_URL) ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark sirp-navbar sticky-top">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="<?= e(BASE_URL) ?>/index.php">
            <i class="bi bi-shield-check fs-4"></i>
            <span>SIRP Portal</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link <?= $currentScript === 'index.php' ? 'active' : '' ?>" href="<?= e(BASE_URL) ?>/index.php">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $currentScript === 'about.php' ? 'active' : '' ?>" href="<?= e(BASE_URL) ?>/about.php">About Us</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $currentScript === 'contact.php' ? 'active' : '' ?>" href="<?= e(BASE_URL) ?>/contact.php">Contact Us</a>
                </li>
            </ul>
            <div class="d-flex flex-wrap gap-2">
                <?php if (!empty($_SESSION['user_id']) && ($_SESSION['user_role'] ?? '') === 'student'): ?>
                    <a href="<?= e(BASE_URL) ?>/student/dashboard.php" class="btn btn-light btn-sm fw-semibold">
                        <i class="bi bi-speedometer2 me-1"></i>Student Dashboard
                    </a>
                <?php elseif (!empty($_SESSION['user_id']) && ($_SESSION['user_role'] ?? '') === 'admin'): ?>
                    <a href="<?= e(BASE_URL) ?>/admin/dashboard.php" class="btn btn-light btn-sm fw-semibold">
                        <i class="bi bi-shield-lock me-1"></i>Admin Dashboard
                    </a>
                <?php else: ?>
                    <a href="<?= e(BASE_URL) ?>/auth/student_login.php" class="btn btn-outline-light btn-sm">
                        <i class="bi bi-box-arrow-in-right me-1"></i>Student Login
                    </a>
                    <a href="<?= e(BASE_URL) ?>/auth/student_register.php" class="btn btn-light btn-sm text-primary fw-semibold">
                        <i class="bi bi-person-plus me-1"></i>Register
                    </a>
                    <a href="<?= e(BASE_URL) ?>/auth/admin_login.php" class="btn btn-warning btn-sm fw-semibold text-dark">
                        <i class="bi bi-shield-lock me-1"></i>Admin
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
<?php if ($flash): ?>
<div class="container mt-3">
    <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show" role="alert">
        <?= e($flash['message']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
</div>
<?php endif; ?>
