<?php
/**
 * StayNest — PDO Database Connection & Safe Demo Seeder
 * Connects strictly to local MySQL database `staynest_db`.
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';

$dbHost    = getenv('STAYNEST_DB_HOST') ?: '127.0.0.1';
$dbPort    = getenv('STAYNEST_DB_PORT') ?: '3306';
$dbName    = getenv('STAYNEST_DB_NAME') ?: 'staynest_db';
$dbUser    = getenv('STAYNEST_DB_USER') ?: 'root';
$dbPass    = getenv('STAYNEST_DB_PASS') !== false ? (string)getenv('STAYNEST_DB_PASS') : '';
$dbCharset = 'utf8mb4';

$dsn = "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset={$dbCharset}";
$pdoOptions = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $dbUser, $dbPass, $pdoOptions);
} catch (PDOException $e) {
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, "Database connection failed: " . $e->getMessage() . PHP_EOL);
        exit(1);
    }
    http_response_code(500);
    $safeMsg = htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
    $safeDb  = htmlspecialchars($dbName, ENT_QUOTES, 'UTF-8');
    echo <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>StayNest — Database Connection Error</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100" style="background:#F8FAFC;font-family:system-ui,sans-serif;">
  <div class="card border-0 shadow-sm p-4" style="max-width:560px;border-radius:16px;">
    <div class="d-flex align-items-center gap-3 mb-3">
      <div class="rounded-3 d-flex align-items-center justify-content-center" style="width:48px;height:48px;background:#FEE2E2;color:#DC2626;">
        <i class="bi bi-database-x fs-4"></i>
      </div>
      <div>
        <h4 class="mb-0 fw-bold" style="color:#0F172A;">Database Connection Failed</h4>
        <div class="small" style="color:#64748B;">StayNest could not reach MySQL (<code>{$safeDb}</code>)</div>
      </div>
    </div>
    <p class="small mb-3" style="color:#475569;">
      Please start <strong>Apache</strong> and <strong>MySQL</strong> in XAMPP, create the <code>{$safeDb}</code> database in phpMyAdmin, and import <code>database/staynest_db.sql</code>.
    </p>
    <div class="p-3 rounded-3 small border bg-light text-secondary font-monospace">{$safeMsg}</div>
  </div>
</body>
</html>
HTML;
    exit;
}

/**
 * Automatically seeds realistic fictional demo data once if `users` is empty.
 */
