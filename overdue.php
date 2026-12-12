<?php

require_once __DIR__ . '/includes/bootstrap.php';
requireLibrarian();

$loans = getActiveLoans($pdo, true);

$totalFines = 0.0;
foreach ($loans as $loan) {
    $totalFines += fineFor((int) $loan['days_overdue'], $features);
}

require __DIR__ . '/includes/header.php';
?>

<h2>Overdue Books</h2>

<p>
    Fines are <?= e(money((float) $features['fine_per_day'], $features)) ?> for each day (or part of a day) late.
    <a href="export.php?type=overdue">Download contact list as CSV</a>
</p>

<?php if (count($loans) === 0): ?>
    <p>No books are overdue.</p>
<?php else: ?>
    <div class="table-wrap">
    <table>
        <thead>
            <tr><th>Member</th><th>Email</th><th>Title</th><th>Barcode</th><th>Due</th><th class="num">Days late</th><th class="num">Fine so far</th></tr>
        </thead>
        <tbody>
        <?php foreach ($loans as $loan): ?>
            <tr>
                <td><a href="member.php?id=<?= (int) $loan['member_id'] ?>"><?= e($loan['member_name']) ?></a></td>
                <td><a href="mailto:<?= e($loan['email']) ?>"><?= e($loan['email']) ?></a></td>
                <td><?= e($loan['title']) ?></td>
                <td><?= e($loan['barcode']) ?></td>
                <td><?= e(substr($loan['due_at'], 0, 10)) ?></td>
                <td class="num"><?= (int) $loan['days_overdue'] ?></td>
                <td class="num"><?= e(money(fineFor((int) $loan['days_overdue'], $features), $features)) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr><th colspan="6">Total</th><th class="num"><?= e(money($totalFines, $features)) ?></th></tr>
        </tfoot>
    </table>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
