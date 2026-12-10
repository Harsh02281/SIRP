<?php
/**
 * Renders the opening HTML and sidebar for Student or Admin portal pages.
 * Expects: $pageTitle, $portalRole ('student'|'admin'), $activePage (string)
 */
function render_portal_start(string $pageTitle, string $portalRole, string $activePage): void
{
    $flash = get_flash();
    $userName = $_SESSION['user_name'] ?? 'User';
    $navItems = $portalRole === 'admin' ? [
        ['id' => 'dashboard',  'label' => 'Dashboard',         'icon' => 'bi-speedometer2',      'href' => BASE_URL . '/admin/dashboard.php'],
        ['id' => 'grievances', 'label' => 'Manage Grievances', 'icon' => 'bi-inboxes',           'href' => BASE_URL . '/admin/grievances.php'],
        ['id' => 'categories', 'label' => 'Categories',        'icon' => 'bi-tags',              'href' => BASE_URL . '/admin/categories.php'],
        ['id' => 'students',   'label' => 'Manage Students',   'icon' => 'bi-people',            'href' => BASE_URL . '/admin/students.php'],
        ['id' => 'reports',    'label' => 'Reports & Analytics','icon' => 'bi-bar-chart-line',   'href' => BASE_URL . '/admin/reports.php'],
        ['id' => 'inquiries',  'label' => 'Contact Inquiries', 'icon' => 'bi-envelope-open',     'href' => BASE_URL . '/admin/inquiries.php'],
        ['id' => 'password',   'label' => 'Change Password',   'icon' => 'bi-key',               'href' => BASE_URL . '/admin/change_password.php'],
    ] : [
        ['id' => 'dashboard',  'label' => 'Dashboard',         'icon' => 'bi-speedometer2',      'href' => BASE_URL . '/student/dashboard.php'],
        ['id' => 'submit',     'label' => 'Submit Grievance',  'icon' => 'bi-plus-circle',       'href' => BASE_URL . '/student/submit_grievance.php'],
        ['id' => 'grievances', 'label' => 'My Grievances',     'icon' => 'bi-list-check',        'href' => BASE_URL . '/student/my_grievances.php'],
        ['id' => 'profile',    'label' => 'My Profile',        'icon' => 'bi-person-circle',     'href' => BASE_URL . '/student/profile.php'],
    ];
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
<div class="portal-wrapper">
    <aside class="portal-sidebar no-print" id="portalSidebar">
        <div class="brand-box d-flex align-items-center justify-content-between">
            <a href="<?= e(BASE_URL) ?>/index.php" class="text-white text-decoration-none d-flex align-items-center gap-2 fw-bold fs-5">
                <i class="bi bi-shield-check"></i>
                <span>SIRP <?= $portalRole === 'admin' ? 'Admin' : 'Student' ?></span>
            </a>
        </div>
        <nav class="nav flex-column py-3 flex-grow-1">
            <?php foreach ($navItems as $item): ?>
                <a class="nav-link <?= $activePage === $item['id'] ? 'active' : '' ?>" href="<?= e($item['href']) ?>">
                    <i class="bi <?= e($item['icon']) ?>"></i>
                    <span><?= e($item['label']) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="p-3 border-top border-light border-opacity-10">
            <a href="<?= e(BASE_URL) ?>/auth/logout.php" class="btn btn-outline-light btn-sm w-100">
                <i class="bi bi-box-arrow-right me-1"></i>Logout
            </a>
        </div>
    </aside>
    <div class="portal-main">
        <header class="portal-topbar no-print">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-outline-secondary btn-sm d-lg-none" id="sidebarToggle" type="button">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <h5 class="mb-0 fw-bold text-dark"><?= e($pageTitle) ?></h5>
            </div>
            <div class="d-flex align-items-center gap-3">
                <span class="badge bg-light text-dark border px-3 py-2">
                    <i class="bi bi-person-badge me-1 text-primary"></i><?= e($userName) ?>
                </span>
            </div>
        </header>
        <main class="portal-content">
            <?php if ($flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show" role="alert">
                    <?= e($flash['message']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
    <?php
}

function render_portal_end(): void
{
    ?>
        </main>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(BASE_URL) ?>/assets/js/app.js"></script>
</body>
</html>
    <?php
}
