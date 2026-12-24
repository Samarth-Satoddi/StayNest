<?php
/**
 * AJAX Endpoint: Submit Mess Meal Rating & Feedback
 */
require_once __DIR__ . '/../includes/auth.php';
$user = requireRole(['student']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method not allowed.', [], 405);
}
verifyCsrfOrFail();

$menuId   = (int)($_POST['menu_id'] ?? 0);
$rating   = (int)($_POST['rating'] ?? 0);
$feedback = cleanText($_POST['feedback'] ?? '', 255);

if ($menuId <= 0 || $rating < 1 || $rating > 5) {
    jsonResponse(false, 'Please select a valid meal and rating between 1 and 5.', [], 422);
}

$check = $pdo->prepare('SELECT 1 FROM mess_menu WHERE menu_id = ?');
$check->execute([$menuId]);
if (!$check->fetchColumn()) {
    jsonResponse(false, 'Selected meal not found.', [], 404);
}

$stmt = $pdo->prepare(
    'INSERT INTO mess_ratings (menu_id, user_id, rating, feedback, rating_date)
     VALUES (?, ?, ?, ?, CURDATE())
     ON DUPLICATE KEY UPDATE rating = VALUES(rating), feedback = VALUES(feedback), updated_at = NOW()'
);
$stmt->execute([$menuId, $user['user_id'], $rating, $feedback]);

$avgStmt = $pdo->prepare('SELECT ROUND(AVG(rating), 1) AS avg_rating, COUNT(*) AS cnt FROM mess_ratings WHERE menu_id = ?');
$avgStmt->execute([$menuId]);
$stats = $avgStmt->fetch();

jsonResponse(true, 'Thank you! Your meal rating has been saved.', [
    'avg_rating' => (float)($stats['avg_rating'] ?? $rating),
    'count'      => (int)($stats['cnt'] ?? 1),
]);
