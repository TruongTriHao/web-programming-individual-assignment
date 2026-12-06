<?php

require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/db.php';

require_role('admin');
$query = trim($_GET['q'] ?? '');
$role = $_GET['role'] ?? '';
$status = $_GET['status'] ?? '';
$sql = 'SELECT id, full_name, email, role, account_status, created_at FROM users WHERE 1 = 1';
$params = [];
if ($query !== '') {
    $sql .= ' AND (full_name LIKE ? OR email LIKE ?)';
    $pattern = "%$query%";
    array_push($params, $pattern, $pattern);
}
if (in_array($role, ['admin', 'member', 'trainer'], true)) {
    $sql .= ' AND role = ?';
    $params[] = $role;
}
if (in_array($status, ['active', 'inactive'], true)) {
    $sql .= ' AND account_status = ?';
    $params[] = $status;
}
$sql .= ' ORDER BY created_at DESC, id DESC';
$users = $conn->execute_query($sql, $params)->fetch_all(MYSQLI_ASSOC);
$conn->close();

$page_title = 'Manage Users | Fitness Center';
require_once __DIR__ . '/../../components/header.php';
?>
<section class="container py-5">
    <h1 class="mb-4">Manage Users</h1>
    <form method="get" class="row g-2 mb-4" role="search">
        <div class="col-md-5"><label class="visually-hidden" for="q">Search</label><input class="form-control" id="q"
                name="q" value="<?= e($query) ?>" placeholder="Search name or email"></div>
        <div class="col-md-3"><label class="visually-hidden" for="role">Role</label><select class="form-select"
                id="role" name="role">
                <option value="">All roles</option><?php foreach (['admin', 'member', 'trainer'] as $option): ?>
                    <option value="<?= e($option) ?>" <?= $role === $option ? 'selected' : '' ?>><?= e(ucfirst($option)) ?>
                    </option><?php endforeach; ?>
            </select></div>
        <div class="col-md-2"><label class="visually-hidden" for="status">Account status</label><select
                class="form-select" id="status" name="status">
                <option value="">All statuses</option>
                <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option>
            </select></div>
        <div class="col-md-2 d-flex gap-2"><button class="btn btn-secondary" type="submit">Filter</button><a
                class="btn btn-outline-secondary" href="<?= e(url('admin/users/index.php')) ?>">Reset</a></div>
    </form>
    <?php if (!$users): ?>
        <div class="alert alert-info">No users match these filters.</div><?php else: ?>
        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Account status</th>
                        <th>Registered</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody><?php foreach ($users as $listedUser): ?>
                        <tr>
                            <td><?= e($listedUser['full_name']) ?></td>
                            <td><?= e($listedUser['email']) ?></td>
                            <td><?= e(ucfirst($listedUser['role'])) ?></td>
                            <td><span
                                    class="badge text-bg-<?= $listedUser['account_status'] === 'active' ? 'success' : 'secondary' ?>"><?= e(ucfirst($listedUser['account_status'])) ?></span>
                            </td>
                            <td><?= e($listedUser['created_at']) ?></td>
                            <td class="text-nowrap">
                                <a class="btn btn-sm btn-outline-primary"
                                    href="<?= e(url('admin/users/view.php?id=' . $listedUser['id'])) ?>">View</a>
                                <?php if ($listedUser['role'] === 'member'): ?>
                                    <form class="d-inline" method="post" action="<?= e(url('admin/users/toggle_status.php')) ?>"
                                        data-confirm="Change this member account status?">
                                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden"
                                            name="id" value="<?= e($listedUser['id']) ?>">
                                        <input type="hidden" name="status"
                                            value="<?= $listedUser['account_status'] === 'active' ? 'inactive' : 'active' ?>">
                                        <button
                                            class="btn btn-sm btn-outline-<?= $listedUser['account_status'] === 'active' ? 'danger' : 'success' ?>"
                                            type="submit"><?= $listedUser['account_status'] === 'active' ? 'Deactivate' : 'Activate' ?></button>
                                    </form>
                                <?php elseif ($listedUser['role'] === 'trainer'): ?><span class="small text-muted">Manage via
                                        Trainers</span><?php else: ?><span class="small text-muted">Administrator
                                        protected</span><?php endif; ?>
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