<?php
/**
 * 403 Forbidden Error Page
 */
if (!defined('APP_NAME')) {
    require_once __DIR__ . '/includes/auth.php';
}
http_response_code(403);
$errorCode = 403;
$errorTitle = 'Access Denied';
$errorMessage = 'You do not have permission to access this resource. If you believe this is an error, please contact your hostel administrator.';
require __DIR__ . '/components/error_page.php';
