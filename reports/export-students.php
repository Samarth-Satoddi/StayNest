<?php
/**
 * CSV Export: Student Directory
 */
require_once __DIR__ . '/../includes/auth.php';
requireRole(['admin', 'warden']);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="staynest-students-' . date('Y-m-d') . '.csv"');

$out = fopen('php://output', 'w');
fputcsv($out, ['Register No', 'Full Name', 'Email', 'Mobile', 'Course', 'Room', 'Check-In Status', 'Joined']);

$stmt = $pdo->query(
    "SELECT sp.register_no, u.name, u.email, sp.mobile, sp.course, hr.room_number, sp.checkin_status, u.created_at
     FROM users u
     LEFT JOIN student_profiles sp ON u.user_id = sp.user_id
     LEFT JOIN hostel_applications ha ON u.user_id = ha.user_id AND ha.status='Approved'
     LEFT JOIN hostel_rooms hr ON ha.room_id = hr.room_id
     WHERE u.role = 'student'
     ORDER BY u.name ASC"
);
while ($row = $stmt->fetch()) {
    fputcsv($out, array_values($row));
}
fclose($out);
exit;
