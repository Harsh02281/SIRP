<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => BASE_URL . '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();

    // Enforce idle session timeout
    if (!empty($_SESSION['user_id']) && isset($_SESSION['last_activity'])) {
        if ((time() - (int)$_SESSION['last_activity']) > SESSION_TIMEOUT_SECONDS) {
            $_SESSION = [];
            session_destroy();
            session_start();
            $_SESSION['flash'] = ['type' => 'warning', 'message' => 'Your session expired due to inactivity. Please log in again.'];
        }
    }
    if (!empty($_SESSION['user_id'])) {
        $_SESSION['last_activity'] = time();
    } else {
        auto_login_from_remember_cookie();
    }
}

function issue_remember_me_token(PDO $pdo, int $studentId): void
{
    $selector = bin2hex(random_bytes(16));
    $validator = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $validator);
    $expiresAt = date('Y-m-d H:i:s', time() + (REMEMBER_ME_DAYS * 86400));

    $stmt = $pdo->prepare("INSERT INTO remember_tokens (student_id, selector, token_hash, expires_at) VALUES (?, ?, ?, ?)");
    $stmt->execute([$studentId, $selector, $tokenHash, $expiresAt]);

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    setcookie('sirp_remember', $selector . ':' . $validator, [
        'expires'  => time() + (REMEMBER_ME_DAYS * 86400),
        'path'     => BASE_URL . '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function auto_login_from_remember_cookie(): void
{
    $cookie = $_COOKIE['sirp_remember'] ?? '';
    if (!is_string($cookie) || !str_contains($cookie, ':')) {
        return;
    }
    [$selector, $validator] = explode(':', $cookie, 2);
    if ($selector === '' || $validator === '') {
        return;
    }

    try {
        $pdo = get_db();
        $stmt = $pdo->prepare(
            "SELECT rt.id AS rt_id, rt.student_id, rt.token_hash, rt.expires_at, s.full_name, s.is_active
             FROM remember_tokens rt
             JOIN students s ON rt.student_id = s.id
             WHERE rt.selector = ? LIMIT 1"
        );
        $stmt->execute([$selector]);
        $row = $stmt->fetch();

        if (!$row || strtotime($row['expires_at']) < time() || (int)$row['is_active'] !== 1) {
            clear_remember_me_cookie();
            return;
        }

        $calcHash = hash('sha256', $validator);
        if (!hash_equals($row['token_hash'], $calcHash)) {
            $pdo->prepare("DELETE FROM remember_tokens WHERE id = ?")->execute([$row['rt_id']]);
            clear_remember_me_cookie();
            return;
        }

        // Rotate token on use
        $pdo->prepare("DELETE FROM remember_tokens WHERE id = ?")->execute([$row['rt_id']]);
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$row['student_id'];
        $_SESSION['user_role'] = 'student';
        $_SESSION['user_name'] = $row['full_name'];
        $_SESSION['last_activity'] = time();
        issue_remember_me_token($pdo, (int)$row['student_id']);
    } catch (Throwable $e) {
        // Ignore if DB not ready
    }
}

function clear_remember_me_cookie(): void
{
    $cookie = $_COOKIE['sirp_remember'] ?? '';
    if (is_string($cookie) && str_contains($cookie, ':')) {
        [$selector] = explode(':', $cookie, 2);
        try {
            $pdo = get_db();
            $pdo->prepare("DELETE FROM remember_tokens WHERE selector = ?")->execute([$selector]);
        } catch (Throwable $e) {
        }
    }
    setcookie('sirp_remember', '', [
        'expires'  => time() - 3600,
        'path'     => BASE_URL . '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    start_secure_session();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    start_secure_session();
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        die('Invalid or expired security token. Please refresh the page and try again.');
    }
}

function redirect(string $path): void
{
    if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')) {
        header('Location: ' . $path);
    } else {
        header('Location: ' . BASE_URL . '/' . ltrim($path, '/'));
    }
    exit;
}

function set_flash(string $type, string $message): void
{
    start_secure_session();
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    start_secure_session();
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function require_student(): int
{
    start_secure_session();
    if (empty($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'student') {
        set_flash('warning', 'Please log in as a student to access that page.');
        redirect('auth/student_login.php');
    }
    return (int)$_SESSION['user_id'];
}

function require_admin(): int
{
    start_secure_session();
    if (empty($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
        set_flash('warning', 'Administrator authentication required.');
        redirect('auth/admin_login.php');
    }
    return (int)$_SESSION['user_id'];
}

function generate_tracking_id(PDO $pdo): string
{
    $stmt = $pdo->query("SELECT COALESCE(MAX(id), 0) + 1 AS next_num FROM issues");
    $nextNum = (int)$stmt->fetchColumn();
    return sprintf('#SIRP-%04d', $nextNum);
}

/**
 * Validates and stores an uploaded issue attachment.
 * Returns ['path' => string|null, 'original_name' => string|null, 'error' => string|null]
 */
function handle_issue_upload(array $file): array
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['path' => null, 'original_name' => null, 'error' => null];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['path' => null, 'original_name' => null, 'error' => 'File upload failed. Please try again.'];
    }

    if (($file['size'] ?? 0) > MAX_UPLOAD_BYTES) {
        return ['path' => null, 'original_name' => null, 'error' => 'Attachment exceeds the 2 MB maximum size limit.'];
    }

    $originalName = basename((string)($file['name'] ?? 'file'));
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_EXTENSIONS, true)) {
        return ['path' => null, 'original_name' => null, 'error' => 'Invalid file type. Allowed: JPG, JPEG, PNG, PDF, DOC, DOCX.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowedMimes = ALLOWED_MIME_TYPES[$ext] ?? [];
    if (!in_array($mime, $allowedMimes, true)) {
        return ['path' => null, 'original_name' => null, 'error' => 'File content does not match its extension.'];
    }

    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }

    $safeName = bin2hex(random_bytes(16)) . '.' . $ext;
    $destPath = UPLOAD_DIR . DIRECTORY_SEPARATOR . $safeName;
    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        return ['path' => null, 'original_name' => null, 'error' => 'Could not save uploaded file.'];
    }

    return [
        'path'          => 'uploads/issues/' . $safeName,
        'original_name' => $originalName,
        'error'         => null,
    ];
}

function status_badge_class(string $status): string
{
    return match ($status) {
        'Pending'     => 'badge-status-pending',
        'In Progress' => 'badge-status-progress',
        'Resolved'    => 'badge-status-resolved',
        'Rejected'    => 'badge-status-rejected',
        default       => 'bg-secondary',
    };
}

function priority_badge_class(string $priority): string
{
    return match ($priority) {
        'Low'    => 'badge-priority-low',
        'Medium' => 'badge-priority-medium',
        'High'   => 'badge-priority-high',
        'Urgent' => 'badge-priority-urgent',
        default  => 'bg-secondary',
    };
}
