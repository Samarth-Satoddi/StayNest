<?php
/**
 * 404 Not Found Error Page
 */
require_once __DIR__ . '/includes/auth.php';
http_response_code(404);
$errorCode = 404;
$errorTitle = 'Page Not Found';
$errorMessage = 'The page you are looking for might have been moved, renamed, or does not exist in StayNest.';
require __DIR__ . '/components/error_page.php';
