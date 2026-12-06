<?php
require_once __DIR__ . '/../config/db.php';

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if ($id === false || $id === null || $id < 1) {
    http_response_code(400);
    exit("Invalid ID.");
}

$sql = "SELECT fc.name, fc.description, fc.duration_minutes, fc.capacity, fc.price, fc.image_path,
               t.id AS trainer_id, u.full_name AS trainer_name, cc.name category
        FROM fitness_classes fc
        JOIN class_categories cc
        ON fc.category_id = cc.id
        LEFT JOIN trainers t ON t.id = fc.trainer_id
        LEFT JOIN users u ON u.id = t.user_id
        WHERE fc.id = ?
        AND fc.status = 'active'
        LIMIT 1";

$class = null;
try {
    $result = $conn->execute_query($sql, [$id]);
    $class = $result->fetch_assoc();

    $result->free();
    $conn->close();
} catch (mysqli_sql_exception $e) {
    error_log('Class details query failed: ' . $e->getMessage());
    http_response_code(500);
    exit('Unable to load this fitness class right now.');
}

if (!$class) {
    http_response_code(404);
    exit("Class not found.");
}

$page_title = $class['name'] . ' Class | Fitness Center';
$meta_description = 'Learn about the ' . $class['name'] . ' fitness class, including its trainer, duration, capacity, and how to book a schedule.';
require_once __DIR__ . '/../components/header.php';
?>
<main class="container py-5">
    <div class="row">
        <div class="col-md-6">
            <img src="<?= e(public_asset_url($class['image_path'])); ?>" class="img-fluid rounded"
                alt="<?= e($class['name']); ?>">
        </div>
        <div class="col-md-6">
            <h1><?= e($class['name']); ?></h1>
            <p class="text-muted">Category: <?= e($class['category']); ?></p>
            <h3>$<?= e($class['price']); ?>/month</h3>
            <p><?= e($class['description']); ?></p>
            <p>Trainer:
                <?php if ($class['trainer_id']): ?>
                    <a href="<?= e(url('pages/trainer_profile.php?id=' . $class['trainer_id'])) ?>">
                        <?= e($class['trainer_name']) ?>
                    </a>
                <?php else: ?>
                    Not assigned
                <?php endif; ?>
            </p>
            <p>Duration:
                <?= e($class['duration_minutes']); ?> minutes
            </p>
            <p>Capacity:
                <?= e($class['capacity']); ?> people
            </p>
            <div class="d-flex flex-column gap-2">
                <a href="<?= e(url("pages/book_class.php?class_id=$id")) ?>"
                    class="btn btn-primary align-self-start">Book a Schedule</a>
                <a href="<?= e(url('public/index.php#class-search')) ?>" class="btn btn-secondary align-self-start">
                    Back to Classes
                </a>
            </div>
        </div>
    </div>
</main>
<?php require_once __DIR__ . '/../components/footer.php'; ?>
</body>

</html>