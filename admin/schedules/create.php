<?php

require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/db.php';

require_admin_or_trainer();
$user = current_user();

$schedule = [];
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
    $schedule = [
        'fitness_class_id' => filter_input(INPUT_POST, 'fitness_class_id', FILTER_VALIDATE_INT),
        'schedule_date' => trim($_POST['schedule_date'] ?? ''),
        'start_time' => trim($_POST['start_time'] ?? ''),
        'end_time' => trim($_POST['end_time'] ?? ''),
        'room' => trim($_POST['room'] ?? ''),
    ];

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
    if (!$errors && $user['role'] === 'trainer') {
        $trainerId = current_trainer_id();
        if (!$conn->execute_query(
            'SELECT id FROM fitness_classes WHERE id = ? AND trainer_id = ? LIMIT 1',
            [$schedule['fitness_class_id'], $trainerId]
        )->fetch_assoc()) {
            $errors[] = 'You can only create schedules for your own classes.';
        }
    }

    if (!$errors) {
        $conn->execute_query(
            'INSERT INTO class_schedules
             (fitness_class_id, schedule_date, start_time, end_time, room)
             VALUES (?, ?, ?, ?, ?)',
            [
            $schedule['fitness_class_id'],
            $schedule['schedule_date'],
            $schedule['start_time'],
            $schedule['end_time'],
            $schedule['room']
            ]
        );
        $conn->close();
        set_flash('success', 'Class schedule created successfully.');
        redirect('admin/schedules/index.php');
    }
}

$page_title = 'Add Schedule | Fitness Center';
require_once __DIR__ . '/../../components/header.php';
?>
<section class="container py-5">
    <h1 class="mb-4">Add Class Schedule</h1>
    <?php if ($errors): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    <?php $formAction = url('admin/schedules/create.php');
    $submitLabel = 'Create schedule';
    require __DIR__ . '/_form.php'; ?>
</section>
<?php require_once __DIR__ . '/../../components/footer.php'; ?>
</body>

</html>