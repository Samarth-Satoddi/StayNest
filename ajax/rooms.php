<?php
/**
 * AJAX Endpoint: Smart Room Availability Map Filter
 */
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$block = trim((string)($_GET['block'] ?? ''));
$floor = trim((string)($_GET['floor'] ?? ''));
$type  = trim((string)($_GET['type'] ?? ''));

$sql = 'SELECT * FROM hostel_rooms WHERE 1=1';
$params = [];

if ($block !== '') {
    $sql .= ' AND block_name = ?';
    $params[] = $block;
}
if ($floor !== '') {
    $sql .= ' AND floor_no = ?';
    $params[] = (int)$floor;
}
if ($type !== '') {
    $sql .= ' AND room_type = ?';
    $params[] = $type;
}
$sql .= ' ORDER BY block_name ASC, floor_no ASC, room_number ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rooms = $stmt->fetchAll();

// Attach occupied bed numbers & occupants (only names visible to warden/admin)
$isStaff = in_array(currentUser()['role'], ['admin', 'warden'], true);
$occStmt = $pdo->query(
    "SELECT ha.room_id, ha.bed_number, u.name
     FROM hostel_applications ha
     INNER JOIN users u ON ha.user_id = u.user_id
     WHERE ha.status = 'Approved' AND ha.room_id IS NOT NULL"
);
$occMap = [];
foreach ($occStmt->fetchAll() as $o) {
    $rid = (int)$o['room_id'];
    $occMap[$rid][] = [
        'bed_number' => $o['bed_number'] ? (int)$o['bed_number'] : null,
        'occupant'   => $isStaff ? $o['name'] : 'Occupied',
    ];
}

foreach ($rooms as &$r) {
    $rid = (int)$r['room_id'];
    $r['occupants'] = $occMap[$rid] ?? [];
    $r['free_beds'] = max(0, (int)$r['capacity'] - (int)$r['occupied_beds']);
}

jsonResponse(true, 'OK', ['rooms' => $rooms]);
