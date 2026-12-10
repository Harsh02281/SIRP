<?php
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/portal_layout.php';
require_admin();
$pdo = get_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    if ($id > 0) {
        $pdo->prepare("DELETE FROM contact_messages WHERE id = ?")->execute([$id]);
        set_flash('success', 'Inquiry deleted.');
    }
    redirect('admin/inquiries.php');
}

$messages = $pdo->query("SELECT * FROM contact_messages ORDER BY created_at DESC")->fetchAll();

render_portal_start('Contact Inquiries', 'admin', 'inquiries');
?>

<div class="sirp-card p-4">
    <h5 class="fw-bold mb-3">Public Contact Inquiries (<?= count($messages) ?>)</h5>
    <?php if (empty($messages)): ?>
        <p class="text-muted mb-0">No contact inquiries received yet.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Sender</th>
                        <th>Subject &amp; Message</th>
                        <th>Received</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($messages as $msg): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= e($msg['name']) ?></div>
                                <div class="small text-muted"><?= e($msg['email']) ?></div>
                            </td>
                            <td>
                                <div class="fw-semibold"><?= e($msg['subject']) ?></div>
                                <div class="small text-muted"><?= e($msg['message']) ?></div>
                            </td>
                            <td class="small text-muted"><?= e(date('d M Y, h:i A', strtotime($msg['created_at']))) ?></td>
                            <td class="text-end">
                                <form method="POST" action="" onsubmit="return confirm('Delete this inquiry?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int)$msg['id'] ?>">
                                    <button type="submit" class="btn btn-outline-danger btn-sm">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php render_portal_end(); ?>
