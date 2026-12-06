<?php

require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/db.php';

require_admin_or_trainer();
$user = current_user();

$query = trim($_GET['q'] ?? '');
$classId = filter_input(INPUT_GET, 'class_id', FILTER_VALIDATE_INT);
$status = $_GET['status'] ?? '';
$dateFrom = trim($_GET['date_from'] ?? '');
$dateTo = trim($_GET['date_to'] ?? '');

$sql = 'SELECT cs.id, cs.schedule_date, cs.start_time, cs.end_time, cs.room, cs.status,
            fc.name AS class_name, fc.capacity,
            (SELECT COUNT(*) FROM class_bookings cb
             WHERE cb.schedule_id = cs.id AND cb.status = "booked") AS booked_count
     FROM class_schedules cs
     JOIN fitness_classes fc ON fc.id = cs.fitness_class_id
     WHERE 1 = 1';
$params = [];
if ($user['role'] === 'trainer') {
    $sql .= ' AND fc.trainer_id = ?';
    $params[] = current_trainer_id();
}
if ($query !== '') {
    $sql .= ' AND (fc.name LIKE ? OR cs.room LIKE ?)';
    $pattern = "%$query%";
    array_push($params, $pattern, $pattern);
}
if ($classId && $classId > 0) {
    $sql .= ' AND fc.id = ?';
    $params[] = $classId;
}
if (in_array($status, ['active', 'cancelled'], true)) {
    $sql .= ' AND cs.status = ?';
    $params[] = $status;
}
foreach (['date_from' => $dateFrom, 'date_to' => $dateTo] as $filter => $value) {
    $date = DateTime::createFromFormat('!Y-m-d', $value);
    if ($value !== '' && $date && $date->format('Y-m-d') === $value) {
        $sql .= $filter === 'date_from' ? ' AND cs.schedule_date >= ?' : ' AND cs.schedule_date <= ?';
        $params[] = $value;
    }
}
$sql .= ' ORDER BY cs.schedule_date, cs.start_time';
$schedules = $conn->execute_query($sql, $params)->fetch_all(MYSQLI_ASSOC);

$classSql = 'SELECT id, name FROM fitness_classes';
if ($user['role'] === 'trainer') {
    $classSql .= ' WHERE trainer_id = ' . (int) current_trainer_id();
}
$classSql .= ' ORDER BY name';
$classResult = $conn->execute_query($classSql);
$classes = $classResult->fetch_all(MYSQLI_ASSOC);
$classResult->free();
$conn->close();

$page_title = 'Manage Schedules | Fitness Center';
require_once __DIR__ . '/../../components/header.php';
?>
<section class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Manage Class Schedules</h1>
        <a class="btn btn-primary" href="<?= e(url('admin/schedules/create.php')) ?>">Add schedule</a>
    </div>
    <form method="get" class="row g-2 mb-4" role="search">
        <div class="col-lg-3">
            <label class="visually-hidden" for="q">Search schedules</label>
            <input class="form-control" id="q" name="q" value="<?= e($query) ?>" placeholder="Search class or room">
        </div>
        <div class="col-lg-2">
            <label class="visually-hidden" for="class_id">Class</label>
            <select class="form-select" id="class_id" name="class_id">
                <option value="">All classes</option>
                <?php foreach ($classes as $class): ?>
                    <option value="<?= e($class['id']) ?>" <?= (string) $classId === (string) $class['id'] ? 'selected' : '' ?>><?= e($class['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-lg-2">
            <label class="visually-hidden" for="status">Status</label>
            <select class="form-select" id="status" name="status">
                <option value="">All statuses</option>
                <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="cancelled" <?= $status === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
            </select>
        </div>
        <div class="col-lg-2">
            <label class="visually-hidden" for="date_from">Date from</label>
            <input class="form-control" id="date_from" name="date_from" type="date" value="<?= e($dateFrom) ?>">
        </div>
        <div class="col-lg-2">
            <label class="visually-hidden" for="date_to">Date to</label>
            <input class="form-control" id="date_to" name="date_to" type="date" value="<?= e($dateTo) ?>">
        </div>
        <div class="col-lg-1 d-flex gap-1">
            <button class="btn btn-secondary" type="submit">Filter</button>
            <a class="btn btn-outline-secondary" href="<?= e(url('admin/schedules/index.php')) ?>">Reset</a>
        </div>
    </form>
    <?php if (!$schedules): ?>
        <div class="alert alert-info">No schedules match these filters.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <thead>
                    <tr>
                        <th>Class</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Room</th>
                        <th>Bookings</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($schedules as $schedule): ?>
                        <tr>
                            <td><?= e($schedule['class_name']) ?></td>
                            <td><?= e($schedule['schedule_date']) ?></td>
                            <td><?= e(substr($schedule['start_time'], 0, 5)) ?> - <?= e(substr($schedule['end_time'], 0, 5)) ?>
                            </td>
                            <td><?= e($schedule['room']) ?></td>
                            <td><?= e($schedule['booked_count']) ?> / <?= e($schedule['capacity']) ?></td>
                            <td><?= e(ucfirst($schedule['status'])) ?></td>
                            <td class="text-nowrap">
                                <a class="btn btn-sm btn-outline-primary"
                                    href="<?= e(url('admin/schedules/edit.php?id=' . $schedule['id'])) ?>">Edit</a>
                                <form class="d-inline" method="post" action="<?= e(url('admin/schedules/delete.php')) ?>"
                                    data-confirm="Cancel this schedule?">
                                    <input type="hidden" name="id" value="<?= e($schedule['id']) ?>">
                                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                    <button class="btn btn-sm btn-outline-danger" type="submit">Cancel</button>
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