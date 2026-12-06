<?php

require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/db.php';

require_role('admin');
$query = trim($_GET['q'] ?? '');
$planId = filter_input(INPUT_GET, 'plan_id', FILTER_VALIDATE_INT);
$status = $_GET['status'] ?? '';
$endFrom = trim($_GET['end_from'] ?? '');
$endTo = trim($_GET['end_to'] ?? '');
$sql = 'SELECT um.id, um.start_date, um.end_date, um.status,
               CASE WHEN um.status = "active" AND um.end_date < CURRENT_DATE
                    THEN "expired" ELSE um.status END AS effective_status,
               u.full_name, u.email, mp.name AS plan_name
        FROM user_memberships um
        JOIN users u ON u.id = um.user_id
        JOIN membership_plans mp ON mp.id = um.membership_plan_id
        WHERE 1 = 1';
$params = [];
if ($query !== '') {
    $sql .= ' AND (u.full_name LIKE ? OR u.email LIKE ?)';
    $pattern = "%$query%";
    array_push($params, $pattern, $pattern);
}
if ($planId && $planId > 0) {
    $sql .= ' AND mp.id = ?';
    $params[] = $planId;
}
if (in_array($status, ['active', 'expired', 'cancelled'], true)) {
    $sql .= ' AND CASE WHEN um.status = "active" AND um.end_date < CURRENT_DATE
                       THEN "expired" ELSE um.status END = ?';
    $params[] = $status;
}
foreach (['end_from' => $endFrom, 'end_to' => $endTo] as $filter => $value) {
    if ($value !== '' && DateTime::createFromFormat('Y-m-d', $value)) {
        $sql .= $filter === 'end_from' ? ' AND um.end_date >= ?' : ' AND um.end_date <= ?';
        $params[] = $value;
    }
}
$sql .= ' ORDER BY um.start_date DESC, um.id DESC';
$memberships = $conn->execute_query($sql, $params)->fetch_all(MYSQLI_ASSOC);
$plansResult = $conn->execute_query('SELECT id, name FROM membership_plans ORDER BY name');
$plans = $plansResult->fetch_all(MYSQLI_ASSOC);
$plansResult->free();
$conn->close();

$page_title = 'Manage Memberships | Fitness Center';
require_once __DIR__ . '/../../components/header.php';
?>
<section class="container py-5">
    <h1 class="mb-4">Member Memberships</h1>
    <form method="get" class="row g-2 mb-4" role="search">
        <div class="col-lg-3"><label class="visually-hidden" for="q">Member name or email</label><input
                class="form-control" id="q" name="q" value="<?= e($query) ?>" placeholder="Member name or email"></div>
        <div class="col-lg-2"><label class="visually-hidden" for="plan_id">Plan</label><select class="form-select"
                id="plan_id" name="plan_id">
                <option value="">All plans</option><?php foreach ($plans as $plan): ?>
                    <option value="<?= e($plan['id']) ?>" <?= (string) $planId === (string) $plan['id'] ? 'selected' : '' ?>>
                        <?= e($plan['name']) ?>
                    </option><?php endforeach; ?>
            </select></div>
        <div class="col-lg-2"><label class="visually-hidden" for="status">Status</label><select class="form-select"
                id="status" name="status">
                <option value="">All statuses</option><?php foreach (['active', 'expired', 'cancelled'] as $option): ?>
                    <option value="<?= e($option) ?>" <?= $status === $option ? 'selected' : '' ?>><?= e(ucfirst($option)) ?>
                    </option><?php endforeach; ?>
            </select></div>
        <div class="col-lg-2"><label class="visually-hidden" for="end_from">End date from</label><input
                class="form-control" id="end_from" name="end_from" type="date" value="<?= e($endFrom) ?>"></div>
        <div class="col-lg-2"><label class="visually-hidden" for="end_to">End date to</label><input class="form-control"
                id="end_to" name="end_to" type="date" value="<?= e($endTo) ?>"></div>
        <div class="col-lg-1 d-grid"><button class="btn btn-secondary" type="submit">Filter</button></div>
    </form>
    <?php if (!$memberships): ?>
        <div class="alert alert-info">No membership records match these filters.</div><?php else: ?>
        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <thead>
                    <tr>
                        <th>Member</th>
                        <th>Email</th>
                        <th>Plan</th>
                        <th>Start</th>
                        <th>End</th>
                        <th>Status</th>
                        <th>Details</th>
                    </tr>
                </thead>
                <tbody><?php foreach ($memberships as $membership): ?>
                        <tr>
                            <td><?= e($membership['full_name']) ?></td>
                            <td><?= e($membership['email']) ?></td>
                            <td><?= e($membership['plan_name']) ?></td>
                            <td><?= e($membership['start_date']) ?></td>
                            <td><?= e($membership['end_date']) ?></td>
                            <td><span
                                    class="badge text-bg-<?= $membership['effective_status'] === 'active' ? 'success' : 'secondary' ?>"><?= e(ucfirst($membership['effective_status'])) ?></span>
                            </td>
                            <td><a class="btn btn-sm btn-outline-primary"
                                    href="<?= e(url('admin/memberships/view.php?id=' . $membership['id'])) ?>">View</a></td>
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