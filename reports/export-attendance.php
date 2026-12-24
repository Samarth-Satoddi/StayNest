<?php
/**
 * CSV Export: Attendance Records
 */
require_once __DIR__ . '/../includes/auth.php';
requireRole(['admin', 'warden']);

$month = preg_match('/^\d{4}-\d{2}$/', (string)($_GET['month'] ?? '')) ? (string)$_GET['month'] : date('Y-m');
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="staynest-attendance-' . $month . '.csv"');

$out = fopen('php://output', 'w');
fputcsv($out, ['Date', 'Register No', 'Student Name', 'Status', 'Remarks']);

$stmt = $pdo->prepare(
    "SELECT a.attendance_date, sp.register_no, u.name, a.status, a.remarks
     FROM attendance a
     INNER JOIN users u ON a.user_id = u.user_id
     LEFT JOIN student_profiles sp ON u.user_id = sp.user_id
     WHERE DATE_FORMAT(a.attendance_date, '%Y-%m') = ?
     ORDER BY a.attendance_date ASC, u.name ASC"
);
$stmt->execute([$month]);
while ($row = $stmt->fetch()) {
    fputcsv($out, [$row['attendance_date'], $row['register_no'], $row['name'], $row['status'], $row['remarks']]);
}
fclose($out);
exit;
