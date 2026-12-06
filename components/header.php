<?php
require_once __DIR__ . '/../config/auth.php';
$page_title ??= 'Fitness Center';
$currentUser = current_user();
$theme = $_COOKIE['theme'] ?? 'light';
if (!in_array($theme, ['light', 'dark'], true)) {
    $theme = 'light';
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page_title) ?></title>
    <meta name="description"
        content="<?= e($meta_description ?? 'Fitness Center classes, memberships, schedules, and bookings.') ?>">
    <meta name="robots" content="index,follow">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('public/css/style.css')) ?>">
</head>

<body class="<?= e($theme) ?>-theme">
    <header>
        <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
            <div class="container">
                <a class="navbar-brand" href="<?= e(url('public/index.php')) ?>">FITNESS CENTER</a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="mainNavbar">
                    <ul class="navbar-nav ms-auto">
                        <li class="nav-item">
                            <a class="nav-link" href="<?= e(url('public/index.php')) ?>">Home</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= e(url('about')) ?>">About</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= e(url('public/index.php#class-search')) ?>">Classes</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= e(url('memberships')) ?>">Memberships</a>
                        </li>
                        <?php if ($currentUser === null): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="<?= e(url('auth/register.php')) ?>">Register</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="<?= e(url('auth/login.php')) ?>">Login</a>
                            </li>
                        <?php else: ?>
                            <li class="nav-item">
                                <a class="nav-link" href="<?= e(url('user/dashboard.php')) ?>">Dashboard</a>
                            </li>
                            <?php if ($currentUser['role'] === 'trainer'): ?>
                                <li class="nav-item">
                                    <a class="nav-link" href="<?= e(url('trainer/dashboard.php')) ?>">Trainer Dashboard</a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" href="<?= e(url('trainer/profile_edit.php')) ?>">My Profile</a>
                                </li>
                            <?php endif; ?>
                            <li class="nav-item">
                                <a class="nav-link" href="<?= e(url('auth/logout.php')) ?>">Logout</a>
                            </li>
                        <?php endif; ?>
                        <li class="nav-item ms-lg-3 d-flex align-items-center">
                            <form id="themePreferenceForm" method="post" action="<?= e(url('public/preferences.php')) ?>"
                                class="d-flex align-items-center">
                                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                <input id="themeReturnTo" type="hidden" name="return_to" value="<?= e(current_app_path()) ?>">
                                <label class="visually-hidden" for="theme">Theme</label>
                                <select class="form-select form-select-sm" id="theme" name="theme"
                                    aria-label="Theme preference">
                                    <option value="light" <?= $theme === 'light' ? 'selected' : '' ?>>Light</option>
                                    <option value="dark" <?= $theme === 'dark' ? 'selected' : '' ?>>Dark</option>
                                </select>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>
    </header>
    <div class="container pt-3">
        <?php foreach (consume_flash() as $flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>" role="alert">
                <?= e($flash['message']) ?>
            </div>
        <?php endforeach; ?>
    </div>