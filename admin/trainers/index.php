<?php

require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/db.php';

require_role('admin');

$query = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';
$sql = 'SELECT t.id, t.specialization, t.status, u.full_name, u.email,
            COUNT(fc.id) AS class_count
     FROM trainers t
     JOIN users u ON u.id = t.user_id
     LEFT JOIN fitness_classes fc ON fc.trainer_id = t.id
     WHERE 1 = 1';
$params = [];
if ($query !== '') {
    $sql .= ' AND (u.full_name LIKE ? OR u.email LIKE ? OR t.specialization LIKE ?)';
    $pattern = "%$query%";
    array_push($params, $pattern, $pattern, $pattern);
}
if (in_array($status, ['active', 'inactive'], true)) {
    $sql .= ' AND t.status = ?';
    $params[] = $status;
}
$sql .= ' GROUP BY t.id, t.specialization, t.status, u.full_name, u.email ORDER BY u.full_name';
$trainers = $conn->execute_query($sql, $params)->fetch_all(MYSQLI_ASSOC);
$conn->close();

$page_title = 'Manage Trainers | Fitness Center';
require_once __DIR__ . '/../../components/header.php';
?>
<section class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Manage Trainers</h1>
        <a class="btn btn-primary" href="<?= e(url('admin/trainers/create.php')) ?>">Add trainer</a>
    </div>
    <form method="get" class="row g-2 mb-4" role="search">
        <div class="col-md-8">
            <label class="visually-hidden" for="q">Search trainers</label>
            <input class="form-control" id="q" name="q" value="<?= e($query) ?>"
                placeholder="Search name, email, or specialization">
        </div>
        <div class="col-md-2">
            <label class="visually-hidden" for="status">Trainer status</label>
            <select class="form-select" id="status" name="status">
                <option value="">All statuses</option>
                <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button class="btn btn-secondary" type="submit">Filter</button>
            <a class="btn btn-outline-secondary" href="<?= e(url('admin/trainers/index.php')) ?>">Reset</a>
        </div>
    </form>
    <?php if (!$trainers): ?>
        <div class="alert alert-info">No trainers match these filters.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Specialization</th>
                        <th>Classes</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($trainers as $trainer): ?>
                        <tr>
                            <td><?= e($trainer['full_name']) ?></td>
                            <td><?= e($trainer['email']) ?></td>
                            <td><?= e($trainer['specialization']) ?></td>
                            <td><?= e($trainer['class_count']) ?></td>
                            <td><?= e(ucfirst($trainer['status'])) ?></td>
                            <td>
                                <a class="btn btn-sm btn-outline-primary"
                                    href="<?= e(url('admin/trainers/edit.php?id=' . $trainer['id'])) ?>">Edit</a>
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