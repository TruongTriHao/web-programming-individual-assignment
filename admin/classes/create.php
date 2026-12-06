<?php

require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/db.php';

require_role('admin');

$class = [];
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
    $class = [
        'name' => trim($_POST['name'] ?? ''),
        'category_id' => filter_input(INPUT_POST, 'category_id', FILTER_VALIDATE_INT),
        'description' => trim($_POST['description'] ?? ''),
        'trainer_id' => filter_input(INPUT_POST, 'trainer_id', FILTER_VALIDATE_INT) ?: null,
        'duration_minutes' => filter_input(INPUT_POST, 'duration_minutes', FILTER_VALIDATE_INT),
        'capacity' => filter_input(INPUT_POST, 'capacity', FILTER_VALIDATE_INT),
        'price' => trim($_POST['price'] ?? ''),
    ];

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
    if (!$errors) {
        $categoryId = $class['category_id'];
        $name = $class['name'];
        $description = $class['description'];
        $duration = $class['duration_minutes'];
        $capacity = $class['capacity'];
        $price = (float) $class['price'];
        $trainerId = $class['trainer_id'];
        $imagePath = 'public/images/empty_photo.webp';
        if (!empty($_FILES['image']['name'])) {
            try {
                $imagePath = store_uploaded_image($_FILES['image'], 'uploads/classes');
            } catch (RuntimeException $uploadError) {
                $errors[] = $uploadError->getMessage();
            }
        }
    }

    if (!$errors) {
        $conn->execute_query(
            'INSERT INTO fitness_classes
             (category_id, trainer_id, name, description, duration_minutes, capacity, price, image_path)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $categoryId,
                $trainerId,
                $name,
                $description,
                $duration,
                $capacity,
                $price,
                $imagePath,
            ]
        );
        $conn->close();

        set_flash('success', 'Fitness class created successfully.');
        redirect('admin/classes/index.php');
    }
}

$page_title = 'Add Class | Fitness Center';
require_once __DIR__ . '/../../components/header.php';
?>
<section class="container py-5">
    <h1 class="mb-4">Add Fitness Class</h1>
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
    $formAction = url('admin/classes/create.php');
    $submitLabel = 'Create class';
    require __DIR__ . '/_form.php';
    ?>
</section>
<?php require_once __DIR__ . '/../../components/footer.php'; ?>
</body>

</html>