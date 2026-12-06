<?php

require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/db.php';

require_role('admin');
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(400);
    exit('Invalid trainer ID.');
}

$trainer = $conn->execute_query(
    'SELECT t.id, t.specialization, t.biography, t.profile_photo_path, t.status,
            u.full_name, u.email
     FROM trainers t JOIN users u ON u.id = t.user_id
     WHERE t.id = ? LIMIT 1',
    [$id]
)->fetch_assoc();
if (!$trainer) {
    http_response_code(404);
    exit('Trainer not found.');
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $trainer['full_name'] = trim($_POST['full_name'] ?? '');
    $trainer['email'] = trim($_POST['email'] ?? '');
    $trainer['specialization'] = trim($_POST['specialization'] ?? '');
    $trainer['biography'] = trim($_POST['biography'] ?? '');
    $trainer['status'] = $_POST['status'] ?? '';
    $newPassword = $_POST['password'] ?? '';

    if (!verify_csrf($_POST['csrf'] ?? null)) {
        $errors[] = 'Your form session has expired. Please try again.';
    }
    if ($trainer['full_name'] === '' || strlen($trainer['full_name']) > 100) {
        $errors[] = 'Name is required and must be 100 characters or fewer.';
    }
    if (!filter_var($trainer['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if ($trainer['specialization'] === '' || strlen($trainer['specialization']) > 150) {
        $errors[] = 'Specialization is required and must be 150 characters or fewer.';
    }
    if ($trainer['biography'] === '') {
        $errors[] = 'Biography is required.';
    }
    if (!in_array($trainer['status'], ['active', 'inactive'], true)) {
        $errors[] = 'Please select a valid status.';
    }
    if ($newPassword !== '' && strlen($newPassword) < 8) {
        $errors[] = 'New password must be at least 8 characters long.';
    }

    $imagePath = $trainer['profile_photo_path'];
    if (!$errors && !empty($_FILES['profile_photo']['name'])) {
        try {
            $newImagePath = store_uploaded_image($_FILES['profile_photo'], 'uploads/trainers');
            $imagePath = $newImagePath;
        } catch (RuntimeException $uploadError) {
            $errors[] = $uploadError->getMessage();
        }
    }

    if (!$errors) {
        $conn->execute_query(
            'UPDATE users SET full_name = ?, email = ? WHERE id = (SELECT user_id FROM trainers WHERE id = ?)',
            [$trainer['full_name'], $trainer['email'], $id]
        );
        $conn->execute_query(
            'UPDATE trainers SET specialization = ?, biography = ?, profile_photo_path = ?, status = ? WHERE id = ?',
            [$trainer['specialization'], $trainer['biography'], $imagePath, $trainer['status'], $id]
        );
        if ($newPassword !== '') {
            $hash = password_hash($newPassword, PASSWORD_DEFAULT);
            $conn->execute_query('UPDATE users SET password_hash = ? WHERE id = (SELECT user_id FROM trainers WHERE id = ?)', [$hash, $id]);
        }
        if ($imagePath !== $trainer['profile_photo_path']) {
            delete_managed_image($trainer['profile_photo_path']);
        }
    }

    if (!$errors) {
        $conn->close();
        set_flash('success', 'Trainer profile updated.');
        redirect('admin/trainers/index.php');
    }
}

$page_title = 'Edit Trainer | Fitness Center';
require_once __DIR__ . '/../../components/header.php';
?>
<section class="container py-5">
    <h1 class="mb-4">Edit Trainer</h1>
    <?php if ($errors): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    <form method="post" enctype="multipart/form-data" class="form-panel">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <div class="mb-3"><label class="form-label" for="full_name">Name</label><input class="form-control"
                id="full_name" name="full_name" maxlength="100" required value="<?= e($trainer['full_name']) ?>"></div>
        <div class="mb-3"><label class="form-label" for="email">Email</label><input class="form-control" id="email"
                name="email" type="email" required value="<?= e($trainer['email']) ?>"></div>
        <div class="mb-3"><label class="form-label" for="password">New password (optional)</label><input
                class="form-control" id="password" name="password" type="password" minlength="8"></div>
        <div class="mb-3"><label class="form-label" for="specialization">Specialization</label><input
                class="form-control" id="specialization" name="specialization" maxlength="150" required
                value="<?= e($trainer['specialization']) ?>"></div>
        <div class="mb-3"><label class="form-label" for="biography">Biography</label><textarea class="form-control"
                id="biography" name="biography" rows="5" required><?= e($trainer['biography']) ?></textarea></div>
        <div class="mb-3"><label class="form-label" for="status">Status</label><select class="form-select" id="status"
                name="status">
                <option value="active" <?= $trainer['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="inactive" <?= $trainer['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
            </select></div>
        <div class="mb-3"><label class="form-label" for="profile_photo">Profile photo</label><img
                class="upload-preview mb-2" src="<?= e(public_asset_url($trainer['profile_photo_path'])) ?>"
                alt="Current profile photo"><input class="form-control" id="profile_photo" name="profile_photo"
                type="file" accept=".jpg,.jpeg,.png,.webp">
            <div class="form-text">JPG, PNG, or WebP. Maximum 5 MB.</div>
        </div>
        <button class="btn btn-primary" type="submit">Save trainer</button>
    </form>
</section>
<?php require_once __DIR__ . '/../../components/footer.php'; ?>
</body>

</html>