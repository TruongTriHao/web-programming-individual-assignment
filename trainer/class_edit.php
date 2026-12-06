<?php

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/db.php';

require_trainer();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$user = current_user();
$errors = [];

if (!$id || $id < 1) {
    http_response_code(400);
    exit('Invalid class ID.');
}

$class = $conn->execute_query(
    'SELECT fc.id, fc.name, fc.description, fc.image_path
     FROM fitness_classes fc
     JOIN trainers t ON t.id = fc.trainer_id
     WHERE fc.id = ? AND t.user_id = ? AND t.status = "active" LIMIT 1',
    [$id, (int) $user['id']]
)->fetch_assoc();

if (!$class) {
    http_response_code(404);
    exit('Assigned class not found.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $class['description'] = trim($_POST['description'] ?? '');
    if (!verify_csrf($_POST['csrf'] ?? null)) {
        $errors[] = 'Your form session has expired. Please try again.';
    }
    if ($class['description'] === '') {
        $errors[] = 'Description is required.';
    }

    $imagePath = $class['image_path'];
    $oldImagePath = $imagePath;
    if (!$errors && !empty($_FILES['image']['name'])) {
        try {
            $newImagePath = store_uploaded_image($_FILES['image'], 'uploads/classes');
            $imagePath = $newImagePath;
        } catch (RuntimeException $uploadError) {
            $errors[] = $uploadError->getMessage();
        }
    }

    if (!$errors) {
        $conn->execute_query(
            'UPDATE fitness_classes SET description = ?, image_path = ? WHERE id = ?',
            [$class['description'], $imagePath, $id]
        );
        if ($imagePath !== $oldImagePath) {
            delete_managed_image($oldImagePath);
        }
        $conn->close();
        set_flash('success', 'Class content updated.');
        redirect('trainer/dashboard.php');
    }
}

$page_title = 'Edit Assigned Class | Fitness Center';
require_once __DIR__ . '/../components/header.php';
?>
<section class="container py-5">
    <h1 class="mb-4">Edit <?= e($class['name']) ?></h1>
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
        <div class="mb-3">
            <label class="form-label" for="description">Description</label>
            <textarea class="form-control" id="description" name="description" rows="5"
                required><?= e($class['description']) ?></textarea>
        </div>
        <div class="mb-3">
            <label class="form-label" for="image">Class photo</label>
            <img class="upload-preview mb-2" src="<?= e(public_asset_url($class['image_path'])) ?>"
                alt="Current class photo">
            <input class="form-control" id="image" name="image" type="file" accept=".jpg,.jpeg,.png,.webp">
            <div class="form-text">JPG, PNG, or WebP. Maximum 5 MB.</div>
        </div>
        <button class="btn btn-primary" type="submit">Save class content</button>
    </form>
</section>
<?php require_once __DIR__ . '/../components/footer.php'; ?>
</body>

</html>