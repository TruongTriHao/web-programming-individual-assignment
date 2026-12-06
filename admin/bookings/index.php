<?php

require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/db.php';

require_role('admin');
$query = trim($_GET['q'] ?? '');
$classId = filter_input(INPUT_GET, 'class_id', FILTER_VALIDATE_INT);
$trainerId = filter_input(INPUT_GET, 'trainer_id', FILTER_VALIDATE_INT);
$scheduleDate = trim($_GET['schedule_date'] ?? '');
$status = $_GET['status'] ?? '';
$sql = 'SELECT cb.id, cb.status, cb.booked_at, cb.cancelled_at,
               u.full_name AS member_name, u.email AS member_email,
               fc.name AS class_name, fc.id AS class_id,
               t.id AS trainer_id, tu.full_name AS trainer_name,
               cs.schedule_date, cs.start_time, cs.end_time, cs.room
        FROM class_bookings cb
        JOIN users u ON u.id = cb.user_id
        JOIN class_schedules cs ON cs.id = cb.schedule_id
        JOIN fitness_classes fc ON fc.id = cs.fitness_class_id
        LEFT JOIN trainers t ON t.id = fc.trainer_id
        LEFT JOIN users tu ON tu.id = t.user_id
        WHERE 1 = 1';
$params = [];
if ($query !== '') {
    $sql .= ' AND (u.full_name LIKE ? OR u.email LIKE ?)';
    $pattern = "%$query%";
    array_push($params, $pattern, $pattern);
}
if ($classId && $classId > 0) {
    $sql .= ' AND fc.id = ?';
    $params[] = $classId;
}
if ($trainerId && $trainerId > 0) {
    $sql .= ' AND t.id = ?';
    $params[] = $trainerId;
}
if ($scheduleDate !== '' && DateTime::createFromFormat('Y-m-d', $scheduleDate)) {
    $sql .= ' AND cs.schedule_date = ?';
    $params[] = $scheduleDate;
}
if (in_array($status, ['booked', 'cancelled'], true)) {
    $sql .= ' AND cb.status = ?';
    $params[] = $status;
}
$sql .= ' ORDER BY cs.schedule_date DESC, cs.start_time DESC, cb.booked_at DESC';
$bookings = $conn->execute_query($sql, $params)->fetch_all(MYSQLI_ASSOC);
$classesResult = $conn->execute_query('SELECT id, name FROM fitness_classes ORDER BY name');
$classes = $classesResult->fetch_all(MYSQLI_ASSOC);
$classesResult->free();
$trainersResult = $conn->execute_query('SELECT t.id, u.full_name FROM trainers t JOIN users u ON u.id = t.user_id ORDER BY u.full_name');
$trainers = $trainersResult->fetch_all(MYSQLI_ASSOC);
$trainersResult->free();
$conn->close();

$page_title = 'Manage Bookings | Fitness Center';
require_once __DIR__ . '/../../components/header.php';
?>
<section class="container py-5">
    <h1 class="mb-4">Class Bookings</h1>
    <form method="get" class="row g-2 mb-4" role="search">
        <div class="col-lg-3"><label class="visually-hidden" for="q">Member</label><input class="form-control" id="q"
                name="q" value="<?= e($query) ?>" placeholder="Member name or email"></div>
        <div class="col-lg-2"><label class="visually-hidden" for="class_id">Class</label><select class="form-select"
                id="class_id" name="class_id">
                <option value="">All classes</option><?php foreach ($classes as $class): ?>
                    <option value="<?= e($class['id']) ?>" <?= (string) $classId === (string) $class['id'] ? 'selected' : '' ?>><?= e($class['name']) ?></option><?php endforeach; ?>
            </select></div>
        <div class="col-lg-2"><label class="visually-hidden" for="trainer_id">Trainer</label><select class="form-select"
                id="trainer_id" name="trainer_id">
                <option value="">All trainers</option><?php foreach ($trainers as $trainer): ?>
                    <option value="<?= e($trainer['id']) ?>" <?= (string) $trainerId === (string) $trainer['id'] ? 'selected' : '' ?>><?= e($trainer['full_name']) ?></option><?php endforeach; ?>
            </select></div>
        <div class="col-lg-2"><label class="visually-hidden" for="schedule_date">Schedule date</label><input
                class="form-control" id="schedule_date" name="schedule_date" type="date"
                value="<?= e($scheduleDate) ?>"></div>
        <div class="col-lg-2"><label class="visually-hidden" for="status">Status</label><select class="form-select"
                id="status" name="status">
                <option value="">All statuses</option>
                <option value="booked" <?= $status === 'booked' ? 'selected' : '' ?>>Booked</option>
                <option value="cancelled" <?= $status === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
            </select></div>
        <div class="col-lg-1 d-grid"><button class="btn btn-secondary" type="submit">Filter</button></div>
    </form>
    <?php if (!$bookings): ?>
        <div class="alert alert-info">No bookings match these filters.</div><?php else: ?>
        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <thead>
                    <tr>
                        <th>Member</th>
                        <th>Class</th>
                        <th>Trainer</th>
                        <th>Schedule</th>
                        <th>Booked at</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody><?php foreach ($bookings as $booking): ?>
                        <tr>
                            <td><?= e($booking['member_name']) ?><br><small><?= e($booking['member_email']) ?></small></td>
                            <td><?= e($booking['class_name']) ?></td>
                            <td><?= e($booking['trainer_name'] ?? 'Not assigned') ?></td>
                            <td><?= e($booking['schedule_date']) ?><br><?= e(substr($booking['start_time'], 0, 5)) ?> -
                                <?= e(substr($booking['end_time'], 0, 5)) ?>
                            </td>
                            <td><?= e($booking['booked_at']) ?></td>
                            <td><span
                                    class="badge text-bg-<?= $booking['status'] === 'booked' ? 'success' : 'secondary' ?>"><?= e(ucfirst($booking['status'])) ?></span>
                            </td>
                            <td class="text-nowrap">
                                <a class="btn btn-sm btn-outline-primary"
                                    href="<?= e(url('admin/bookings/view.php?id=' . $booking['id'])) ?>">View</a>
                                <?php if ($booking['status'] === 'booked' && ($booking['schedule_date'] . ' ' . $booking['start_time']) > date('Y-m-d H:i:s')): ?>
                                    <form class="d-inline" method="post" action="<?= e(url('admin/bookings/cancel.php')) ?>"
                                        data-confirm="Cancel this future booking?">
                                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden"
                                            name="id" value="<?= e($booking['id']) ?>">
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Cancel</button>
                                    </form>
                                <?php endif; ?>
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