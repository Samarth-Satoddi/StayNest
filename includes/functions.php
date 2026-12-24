<?php
/**
 * StayNest — Shared Helper Functions
 */

declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    $clean = ltrim($path, '/');
    if ($clean === '') {
        return (BASE_URL !== '' ? BASE_URL : '') . '/index.php';
    }
    return (BASE_URL !== '' ? BASE_URL : '') . '/' . $clean;
}

function asset(string $path): string
{
    return (BASE_URL !== '' ? BASE_URL : '') . '/assets/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
        header('Location: ' . $path);
    } else {
        header('Location: ' . url($path));
    }
    exit;
}

function jsonResponse(bool $success, string $message, array $data = [], int $statusCode = 200): never
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array_merge([
        'success' => $success,
        'message' => $message,
    ], $data));
    exit;
}

function isAjaxRequest(): bool
{
    return (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
        || (isset($_SERVER['HTTP_ACCEPT']) && str_contains($_SERVER['HTTP_ACCEPT'], 'application/json'));
}

function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

function getFlash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function generateReferenceNo(string $prefix): string
{
    return strtoupper($prefix) . '-' . date('Y') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
}

function generateGatePassCode(): string
{
    return 'GP-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
}

function generateRegisterNo(PDO $pdo): string
{
    do {
        $reg = 'SN' . date('Y') . random_int(1000, 9999);
        $stmt = $pdo->prepare('SELECT 1 FROM student_profiles WHERE register_no = ? LIMIT 1');
        $stmt->execute([$reg]);
    } while ($stmt->fetchColumn());
    return $reg;
}

function getCourseCatalog(): array
{
    return [
        'B.Tech Computer Science'       => 85000.00,
        'B.Tech Electronics & Comm.'    => 80000.00,
        'B.Tech Mechanical Engineering' => 78000.00,
        'B.Sc Data Science'             => 65000.00,
        'BCA (Computer Applications)'   => 60000.00,
        'MCA (Master of Comp. App.)'    => 75000.00,
        'MBA (Business Administration)' => 95000.00,
    ];
}

function getRoomTypeCatalog(): array
{
    return [
        'Single' => ['label' => 'Single Room (1 Bed)', 'rate' => 45000.00, 'desc' => 'Private room with attached bath, study desk & high-speed Wi-Fi'],
        'Double' => ['label' => 'Double Room (2 Beds)', 'rate' => 32000.00, 'desc' => 'Twin-sharing room with personal lockers, balcony & study tables'],
        'Shared' => ['label' => 'Shared Room (3-4 Beds)', 'rate' => 22000.00, 'desc' => 'Budget-friendly spacious room ideal for collaborative student life'],
    ];
}

function formatMoney(float $amount): string
{
    return '₹' . number_format($amount, 2);
}

function timeAgo(string $datetime): string
{
    $ts = strtotime($datetime);
    if ($ts === false) {
        return $datetime;
    }
    $diff = time() - $ts;
    if ($diff < 60) return 'Just now';
    if ($diff < 3600) return floor($diff / 60) . 'm ago';
    if ($diff < 86400) return floor($diff / 3600) . 'h ago';
    if ($diff < 604800) return floor($diff / 86400) . 'd ago';
    return date('d M Y', $ts);
}

function statusBadgeClass(string $status): string
{
    return match ($status) {
        'Approved', 'Success', 'Available', 'Resolved', 'Present', 'Checked In', 'Returned'
            => 'sn-badge sn-badge-success',
        'Pending', 'In Progress', 'On Leave', 'Claim Pending', 'Pending Verification', 'Maintenance'
            => 'sn-badge sn-badge-warning',
        'Rejected', 'Failed', 'Full', 'Absent', 'Urgent', 'Lost'
            => 'sn-badge sn-badge-danger',
        'Open', 'Found', 'Checked Out', 'Not Checked In'
            => 'sn-badge sn-badge-info',
        default
            => 'sn-badge sn-badge-neutral',
    };
}

function getStudentFeeSummary(PDO $pdo, int $userId): array
{
    $admStmt = $pdo->prepare(
        "SELECT total_course_fee, status, course, application_no
         FROM admissions
         WHERE user_id = ? AND status != 'Rejected'
         ORDER BY admission_id DESC LIMIT 1"
    );
    $admStmt->execute([$userId]);
    $admission = $admStmt->fetch();
    $courseFee = $admission ? (float)$admission['total_course_fee'] : 0.0;

    $hostelStmt = $pdo->prepare(
        "SELECT hostel_fee, room_id, application_no, status
         FROM hostel_applications
         WHERE user_id = ? AND status = 'Approved'
         ORDER BY hostel_app_id DESC LIMIT 1"
    );
    $hostelStmt->execute([$userId]);
    $hostelApp = $hostelStmt->fetch();
    $hostelFee = $hostelApp ? (float)$hostelApp['hostel_fee'] : 0.0;

    $paidStmt = $pdo->prepare(
        "SELECT COALESCE(SUM(amount), 0) FROM fee_payments WHERE user_id = ? AND status = 'Success'"
    );
    $paidStmt->execute([$userId]);
    $paidFee = (float)$paidStmt->fetchColumn();

    $totalFee = $courseFee + $hostelFee;
    $pendingFee = max(0.0, round($totalFee - $paidFee, 2));

    $dueStmt = $pdo->prepare(
        "SELECT MIN(due_date) FROM fee_payments WHERE user_id = ? AND due_date IS NOT NULL AND due_date >= CURDATE()"
    );
    $dueStmt->execute([$userId]);
    $nextDue = $dueStmt->fetchColumn() ?: ($pendingFee > 0 ? date('Y-m-15', strtotime('+1 month')) : null);

    return [
        'course_fee'  => $courseFee,
        'hostel_fee'  => $hostelFee,
        'total_fee'   => $totalFee,
        'paid_fee'    => $paidFee,
        'pending_fee' => $pendingFee,
        'next_due'    => $nextDue,
    ];
}

function getStudentAllocatedRoom(PDO $pdo, int $userId): ?array
{
    $stmt = $pdo->prepare(
        "SELECT ha.hostel_app_id, ha.application_no, ha.preferred_room_type, ha.bed_number, ha.hostel_fee, ha.status AS app_status,
                hr.room_id, hr.room_number, hr.block_name, hr.floor_no, hr.room_type, hr.capacity, hr.occupied_beds, hr.amenities, hr.status AS room_status
         FROM hostel_applications ha
         INNER JOIN hostel_rooms hr ON ha.room_id = hr.room_id
         WHERE ha.user_id = ? AND ha.status = 'Approved' AND ha.room_id IS NOT NULL
         ORDER BY ha.hostel_app_id DESC LIMIT 1"
    );
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function getStudentAttendanceStats(PDO $pdo, int $userId, ?string $month = null): array
{
    $month = $month ?: date('Y-m');
    $stmt = $pdo->prepare(
        "SELECT
            COUNT(*) AS total_days,
            SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) AS present_days,
            SUM(CASE WHEN status = 'Absent' THEN 1 ELSE 0 END) AS absent_days,
            SUM(CASE WHEN status = 'On Leave' THEN 1 ELSE 0 END) AS leave_days
         FROM attendance
         WHERE user_id = ? AND DATE_FORMAT(attendance_date, '%Y-%m') = ?"
    );
    $stmt->execute([$userId, $month]);
    $row = $stmt->fetch() ?: ['total_days' => 0, 'present_days' => 0, 'absent_days' => 0, 'leave_days' => 0];
    $total = (int)$row['total_days'];
    $present = (int)$row['present_days'];
    $pct = $total > 0 ? round(($present / $total) * 100, 1) : 0.0;
    return [
        'total_days'   => $total,
        'present_days' => $present,
        'absent_days'  => (int)$row['absent_days'],
        'leave_days'   => (int)$row['leave_days'],
        'percentage'   => $pct,
    ];
}

function syncRoomStatus(PDO $pdo, int $roomId, bool $forceOperational = false): void
{
    $stmt = $pdo->prepare('SELECT capacity, occupied_beds, status FROM hostel_rooms WHERE room_id = ?');
    $stmt->execute([$roomId]);
    $room = $stmt->fetch();
    if (!$room) {
        return;
    }
    if ($room['status'] === 'Maintenance' && !$forceOperational) {
        return;
    }
    $newStatus = ((int)$room['occupied_beds'] >= (int)$room['capacity']) ? 'Full' : 'Available';
    $upd = $pdo->prepare('UPDATE hostel_rooms SET status = ? WHERE room_id = ?');
    $upd->execute([$newStatus, $roomId]);
}

function createNotification(PDO $pdo, int $userId, string $title, string $message, string $type = 'info', ?string $link = null): void
{
    try {
        $stmt = $pdo->prepare(
            'INSERT INTO notifications (user_id, title, message, type, link, is_read) VALUES (?, ?, ?, ?, ?, 0)'
        );
        $stmt->execute([$userId, mb_substr($title, 0, 150), mb_substr($message, 0, 255), $type, $link]);
    } catch (Throwable) {
        // Non-blocking notification failure
    }
}

function notifyRole(PDO $pdo, string $role, string $title, string $message, string $type = 'info', ?string $link = null): void
{
    try {
        $stmt = $pdo->prepare('SELECT user_id FROM users WHERE role = ? AND is_active = 1');
        $stmt->execute([$role]);
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $uid) {
            createNotification($pdo, (int)$uid, $title, $message, $type, $link);
        }
    } catch (Throwable) {
        // Non-blocking
    }
}

