<?php

require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/db.php';

$scheduleId = filter_input(INPUT_GET, 'schedule_id', FILTER_VALIDATE_INT);
if (!$scheduleId || $scheduleId < 1) {
    json_response(['success' => false, 'message' => 'Invalid schedule.'], 400);
}

$schedule = $conn->execute_query(
    'SELECT cs.id, cs.schedule_date, cs.start_time, cs.end_time, cs.room,
            fc.name, fc.capacity,
            (SELECT COUNT(*) FROM class_bookings cb
             WHERE cb.schedule_id = cs.id AND cb.status = "booked") AS booked_count
     FROM class_schedules cs
     JOIN fitness_classes fc ON fc.id = cs.fitness_class_id
     WHERE cs.id = ? AND cs.status = "active" AND fc.status = "active"
     LIMIT 1',
    [$scheduleId]
)->fetch_assoc();
$conn->close();

if (!$schedule) {
    json_response(['success' => false, 'message' => 'Schedule not found.'], 404);
}

$schedule['remaining'] = max(0, (int) $schedule['capacity'] - (int) $schedule['booked_count']);
$schedule['is_full'] = $schedule['remaining'] === 0;
json_response(['success' => true, 'schedule' => $schedule]);
