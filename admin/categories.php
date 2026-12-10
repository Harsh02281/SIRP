<?php
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/portal_layout.php';
require_admin();
$pdo = get_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name = trim((string)($_POST['name'] ?? ''));
        $desc = trim((string)($_POST['description'] ?? ''));
        if ($name !== '') {
            try {
                $pdo->prepare("INSERT INTO categories (name, description, is_active) VALUES (?, ?, 1)")->execute([$name, $desc]);
                set_flash('success', 'Category added successfully.');
            } catch (Throwable $e) {
                set_flash('danger', 'Category name already exists.');
            }
        }
    } elseif ($action === 'edit') {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim((string)($_POST['name'] ?? ''));
        $desc = trim((string)($_POST['description'] ?? ''));
        if ($id > 0 && $name !== '') {
            $pdo->prepare("UPDATE categories SET name = ?, description = ? WHERE id = ?")->execute([$name, $desc, $id]);
            set_flash('success', 'Category updated.');
        }
    } elseif ($action === 'toggle') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("UPDATE categories SET is_active = 1 - is_active WHERE id = ?")->execute([$id]);
        set_flash('success', 'Category status updated.');
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $used = (int)$pdo->prepare("SELECT COUNT(*) FROM issues WHERE category_id = ?")->execute([$id]) ? 0 : 0;
        $chk = $pdo->prepare("SELECT COUNT(*) FROM issues WHERE category_id = ?");
        $chk->execute([$id]);
        if ((int)$chk->fetchColumn() > 0) {
            set_flash('warning', 'Cannot delete a category that has existing grievances. Deactivate it instead.');
        } else {
            $pdo->prepare("DELETE FROM categories WHERE id = ?")->execute([$id]);
            set_flash('success', 'Unused category deleted.');
        }
    }
    redirect('admin/categories.php');
}

$categories = $pdo->query(
    "SELECT c.*, COUNT(i.id) AS issue_count
     FROM categories c
     LEFT JOIN issues i ON c.id = i.category_id
     GROUP BY c.id
     ORDER BY c.name ASC"
)->fetchAll();

render_portal_start('Manage Categories', 'admin', 'categories');
?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="sirp-card p-4">
            <h5 class="fw-bold mb-3">Add New Category</h5>
            <form method="POST" action="">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Category Name</label>
                    <input type="text" name="name" class="form-control" required maxlength="100">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Description</label>
                    <textarea name="description" rows="3" class="form-control" maxlength="255"></textarea>
                </div>
                <button type="submit" class="btn btn-navy w-100"><i class="bi bi-plus-circle me-1"></i>Add Category</button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="sirp-card p-4">
            <h5 class="fw-bold mb-3">Existing Categories</h5>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Name</th>
                            <th>Issues</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $cat): ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold"><?= e($cat['name']) ?></div>
                                    <div class="small text-muted"><?= e($cat['description']) ?></div>
                                </td>
                                <td><?= (int)$cat['issue_count'] ?></td>
                                <td>
                                    <?php if ((int)$cat['is_active'] === 1): ?>
                                        <span class="badge bg-success-subtle text-success">Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary-subtle text-secondary">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <form method="POST" action="" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="toggle">
                                        <input type="hidden" name="id" value="<?= (int)$cat['id'] ?>">
                                        <button type="submit" class="btn btn-outline-secondary btn-sm">
                                            <?= (int)$cat['is_active'] === 1 ? 'Deactivate' : 'Activate' ?>
                                        </button>
                                    </form>
                                    <?php if ((int)$cat['issue_count'] === 0): ?>
                                        <form method="POST" action="" class="d-inline" onsubmit="return confirm('Delete this unused category?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= (int)$cat['id'] ?>">
                                            <button type="submit" class="btn btn-outline-danger btn-sm">Delete</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php render_portal_end(); ?>
