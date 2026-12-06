<?php

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/db.php';

require_member();
$user = current_user();
$error = '';
$classId = filter_input(INPUT_GET, 'class_id', FILTER_VALIDATE_INT);
$hasMembership = has_active_membership((int) $user['id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $scheduleId = filter_input(INPUT_POST, 'schedule_id', FILTER_VALIDATE_INT);
    if (!verify_csrf($_POST['csrf'] ?? null)) {
        $error = 'Your form session has expired. Please try again.';
    } elseif (!$scheduleId || $scheduleId < 1) {
        $error = 'Please select a valid class schedule.';
    } elseif (!$hasMembership) {
        $error = 'An active membership is required before booking a class.';
    } else {
        try {
            $conn->begin_transaction();
            $schedule = $conn->execute_query(
                'SELECT cs.id, cs.schedule_date, fc.capacity
                 FROM class_schedules cs
                 JOIN fitness_classes fc ON fc.id = cs.fitness_class_id
                 WHERE cs.id = ? AND cs.status = "active" AND fc.status = "active"
                 FOR UPDATE',
                [$scheduleId]
            )->fetch_assoc();

            if (!$schedule || $schedule['schedule_date'] < date('Y-m-d')) {
                throw new RuntimeException('This schedule is no longer available.');
            }

            $duplicate = $conn->execute_query(
                'SELECT id FROM class_bookings
                 WHERE user_id = ? AND schedule_id = ? AND status = "booked" LIMIT 1',
                [(int) $user['id'], $scheduleId]
            )->fetch_assoc();

            if ($duplicate) {
                throw new RuntimeException('You have already booked this class.');
            }

            $bookedCount = (int) $conn->execute_query(
                'SELECT COUNT(*) AS booked_count FROM class_bookings
                 WHERE schedule_id = ? AND status = "booked"',
                [$scheduleId]
            )->fetch_assoc()['booked_count'];

            if ($bookedCount >= (int) $schedule['capacity']) {
                throw new RuntimeException('This class is already full.');
            }

            $conn->execute_query(
                'INSERT INTO class_bookings (user_id, schedule_id) VALUES (?, ?)',
                [(int) $user['id'], $scheduleId]
            );
            $conn->commit();
            $conn->close();
            set_flash('success', 'Your class booking was confirmed.');
            redirect('user/bookings.php');
        } catch (Throwable $bookingError) {
            $conn->rollback();
            error_log('Class booking failed: ' . $bookingError->getMessage());
            $error = $bookingError instanceof RuntimeException
                ? $bookingError->getMessage()
                : 'Unable to complete the booking right now.';
        }
    }
}

if (!$classId || $classId < 1) {
    $classId = filter_input(INPUT_POST, 'class_id', FILTER_VALIDATE_INT);
}
if (!$classId || $classId < 1) {
    http_response_code(400);
    exit('Invalid class.');
}

$class = $conn->execute_query(
    'SELECT id, name, capacity FROM fitness_classes WHERE id = ? AND status = "active" LIMIT 1',
    [$classId]
)->fetch_assoc();

if (!$class) {
    http_response_code(404);
    exit('Class not found.');
}

$schedules = $conn->execute_query(
    'SELECT cs.id, cs.schedule_date, cs.start_time, cs.end_time, cs.room,
            (SELECT COUNT(*) FROM class_bookings cb
             WHERE cb.schedule_id = cs.id AND cb.status = "booked") AS booked_count
     FROM class_schedules cs
     WHERE cs.fitness_class_id = ? AND cs.status = "active"
       AND cs.schedule_date >= CURRENT_DATE
     ORDER BY cs.schedule_date, cs.start_time',
    [$classId]
)->fetch_all(MYSQLI_ASSOC);
$hasMembership = has_active_membership((int) $user['id']);
$conn->close();

$page_title = 'Book ' . $class['name'] . ' | Fitness Center';
require_once __DIR__ . '/../components/header.php';
?>
<section class="container py-5">
    <h1>Book <?= e($class['name']) ?></h1>
    <p>Select an upcoming schedule. Capacity is checked live before booking.</p>
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>
    <?php if (!$hasMembership): ?>
        <div class="alert alert-warning">
            An active membership is required.
            <a href="<?= e(url('user/membership.php')) ?>">Choose a membership plan</a>.
        </div>
    <?php endif; ?>
    <?php if (!$schedules): ?>
        <div class="alert alert-info">No upcoming schedules are available.</div>
    <?php else: ?>
        <form method="post" id="bookingForm">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="class_id" value="<?= e($class['id']) ?>">
            <div class="mb-3">
                <label class="form-label" for="schedule_id">Available schedule</label>
                <select class="form-select" id="schedule_id" name="schedule_id" required
                    data-capacity-url="<?= e(url('public/api/capacity.php')) ?>">
                    <option value="">Select a schedule</option>
                    <?php foreach ($schedules as $schedule): ?>
                        <option value="<?= e($schedule['id']) ?>">
                            <?= e($schedule['schedule_date']) ?>,
                            <?= e(substr($schedule['start_time'], 0, 5)) ?> -
                            <?= e(substr($schedule['end_time'], 0, 5)) ?>,
                            <?= e($schedule['room']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div id="capacityStatus" class="alert alert-secondary" aria-live="polite">
                Select a schedule to check availability.
            </div>
            <button class="btn btn-primary" id="bookingSubmit" type="submit" disabled>Confirm booking</button>
        </form>
    <?php endif; ?>
</section>
<?php require_once __DIR__ . '/../components/footer.php'; ?>
</body>

</html>