function logActivity(PDO $pdo, ?int $userId, string $action, string $details): void
{
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $stmt = $pdo->prepare('INSERT INTO activity_logs (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)');
        $stmt->execute([$userId, mb_substr($action, 0, 100), mb_substr($details, 0, 255), $ip]);
    } catch (Throwable) {
        // Non-blocking
    }
}

function getUnreadNotificationCount(PDO $pdo, int $userId): int
{
    try {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
        $stmt->execute([$userId]);
        return (int)$stmt->fetchColumn();
    } catch (Throwable) {
        return 0;
    }
}

/**
 * Validates and safely stores an uploaded image (JPG, PNG, WEBP) with randomized filename.
 */
function handleImageUpload(string $fieldName, string $subDir): array
{
    if (empty($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'path' => null];
    }

    $file = $_FILES[$fieldName];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'File upload failed (error code ' . (int)$file['error'] . ').'];
    }
    if ((int)$file['size'] > UPLOAD_MAX_BYTES) {
        return ['ok' => false, 'error' => 'Image size must be 3 MB or smaller.'];
    }

    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']) ?: '';
    if (!isset($allowedMimes[$mime])) {
        return ['ok' => false, 'error' => 'Only JPG, PNG, and WEBP image files are allowed.'];
    }

    $ext = $allowedMimes[$mime];
    $targetDir = UPLOAD_BASE_DIR . '/' . trim($subDir, '/');
    if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
        return ['ok' => false, 'error' => 'Could not prepare upload directory.'];
    }

    $filename = bin2hex(random_bytes(12)) . '.' . $ext;
    $destPath = $targetDir . '/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        return ['ok' => false, 'error' => 'Failed to save uploaded image.'];
    }

    return ['ok' => true, 'path' => 'uploads/' . trim($subDir, '/') . '/' . $filename];
}

function getUserInitials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $initials = '';
    foreach (array_slice($parts, 0, 2) as $p) {
        if ($p !== '') {
            $initials .= strtoupper(mb_substr($p, 0, 1));
        }
    }
    return $initials ?: 'SN';
}

function activeNav(string $needle): string
{
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    return str_ends_with($script, '/' . ltrim($needle, '/')) ? 'active' : '';
}
