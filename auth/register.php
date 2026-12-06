<?php

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/db.php';

if (is_logged_in()) {
    redirect('user/dashboard.php');
}

$errors = [];
$fullName = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $passwordConfirmation = $_POST['password_confirmation'] ?? '';

    if (!verify_csrf($_POST['csrf'] ?? null)) {
        $errors[] = 'Your form session has expired. Please try again.';
    }

    if ($fullName === '' || strlen($fullName) > 100) {
        $errors[] = 'Please enter a name of 1 to 100 characters.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
        $errors[] = 'Please enter a valid email address.';
    }

    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    }

    if ($password !== $passwordConfirmation) {
        $errors[] = 'Password confirmation does not match.';
    }

    if (!$errors) {
        $existingUser = $conn->execute_query(
            'SELECT id FROM users WHERE email = ? LIMIT 1',
            [$email]
        )->fetch_assoc();

        if ($existingUser) {
            $errors[] = 'An account with that email already exists.';
        } else {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $conn->execute_query(
                'INSERT INTO users (full_name, email, password_hash) VALUES (?, ?, ?)',
                [$fullName, $email, $passwordHash]
            );
            $conn->close();

            set_flash('success', 'Registration successful. You can now log in.');
            redirect('auth/login.php');
        }
    }
}

$page_title = 'Create Account | Fitness Center';
require_once __DIR__ . '/../components/header.php';
?>
<section class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-5">
            <h1 class="mb-4">Create Account</h1>
            <?php if ($errors): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach ($errors as $error): ?>
                            <li><?= e($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            <form method="post">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <div class="mb-3">
                    <label class="form-label" for="full_name">Full name</label>
                    <input class="form-control" id="full_name" name="full_name" required maxlength="100"
                        value="<?= e($fullName) ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="email">Email</label>
                    <input class="form-control" id="email" name="email" type="email" required maxlength="255"
                        value="<?= e($email) ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password">Password</label>
                    <input class="form-control" id="password" name="password" type="password" required minlength="8">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password_confirmation">Confirm password</label>
                    <input class="form-control" id="password_confirmation" name="password_confirmation" type="password"
                        required minlength="8">
                </div>
                <button class="btn btn-primary" type="submit">Register</button>
            </form>
        </div>
    </div>
</section>
<?php require_once __DIR__ . '/../components/footer.php'; ?>
</body>

</html>