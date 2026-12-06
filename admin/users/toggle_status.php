<?php

require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/db.php';

require_role('admin');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf($_POST['csrf'] ?? null)) {
    http_response_code(400);
    exit('Invalid account-status request.');
}
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$status = $_POST['status'] ?? '';
if (!$id || $id < 1 || !in_array($status, ['active', 'inactive'], true)) {
    set_flash('danger', 'Invalid member account or status.');
    redirect('admin/users/index.php');
}

$conn->execute_query('UPDATE users SET account_status = ? WHERE id = ? AND role = "member"', [$status, $id]);
$changed = $conn->affected_rows > 0;
$conn->close();

set_flash(
    $changed ? 'success' : 'warning',
    $changed ? 'Member account status updated.' : 'No eligible member account was changed.'
);
redirect('admin/users/index.php');
