<?php

require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/db.php';

require_role('admin');

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(400);
    exit('Invalid class ID.');
}

$class = $conn->execute_query('SELECT * FROM fitness_classes WHERE id = ? LIMIT 1', [$id])->fetch_assoc();

if (!$class) {
    http_response_code(404);
    exit('Class not found.');
}

$errors = [];
$categoriesResult = $conn->execute_query('SELECT id, name FROM class_categories ORDER BY name');
$categories = $categoriesResult->fetch_all(MYSQLI_ASSOC);
$categoriesResult->free();
$trainersResult = $conn->execute_query(
    'SELECT t.id, u.full_name FROM trainers t
     JOIN users u ON u.id = t.user_id
     WHERE t.status = "active" AND u.role = "trainer"
     ORDER BY u.full_name'
);
$trainers = $trainersResult->fetch_all(MYSQLI_ASSOC);
$trainersResult->free();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $class['name'] = trim($_POST['name'] ?? '');
    $class['category_id'] = filter_input(INPUT_POST, 'category_id', FILTER_VALIDATE_INT);
    $class['description'] = trim($_POST['description'] ?? '');
    $class['trainer_id'] = filter_input(INPUT_POST, 'trainer_id', FILTER_VALIDATE_INT) ?: null;
    $class['duration_minutes'] = filter_input(INPUT_POST, 'duration_minutes', FILTER_VALIDATE_INT);
    $class['capacity'] = filter_input(INPUT_POST, 'capacity', FILTER_VALIDATE_INT);
    $class['price'] = trim($_POST['price'] ?? '');
    $class['status'] = $_POST['status'] ?? '';

    if (!verify_csrf($_POST['csrf'] ?? null)) {
        $errors[] = 'Your form session has expired. Please try again.';
    }
    if ($class['name'] === '' || strlen($class['name']) > 150) {
        $errors[] = 'Class name is required and must be 150 characters or fewer.';
    }
    if (!$class['category_id'] || $class['category_id'] < 1) {
        $errors[] = 'Please select a valid category.';
    }
    if (!$class['duration_minutes'] || $class['duration_minutes'] < 1) {
        $errors[] = 'Duration must be a positive number.';
    }
    if (!$class['capacity'] || $class['capacity'] < 1) {
        $errors[] = 'Capacity must be a positive number.';
    }
    if (!is_numeric($class['price']) || (float) $class['price'] < 0) {
        $errors[] = 'Price must be a non-negative number.';
    }
    if (!in_array($class['status'], ['active', 'inactive'], true)) {
        $errors[] = 'Please select a valid status.';
    }
    if (!$errors) {
        $categoryId = $class['category_id'];
        $name = $class['name'];
        $description = $class['description'];
        $trainerId = $class['trainer_id'];
        $duration = $class['duration_minutes'];
        $capacity = $class['capacity'];
        $price = (float) $class['price'];
        $imagePath = $class['image_path'] ?: 'public/images/empty_photo.webp';
        $oldImagePath = $imagePath;
        $status = $class['status'];
        if (!empty($_FILES['image']['name'])) {
            try {
                $newImagePath = store_uploaded_image($_FILES['image'], 'uploads/classes');
                $imagePath = $newImagePath;
            } catch (RuntimeException $uploadError) {
                $errors[] = $uploadError->getMessage();
            }
        }
    }

    if (!$errors) {
        $conn->execute_query(
            'UPDATE fitness_classes
             SET category_id = ?, trainer_id = ?, name = ?, description = ?, duration_minutes = ?,
                 capacity = ?, price = ?, image_path = ?, status = ?
             WHERE id = ?',
            [
                    $categoryId,
                    $trainerId,
                    $name,
                    $description,
                    $duration,
                    $capacity,
                    $price,
                    $imagePath,
                    $status,
                    $id,
            ]
        );
        if ($imagePath !== $oldImagePath) {
            delete_managed_image($oldImagePath);
        }
        $conn->close();

        set_flash('success', 'Fitness class updated successfully.');
        redirect('admin/classes/index.php');
    }
}

$page_title = 'Edit Class | Fitness Center';
require_once __DIR__ . '/../../components/header.php';
?>
<section class="container py-5">
    <h1 class="mb-4">Edit Fitness Class</h1>
    <?php if ($errors): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    <?php
    $formAction = url("admin/classes/edit.php?id=$id");
    $submitLabel = 'Save changes';
    require __DIR__ . '/_form.php';
    ?>
</section>
<?php require_once __DIR__ . '/../../components/footer.php'; ?>
</body>

</html>