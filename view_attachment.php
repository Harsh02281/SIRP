<?php
require_once __DIR__ . '/includes/security.php';
start_secure_session();

if (empty($_SESSION['user_id']) || empty($_SESSION['user_role'])) {
    http_response_code(403);
    die('Authentication required to view attachments.');
}

$issueId = (int)($_GET['issue_id'] ?? 0);
if ($issueId <= 0) {
    http_response_code(400);
    die('Invalid issue ID.');
}

$pdo = get_db();
$stmt = $pdo->prepare("SELECT student_id, attachment_path, attachment_original_name FROM issues WHERE id = ?");
$stmt->execute([$issueId]);
$issue = $stmt->fetch();

if (!$issue || empty($issue['attachment_path'])) {
    http_response_code(404);
    die('Attachment not found.');
}

if ($_SESSION['user_role'] === 'student' && (int)$issue['student_id'] !== (int)$_SESSION['user_id']) {
    http_response_code(403);
    die('Access denied.');
}

$fullPath = ROOT_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $issue['attachment_path']);
if (!is_file($fullPath)) {
    http_response_code(404);
    die('File not found on server.');
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($fullPath) ?: 'application/octet-stream';
$origName = $issue['attachment_original_name'] ?: basename($fullPath);

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($fullPath));
header('Content-Disposition: inline; filename="' . str_replace('"', '', $origName) . '"');
header('X-Content-Type-Options: nosniff');
readfile($fullPath);
exit;
