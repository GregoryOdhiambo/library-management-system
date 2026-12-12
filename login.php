<?php

require_once __DIR__ . '/includes/bootstrap.php';

$rawNext = $_POST['next'] ?? $_GET['next'] ?? '';
$next = is_string($rawNext) && $rawNext !== '' ? safeNext($rawNext) : '';

if (isLoggedIn()) {
    redirect($next !== '' ? $next : roleHome());
}

$errors = [];
$login = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $login = postString('login');
    $password = $_POST['password'] ?? '';
    $password = is_string($password) ? $password : '';

    if ($login === '' || $password === '') {
        $errors[] = 'Enter your registration number (or email) and password.';
    } elseif (tooManyFailedLogins($pdo, $login)) {
        $errors[] = 'Too many failed attempts for this account. Wait 10 minutes, then try again.';
    } else {
        $account = findLoginAccount($pdo, $login);

        if ($account === null || !password_verify($password, $account['password_hash'])) {
            logActivity($pdo, 'login_failed', 'login=' . strtolower($login));
            $errors[] = 'The username, registration number, email or password is incorrect.';
        } elseif ((int) $account['is_active'] !== 1) {
            $errors[] = 'This account has been disabled. Contact the library.';
        } elseif ($account['role'] === 'member' && $account['member_status'] === 'pending') {
            $errors[] = 'Your registration is waiting for librarian approval.';
        } elseif ($account['role'] === 'member' && $account['member_status'] !== 'approved') {
            $errors[] = 'Your registration was not approved. Contact the library.';
        } else {
            startUserSession($pdo, $account);
            logActivity($pdo, 'login', 'Signed in');
            redirect($next !== '' ? $next : roleHome());
        }
    }
}

$minimalLayout = true;
require __DIR__ . '/includes/header.php';
?>

<h2>Log in</h2>

<?php if (count($errors) > 0): ?>
    <ul class="errors">
        <?php foreach ($errors as $error): ?>
            <li><?= e($error) ?></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<form method="post" action="login.php">
    <?= csrfField() ?>
    <input type="hidden" name="next" value="<?= e($next) ?>">

    <label>
        Username, registration number or email<br>
        <input type="text" name="login" value="<?= e($login) ?>" autocomplete="username" required autofocus>
    </label>

    <label>
        Password<br>
        <input type="password" name="password" autocomplete="current-password" required>
    </label>

    <button type="submit">Log in</button>
</form>

<p class="auth-links">New member? <a href="register.php">Register here</a></p>

<?php require __DIR__ . '/includes/footer.php'; ?>
