<?php

require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/db.php';

require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Deletion requires a POST request.');
}

if (!verify_csrf($_POST['csrf'] ?? null)) {
    set_flash('danger', 'Your form session has expired. Please try again.');
    redirect('admin/classes/index.php');
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    set_flash('danger', 'Invalid class ID.');
    redirect('admin/classes/index.php');
}

$conn->execute_query('DELETE FROM fitness_classes WHERE id = ?', [$id]);
$deleted = $conn->affected_rows > 0;
$conn->close();

set_flash($deleted ? 'success' : 'warning', $deleted ? 'Fitness class deleted.' : 'Class was not found.');
redirect('admin/classes/index.php');
