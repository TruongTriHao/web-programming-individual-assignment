<?php

require_once __DIR__ . '/../config/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf($_POST['csrf'] ?? null)) {
    http_response_code(400);
    exit('Invalid preference request.');
}

$theme = $_POST['theme'] ?? 'light';
if (!in_array($theme, ['light', 'dark'], true)) {
    $theme = 'light';
}

setcookie('theme', $theme, [
    'expires' => time() + 30 * 24 * 60 * 60,
    'path' => '/',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => false,
    'samesite' => 'Lax',
]);

$returnTo = $_POST['return_to'] ?? '';
$returnParts = is_string($returnTo) ? parse_url($returnTo) : false;
$returnPath = is_array($returnParts) ? ($returnParts['path'] ?? '') : '';
$decodedReturnPath = is_string($returnPath) ? rawurldecode($returnPath) : '';
$invalidReturnTo = !is_string($returnTo)
    || !is_array($returnParts)
    || $returnPath === ''
    || str_starts_with($returnPath, '/')
    || str_contains($returnPath, '\\')
    || preg_match('/[\x00-\x20\x7f\\\\]/', $returnTo)
    || preg_match('#(^|/)\.\.?(/|$)#', $decodedReturnPath)
    || isset($returnParts['scheme'])
    || isset($returnParts['host'])
    || isset($returnParts['user'])
    || isset($returnParts['pass'])
    || isset($returnParts['port']);

if ($invalidReturnTo) {
    $returnTo = 'public/index.php';
}

redirect($returnTo);
