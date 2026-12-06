<?php

require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/db.php';

require_role('admin');
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(400);
    exit('Invalid membership plan ID.');
}

$plan = $conn->execute_query(
    'SELECT id, name, description, duration_days, price FROM membership_plans WHERE id = ? LIMIT 1',
    [$id]
)->fetch_assoc();
if (!$plan) {
    http_response_code(404);
    exit('Membership plan not found.');
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $plan['name'] = trim($_POST['name'] ?? '');
    $plan['description'] = trim($_POST['description'] ?? '');
    $plan['duration_days'] = filter_input(INPUT_POST, 'duration_days', FILTER_VALIDATE_INT);
    $plan['price'] = trim($_POST['price'] ?? '');

    if (!verify_csrf($_POST['csrf'] ?? null)) {
        $errors[] = 'Your form session has expired. Please try again.';
    }
    if ($plan['name'] === '' || strlen($plan['name']) > 100) {
        $errors[] = 'Plan name is required and must be 100 characters or fewer.';
    }
    if (!$plan['duration_days'] || $plan['duration_days'] < 1 || $plan['duration_days'] > 65535) {
        $errors[] = 'Duration must be a positive number of days.';
    }
    if (!is_numeric($plan['price']) || (float) $plan['price'] <= 0 || (float) $plan['price'] > 99999999.99) {
        $errors[] = 'Price must be a positive amount within the supported range.';
    }

    if (!$errors) {
        try {
            $conn->execute_query(
                'UPDATE membership_plans SET name = ?, description = ?, duration_days = ?, price = ? WHERE id = ?',
                [$plan['name'], $plan['description'], (int) $plan['duration_days'], (float) $plan['price'], $id]
            );
            $conn->close();
            set_flash('success', 'Membership plan updated.');
            redirect('admin/membership_plans/index.php');
        } catch (mysqli_sql_exception $error) {
            $errors[] = $error->getCode() === 1062
                ? 'A membership plan with that name already exists.'
                : 'Unable to update the membership plan right now.';
            if ($error->getCode() !== 1062) {
                error_log('Membership plan update failed: ' . $error->getMessage());
            }
        }
    }
}

$page_title = 'Edit Membership Plan | Fitness Center';
require_once __DIR__ . '/../../components/header.php';
?>
<section class="container py-5">
    <h1 class="mb-4">Edit Membership Plan</h1>
    <?php if ($errors): ?>
        <div class="alert alert-danger">
            <ul class="mb-0"><?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li><?php endforeach; ?>
            </ul>
        </div><?php endif; ?>
    <form method="post" class="form-panel">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <div class="mb-3"><label class="form-label" for="name">Name</label><input class="form-control" id="name"
                name="name" maxlength="100" required value="<?= e($plan['name']) ?>"></div>
        <div class="mb-3"><label class="form-label" for="description">Description</label><textarea class="form-control"
                id="description" name="description" rows="4"><?= e($plan['description']) ?></textarea></div>
        <div class="mb-3"><label class="form-label" for="duration_days">Duration (days)</label><input
                class="form-control" id="duration_days" name="duration_days" type="number" min="1" max="65535" required
                value="<?= e($plan['duration_days']) ?>"></div>
        <div class="mb-3"><label class="form-label" for="price">Price</label><input class="form-control" id="price"
                name="price" type="number" min="0.01" max="99999999.99" step="0.01" required
                value="<?= e($plan['price']) ?>"></div>
        <button class="btn btn-primary" type="submit">Save changes</button>
        <a class="btn btn-secondary" href="<?= e(url('admin/membership_plans/index.php')) ?>">Cancel</a>
    </form>
</section>
<?php require_once __DIR__ . '/../../components/footer.php'; ?>
</body>

</html>