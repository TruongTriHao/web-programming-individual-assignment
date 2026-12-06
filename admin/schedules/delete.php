<?php

require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/db.php';

require_admin_or_trainer();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf($_POST['csrf'] ?? null)) {
    http_response_code(400);
    exit('Invalid schedule cancellation request.');
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    set_flash('danger', 'Invalid schedule ID.');
    redirect('admin/schedules/index.php');
}

$user = current_user();
if ($user['role'] === 'trainer') {
    $sql = 'UPDATE class_schedules cs
            JOIN fitness_classes fc ON fc.id = cs.fitness_class_id
            SET cs.status = "cancelled"
            WHERE cs.id = ? AND fc.trainer_id = ?';
    $trainerId = current_trainer_id();
    $params = [$id, $trainerId];
} else {
    $sql = 'UPDATE class_schedules SET status = "cancelled" WHERE id = ?';
    $params = [$id];
}
$conn->execute_query($sql, $params);
$changed = $conn->affected_rows > 0;
$conn->close();

set_flash($changed ? 'success' : 'warning', $changed ? 'Schedule cancelled.' : 'Schedule was not found.');
redirect('admin/schedules/index.php');