function ensureStayNestSeeded(PDO $pdo): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    try {
        $count = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        if ($count > 0) {
            return;
        }

        $pdo->beginTransaction();

        // 1. Seed Users (Admin, Warden, 4 Fictional Students)
        $uStmt = $pdo->prepare(
            'INSERT INTO users (name, email, password, role, phone, is_active) VALUES (?, ?, ?, ?, ?, 1)'
        );
        $uStmt->execute(['Dr. Rajesh Nair', 'admin@staynest.edu', password_hash('Admin@123', PASSWORD_DEFAULT), 'admin', '9845001100']);
        $adminId = (int)$pdo->lastInsertId();

        $uStmt->execute(['Prof. Meera Sharma', 'warden@staynest.edu', password_hash('Warden@123', PASSWORD_DEFAULT), 'warden', '9845002200']);
        $wardenId = (int)$pdo->lastInsertId();

        $uStmt->execute(['Aarav Patel', 'student@staynest.edu', password_hash('Student@123', PASSWORD_DEFAULT), 'student', '9876543210']);
        $student1 = (int)$pdo->lastInsertId();

        $uStmt->execute(['Ananya Iyer', 'ananya@staynest.edu', password_hash('Student@123', PASSWORD_DEFAULT), 'student', '9876543211']);
        $student2 = (int)$pdo->lastInsertId();

        $uStmt->execute(['Rohan Verma', 'rohan@staynest.edu', password_hash('Student@123', PASSWORD_DEFAULT), 'student', '9876543212']);
        $student3 = (int)$pdo->lastInsertId();

        $uStmt->execute(['Priya Krishnan', 'priya@staynest.edu', password_hash('Student@123', PASSWORD_DEFAULT), 'student', '9876543213']);
        $student4 = (int)$pdo->lastInsertId();

        // 2. Ensure rooms exist
        if ((int)$pdo->query('SELECT COUNT(*) FROM hostel_rooms')->fetchColumn() === 0) {
            $rStmt = $pdo->prepare(
                'INSERT INTO hostel_rooms (room_number, block_name, floor_no, room_type, capacity, occupied_beds, hostel_fee, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $rooms = [
                ['A-101', 'Block A (Emerald Wing)', 1, 'Single', 1, 0, 45000.00, 'Available'],
                ['A-102', 'Block A (Emerald Wing)', 1, 'Single', 1, 0, 45000.00, 'Available'],
                ['A-201', 'Block A (Emerald Wing)', 2, 'Double', 2, 0, 32000.00, 'Available'],
                ['B-101', 'Block B (Central Wing)', 1, 'Double', 2, 0, 32000.00, 'Available'],
                ['B-201', 'Block B (Central Wing)', 2, 'Shared', 4, 0, 22000.00, 'Available'],
                ['C-201', 'Block C (Scholars Wing)', 2, 'Double', 2, 0, 34000.00, 'Maintenance'],
            ];
            foreach ($rooms as $r) {
                $rStmt->execute($r);
            }
        }

        // 3. Seed Student Profiles
        $pStmt = $pdo->prepare(
            'INSERT INTO student_profiles (user_id, register_no, full_name, email, mobile, emergency_contact_name, emergency_contact_phone, blood_group, address, course, academic_year, academic_details, checkin_status, last_checkin_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $pStmt->execute([$student1, 'SN2026001', 'Aarav Patel', 'student@staynest.edu', '9876543210', 'Suresh Patel', '9822001122', 'O+', '42 Lakeview Avenue, Bengaluru, Karnataka', 'B.Tech Computer Science', '2nd Year', 'CBSE Class XII - 92.40% | Full-Time', 'Checked In', date('Y-m-d H:i:s', strtotime('-15 days'))]);
        $pStmt->execute([$student2, 'SN2026002', 'Ananya Iyer', 'ananya@staynest.edu', '9876543211', 'Kavitha Iyer', '9822003344', 'A+', '18 Gandhi Nagar, Chennai, Tamil Nadu', 'B.Sc Data Science', '1st Year', 'ISC Class XII - 94.10% | Full-Time', 'Checked In', date('Y-m-d H:i:s', strtotime('-12 days'))]);
        $pStmt->execute([$student3, 'SN2026003', 'Rohan Verma', 'rohan@staynest.edu', '9876543212', 'Manoj Verma', '9822005566', 'B+', '7 Civil Lines, Jaipur, Rajasthan', 'B.Tech Mechanical Engineering', '3rd Year', 'CBSE Class XII - 87.50% | Full-Time', 'Not Checked In', null]);
        $pStmt->execute([$student4, 'SN2026004', 'Priya Krishnan', 'priya@staynest.edu', '9876543213', 'Krishnan R', '9822007788', 'AB+', '55 MG Road, Kochi, Kerala', 'MCA (Computer Applications)', '1st Year', 'B.Sc CS - 8.9 CGPA | Full-Time', 'Checked In', date('Y-m-d H:i:s', strtotime('-20 days'))]);

        // 4. Seed Admissions
        $aStmt = $pdo->prepare(
            'INSERT INTO admissions (user_id, application_no, dob, gender, mobile, address, qualifying_exam, percentage_cgpa, course, study_mode, total_course_fee, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $aStmt->execute([$student1, 'ADM-2026-1001', '2005-05-14', 'Male', '9876543210', '42 Lakeview Avenue, Bengaluru', 'CBSE Class XII', 92.40, 'B.Tech Computer Science', 'Full-Time', 85000.00, 'Approved']);
        $aStmt->execute([$student2, 'ADM-2026-1002', '2006-08-22', 'Female', '9876543211', '18 Gandhi Nagar, Chennai', 'ISC Class XII', 94.10, 'B.Sc Data Science', 'Full-Time', 65000.00, 'Approved']);
        $aStmt->execute([$student3, 'ADM-2026-1003', '2004-11-03', 'Male', '9876543212', '7 Civil Lines, Jaipur', 'CBSE Class XII', 87.50, 'B.Tech Mechanical Engineering', 'Full-Time', 78000.00, 'Pending']);
        $aStmt->execute([$student4, 'ADM-2026-1004', '2003-02-19', 'Female', '9876543213', '55 MG Road, Kochi', 'B.Sc Computer Science', 89.00, 'MCA (Computer Applications)', 'Full-Time', 75000.00, 'Approved']);

        // 5. Seed Hostel Applications & Room Allocations
        $findRoom = $pdo->prepare('SELECT room_id, hostel_fee, capacity FROM hostel_rooms WHERE room_number = ? LIMIT 1');
        $haStmt = $pdo->prepare(
            'INSERT INTO hostel_applications (user_id, application_no, preferred_room_type, preferred_block, room_id, bed_number, application_date, status, hostel_fee)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $updOcc = $pdo->prepare(
            "UPDATE hostel_rooms SET occupied_beds = occupied_beds + 1, status = CASE WHEN occupied_beds + 1 >= capacity THEN 'Full' ELSE status END WHERE room_id = ?"
        );

        foreach ([
            [$student1, 'HST-2026-1001', 'Double', 'Block A (Emerald Wing)', 'A-201', 1, '-18 days', 'Approved'],
            [$student2, 'HST-2026-1002', 'Double', 'Block A (Emerald Wing)', 'A-201', 2, '-14 days', 'Approved'],
            [$student4, 'HST-2026-1004', 'Single', 'Block C (Scholars Wing)', 'C-101', 1, '-22 days', 'Approved'],
        ] as [$uid, $appNo, $type, $block, $rNum, $bed, $ago, $st]) {
            $findRoom->execute([$rNum]);
            $rm = $findRoom->fetch();
            if ($rm) {
                $haStmt->execute([$uid, $appNo, $type, $block, (int)$rm['room_id'], $bed, date('Y-m-d', strtotime($ago)), $st, (float)$rm['hostel_fee']]);
                $updOcc->execute([(int)$rm['room_id']]);
            }
        }
        // Pending hostel application for student3
        $haStmt->execute([$student3, 'HST-2026-1003', 'Shared', 'Block B (Central Wing)', null, null, date('Y-m-d', strtotime('-2 days')), 'Pending', 0.00]);

        // 6. Seed Payments across months for charts
        $payStmt = $pdo->prepare(
            'INSERT INTO fee_payments (user_id, receipt_no, fee_type, amount, payment_method, transaction_ref, due_date, payment_date, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $payStmt->execute([$student1, 'RCP-2026-1001', 'Course', 50000.00, 'UPI', 'UPI2026091001', date('Y-m-d', strtotime('+15 days')), date('Y-m-d H:i:s', strtotime('-40 days')), 'Success']);
        $payStmt->execute([$student1, 'RCP-2026-1002', 'Hostel', 20000.00, 'Net Banking', 'NB2026091002', date('Y-m-d', strtotime('+15 days')), date('Y-m-d H:i:s', strtotime('-10 days')), 'Success']);
        $payStmt->execute([$student2, 'RCP-2026-1003', 'Combined', 65000.00, 'Debit Card', 'DC2026091003', date('Y-m-d', strtotime('+20 days')), date('Y-m-d H:i:s', strtotime('-25 days')), 'Success']);
        $payStmt->execute([$student4, 'RCP-2026-1004', 'Combined', 123000.00, 'Net Banking', 'NB2026091004', date('Y-m-d', strtotime('+10 days')), date('Y-m-d H:i:s', strtotime('-5 days')), 'Success']);

        // 7. Seed Leave Applications (one approved with gate pass, one pending)
        $lStmt = $pdo->prepare(
            'INSERT INTO leave_applications (user_id, leave_ref_no, register_no, leave_type, start_date, end_date, destination, emergency_phone, reason, status, gate_pass_code, gate_pass_expires_at, reviewed_by, review_note)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $lStmt->execute([
            $student1, 'LVE-2026-1001', 'SN2026001', 'Home Visit',
            date('Y-m-d', strtotime('+3 days')), date('Y-m-d', strtotime('+6 days')),
            'Bengaluru', '9822001122', 'Attending family function over the weekend.', 'Pending',
            null, null, null, null
        ]);
        $lStmt->execute([
            $student2, 'LVE-2026-1002', 'SN2026002', 'Medical',
            date('Y-m-d'), date('Y-m-d', strtotime('+2 days')),
            'Chennai', '9822003344', 'Scheduled dental checkup at home clinic.', 'Approved',
            'GP-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8)),
            date('Y-m-d 23:59:59', strtotime('+2 days')),
            $wardenId, 'Approved. Please check in before 9 PM on return date.'
        ]);

        // 8. Seed Complaints
        $cStmt = $pdo->prepare(
            'INSERT INTO complaints (tracking_no, user_id, room_number, category, priority, subject, description, status, admin_response, resolved_by, resolved_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $cStmt->execute([
            'CMP-2026-101', $student1, 'A-201', 'Internet', 'High',
            'Slow Wi-Fi signal near study desk',
            'The Wi-Fi drops frequently between 8 PM and 11 PM in Room A-201.',
            'In Progress', 'IT maintenance team scheduled router channel optimization for Floor 2.', null, null
        ]);
        $cStmt->execute([
            'CMP-2026-102', $student4, 'C-101', 'Electrical', 'Medium',
            'Study lamp flickering intermittently',
            'The wall-mounted LED study lamp flickers when switched on.',
            'Resolved', 'Electrician replaced the LED driver unit and verified voltage stability.', $wardenId, date('Y-m-d H:i:s', strtotime('-2 days'))
        ]);

        // 9. Seed Visitors
        $vStmt = $pdo->prepare(
            'INSERT INTO visitors (visitor_name, visitor_phone, id_proof_type, student_user_id, relationship, purpose, entry_time, exit_time, approval_status, approved_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $vStmt->execute(['Suresh Patel', '9822001122', 'Aadhaar Card', $student1, 'Father', 'Dropping off laptop charger and books', date('Y-m-d H:i:s', strtotime('-1 day 14:30')), date('Y-m-d H:i:s', strtotime('-1 day 16:00')), 'Checked Out', $wardenId]);
        $vStmt->execute(['Kavitha Iyer', '9822003344', 'Driving License', $student2, 'Mother', 'Weekend family visit', date('Y-m-d H:i:s'), null, 'Pending', null]);

        // 10. Seed Attendance (last 5 days)
        $attStmt = $pdo->prepare(
            'INSERT INTO attendance (user_id, attendance_date, status, remarks, marked_by) VALUES (?, ?, ?, ?, ?)'
        );
        for ($d = 4; $d >= 0; $d--) {
            $dt = date('Y-m-d', strtotime("-{$d} days"));
            $attStmt->execute([$student1, $dt, $d === 2 ? 'Absent' : 'Present', $d === 2 ? 'Not in roll call' : '', $wardenId]);
            $attStmt->execute([$student2, $dt, $d === 0 ? 'On Leave' : 'Present', $d === 0 ? 'Approved medical leave' : '', $wardenId]);
            $attStmt->execute([$student4, $dt, 'Present', '', $wardenId]);
        }

        // 11. Seed Announcements
        $annStmt = $pdo->prepare(
            'INSERT INTO announcements (title, content, category, audience, created_by, is_pinned) VALUES (?, ?, ?, ?, ?, ?)'
        );
        $annStmt->execute(['Semester Hostel Fee Reminder', 'Kindly clear any pending hostel or course dues before the 15th of next month to avoid late processing fees.', 'General', 'Students', $adminId, 1]);
        $annStmt->execute(['Water Tank Cleaning — Block B', 'Block B overhead water tank maintenance is scheduled this Sunday from 9:00 AM to 12:30 PM. Please store water in advance.', 'Maintenance', 'All', $wardenId, 1]);
        $annStmt->execute(['Updated Sunday Special Mess Menu', 'Sunday lunch now includes Shahi Paneer and Dal Makhani based on student feedback surveys.', 'Mess', 'Students', $wardenId, 0]);

        // 12. Seed Notifications
        $nStmt = $pdo->prepare(
            'INSERT INTO notifications (user_id, title, message, type, link, is_read) VALUES (?, ?, ?, ?, ?, ?)'
        );
        $nStmt->execute([$student1, 'Room A-201 Allocated', 'Your hostel application HST-2026-1001 has been approved. Bed 1 in Room A-201 is assigned to you.', 'success', 'student/rooms.php', 0]);
        $nStmt->execute([$student1, 'Complaint Update: CMP-2026-101', 'IT maintenance team scheduled router channel optimization for Floor 2.', 'info', 'student/complaints.php', 0]);
        $nStmt->execute([$student1, 'Fee Payment Due Soon', 'You have an outstanding balance of Rs 47,000.00. Please complete payment before the due date.', 'warning', 'student/fees.php', 0]);
        $nStmt->execute([$wardenId, 'New Leave Request', 'Aarav Patel (SN2026001) submitted a Home Visit leave request awaiting your approval.', 'info', 'warden/leave-requests.php', 0]);
        $nStmt->execute([$adminId, 'Pending Hostel Application', 'Rohan Verma submitted hostel application HST-2026-1003 awaiting room allocation.', 'warning', 'admin/allocations.php', 0]);

        // 13. Seed Lost & Found
        $lfStmt = $pdo->prepare(
            'INSERT INTO lost_found_items (item_ref_no, reported_by, item_type, title, category, description, location, item_date, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $lfStmt->execute(['LF-2026-001', $student2, 'Found', 'Black Sony Wireless Earbuds Case', 'Electronics', 'Found a matte black earbuds charging case on the reading table near Window 2.', 'Block A Study Hall', date('Y-m-d', strtotime('-2 days')), 'Open']);
        $lfStmt->execute(['LF-2026-002', $student1, 'Lost', 'Blue Insulated Water Bottle (1L)', 'Personal', 'Steel bottle with a small StayNest sticker near the cap.', 'Hostel Mess Hall', date('Y-m-d', strtotime('-1 day')), 'Open']);

        // 14. Seed Activity Logs
        $actStmt = $pdo->prepare('INSERT INTO activity_logs (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)');
        $actStmt->execute([$student1, 'Room Allocated', 'Assigned Room A-201, Bed 1 (Block A Emerald Wing)', '127.0.0.1']);
        $actStmt->execute([$student1, 'Payment Completed', 'Receipt RCP-2026-1002 for Rs 20,000.00 via Net Banking', '127.0.0.1']);
        $actStmt->execute([$student1, 'Complaint Submitted', 'Tracking CMP-2026-101 — Slow Wi-Fi signal near study desk', '127.0.0.1']);

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
    }
}

ensureStayNestSeeded($pdo);
