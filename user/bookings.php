<?php

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/db.php';

require_member();
$user = current_user();
$bookings = $conn->execute_query(
    'SELECT cb.id, cb.status, cs.id AS schedule_id, cs.schedule_date, cs.start_time, cs.end_time, cs.room,
            fc.name AS class_name
     FROM class_bookings cb
     JOIN class_schedules cs ON cs.id = cb.schedule_id
     JOIN fitness_classes fc ON fc.id = cs.fitness_class_id
     WHERE cb.user_id = ?
     ORDER BY cs.schedule_date DESC, cs.start_time DESC',
    [(int) $user['id']]
)->fetch_all(MYSQLI_ASSOC);
$conn->close();

$page_title = 'My Bookings | Fitness Center';
require_once __DIR__ . '/../components/header.php';
?>
<section class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>My Bookings</h1>
        <a class="btn btn-primary" href="<?= e(url('public/index.php#class-search')) ?>">Browse classes</a>
    </div>
    <?php if (!$bookings): ?>
        <div class="alert alert-info">You have no bookings yet.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Class</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Room</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bookings as $booking): ?>
                        <tr>
                            <td><?= e($booking['class_name']) ?></td>
                            <td><?= e($booking['schedule_date']) ?></td>
                            <td><?= e(substr($booking['start_time'], 0, 5)) ?> - <?= e(substr($booking['end_time'], 0, 5)) ?>
                            </td>
                            <td><?= e($booking['room']) ?></td>
                            <td>
                                <span class="badge text-bg-<?= $booking['status'] === 'booked' ? 'success' : 'secondary' ?>">
                                    <?= e(ucfirst($booking['status'])) ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($booking['status'] === 'booked' && ($booking['schedule_date'] . ' ' . $booking['start_time']) > date('Y-m-d H:i:s')): ?>
                                    <form method="post" action="<?= e(url('user/cancel_booking.php')) ?>"
                                        data-confirm="Cancel this booking?">
                                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="booking_id" value="<?= e($booking['id']) ?>">
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Cancel</button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-muted">Unavailable</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php require_once __DIR__ . '/../components/footer.php'; ?>
</body>

</html>