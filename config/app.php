<?php

const APP_BASE_URL = '';
const APP_CANONICAL_BASE_URL = 'http://fitnesscenter.test';

function url(string $path = ''): string
{
    $path = ltrim($path, '/');
    if ($path === 'public') {
        $path = '';
    } elseif (str_starts_with($path, 'public/')) {
        $path = substr($path, strlen('public/'));
    }

    if (str_starts_with($path, 'index.php')) {
        $path = substr($path, strlen('index.php'));
    }

    return APP_BASE_URL . '/' . $path;
}

function current_app_path(): string
{
    $requestUri = $_SERVER['REQUEST_URI'] ?? '';
    if (!is_string($requestUri)) {
        return 'public/index.php';
    }

    $requestPath = parse_url($requestUri, PHP_URL_PATH);
    $basePath = rtrim(APP_BASE_URL, '/');

    if (!is_string($requestPath) || !str_starts_with($requestPath, $basePath . '/')) {
        return 'public/index.php';
    }

    $path = ltrim(substr($requestPath, strlen($basePath)), '/');
    if ($path === '' || str_contains($path, '\\') || preg_match('/[\x00-\x1f\x7f]/', $path)) {
        return 'public/index.php';
    }

    $query = parse_url($requestUri, PHP_URL_QUERY);
    if (is_string($query) && $query !== '' && !preg_match('/[\x00-\x1f\x7f]/', $query)) {
        return $path . '?' . $query;
    }

    return $path;
}

function public_asset_url(?string $path): string
{
    $path = trim((string) $path);
    if ($path === '') {
        $path = 'images/empty_photo.webp';
    }
    $path = ltrim($path, '/');
    if (str_starts_with($path, 'public/')) {
        $path = substr($path, strlen('public/'));
    }

    return url($path);
}

function is_managed_upload(string $relativePath): bool
{
    $normalized = str_replace('\\', '/', ltrim($relativePath, '/'));

    return str_starts_with($normalized, 'uploads/classes/')
        || str_starts_with($normalized, 'uploads/trainers/');
}

function store_uploaded_image(array $file, string $directory): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Please select a valid image file.');
    }

    if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
        throw new RuntimeException('Image files must be 5 MB or smaller.');
    }

    $mimeTypes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    $mime = mime_content_type($file['tmp_name']);

    if (!isset($mimeTypes[$mime]) || @getimagesize($file['tmp_name']) === false) {
        throw new RuntimeException('Only valid JPG, PNG, or WebP images are allowed.');
    }

    $directory = trim($directory, '/');
    $absoluteDirectory = dirname(__DIR__) . '/public/' . $directory;
    if (!is_dir($absoluteDirectory) && !mkdir($absoluteDirectory, 0755, true)) {
        throw new RuntimeException('The image upload directory is unavailable.');
    }

    $relativePath = $directory . '/' . bin2hex(random_bytes(16)) . '.' . $mimeTypes[$mime];
    if (!move_uploaded_file($file['tmp_name'], dirname(__DIR__) . '/public/' . $relativePath)) {
        throw new RuntimeException('The image could not be saved.');
    }

    return $relativePath;
}

function delete_managed_image(?string $relativePath): void
{
    if (!$relativePath || !is_managed_upload($relativePath)) {
        return;
    }

    $path = dirname(__DIR__) . '/public/' . ltrim($relativePath, '/');
    if (is_file($path)) {
        unlink($path);
    }
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'][] = [
        'type' => $type,
        'message' => $message,
    ];
}

function consume_flash(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);

    return is_array($messages) ? $messages : [];
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf'];
}

function verify_csrf(?string $token): bool
{
    return is_string($token)
        && isset($_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], $token);
}
