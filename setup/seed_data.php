<?php
declare(strict_types=1);

/**
 * Idempotent database migration & seeder for SIRP.
 * - Creates remember_tokens table if not exists
 * - Seeds permanent Administrator account (admin@sirp.com)
 * - Seeds 6 pre-registered student accounts
 * - Seeds 25 realistic grievances (5 Harsh, 4 each for Rahul, Priya, Ayush, Shubham, Kartikay)
 *   with status distribution: 8 Pending, 7 In Progress, 7 Resolved, 3 Rejected
 */

require_once __DIR__ . '/../config/database.php';

$pdo = get_db();

// 1. Migration: remember_tokens table
$pdo->exec("
CREATE TABLE IF NOT EXISTS `remember_tokens` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` INT UNSIGNED NOT NULL,
  `selector` VARCHAR(32) NOT NULL,
  `token_hash` VARCHAR(64) NOT NULL,
  `expires_at` TIMESTAMP NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_remember_selector` (`selector`),
  KEY `idx_remember_student_id` (`student_id`),
  CONSTRAINT `fk_remember_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

// 2. Permanent Administrator Account (idempotent)
$findAdmin = $pdo->prepare("SELECT id FROM admins WHERE email = ? OR username = ? LIMIT 1");
$findAdmin->execute(['admin@sirp.com', 'admin']);
$adminId = $findAdmin->fetchColumn();
if (!$adminId) {
    $insAdmin = $pdo->prepare(
        "INSERT INTO admins (full_name, username, email, password_hash, role, is_active)
         VALUES (?, ?, ?, ?, ?, 1)"
    );
    $insAdmin->execute([
        'SIRP Administrator',
        'admin',
        'admin@sirp.com',
        password_hash('Admin@2026', PASSWORD_DEFAULT),
        'Administrator',
    ]);
    $adminId = (int)$pdo->lastInsertId();
} else {
    $adminId = (int)$adminId;
}

// 3. Pre-registered student accounts (idempotent)
$studentsData = [
    ['Harsh',    '24BCAN0001', 'harsh@sirp.com',    '9876543210', 'BCA', 5, 'Harsh@2026'],
    ['Rahul',    '24BCAN0002', 'rahul@sirp.com',    '9876543211', 'BCA', 5, 'Rahul@2026'],
    ['Priya',    '24BCAN0003', 'priya@sirp.com',    '9876543212', 'BCA', 5, 'Priya@2026'],
    ['Ayush',    '24BCAN0004', 'ayush@sirp.com',    '9876543213', 'BCA', 5, 'Ayush@2026'],
    ['Shubham',  '24BCAN0005', 'shubham@sirp.com',  '9876543214', 'BCA', 5, 'Shubham@2026'],
    ['Kartikay', '24BCAN0006', 'kartikay@sirp.com', '9876543215', 'BCA', 5, 'Kartikay@2026'],
];

$studentIds = [];
$findStudent = $pdo->prepare("SELECT id FROM students WHERE roll_number = ? OR email = ? LIMIT 1");
$insertStudent = $pdo->prepare(
    "INSERT INTO students (full_name, roll_number, email, mobile_number, course, semester, password_hash, is_active)
     VALUES (?, ?, ?, ?, ?, ?, ?, 1)"
);

foreach ($studentsData as [$name, $roll, $email, $mobile, $course, $sem, $plainPass]) {
    $findStudent->execute([$roll, $email]);
    $existingId = $findStudent->fetchColumn();
    if ($existingId) {
        $studentIds[$roll] = (int)$existingId;
    } else {
        $insertStudent->execute([$name, $roll, $email, $mobile, $course, $sem, password_hash($plainPass, PASSWORD_DEFAULT)]);
        $studentIds[$roll] = (int)$pdo->lastInsertId();
    }
}

// 4. Map category names to IDs
$catRows = $pdo->query("SELECT id, name FROM categories")->fetchAll();
$catMap = [];
foreach ($catRows as $r) {
    $catMap[$r['name']] = (int)$r['id'];
}

// 5. 25 Realistic Grievances:
// Distribution: Harsh (5), Rahul (4), Priya (4), Ayush (4), Shubham (4), Kartikay (4)
// Statuses: Pending (8), In Progress (7), Resolved (7), Rejected (3)
$grievances = [
    // Harsh - 5 grievances
    ['#SIRP-1001', '24BCAN0001', 'IT / Wi-Fi',     'High',   'Resolved',    'IT Department',          'Wi-Fi not working in computer lab', 'The wireless access point in Computer Lab 1 disconnects every 10 minutes during practical sessions.', 'Router firmware updated and channel interference resolved by network team.'],
    ['#SIRP-1002', '24BCAN0001', 'Examination',    'Urgent', 'In Progress', 'Examination Cell',       'Internal marks not updated on portal', 'Internal assessment marks for BCA-502 Data Structures are still showing as pending.', 'Verified with subject faculty; portal sync scheduled within 24 hours.'],
    ['#SIRP-1003', '24BCAN0001', 'Library',        'Low',    'Pending',     null,                     'Library book availability issue', 'Additional copies of Operating Systems reference textbooks are needed in the lending section.', null],
    ['#SIRP-1004', '24BCAN0001', 'Academic',       'Medium', 'Pending',     null,                     'Attendance discrepancy in DBMS', 'My attendance for 18th November DBMS lecture was marked absent despite attending.', null],
    ['#SIRP-1005', '24BCAN0001', 'Infrastructure', 'High',   'In Progress', 'Maintenance Department', 'Computer lab system malfunction', 'Workstation #14 in Lab 2 freezes frequently and fails to boot into the IDE.', 'Hardware technician assigned to inspect RAM and SSD health.'],

    // Rahul - 4 grievances
    ['#SIRP-1006', '24BCAN0002', 'Hostel',         'High',   'In Progress', 'Hostel Administration',  'Hostel water supply problem', 'Hot water geyser and morning water pressure in Hostel Wing A 2nd floor are very low.', 'Plumbing and electrical team assigned for immediate inspection.'],
    ['#SIRP-1007', '24BCAN0002', 'Fees',           'Medium', 'Resolved',    'Accounts Department',    'Duplicate semester fee receipt', 'Two receipts were generated for transaction #TXN9821 during semester fee payment.', 'Duplicate entry reconciled and official receipt re-issued.'],
    ['#SIRP-1008', '24BCAN0002', 'Transportation', 'Low',    'Rejected',    'Transport Department',   'New bus stop request at Sector 14', 'Requesting an additional college bus stop outside Sector 14 Market.', 'Route survey indicates existing stop is 200m away; new stop not feasible.'],
    ['#SIRP-1009', '24BCAN0002', 'IT / Wi-Fi',     'Medium', 'Pending',     null,                     'Internet connectivity problem in hostel', 'Wi-Fi signal in Hostel Block B Room 208 is too weak for online lectures.', null],

    // Priya - 4 grievances
    ['#SIRP-1010', '24BCAN0003', 'Academic',       'Medium', 'Resolved',    'Academic Administration','Timetable clash for elective seminar', 'BCA-504 Lab overlaps with the Elective Seminar on Wednesday afternoons.', 'Elective Seminar shifted to Thursday 2:00 PM.'],
    ['#SIRP-1011', '24BCAN0003', 'Infrastructure', 'High',   'In Progress', 'Maintenance Department', 'Classroom projector not working', 'Projector in Lecture Hall 302 has a flickering HDMI port and dim display.', 'Replacement HDMI module ordered; temporary projector installed.'],
    ['#SIRP-1012', '24BCAN0003', 'IT / Wi-Fi',     'Urgent', 'Pending',     null,                     'University ERP login error', 'Unable to access the university ERP portal using valid student credentials.', null],
    ['#SIRP-1013', '24BCAN0003', 'Examination',    'High',   'Rejected',    'Examination Cell',       'Late examination form fee waiver', 'Requesting waiver of late fee for end-semester examination form submission.', 'Late fee waiver cannot be granted after the extended university deadline.'],

    // Ayush - 4 grievances
    ['#SIRP-1014', '24BCAN0004', 'Library',        'Medium', 'Resolved',    'Library Department',     'Reading room air conditioning issue', 'Reading room AC is not cooling properly during afternoon study hours.', 'HVAC filter cleaned and thermostat calibrated.'],
    ['#SIRP-1015', '24BCAN0004', 'Hostel',         'Low',    'Pending',     null,                     'Study table lamp replacement', 'The LED study lamp in Hostel Room 112 is flickering and needs replacement.', null],
    ['#SIRP-1016', '24BCAN0004', 'Examination',    'High',   'Resolved',    'Examination Cell',       'Admit card photograph mismatch', 'Admit card displays an incorrect photograph for the upcoming semester exams.', 'Updated photograph synced and new admit card issued.'],
    ['#SIRP-1017', '24BCAN0004', 'Fees',           'Medium', 'In Progress', 'Accounts Department',    'Examination form payment issue', 'Payment was debited from bank account but exam form status still shows unpaid.', 'Transaction ID shared with bank gateway team for reconciliation.'],

    // Shubham - 4 grievances
    ['#SIRP-1018', '24BCAN0005', 'Fees',           'Urgent', 'In Progress', 'Accounts Department',    'Delay in scholarship fee update', 'Merit category scholarship amount has not yet been credited to the fee ledger.', 'Scholarship verification completed; accounts disbursement in queue.'],
    ['#SIRP-1019', '24BCAN0005', 'Transportation', 'Medium', 'Resolved',    'Transport Department',   'Bus route timing issue', 'Morning Bus Route 4 arrives 20 minutes late at Main Chowk pickup point.', 'Driver schedule adjusted; bus now departs 15 minutes earlier.'],
    ['#SIRP-1020', '24BCAN0005', 'Infrastructure', 'Low',    'Pending',     null,                     'Classroom cleanliness complaint', 'Lecture Hall 205 requires regular sweeping and whiteboard cleaning before 9 AM.', null],
    ['#SIRP-1021', '24BCAN0005', 'Library',        'Low',    'Rejected',    'Library Department',     'Request to extend book return limit', 'Requesting to keep reference-only textbooks for 30 days instead of 7 days.', 'Reference-only books are restricted to 7-day circulation for all students.'],

    // Kartikay - 4 grievances
    ['#SIRP-1022', '24BCAN0006', 'Academic',       'Medium', 'Pending',     null,                     'Extra doubt-clearing session request', 'Requesting an extra doubt-clearing session before the DBMS practical exam.', null],
    ['#SIRP-1023', '24BCAN0006', 'Infrastructure', 'High',   'In Progress', 'Maintenance Department', 'Water cooler filter servicing', 'Drinking water cooler near Computer Lab 2 needs urgent filter servicing.', 'RO technician scheduled for filter replacement today.'],
    ['#SIRP-1024', '24BCAN0006', 'Hostel',         'Medium', 'Resolved',    'Hostel Administration',  'ID card issue for hostel entry', 'Smart ID card RFID chip is not scanning at the hostel main gate.', 'New RFID smart ID card printed and activated.'],
    ['#SIRP-1025', '24BCAN0006', 'Transportation', 'High',   'Pending',     null,                     'Bus pass renewal delay', 'Submitted bus pass renewal form last week but new pass has not been issued.', null],
];

$findIssue = $pdo->prepare("SELECT id FROM issues WHERE tracking_id = ? LIMIT 1");
$insertIssue = $pdo->prepare(
    "INSERT INTO issues (tracking_id, student_id, category_id, title, priority, description, status, assigned_department, admin_remarks, resolved_at)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
);
$insertUpdate = $pdo->prepare(
    "INSERT INTO issue_updates (issue_id, admin_id, status, assigned_department, remarks)
     VALUES (?, ?, ?, ?, ?)"
);

$seededIssues = 0;
foreach ($grievances as [$track, $roll, $catName, $prio, $status, $dept, $title, $desc, $remarks]) {
    $findIssue->execute([$track]);
    if ($findIssue->fetchColumn()) {
        continue;
    }
    $sid = $studentIds[$roll] ?? null;
    $cid = $catMap[$catName] ?? ($catMap['Other'] ?? 1);
    if (!$sid) {
        continue;
    }
    $resolvedAt = ($status === 'Resolved') ? date('Y-m-d H:i:s') : null;

    $pdo->beginTransaction();
    try {
        $insertIssue->execute([$track, $sid, $cid, $title, $prio, $desc, $status, $dept, $remarks, $resolvedAt]);
        $issueId = (int)$pdo->lastInsertId();

        // Initial submission history
        $insertUpdate->execute([$issueId, null, 'Pending', null, 'Grievance submitted by student.']);
        // If status progressed beyond Pending, add corresponding update record by SIRP Administrator
        if ($status !== 'Pending') {
            $insertUpdate->execute([$issueId, $adminId, $status, $dept, $remarks ?: 'Status updated by administration.']);
        }
        $pdo->commit();
        $seededIssues++;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

echo "Seed complete: Admin ID {$adminId}, " . count($studentIds) . " students verified, {$seededIssues} new grievances inserted.\n";
