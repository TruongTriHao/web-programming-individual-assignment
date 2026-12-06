<?php

require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/db.php';

require_role('admin');

$query = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';
$sql = 'SELECT mp.id, mp.name, mp.description, mp.duration_days, mp.price, mp.status,
               COUNT(um.id) AS membership_count
        FROM membership_plans mp
        LEFT JOIN user_memberships um ON um.membership_plan_id = mp.id
        WHERE 1 = 1';
$params = [];

if ($query !== '') {
    $sql .= ' AND (mp.name LIKE ? OR mp.description LIKE ?)';
    $pattern = "%$query%";
    array_push($params, $pattern, $pattern);
}
if (in_array($status, ['active', 'inactive'], true)) {
    $sql .= ' AND mp.status = ?';
    $params[] = $status;
}
$sql .= ' GROUP BY mp.id ORDER BY mp.name';

$plans = $conn->execute_query($sql, $params)->fetch_all(MYSQLI_ASSOC);
$conn->close();

$page_title = 'Manage Membership Plans | Fitness Center';
require_once __DIR__ . '/../../components/header.php';
?>
<section class="container py-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <h1 class="mb-0">Membership Plans</h1>
        <a class="btn btn-primary" href="<?= e(url('admin/membership_plans/create.php')) ?>">Add plan</a>
    </div>
    <form method="get" class="row g-2 mb-4" role="search">
        <div class="col-md-7">
            <label class="visually-hidden" for="q">Search plans</label>
            <input class="form-control" id="q" name="q" value="<?= e($query) ?>"
                placeholder="Search name or description">
        </div>
        <div class="col-md-3">
            <label class="visually-hidden" for="status">Status</label>
            <select class="form-select" id="status" name="status">
                <option value="">All statuses</option>
                <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button class="btn btn-secondary" type="submit">Search</button>
            <a class="btn btn-outline-secondary" href="<?= e(url('admin/membership_plans/index.php')) ?>">Reset</a>
        </div>
    </form>
    <?php if (!$plans): ?>
        <div class="alert alert-info">No membership plans match these filters.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <thead>
                    <tr>
                        <th>Plan</th>
                        <th>Description</th>
                        <th>Duration</th>
                        <th>Price</th>
                        <th>Status</th>
                        <th>Membership records</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($plans as $plan): ?>
                        <tr>
                            <td><?= e($plan['name']) ?></td>
                            <td><?= e($plan['description']) ?></td>
                            <td><?= e($plan['duration_days']) ?> days</td>
                            <td>$<?= e($plan['price']) ?></td>
                            <td><span
                                    class="badge text-bg-<?= $plan['status'] === 'active' ? 'success' : 'secondary' ?>"><?= e(ucfirst($plan['status'])) ?></span>
                            </td>
                            <td><?= e($plan['membership_count']) ?></td>
                            <td class="text-nowrap">
                                <a class="btn btn-sm btn-outline-primary"
                                    href="<?= e(url('admin/membership_plans/edit.php?id=' . $plan['id'])) ?>">Edit</a>
                                <form class="d-inline" method="post" action="<?= e(url('admin/membership_plans/toggle.php')) ?>"
                                    data-confirm="<?= e($plan['status'] === 'active' ? 'Deactivate' : 'Activate') ?> this plan?">
                                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="id" value="<?= e($plan['id']) ?>">
                                    <input type="hidden" name="status"
                                        value="<?= $plan['status'] === 'active' ? 'inactive' : 'active' ?>">
                                    <button
                                        class="btn btn-sm btn-outline-<?= $plan['status'] === 'active' ? 'danger' : 'success' ?>"
                                        type="submit">
                                        <?= $plan['status'] === 'active' ? 'Deactivate' : 'Activate' ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php require_once __DIR__ . '/../../components/footer.php'; ?>
</body>

</html>