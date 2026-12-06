<?php

require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/db.php';

require_role('admin');
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(400);
    exit('Invalid user ID.');
}
$account = $conn->execute_query(
    'SELECT u.id, u.full_name, u.email, u.role, u.account_status, u.created_at, u.updated_at,
            t.id AS trainer_id, t.specialization, t.status AS trainer_status,
            (SELECT COUNT(*) FROM user_memberships um WHERE um.user_id = u.id) AS membership_count,
            (SELECT COUNT(*) FROM class_bookings cb WHERE cb.user_id = u.id) AS booking_count
     FROM users u
     LEFT JOIN trainers t ON t.user_id = u.id
     WHERE u.id = ? LIMIT 1',
    [$id]
)->fetch_assoc();
if (!$account) {
    http_response_code(404);
    exit('User not found.');
}
$conn->close();

$page_title = 'User Details | Fitness Center';
require_once __DIR__ . '/../../components/header.php';
?>
<section class="container py-5">
    <h1 class="mb-4">User Details</h1>
    <div class="card"><div class="card-body">
        <dl class="row">
            <dt class="col-sm-3">Name</dt><dd class="col-sm-9"><?= e($account['full_name']) ?></dd>
            <dt class="col-sm-3">Email</dt><dd class="col-sm-9"><?= e($account['email']) ?></dd>
            <dt class="col-sm-3">Role</dt><dd class="col-sm-9"><?= e(ucfirst($account['role'])) ?></dd>
            <dt class="col-sm-3">Account status</dt><dd class="col-sm-9"><?= e(ucfirst($account['account_status'])) ?></dd>
            <dt class="col-sm-3">Registered</dt><dd class="col-sm-9"><?= e($account['created_at']) ?></dd>
            <dt class="col-sm-3">Last updated</dt><dd class="col-sm-9"><?= e($account['updated_at']) ?></dd>
            <?php if ($account['role'] === 'member'): ?>
                <dt class="col-sm-3">Membership records</dt><dd class="col-sm-9"><?= e($account['membership_count']) ?></dd>
                <dt class="col-sm-3">Booking records</dt><dd class="col-sm-9"><?= e($account['booking_count']) ?></dd>
            <?php elseif ($account['role'] === 'trainer'): ?>
                <dt class="col-sm-3">Specialization</dt><dd class="col-sm-9"><?= e($account['specialization']) ?></dd>
                <dt class="col-sm-3">Trainer profile status</dt><dd class="col-sm-9"><?= e(ucfirst($account['trainer_status'] ?? 'Unavailable')) ?></dd>
            <?php endif; ?>
        </dl>
        <a class="btn btn-secondary" href="<?= e(url('admin/users/index.php')) ?>">Back to users</a>
        <?php if ($account['role'] === 'trainer' && $account['trainer_id']): ?><a class="btn btn-outline-primary" href="<?= e(url('admin/trainers/edit.php?id=' . $account['trainer_id'])) ?>">Edit trainer</a><?php endif; ?>
    </div></div>
</section>
<?php require_once __DIR__ . '/../../components/footer.php'; ?>
</body>
</html>
