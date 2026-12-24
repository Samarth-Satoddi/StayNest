<?php
/**
 * AJAX Endpoint: Notification Centre
 */
require_once __DIR__ . '/../includes/auth.php';
$user = requireLogin();
$userId = $user['user_id'];

$action = $_POST['action'] ?? $_GET['action'] ?? 'list';

if ($action === 'list') {
    $stmt = $pdo->prepare(
        'SELECT notification_id, title, message, type, link, is_read, created_at
         FROM notifications
         WHERE user_id = ?
         ORDER BY created_at DESC
         LIMIT 12'
    );
    $stmt->execute([$userId]);
    $rows = $stmt->fetchAll();
    foreach ($rows as &$r) {
        $r['time_ago'] = timeAgo($r['created_at']);
    }
    $unread = getUnreadNotificationCount($pdo, $userId);
    jsonResponse(true, 'OK', ['items' => $rows, 'unread_count' => $unread]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method not allowed.', [], 405);
}
verifyCsrfOrFail();

if ($action === 'mark_read') {
    $nid = (int)($_POST['notification_id'] ?? 0);
    if ($nid > 0) {
        $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE notification_id = ? AND user_id = ?')
            ->execute([$nid, $userId]);
    }
    jsonResponse(true, 'Marked as read.', ['unread_count' => getUnreadNotificationCount($pdo, $userId)]);
}

if ($action === 'mark_all_read') {
    $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0')
        ->execute([$userId]);
    jsonResponse(true, 'All marked as read.', ['unread_count' => 0]);
}

jsonResponse(false, 'Unknown action.', [], 400);
