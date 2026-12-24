<?php
/**
 * CSV Export: Fee Payments
 */
require_once __DIR__ . '/../includes/auth.php';
requireRole(['admin']);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="staynest-payments-' . date('Y-m-d') . '.csv"');

$out = fopen('php://output', 'w');
fputcsv($out, ['Receipt No', 'Date', 'Register No', 'Student Name', 'Fee Type', 'Amount (INR)', 'Method', 'Reference', 'Status']);

$stmt = $pdo->query(
    "SELECT fp.receipt_no, fp.payment_date, sp.register_no, u.name, fp.fee_type, fp.amount, fp.payment_method, fp.transaction_ref, fp.status
     FROM fee_payments fp
     INNER JOIN users u ON fp.user_id = u.user_id
     LEFT JOIN student_profiles sp ON fp.user_id = sp.user_id
     ORDER BY fp.payment_id DESC"
);
while ($row = $stmt->fetch()) {
    fputcsv($out, array_values($row));
}
fclose($out);
exit;
