<?php

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/db.php';

$user = current_user();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_member();
    $user = current_user();

    if (!verify_csrf($_POST['csrf'] ?? null)) {
        $error = 'Your form session has expired. Please try again.';
    } else {
        $planId = filter_input(INPUT_POST, 'plan_id', FILTER_VALIDATE_INT);
        $plan = $conn->execute_query(
            'SELECT id, duration_days FROM membership_plans
             WHERE id = ? AND status = "active" LIMIT 1',
            [$planId]
        )->fetch_assoc();

        if (!$plan) {
            $error = 'Please select a valid membership plan.';
        } elseif (has_active_membership((int) $user['id'])) {
            $error = 'You already have an active membership.';
        } else {
            $startDate = date('Y-m-d');
            $endDate = date('Y-m-d', strtotime('+' . (int) $plan['duration_days'] . ' days'));
            $conn->execute_query(
                'INSERT INTO user_memberships
                 (user_id, membership_plan_id, start_date, end_date, status)
                 VALUES (?, ?, ?, ?, "active")',
                [(int) $user['id'], $planId, $startDate, $endDate]
            );
            $conn->close();
            set_flash('success', 'Membership activated successfully.');
            redirect('user/dashboard.php');
        }
    }
}

$plansResult = $conn->execute_query(
    'SELECT id, name, description, duration_days, price
     FROM membership_plans WHERE status = "active" ORDER BY price'
);
$plans = $plansResult->fetch_all(MYSQLI_ASSOC);
$plansResult->free();
$hasActiveMembership = false;
$memberships = [];

if ($user !== null) {
    $hasActiveMembership = has_active_membership((int) $user['id']);
    $memberships = $conn->execute_query(
        'SELECT um.id, um.start_date, um.end_date, um.status,
                mp.name, mp.description, mp.price, mp.duration_days,
                CASE
                    WHEN um.status = "active" AND um.end_date >= CURRENT_DATE
                    THEN DATEDIFF(um.end_date, CURRENT_DATE)
                    ELSE 0
                END AS remaining_days
         FROM user_memberships um
         JOIN membership_plans mp ON mp.id = um.membership_plan_id
         WHERE um.user_id = ?
         ORDER BY um.start_date DESC',
        [(int) $user['id']]
    )->fetch_all(MYSQLI_ASSOC);
}
$conn->close();

$page_title = 'Memberships | Fitness Center';
require_once __DIR__ . '/../components/header.php';
?>
<section class="container py-5">
    <h1 class="mb-4">Membership Plans</h1>
    <?php if ($user !== null): ?>
        <h2 class="h3 mb-4">My Memberships</h2>
        <?php if (!$memberships): ?>
            <div class="alert alert-info">You do not have any membership records yet.</div>
        <?php else: ?>
        <div class="row g-4 mb-5">
            <?php foreach ($memberships as $membership): ?>
                <div class="col-md-6">
                    <article class="card membership-card h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between gap-3">
                                <h2 class="h4"><?= e($membership['name']) ?></h2>
                                <span class="badge text-bg-<?= $membership['status'] === 'active' ? 'success' : 'secondary' ?>">
                                    <?= e(ucfirst($membership['status'])) ?>
                                </span>
                            </div>
                            <p><?= e($membership['description']) ?></p>
                            <dl class="row mb-0">
                                <dt class="col-sm-5">Start date</dt>
                                <dd class="col-sm-7"><?= e($membership['start_date']) ?></dd>
                                <dt class="col-sm-5">End date</dt>
                                <dd class="col-sm-7"><?= e($membership['end_date']) ?></dd>
                                <dt class="col-sm-5">Remaining</dt>
                                <dd class="col-sm-7"><?= e($membership['remaining_days']) ?> day(s)</dd>
                            </dl>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    <?php else: ?>
        <div class="alert alert-info">
            Browse our plans below. <a href="<?= e(url('auth/login.php')) ?>">Log in</a> or
            <a href="<?= e(url('auth/register.php')) ?>">create an account</a> to activate a plan.
        </div>
    <?php endif; ?>
    <h2 class="h3 mb-4">Available Plans</h2>
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>
    <div class="row g-4">
        <?php foreach ($plans as $plan): ?>
            <div class="col-md-6">
                <article class="card h-100">
                    <div class="card-body">
                        <h2 class="h4"><?= e($plan['name']) ?></h2>
                        <p><?= e($plan['description']) ?></p>
                        <p>$<?= e($plan['price']) ?> / <?= e($plan['duration_days']) ?> days</p>
                        <?php if ($user !== null && $user['role'] === 'member'): ?>
                            <form method="post">
                                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="plan_id" value="<?= e($plan['id']) ?>">
                                <button class="btn btn-primary" type="submit" <?= $hasActiveMembership ? 'disabled' : '' ?>>Activate
                                    membership</button>
                            </form>
                        <?php else: ?>
                            <a class="btn btn-primary" href="<?= e(url('auth/login.php')) ?>">Log in to activate</a>
                        <?php endif; ?>
                    </div>
                </article>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php require_once __DIR__ . '/../components/footer.php'; ?>
</body>

</html>