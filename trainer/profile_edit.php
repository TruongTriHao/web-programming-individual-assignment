<?php

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/db.php';

require_trainer();
$user = current_user();
$userId = (int) $user['id'];
$errors = [];

$trainer = $conn->execute_query(
    'SELECT t.id, t.specialization, t.biography, t.profile_photo_path
     FROM trainers t WHERE t.user_id = ? AND t.status = "active" LIMIT 1',
    [$userId]
)->fetch_assoc();

if (!$trainer) {
    http_response_code(403);
    exit('Your trainer profile is not active.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $trainer['specialization'] = trim($_POST['specialization'] ?? '');
    $trainer['biography'] = trim($_POST['biography'] ?? '');

    if (!verify_csrf($_POST['csrf'] ?? null)) {
        $errors[] = 'Your form session has expired. Please try again.';
    }
    if ($trainer['specialization'] === '' || strlen($trainer['specialization']) > 150) {
        $errors[] = 'Specialization is required and must be 150 characters or fewer.';
    }
    if ($trainer['biography'] === '') {
        $errors[] = 'Biography is required.';
    }

    $imagePath = $trainer['profile_photo_path'];
    $oldImagePath = $imagePath;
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
            'UPDATE trainers SET specialization = ?, biography = ?, profile_photo_path = ? WHERE id = ?',
            [$trainer['specialization'], $trainer['biography'], $imagePath, (int) $trainer['id']]
        );
        if ($imagePath !== $oldImagePath) {
            delete_managed_image($oldImagePath);
        }
        $conn->close();
        set_flash('success', 'Trainer profile updated.');
        redirect('trainer/profile.php');
    }
}

$page_title = 'Edit Trainer Profile | Fitness Center';
require_once __DIR__ . '/../components/header.php';
?>
<section class="container py-5">
    <h1 class="mb-4">Edit Trainer Profile</h1>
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
            <label class="form-label" for="specialization">Specialization</label>
            <input class="form-control" id="specialization" name="specialization" maxlength="150" required
                value="<?= e($trainer['specialization']) ?>">
        </div>
        <div class="mb-3">
            <label class="form-label" for="biography">Short biography</label>
            <textarea class="form-control" id="biography" name="biography" rows="5"
                required><?= e($trainer['biography']) ?></textarea>
        </div>
        <div class="mb-3">
            <label class="form-label" for="profile_photo">Profile photo</label>
            <img class="upload-preview mb-2" src="<?= e(public_asset_url($trainer['profile_photo_path'])) ?>"
                alt="Current profile photo">
            <input class="form-control" id="profile_photo" name="profile_photo" type="file"
                accept=".jpg,.jpeg,.png,.webp">
            <div class="form-text">JPG, PNG, or WebP. Maximum 5 MB.</div>
        </div>
        <button class="btn btn-primary" type="submit">Save profile</button>
    </form>
</section>
<?php require_once __DIR__ . '/../components/footer.php'; ?>
</body>

</html>