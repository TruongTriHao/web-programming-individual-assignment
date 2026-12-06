<?php

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/db.php';

require_once __DIR__ . '/../config/auth.php';
require_trainer();
$trainerId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$user = current_user();

if (!$trainerId || $trainerId < 1) {
    $sql = 'SELECT id FROM trainers WHERE user_id = ? LIMIT 1';
    $params = [(int) $user['id']];
} else {
    $sql = 'SELECT id FROM trainers WHERE id = ? AND status = "active" LIMIT 1';
    $params = [$trainerId];
}
$trainerRecord = $conn->execute_query($sql, $params)->fetch_assoc();

if (!$trainerRecord) {
    http_response_code(404);
    exit('Trainer profile not found.');
}

$trainerId = (int) $trainerRecord['id'];
$trainer = $conn->execute_query(
    'SELECT t.specialization, t.biography, t.profile_photo_path, u.full_name
     FROM trainers t JOIN users u ON u.id = t.user_id
     WHERE t.id = ? LIMIT 1',
    [$trainerId]
)->fetch_assoc();

$classes = $conn->execute_query(
    'SELECT id, name, description FROM fitness_classes
     WHERE trainer_id = ? AND status = "active" ORDER BY name',
    [$trainerId]
)->fetch_all(MYSQLI_ASSOC);
$conn->close();

$page_title = $trainer['full_name'] . ' | Fitness Center';
$meta_description = 'Meet ' . $trainer['full_name'] . ', learn about their fitness specialization, and explore the classes they teach at Fitness Center.';
require_once __DIR__ . '/../components/header.php';
?>
<section class="container py-5">
    <div class="trainer-profile card mb-4">
        <div class="card-body row g-4 align-items-center">
            <div class="col-md-4 text-center">
                <img class="profile-photo" src="<?= e(public_asset_url($trainer['profile_photo_path'])) ?>"
                    alt="<?= e($trainer['full_name']) ?>">
            </div>
            <div class="col-md-8">
                <h1><?= e($trainer['full_name']) ?></h1>
                <p class="lead"><?= e($trainer['specialization']) ?></p>
                <p><?= e($trainer['biography']) ?></p>
                <?php if ((int) ($user['id'] ?? 0) > 0): ?>
                    <a class="btn btn-outline-primary" href="<?= e(url('trainer/profile_edit.php')) ?>">Edit my profile</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <h2 class="h3">Classes Taught</h2>
    <?php if (!$classes): ?>
        <div class="alert alert-info">No active classes are assigned to this trainer.</div>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($classes as $class): ?>
                <div class="col-md-6">
                    <article class="card h-100">
                        <div class="card-body">
                            <h3 class="h5"><?= e($class['name']) ?></h3>
                            <p><?= e($class['description']) ?></p>
                            <a href="<?= e(url('pages/item_details.php?id=' . $class['id'])) ?>">View class details</a>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php require_once __DIR__ . '/../components/footer.php'; ?>
</body>

</html>