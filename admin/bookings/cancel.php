<?php

require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/db.php';

require_role('admin');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf($_POST['csrf'] ?? null)) {
    http_response_code(400);
    exit('Invalid booking cancellation request.');
}
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    set_flash('danger', 'Invalid booking ID.');
    redirect('admin/bookings/index.php');
}

$sql = 'UPDATE class_bookings cb
        JOIN class_schedules cs ON cs.id = cb.schedule_id
        SET cb.status = "cancelled", cb.cancelled_at = CURRENT_TIMESTAMP
        WHERE cb.id = ? AND cb.status = "booked"
        AND CONCAT(cs.schedule_date, " ", cs.start_time) > CURRENT_TIMESTAMP';
$conn->execute_query($sql, [$id]);
$changed = $conn->affected_rows > 0;
$conn->close();

set_flash(
    $changed ? 'success' : 'warning',
    $changed ? 'Booking cancelled.' : 'This booking cannot be cancelled.'
);
redirect('admin/bookings/index.php');
