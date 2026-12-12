<?php

require_once __DIR__ . '/includes/bootstrap.php';
requireRole(['librarian', 'admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $memberId = postInt('member_id');
    $decision = postString('decision');
    $back = safeNext(postString('back') !== '' ? postString('back') : 'registrations.php');

    if (!in_array($decision, ['approved', 'rejected'], true)) {
        flash('error', 'Choose approve or reject.');
    } elseif (decideRegistration($pdo, $memberId, $decision)) {
        logActivity($pdo, 'registration_' . $decision, 'member_id=' . $memberId);
        flash('success', 'Registration ' . $decision . '.');
    } else {
        flash('error', 'That registration has already been decided.');
    }

    redirect($back);
}

$status = getString('status');
if (!in_array($status, ['pending', 'approved', 'rejected', 'all'], true)) {
    $status = 'pending';
}
$registrations = getRegistrations($pdo, $status);

require __DIR__ . '/includes/header.php';
?>

<h2>Member Registrations</h2>

<p>
    Show:
    <?php foreach (['pending' => 'Waiting', 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All'] as $value => $label): ?>
        <?php if ($value === $status): ?>
            <strong><?= e($label) ?></strong>
        <?php else: ?>
            <a href="registrations.php?status=<?= e($value) ?>"><?= e($label) ?></a>
        <?php endif; ?>
    <?php endforeach; ?>
</p>

<?php
$registrationRows = $registrations;
$registrationBack = 'registrations.php?status=' . $status;
require __DIR__ . '/includes/registration-table.php';
?>

<?php require __DIR__ . '/includes/footer.php'; ?>
