<?php

require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/db.php';

require_role('admin');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf($_POST['csrf'] ?? null)) {
    http_response_code(400);
    exit('Invalid membership plan status request.');
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$status = $_POST['status'] ?? '';
if (!$id || $id < 1 || !in_array($status, ['active', 'inactive'], true)) {
    set_flash('danger', 'Invalid membership plan or status.');
    redirect('admin/membership_plans/index.php');
}

$conn->execute_query('UPDATE membership_plans SET status = ? WHERE id = ?', [$status, $id]);
$changed = $conn->affected_rows > 0;
$conn->close();

set_flash(
    $changed ? 'success' : 'warning',
    $changed
    ? 'Membership plan status updated.'
    : 'No plan status change was made.'
);
redirect('admin/membership_plans/index.php');
