<?php
declare(strict_types=1);

define('APP_NAME', 'Student Grievance Resolution Portal (SIRP)');
define('APP_SHORT', 'SIRP');
define('BASE_URL', '/SIRP');
define('APP_ENV', getenv('APP_ENV') ?: 'local'); // 'local' or 'production'
define('SESSION_TIMEOUT_SECONDS', 1800); // 30 minutes
define('REMEMBER_ME_DAYS', 30);

define('ROOT_PATH', dirname(__DIR__));
define('UPLOAD_DIR', ROOT_PATH . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'issues');
define('MAX_UPLOAD_BYTES', 2 * 1024 * 1024); // 2 MB

define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx']);
define('ALLOWED_MIME_TYPES', [
    'jpg'  => ['image/jpeg'],
    'jpeg' => ['image/jpeg'],
    'png'  => ['image/png'],
    'pdf'  => ['application/pdf'],
    'doc'  => ['application/msword', 'application/octet-stream'],
    'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
]);

define('STATUS_LIST', ['Pending', 'In Progress', 'Resolved', 'Rejected']);
define('PRIORITY_LIST', ['Low', 'Medium', 'High', 'Urgent']);
define('DEPARTMENT_LIST', [
    'Academic Department',
    'Examination Cell',
    'Accounts & Finance Department',
    'Admission Department',
    'Scholarship Department',
    'Hostel Administration',
    'Library Department',
    'Transportation Department',
    'IT Support & Computer Lab',
    'Infrastructure & Maintenance Department',
    'Electrical & Water Maintenance',
    'Campus Security Department',
    'Medical & Health Services',
    'Sports Department',
    'Student Welfare Department',
    'Training & Placement Department',
    'Attendance & Records Department',
    'Faculty & Administration',
    'Canteen & Food Services',
    'Other / General Administration',
]);
