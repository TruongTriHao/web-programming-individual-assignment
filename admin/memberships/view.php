<?php

require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/db.php';

require_role('admin');
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(400);
    exit('Invalid membership ID.');
}
$membership = $conn->execute_query(
    'SELECT um.id, um.user_id, um.membership_plan_id, um.start_date, um.end_date, um.status,
            um.created_at, u.full_name, u.email, mp.name AS plan_name, mp.description AS plan_description,
            mp.duration_days, mp.price,
            CASE WHEN um.status = "active" AND um.end_date < CURRENT_DATE
                 THEN "expired" ELSE um.status END AS effective_status,
            CASE WHEN um.status = "active" AND um.end_date >= CURRENT_DATE
                 THEN DATEDIFF(um.end_date, CURRENT_DATE) ELSE 0 END AS remaining_days
     FROM user_memberships um
     JOIN users u ON u.id = um.user_id
     JOIN membership_plans mp ON mp.id = um.membership_plan_id
     WHERE um.id = ? LIMIT 1',
    [$id]
)->fetch_assoc();
if (!$membership) {
    http_response_code(404);
    exit('Membership record not found.');
}
$conn->close();

$page_title = 'Membership Details | Fitness Center';
require_once __DIR__ . '/../../components/header.php';
?>
<section class="container py-5">
    <h1 class="mb-4">Membership Details</h1>
    <article class="card">
        <div class="card-body">
            <dl class="row">
                <dt class="col-sm-3">Member</dt>
                <dd class="col-sm-9"><?= e($membership['full_name']) ?></dd>
                <dt class="col-sm-3">Email</dt>
                <dd class="col-sm-9"><?= e($membership['email']) ?></dd>
                <dt class="col-sm-3">Plan</dt>
                <dd class="col-sm-9"><?= e($membership['plan_name']) ?></dd>
                <dt class="col-sm-3">Plan description</dt>
                <dd class="col-sm-9"><?= e($membership['plan_description']) ?></dd>
                <dt class="col-sm-3">Plan duration</dt>
                <dd class="col-sm-9"><?= e($membership['duration_days']) ?> days</dd>
                <dt class="col-sm-3">Plan price</dt>
                <dd class="col-sm-9">$<?= e($membership['price']) ?></dd>
                <dt class="col-sm-3">Start date</dt>
                <dd class="col-sm-9"><?= e($membership['start_date']) ?></dd>
                <dt class="col-sm-3">End date</dt>
                <dd class="col-sm-9"><?= e($membership['end_date']) ?></dd>
                <dt class="col-sm-3">Stored status</dt>
                <dd class="col-sm-9"><?= e(ucfirst($membership['status'])) ?></dd>
                <dt class="col-sm-3">Effective status</dt>
                <dd class="col-sm-9"><?= e(ucfirst($membership['effective_status'])) ?></dd>
                <dt class="col-sm-3">Remaining days</dt>
                <dd class="col-sm-9"><?= e($membership['remaining_days']) ?></dd>
                <dt class="col-sm-3">Created</dt>
                <dd class="col-sm-9"><?= e($membership['created_at']) ?></dd>
            </dl>
            <a class="btn btn-secondary" href="<?= e(url('admin/memberships/index.php')) ?>">Back to memberships</a>
        </div>
    </article>
</section>
<?php require_once __DIR__ . '/../../components/footer.php'; ?>
</body>

</html>