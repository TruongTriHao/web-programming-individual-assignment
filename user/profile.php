<?php

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/db.php';

require_member();
$user = current_user();
$userId = (int) $user['id'];
$profile = $conn->execute_query(
    'SELECT full_name, email, password_hash FROM users WHERE id = ? AND role = "member" LIMIT 1',
    [$userId]
)->fetch_assoc();
if (!$profile) {
    http_response_code(404);
    exit('Member profile not found.');
}

$errors = [];
$success = '';
$profileName = $profile['full_name'];
$profileEmail = $profile['email'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if (!verify_csrf($_POST['csrf'] ?? null)) {
        $errors[] = 'Your form session has expired. Please try again.';
    } elseif ($action === 'profile') {
        $profileName = trim($_POST['full_name'] ?? '');
        $profileEmail = trim($_POST['email'] ?? '');
        if ($profileName === '' || strlen($profileName) > 100) {
            $errors[] = 'Name is required and must be 100 characters or fewer.';
        }
        if (!filter_var($profileEmail, FILTER_VALIDATE_EMAIL) || strlen($profileEmail) > 255) {
            $errors[] = 'Please enter a valid email address.';
        }
        if (!$errors) {
            $duplicate = $conn->execute_query(
                'SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1',
                [$profileEmail, $userId]
            )->fetch_assoc();
            if ($duplicate) {
                $errors[] = 'That email address is already in use.';
            }
        }
        if (!$errors) {
            $conn->execute_query(
                'UPDATE users SET full_name = ?, email = ? WHERE id = ? AND role = "member"',
                [$profileName, $profileEmail, $userId]
            );
            $_SESSION['user_name'] = $profileName;
            $conn->close();
            set_flash('success', 'Your profile was updated.');
            redirect('user/profile.php');
        }
    } elseif ($action === 'password') {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmation = $_POST['password_confirmation'] ?? '';
        if (!password_verify($currentPassword, $profile['password_hash'])) {
            $errors[] = 'The current password is incorrect.';
        }
        if (strlen($newPassword) < 8) {
            $errors[] = 'The new password must be at least 8 characters long.';
        }
        if ($newPassword !== $confirmation) {
            $errors[] = 'The new password confirmation does not match.';
        }
        if (!$errors) {
            $hash = password_hash($newPassword, PASSWORD_DEFAULT);
            $conn->execute_query(
                'UPDATE users SET password_hash = ? WHERE id = ? AND role = "member"',
                [$hash, $userId]
            );
            $conn->close();
            set_flash('success', 'Your password was changed.');
            redirect('user/profile.php');
        }
    } else {
        $errors[] = 'Invalid profile action.';
    }
}

$conn->close();
$page_title = 'My Profile | Fitness Center';
require_once __DIR__ . '/../components/header.php';
?>
<section class="container py-5">
    <h1 class="mb-4">My Profile</h1>
    <?php if ($errors): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    <div class="row g-4">
        <div class="col-lg-6">
            <form method="post" class="form-panel">
                <h2 class="h4">Personal information</h2>
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="profile">
                <div class="mb-3"><label class="form-label" for="full_name">Name</label><input class="form-control"
                        id="full_name" name="full_name" maxlength="100" required value="<?= e($profileName) ?>"></div>
                <div class="mb-3"><label class="form-label" for="email">Email</label><input class="form-control"
                        id="email" name="email" type="email" maxlength="255" required value="<?= e($profileEmail) ?>">
                </div>
                <button class="btn btn-primary" type="submit">Save profile</button>
            </form>
        </div>
        <div class="col-lg-6">
            <form method="post" class="form-panel">
                <h2 class="h4">Change password</h2>
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="password">
                <div class="mb-3"><label class="form-label" for="current_password">Current password</label><input
                        class="form-control" id="current_password" name="current_password" type="password" required
                        autocomplete="current-password"></div>
                <div class="mb-3"><label class="form-label" for="new_password">New password</label><input
                        class="form-control" id="new_password" name="new_password" type="password" minlength="8"
                        required autocomplete="new-password"></div>
                <div class="mb-3"><label class="form-label" for="password_confirmation">Confirm new
                        password</label><input class="form-control" id="password_confirmation"
                        name="password_confirmation" type="password" minlength="8" required autocomplete="new-password">
                </div>
                <button class="btn btn-primary" type="submit">Change password</button>
            </form>
        </div>
    </div>
</section>
<?php require_once __DIR__ . '/../components/footer.php'; ?>
</body>

</html>