<?php

require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/db.php';

require_admin_or_trainer();
$user = current_user();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(400);
    exit('Invalid schedule ID.');
}

$scheduleSql = 'SELECT cs.* FROM class_schedules cs';
if ($user['role'] === 'trainer') {
    $scheduleSql .= ' JOIN fitness_classes fc ON fc.id = cs.fitness_class_id
                      WHERE cs.id = ? AND fc.trainer_id = ? LIMIT 1';
} else {
    $scheduleSql .= ' WHERE cs.id = ? LIMIT 1';
}
if ($user['role'] === 'trainer') {
    $trainerId = current_trainer_id();
    $scheduleParams = [$id, $trainerId];
} else {
    $scheduleParams = [$id];
}
$schedule = $conn->execute_query($scheduleSql, $scheduleParams)->fetch_assoc();

if (!$schedule) {
    http_response_code(404);
    exit('Schedule not found.');
}

$errors = [];
$classSql = 'SELECT id, name FROM fitness_classes WHERE status = "active"';
if ($user['role'] === 'trainer') {
    $classSql .= ' AND trainer_id = ' . (int) current_trainer_id();
}
$classSql .= ' ORDER BY name';
$classesResult = $conn->execute_query($classSql);
$classes = $classesResult->fetch_all(MYSQLI_ASSOC);
$classesResult->free();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $schedule['fitness_class_id'] = filter_input(INPUT_POST, 'fitness_class_id', FILTER_VALIDATE_INT);
    $schedule['schedule_date'] = trim($_POST['schedule_date'] ?? '');
    $schedule['start_time'] = trim($_POST['start_time'] ?? '');
    $schedule['end_time'] = trim($_POST['end_time'] ?? '');
    $schedule['room'] = trim($_POST['room'] ?? '');
    $schedule['status'] = $_POST['status'] ?? '';

    if (!verify_csrf($_POST['csrf'] ?? null)) {
        $errors[] = 'Your form session has expired. Please try again.';
    }
    if (!$schedule['fitness_class_id'] || $schedule['fitness_class_id'] < 1) {
        $errors[] = 'Please select a class.';
    }
    if (!DateTime::createFromFormat('Y-m-d', $schedule['schedule_date'])) {
        $errors[] = 'Please enter a valid schedule date.';
    }
    if ($schedule['schedule_date'] < date('Y-m-d')) {
        $errors[] = 'Schedule date cannot be in the past.';
    }
    if (
        !preg_match('/^\d{2}:\d{2}$/', $schedule['start_time']) ||
        !preg_match('/^\d{2}:\d{2}$/', $schedule['end_time']) ||
        $schedule['start_time'] >= $schedule['end_time']
    ) {
        $errors[] = 'End time must be later than start time.';
    }
    if ($schedule['room'] === '' || strlen($schedule['room']) > 100) {
        $errors[] = 'Room is required and must be 100 characters or fewer.';
    }
    if (!in_array($schedule['status'], ['active', 'cancelled'], true)) {
        $errors[] = 'Please select a valid status.';
    }
    if (!$errors && $user['role'] === 'trainer') {
        $trainerId = current_trainer_id();
        if (!$conn->execute_query(
            'SELECT id FROM fitness_classes WHERE id = ? AND trainer_id = ? LIMIT 1',
            [$schedule['fitness_class_id'], $trainerId]
        )->fetch_assoc()) {
            $errors[] = 'You can only assign schedules to your own classes.';
        }
    }

    if (!$errors) {
        $conn->execute_query(
            'UPDATE class_schedules
             SET fitness_class_id = ?, schedule_date = ?, start_time = ?,
                 end_time = ?, room = ?, status = ?
             WHERE id = ?',
            [
                $schedule['fitness_class_id'],
                $schedule['schedule_date'],
                $schedule['start_time'],
                $schedule['end_time'],
                $schedule['room'],
                $schedule['status'],
                $id,
            ]
        );
        $conn->close();
        set_flash('success', 'Class schedule updated successfully.');
        redirect('admin/schedules/index.php');
    }
}

$page_title = 'Edit Schedule | Fitness Center';
require_once __DIR__ . '/../../components/header.php';
?>
<section class="container py-5">
    <h1 class="mb-4">Edit Class Schedule</h1>
    <?php if ($errors): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    <?php $formAction = url("admin/schedules/edit.php?id=$id");
    $submitLabel = 'Save schedule';
    require __DIR__ . '/_form.php'; ?>
</section>
<?php require_once __DIR__ . '/../../components/footer.php'; ?>
</body>

</html>