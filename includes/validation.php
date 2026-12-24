<?php
/**
 * StayNest — Server-Side Validation Helpers
 */

declare(strict_types=1);

function isValidEmail(string $email): bool
{
    return (bool)filter_var($email, FILTER_VALIDATE_EMAIL);
}

function isValidMobile(string $mobile): bool
{
    return (bool)preg_match('/^[6-9][0-9]{9}$/', trim($mobile));
}

function isStrongPassword(string $password): bool
{
    return strlen($password) >= 8
        && preg_match('/[A-Z]/', $password)
        && preg_match('/[a-z]/', $password)
        && preg_match('/[0-9]/', $password);
}

function isValidDate(string $date): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d !== false && $d->format('Y-m-d') === $date;
}

function cleanText(mixed $val, int $maxLen = 500): string
{
    return mb_substr(trim((string)$val), 0, $maxLen);
}
