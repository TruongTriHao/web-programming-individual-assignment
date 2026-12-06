<?php

require_once __DIR__ . '/../config/auth.php';

require_login();
$user = current_user();
$page_title = 'Dashboard | Fitness Center';
require_once __DIR__ . '/../components/header.php';
?>
<section class="container py-5">
    <h1>Welcome, <?= e($user['full_name']) ?></h1>
    <p class="lead">You are signed in as a(n) <?= e($user['role']) ?>.</p>
    <div class="d-flex flex-wrap gap-2 mt-3">
        <?php if ($user['role'] === 'admin'): ?>
            <a class="btn btn-primary" href="<?= e(url('admin/classes/index.php')) ?>">Manage fitness classes</a>
            <a class="btn btn-primary" href="<?= e(url('admin/schedules/index.php')) ?>">Manage schedules</a>
            <a class="btn btn-primary" href="<?= e(url('admin/trainers/index.php')) ?>">Manage trainers</a>
            <a class="btn btn-primary" href="<?= e(url('admin/users/index.php')) ?>">Manage users</a>
            <a class="btn btn-primary" href="<?= e(url('admin/membership_plans/index.php')) ?>">Manage membership plans</a>
            <a class="btn btn-primary" href="<?= e(url('admin/memberships/index.php')) ?>">Manage memberships</a>
            <a class="btn btn-primary" href="<?= e(url('admin/bookings/index.php')) ?>">Manage bookings</a>
        <?php elseif ($user['role'] === 'trainer'): ?>
            <a class="btn btn-primary" href="<?= e(url('trainer/dashboard.php')) ?>">Trainer dashboard</a>
        <?php else: ?>
            <a class="btn btn-primary" href="<?= e(url('user/profile.php')) ?>">My profile</a>
            <a class="btn btn-primary" href="<?= e(url('user/membership.php')) ?>">Memberships</a>
            <a class="btn btn-primary" href="<?= e(url('user/bookings.php')) ?>">My bookings</a>
            <a class="btn btn-primary" href="<?= e(url('public/index.php#class-search')) ?>">Browse classes</a>
        <?php endif; ?>
    </div>
</section>
<?php require_once __DIR__ . '/../components/footer.php'; ?>
</body>

</html>