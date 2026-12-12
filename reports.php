<?php

require_once __DIR__ . '/includes/bootstrap.php';
requireAdmin();

$stats = getDashboardStats($pdo);
$accounts = getAccountCounts($pdo);
$mostBorrowed = getMostBorrowed($pdo, 5);
$byCategory = getLoansByCategory($pdo);
$overdue = getActiveLoans($pdo, true);
$activity = getRecentActivity($pdo, 8);

$outstandingFines = 0.0;
foreach ($overdue as $loan) {
    $outstandingFines += fineFor((int) $loan['days_overdue'], $features);
}

$topBorrowed = count($mostBorrowed) > 0 ? max(1, (int) $mostBorrowed[0]['times_borrowed']) : 1;
$topCategory = 1;
foreach ($byCategory as $row) {
    $topCategory = max($topCategory, (int) $row['loans']);
}

require __DIR__ . '/includes/header.php';
?>

<h2>Reports</h2>

<h3>Collection and lending</h3>
<div class="ledger">
    <div><strong><?= $stats['titles'] ?></strong>titles</div>
    <div><strong><?= $stats['copies'] ?></strong>copies</div>
    <div><strong><?= $stats['active_loans'] ?></strong>books on loan</div>
    <div class="<?= $stats['overdue_loans'] > 0 ? 'late' : '' ?>"><strong><?= $stats['overdue_loans'] ?></strong>overdue</div>
    <div><strong><?= e(money($outstandingFines, $features)) ?></strong>fines building up</div>
    <div><strong><?= $stats['waiting_reservations'] ?></strong>in waiting lists</div>
</div>

<h3>Users</h3>
<div class="ledger">
    <div><strong><?= $accounts['admins'] ?></strong>administrators</div>
    <div><strong><?= $accounts['librarians'] ?></strong>librarians</div>
    <div><strong><?= $stats['members'] ?></strong>approved members</div>
    <div><strong><?= $stats['pending_registrations'] ?></strong><a href="registrations.php">awaiting approval</a></div>
    <div><strong><?= $accounts['disabled_accounts'] ?></strong><a href="users.php">disabled accounts</a></div>
</div>

<h3>Most borrowed titles</h3>
<?php if (count($mostBorrowed) === 0): ?>
    <p>No loans recorded yet.</p>
<?php else: ?>
    <ul class="bars">
        <?php foreach ($mostBorrowed as $row): ?>
            <li>
                <?= e($row['title']) ?> (<?= (int) $row['times_borrowed'] ?>)
                <div class="bar" aria-hidden="true"><span style="width: <?= (int) round((int) $row['times_borrowed'] / $topBorrowed * 100) ?>%"></span></div>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<h3>Loans by category</h3>
<ul class="bars">
    <?php foreach ($byCategory as $row): ?>
        <li>
            <?= e($row['category_name']) ?> (<?= (int) $row['loans'] ?>)
            <div class="bar" aria-hidden="true"><span style="width: <?= (int) round((int) $row['loans'] / $topCategory * 100) ?>%"></span></div>
        </li>
    <?php endforeach; ?>
</ul>

<h3>Download reports (CSV)</h3>
<ul>
    <li><a href="export.php?type=overdue">Overdue books and fines</a></li>
    <li><a href="export.php?type=loans">All books currently on loan</a></li>
    <li><a href="export.php?type=members">Members and their borrowing</a></li>
    <li><a href="export.php?type=catalogue">Full catalogue with availability</a></li>
</ul>

<h3>Recent activity</h3>
<?php if (count($activity) === 0): ?>
    <p>Nothing logged yet.</p>
<?php else: ?>
    <ul>
        <?php foreach ($activity as $entry): ?>
            <li>
                <?= e(substr($entry['created_at'], 0, 16)) ?>,
                <?= e($entry['username'] ?? 'visitor') ?>:
                <?= e($entry['action']) ?> <?= e($entry['details']) ?>
            </li>
        <?php endforeach; ?>
    </ul>
    <p><a href="activity.php">Full activity log</a></p>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
