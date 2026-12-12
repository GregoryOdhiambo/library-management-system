<?php
if (!isset($config)) {
    $config = require __DIR__ . '/../config/app.php';
}

// Extended edition: read the login state so the menu fits the user's role.
if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax'
    ]);
}
$navUser = $_SESSION['user'] ?? null;
$navRole = $navUser['role'] ?? null;
$navFlashes = function_exists('getFlashes') ? getFlashes() : [];
// Login and registration pages set $minimalLayout = true to hide the menus.
$minimalLayout = $minimalLayout ?? false;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($config['app_name']) ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<main class="container<?= $minimalLayout ? ' container-narrow' : '' ?>">
    <header>
        <a class="brand" href="index.php">
           <img src="assets/img/logo.png" alt="" width="52" height="52" style="object-fit: contain;">
            <span><?= e($config['app_name']) ?></span>
        </a>

        <?php if (!$minimalLayout): ?>
        <nav>
            <a href="index.php">Home</a> |
            <a href="catalogue.php">Catalogue</a> |
            <a href="browse.php">Search &amp; Browse</a>
            <?php if ($navRole === null || $navRole === 'member'): ?>
                | <a href="request-book.php">Request a Book</a>
            <?php endif; ?>
            <?php if ($navRole === 'member'): ?>
                | <a href="member.php">My Borrowing</a>
            <?php endif; ?>
        </nav>

        <?php if ($navRole === 'librarian'): ?>
            <nav class="staff-nav" aria-label="Librarian">
                <a href="dashboard.php">Dashboard</a>
                <a href="add-book.php">Add a Book</a>
                <a href="borrow.php">Lend a Book</a>
                <a href="loans.php">Returns</a>
                <a href="overdue.php">Overdue</a>
                <a href="members.php">Members</a>
                <a href="registrations.php">Registrations</a>
                <a href="requests.php">Requests</a>
            </nav>
        <?php elseif ($navRole === 'admin'): ?>
            <nav class="staff-nav" aria-label="Administrator">
                <a href="reports.php">Reports</a>
                <a href="users.php">Users</a>
                <a href="registrations.php">Registrations</a>
                <a href="settings.php">Settings</a>
                <a href="activity.php">Activity Log</a>
            </nav>
        <?php endif; ?>

        <p class="session">
            <?php if ($navUser !== null): ?>
                Signed in as <strong><?= e($navUser['name'] ?? $navUser['username']) ?></strong>
                (<?= e(function_exists('roleLabel') ? roleLabel($navRole) : $navRole) ?>).
                <a href="logout.php">Log out</a>
            <?php else: ?>
                <a href="login.php">Log in</a>
            <?php endif; ?>
        </p>
        <?php endif; ?>
        <hr>
    </header>

    <?php foreach ($navFlashes as $flashMessage): ?>
        <p class="flash flash-<?= e($flashMessage['type']) ?>" role="status"><?= e($flashMessage['message']) ?></p>
    <?php endforeach; ?>
