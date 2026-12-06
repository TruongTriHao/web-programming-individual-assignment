<?php

require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/db.php';

require_role('admin');

$query = trim($_GET['q'] ?? '');
$categoryId = filter_input(INPUT_GET, 'category_id', FILTER_VALIDATE_INT);
$trainerId = filter_input(INPUT_GET, 'trainer_id', FILTER_VALIDATE_INT);
$status = $_GET['status'] ?? '';
$sql = 'SELECT fc.id, fc.name, u.full_name AS trainer_name, fc.price, fc.status, cc.name category
        FROM fitness_classes fc
        JOIN class_categories cc ON fc.category_id = cc.id
        LEFT JOIN trainers t ON t.id = fc.trainer_id
        LEFT JOIN users u ON u.id = t.user_id
        WHERE 1 = 1';
$params = [];
if ($query !== '') {
    $sql .= ' AND (fc.name LIKE ? OR fc.description LIKE ? OR u.full_name LIKE ?)';
    $pattern = "%$query%";
    array_push($params, $pattern, $pattern, $pattern);
}
if ($categoryId && $categoryId > 0) {
    $sql .= ' AND fc.category_id = ?';
    $params[] = $categoryId;
}
if ($trainerId && $trainerId > 0) {
    $sql .= ' AND fc.trainer_id = ?';
    $params[] = $trainerId;
}
if (in_array($status, ['active', 'inactive'], true)) {
    $sql .= ' AND fc.status = ?';
    $params[] = $status;
}
$sql .= ' ORDER BY fc.id DESC';
$classes = $conn->execute_query($sql, $params)->fetch_all(MYSQLI_ASSOC);
$categoryResult = $conn->execute_query('SELECT id, name FROM class_categories ORDER BY name');
$categories = $categoryResult->fetch_all(MYSQLI_ASSOC);
$categoryResult->free();
$trainerResult = $conn->execute_query(
    'SELECT t.id, u.full_name FROM trainers t
     JOIN users u ON u.id = t.user_id
     WHERE u.role = "trainer"
     ORDER BY u.full_name'
);
$trainers = $trainerResult->fetch_all(MYSQLI_ASSOC);
$trainerResult->free();
$conn->close();

$page_title = 'Manage Classes | Fitness Center';
require_once __DIR__ . '/../../components/header.php';
?>
<section class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Manage Fitness Classes</h1>
        <a class="btn btn-primary" href="<?= e(url('admin/classes/create.php')) ?>">Add class</a>
    </div>
    <form method="get" class="row g-2 mb-4" role="search">
        <div class="col-lg-4">
            <label class="visually-hidden" for="q">Search classes</label>
            <input class="form-control" id="q" name="q" value="<?= e($query) ?>"
                placeholder="Search class, description, or trainer">
        </div>
        <div class="col-lg-2">
            <label class="visually-hidden" for="category_id">Category</label>
            <select class="form-select" id="category_id" name="category_id">
                <option value="">All categories</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= e($category['id']) ?>" <?= (string) $categoryId === (string) $category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-lg-2">
            <label class="visually-hidden" for="trainer_id">Trainer</label>
            <select class="form-select" id="trainer_id" name="trainer_id">
                <option value="">All trainers</option>
                <?php foreach ($trainers as $trainer): ?>
                    <option value="<?= e($trainer['id']) ?>" <?= (string) $trainerId === (string) $trainer['id'] ? 'selected' : '' ?>><?= e($trainer['full_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-lg-2">
            <label class="visually-hidden" for="status">Status</label>
            <select class="form-select" id="status" name="status">
                <option value="">All statuses</option>
                <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option>
            </select>
        </div>
        <div class="col-lg-2 d-flex gap-2">
            <button class="btn btn-secondary" type="submit">Filter</button>
            <a class="btn btn-outline-secondary" href="<?= e(url('admin/classes/index.php')) ?>">Reset</a>
        </div>
    </form>
    <?php if (!$classes): ?>
        <div class="alert alert-info">No classes match these filters.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Category</th>
                        <th>Trainer</th>
                        <th>Price</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($classes as $class): ?>
                        <tr>
                            <td><?= e($class['name']) ?></td>
                            <td><?= e($class['category']) ?></td>
                            <td><?= e($class['trainer_name']) ?></td>
                            <td>$<?= e($class['price']) ?></td>
                            <td><?= e(ucfirst($class['status'])) ?></td>
                            <td class="text-nowrap">
                                <a class="btn btn-sm btn-outline-primary"
                                    href="<?= e(url('admin/classes/edit.php?id=' . $class['id'])) ?>">Edit</a>
                                <form class="d-inline" method="post" action="<?= e(url('admin/classes/delete.php')) ?>"
                                    data-confirm="Delete this class? This may fail if existing records still depend on it.">
                                    <input type="hidden" name="id" value="<?= e($class['id']) ?>">
                                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                    <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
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