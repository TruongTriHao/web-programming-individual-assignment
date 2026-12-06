<?php

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/db.php';

require_trainer();
$user = current_user();
$userId = (int) $user['id'];

$trainer = $conn->execute_query(
    'SELECT t.id, t.specialization, t.biography, t.profile_photo_path
     FROM trainers t WHERE t.user_id = ? AND t.status = "active" LIMIT 1',
    [$userId]
)->fetch_assoc();

if (!$trainer) {
    http_response_code(403);
    exit('Your trainer profile is not active.');
}

$classes = $conn->execute_query(
    'SELECT fc.id, fc.name, fc.image_path, cc.name AS category
     FROM fitness_classes fc
     JOIN class_categories cc ON cc.id = fc.category_id
     WHERE fc.trainer_id = ?
     ORDER BY fc.name',
    [(int) $trainer['id']]
)->fetch_all(MYSQLI_ASSOC);
$conn->close();

$page_title = 'Trainer Dashboard | Fitness Center';
require_once __DIR__ . '/../components/header.php';
?>
<section class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Trainer Dashboard</h1>
        <a class="btn btn-outline-primary" href="<?= e(url('trainer/profile.php')) ?>">View my profile</a>
    </div>
    <div class="trainer-summary card mb-4">
        <div class="card-body">
            <h2 class="h4"><?= e($user['full_name']) ?></h2>
            <p class="mb-0"><?= e($trainer['specialization']) ?></p>
        </div>
    </div>
    <h2 class="h3">Assigned Classes</h2>
    <?php if (!$classes): ?>
        <div class="alert alert-info">No classes are assigned to you yet.</div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($classes as $class): ?>
                <div class="col-md-6 col-lg-4">
                    <article class="card h-100">
                        <img class="card-img-top" src="<?= e(public_asset_url($class['image_path'])) ?>"
                            alt="<?= e($class['name']) ?>">
                        <div class="card-body">
                            <h3 class="h5"><?= e($class['name']) ?></h3>
                            <p class="text-muted"><?= e($class['category']) ?></p>
                            <a class="btn btn-primary" href="<?= e(url('trainer/class_edit.php?id=' . $class['id'])) ?>">
                                Edit class content
                            </a>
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