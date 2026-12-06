<?php

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/db.php';

if (is_logged_in()) {
    redirect('user/dashboard.php');
}

$error = '';
$email = '';
if (!empty($_SESSION['session_expired'])) {
    unset($_SESSION['session_expired']);
    $error = 'Your session expired after 30 minutes of inactivity. Please log in again.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!verify_csrf($_POST['csrf'] ?? null)) {
        $error = 'Your form session has expired. Please try again.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = 'Please enter a valid email and password.';
    } else {
        $user = $conn->execute_query(
            'SELECT id, full_name, password_hash, role, account_status FROM users WHERE email = ? LIMIT 1',
            [$email]
        )->fetch_assoc();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $error = 'The email or password is incorrect.';
        } elseif ($user['account_status'] !== 'active') {
            $error = 'This account is inactive. Contact an administrator.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['last_activity'] = time();
            $conn->close();

            set_flash('success', 'Welcome back, ' . $user['full_name'] . '!');
            redirect('user/dashboard.php');
        }
    }
}

$page_title = 'Login | Fitness Center';
require_once __DIR__ . '/../components/header.php';
?>
<section class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-5">
            <h1 class="mb-4">Login</h1>
            <?php if ($error): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
            <?php endif; ?>
            <form method="post">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <div class="mb-3">
                    <label class="form-label" for="email">Email</label>
                    <input class="form-control" id="email" name="email" type="email" required maxlength="255"
                        value="<?= e($email) ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password">Password</label>
                    <input class="form-control" id="password" name="password" type="password" required>
                </div>
                <button class="btn btn-primary" type="submit">Login</button>
            </form>
        </div>
    </div>
</section>
<?php require_once __DIR__ . '/../components/footer.php'; ?>
</body>

</html>