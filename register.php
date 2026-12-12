<?php

require_once __DIR__ . '/includes/bootstrap.php';

if (isLoggedIn()) {
    redirect(roleHome());
}

$errors = [];
$name = '';
$regNo = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $name = postString('member_name');
    $regNo = normaliseRegistrationNumber(postString('registration_number'));
    $email = strtolower(postString('email'));
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    $password = is_string($password) ? $password : '';
    $confirm = is_string($confirm) ? $confirm : '';

    if ($name === '' || strlen($name) > 150) {
        $errors[] = 'Enter your full name (up to 150 characters).';
    }
    if (!isValidRegistrationNumber($regNo)) {
        $errors[] = 'Enter a valid registration number, for example CIT/00001/022.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
        $errors[] = 'Enter a valid email address.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Use a password of at least 8 characters.';
    } elseif ($password !== $confirm) {
        $errors[] = 'The two passwords do not match.';
    }

    if (count($errors) === 0) {
        try {
            $memberId = registerMember($pdo, $name, $regNo, $email, $password);
            logActivity($pdo, 'registration', 'member_id=' . $memberId . '; reg_no=' . $regNo);
            flash('success', 'Registration sent. You can log in once a librarian approves it.');
            redirect('login.php');
        } catch (RuleViolation $e) {
            $errors[] = $e->getMessage();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $errors[] = 'Your registration could not be saved. Try again.';
        }
    }
}

$minimalLayout = true;
require __DIR__ . '/includes/header.php';
?>

<h2>Register</h2>

<?php if (count($errors) > 0): ?>
    <ul class="errors">
        <?php foreach ($errors as $error): ?>
            <li><?= e($error) ?></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<form method="post" action="register.php">
    <?= csrfField() ?>

    <label>
        Full name<br>
        <input type="text" name="member_name" value="<?= e($name) ?>" maxlength="150" autocomplete="name" required>
    </label>

    <label>
        Registration number<br>
        <input type="text" name="registration_number" value="<?= e($regNo) ?>" maxlength="30" placeholder="CIT/00001/022" required>
    </label>

    <label>
        Email<br>
        <input type="email" name="email" value="<?= e($email) ?>" maxlength="255" autocomplete="email" required>
    </label>

    <label>
        Password (at least 8 characters)<br>
        <input type="password" name="password" minlength="8" autocomplete="new-password" required>
    </label>

    <label>
        Confirm password<br>
        <input type="password" name="confirm_password" minlength="8" autocomplete="new-password" required>
    </label>

    <button type="submit">Register</button>
</form>

<p class="auth-links">Already registered? <a href="login.php">Log in</a></p>

<?php require __DIR__ . '/includes/footer.php'; ?>
