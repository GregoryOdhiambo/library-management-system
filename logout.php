<?php

require_once __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    if (isLoggedIn()) {
        logActivity($pdo, 'logout', 'Signed out');
    }

    $_SESSION = [];
    session_regenerate_id(true);

    flash('success', 'You have logged out.');
    redirect('index.php');
}

require __DIR__ . '/includes/header.php';
?>

<h2>Log out</h2>

<?php if (isLoggedIn()): ?>
    <form method="post" action="logout.php">
        <?= csrfField() ?>
        <button type="submit">Log out</button>
    </form>
<?php else: ?>
    <p>You are not logged in. <a href="login.php">Log in</a></p>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
