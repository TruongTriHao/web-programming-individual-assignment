<?php

require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/db.php';

require_role('admin');
$errors = [];
$values = ['full_name' => '', 'email' => '', 'specialization' => '', 'biography' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($values as $key => $_) {
        $values[$key] = trim($_POST[$key] ?? '');
    }
    $password = $_POST['password'] ?? '';

    if (!verify_csrf($_POST['csrf'] ?? null)) {
        $errors[] = 'Your form session has expired. Please try again.';
    }
    if ($values['full_name'] === '' || strlen($values['full_name']) > 100) {
        $errors[] = 'Name is required and must be 100 characters or fewer.';
    }
    if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    }
    if ($values['specialization'] === '' || strlen($values['specialization']) > 150) {
        $errors[] = 'Specialization is required and must be 150 characters or fewer.';
    }
    if ($values['biography'] === '') {
        $errors[] = 'Biography is required.';
    }

    if (!$errors) {
        $existing = $conn->execute_query(
            'SELECT id FROM users WHERE email = ? LIMIT 1',
            [$values['email']]
        )->fetch_assoc();
        if ($existing) {
            $errors[] = 'An account with that email already exists.';
        }
    }

    if (!$errors) {
        try {
            $conn->begin_transaction();
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $conn->execute_query(
                'INSERT INTO users (full_name, email, password_hash, role) VALUES (?, ?, ?, "trainer")',
                [$values['full_name'], $values['email'], $hash]
            );
            $newUserId = $conn->insert_id;

            $conn->execute_query(
                'INSERT INTO trainers (user_id, specialization, biography) VALUES (?, ?, ?)',
                [$newUserId, $values['specialization'], $values['biography']]
            );
            $conn->commit();
            $conn->close();
            set_flash('success', 'Trainer account created successfully.');
            redirect('admin/trainers/index.php');
        } catch (Throwable $error) {
            $conn->rollback();
            error_log('Trainer creation failed: ' . $error->getMessage());
            $errors[] = 'Unable to create the trainer account right now.';
        }
    }
}

$page_title = 'Add Trainer | Fitness Center';
require_once __DIR__ . '/../../components/header.php';
?>
<section class="container py-5">
    <h1 class="mb-4">Add Trainer</h1>
    <?php if ($errors): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    <form method="post" class="form-panel">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <div class="mb-3"><label class="form-label" for="full_name">Name</label><input class="form-control"
                id="full_name" name="full_name" maxlength="100" required value="<?= e($values['full_name']) ?>"></div>
        <div class="mb-3"><label class="form-label" for="email">Email</label><input class="form-control" id="email"
                name="email" type="email" required value="<?= e($values['email']) ?>"></div>
        <div class="mb-3"><label class="form-label" for="password">Initial password</label><input class="form-control"
                id="password" name="password" type="password" minlength="8" required></div>
        <div class="mb-3"><label class="form-label" for="specialization">Specialization</label><input
                class="form-control" id="specialization" name="specialization" maxlength="150" required
                value="<?= e($values['specialization']) ?>"></div>
        <div class="mb-3"><label class="form-label" for="biography">Biography</label><textarea class="form-control"
                id="biography" name="biography" rows="5" required><?= e($values['biography']) ?></textarea></div>
        <button class="btn btn-primary" type="submit">Create trainer</button>
        <a class="btn btn-secondary" href="<?= e(url('admin/trainers/index.php')) ?>">Cancel</a>
    </form>
</section>
<?php require_once __DIR__ . '/../../components/footer.php'; ?>
</body>

</html>