<?php

require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/db.php';

require_role('admin');
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(400);
    exit('Invalid booking ID.');
}
$booking = $conn->execute_query(
    'SELECT cb.id, cb.status, cb.booked_at, cb.cancelled_at,
            u.full_name AS member_name, u.email AS member_email,
            fc.name AS class_name, fc.capacity,
            tu.full_name AS trainer_name,
            cs.schedule_date, cs.start_time, cs.end_time, cs.room, cs.status AS schedule_status
     FROM class_bookings cb
     JOIN users u ON u.id = cb.user_id
     JOIN class_schedules cs ON cs.id = cb.schedule_id
     JOIN fitness_classes fc ON fc.id = cs.fitness_class_id
     LEFT JOIN trainers t ON t.id = fc.trainer_id
     LEFT JOIN users tu ON tu.id = t.user_id
     WHERE cb.id = ? LIMIT 1',
    [$id]
)->fetch_assoc();
if (!$booking) {
    http_response_code(404);
    exit('Booking not found.');
}
$conn->close();

$page_title = 'Booking Details | Fitness Center';
require_once __DIR__ . '/../../components/header.php';
?>
<section class="container py-5">
    <h1 class="mb-4">Booking Details</h1>
    <article class="card">
        <div class="card-body">
            <dl class="row">
                <dt class="col-sm-3">Member</dt>
                <dd class="col-sm-9"><?= e($booking['member_name']) ?></dd>
                <dt class="col-sm-3">Member email</dt>
                <dd class="col-sm-9"><?= e($booking['member_email']) ?></dd>
                <dt class="col-sm-3">Class</dt>
                <dd class="col-sm-9"><?= e($booking['class_name']) ?></dd>
                <dt class="col-sm-3">Trainer</dt>
                <dd class="col-sm-9"><?= e($booking['trainer_name'] ?? 'Not assigned') ?></dd>
                <dt class="col-sm-3">Schedule</dt>
                <dd class="col-sm-9"><?= e($booking['schedule_date']) ?>, <?= e(substr($booking['start_time'], 0, 5)) ?>
                    - <?= e(substr($booking['end_time'], 0, 5)) ?></dd>
                <dt class="col-sm-3">Room</dt>
                <dd class="col-sm-9"><?= e($booking['room']) ?></dd>
                <dt class="col-sm-3">Capacity</dt>
                <dd class="col-sm-9"><?= e($booking['capacity']) ?></dd>
                <dt class="col-sm-3">Schedule status</dt>
                <dd class="col-sm-9"><?= e(ucfirst($booking['schedule_status'])) ?></dd>
                <dt class="col-sm-3">Booking status</dt>
                <dd class="col-sm-9"><?= e(ucfirst($booking['status'])) ?></dd>
                <dt class="col-sm-3">Booked at</dt>
                <dd class="col-sm-9"><?= e($booking['booked_at']) ?></dd>
                <dt class="col-sm-3">Cancelled at</dt>
                <dd class="col-sm-9"><?= e($booking['cancelled_at'] ?? '—') ?></dd>
            </dl>
            <a class="btn btn-secondary" href="<?= e(url('admin/bookings/index.php')) ?>">Back to bookings</a>
            <?php if ($booking['status'] === 'booked' && ($booking['schedule_date'] . ' ' . $booking['start_time']) > date('Y-m-d H:i:s')): ?>
                <form class="d-inline" method="post" action="<?= e(url('admin/bookings/cancel.php')) ?>"
                    data-confirm="Cancel this future booking?">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="id" value="<?= e($booking['id']) ?>">
                    <button class="btn btn-danger" type="submit">Cancel booking</button>
                </form>
            <?php endif; ?>
        </div>
    </article>
</section>
<?php require_once __DIR__ . '/../../components/footer.php'; ?>
</body>

</html>