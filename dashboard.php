<?php

require_once __DIR__ . '/includes/bootstrap.php';
requireLibrarian();

$stats = getDashboardStats($pdo);
$mostBorrowed = getMostBorrowed($pdo, 5);
$overdue = getActiveLoans($pdo, true);
$pendingRegistrations = getRegistrations($pdo, 'pending');

$outstandingFines = 0.0;
foreach ($overdue as $loan) {
    $outstandingFines += fineFor((int) $loan['days_overdue'], $features);
}

$topCount = count($mostBorrowed) > 0 ? max(1, (int) $mostBorrowed[0]['times_borrowed']) : 1;

require __DIR__ . '/includes/header.php';
?>

<h2>Dashboard</h2>

<div class="ledger">
    <div><strong><?= $stats['titles'] ?></strong>titles</div>
    <div><strong><?= $stats['copies'] ?></strong>copies</div>
    <div><strong><?= $stats['members'] ?></strong>members</div>
    <div><strong><?= $stats['active_loans'] ?></strong>books on loan</div>
    <div class="<?= $stats['overdue_loans'] > 0 ? 'late' : '' ?>"><strong><?= $stats['overdue_loans'] ?></strong><a href="overdue.php">overdue</a></div>
    <div><strong><?= $stats['waiting_reservations'] ?></strong>waiting in queues</div>
    <div><strong><?= $stats['pending_requests'] ?></strong><a href="requests.php">requests to review</a></div>
    <div><strong><?= $stats['pending_registrations'] ?></strong><a href="registrations.php">registrations waiting</a></div>
</div>

<p>
    <a class="button" href="borrow.php">Lend a book</a>
    <a class="button" href="loans.php">Return a book</a>
    <a class="button" href="add-book.php">Add a book</a>
</p>

<h3>Registrations waiting for approval</h3>
<?php
$registrationRows = $pendingRegistrations;
$registrationBack = 'dashboard.php';
require __DIR__ . '/includes/registration-table.php';
?>

<h3>Overdue fines</h3>
<?php if (count($overdue) === 0): ?>
    <p>No books are overdue.</p>
<?php else: ?>
    <p>
        <?= count($overdue) ?> overdue <?= count($overdue) === 1 ? 'loan' : 'loans' ?>,
        <?= e(money($outstandingFines, $features)) ?> in fines so far.
        <a href="overdue.php">See who to contact</a>
    </p>
<?php endif; ?>

<h3>Most borrowed titles</h3>
<?php if (count($mostBorrowed) === 0): ?>
    <p>No loans recorded yet.</p>
<?php else: ?>
    <ul class="bars">
        <?php foreach ($mostBorrowed as $row): ?>
            <?php $width = (int) round(((int) $row['times_borrowed'] / $topCount) * 100); ?>
            <li>
                <a href="book.php?id=<?= (int) $row['book_id'] ?>"><?= e($row['title']) ?></a>
                (<?= (int) $row['times_borrowed'] ?>)
                <div class="bar" aria-hidden="true"><span style="width: <?= $width ?>%"></span></div>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
