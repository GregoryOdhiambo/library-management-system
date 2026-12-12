<?php
// Librarians and administrators can open any member (member.php?id=2).
// Members always see their own account; the id in the URL is ignored,
// so one member cannot read another member's loans by changing the URL.

require_once __DIR__ . '/includes/bootstrap.php';
requireLogin();

$memberId = isStaff() ? getInt('id') : currentMemberId();
$member = $memberId > 0 ? getMember($pdo, $memberId) : null;

if ($member === null) {
    flash('error', isStaff() ? 'Member not found.' : 'Your login is not linked to a member record.');
    redirect(isStaff() ? roleHome() : 'index.php');
}

$loans = getMemberLoans($pdo, $memberId);
$reservations = getMemberReservations($pdo, $memberId);

$current = [];
$history = [];
$currentFines = 0.0;
$pastFines = 0.0;

foreach ($loans as $loan) {
    $fine = fineFor((int) $loan['days_overdue'], $features);
    if ($loan['returned_at'] === null) {
        $current[] = $loan;
        $currentFines += $fine;
    } else {
        $history[] = $loan;
        $pastFines += $fine;
    }
}

$back = isStaff() ? 'member.php?id=' . $memberId : 'member.php';

require __DIR__ . '/includes/header.php';
?>

<h2><?= isStaff() ? e($member['member_name']) : 'My Borrowing Record' ?></h2>
<p>
    <?= e($member['member_name']) ?>, <?= e($member['email']) ?><br>
    Registration number: <?= e($member['registration_number'] ?? '-') ?><br>
    <?= count($current) ?> of <?= (int) $features['max_active_loans'] ?> books on loan.
    <?php if ($currentFines > 0): ?>
        <span class="badge badge-late">Fines building up: <?= e(money($currentFines, $features)) ?></span>
    <?php endif; ?>
</p>

<?php if (isLibrarian()): ?>
    <p><a class="button" href="borrow.php?member_id=<?= $memberId ?>">Lend a book to <?= e($member['member_name']) ?></a></p>
<?php endif; ?>

<h3>On loan now</h3>
<?php if (count($current) === 0): ?>
    <p>No books on loan. <a href="browse.php">Find something to read</a>.</p>
<?php else: ?>
    <div class="table-wrap">
    <table>
        <thead><tr><th>Title</th><th>Barcode</th><th>Due</th><th>Status</th><?php if (isLibrarian()): ?><th>Action</th><?php endif; ?></tr></thead>
        <tbody>
        <?php foreach ($current as $loan): ?>
            <tr>
                <td><a href="book.php?id=<?= (int) $loan['book_id'] ?>"><?= e($loan['title']) ?></a></td>
                <td><?= e($loan['barcode']) ?></td>
                <td><?= e(substr($loan['due_at'], 0, 10)) ?></td>
                <td>
                    <?php if ((int) $loan['is_overdue'] === 1): ?>
                        <span class="badge badge-late"><?= (int) $loan['days_overdue'] ?> days late, <?= e(money(fineFor((int) $loan['days_overdue'], $features), $features)) ?></span>
                    <?php else: ?>
                        <span class="badge badge-ok">On time</span>
                    <?php endif; ?>
                </td>
                <?php if (isLibrarian()): ?>
                    <td>
                        <form method="post" action="return.php" class="inline">
                            <?= csrfField() ?>
                            <input type="hidden" name="loan_id" value="<?= (int) $loan['loan_id'] ?>">
                            <input type="hidden" name="back" value="<?= e($back) ?>">
                            <button type="submit" class="secondary">Mark returned</button>
                        </form>
                    </td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
<?php endif; ?>

<h3>Waiting lists</h3>
<?php
$waiting = array_filter($reservations, function ($r) {
    return $r['status'] === 'waiting';
});
?>
<?php if (count($waiting) === 0): ?>
    <p>Not waiting for any titles.</p>
<?php else: ?>
    <ul>
        <?php foreach ($waiting as $reservation): ?>
            <li>
                <a href="book.php?id=<?= (int) $reservation['book_id'] ?>"><?= e($reservation['title']) ?></a>,
                number <?= (int) $reservation['queue_position'] ?> in the queue
                <?php if (!isAdmin()): ?>
                <form method="post" action="reservation.php" class="inline">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="cancel">
                    <input type="hidden" name="reservation_id" value="<?= (int) $reservation['reservation_id'] ?>">
                    <input type="hidden" name="back" value="<?= e($back) ?>">
                    <button type="submit" class="secondary">Cancel</button>
                </form>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<h3>Borrowing history</h3>
<?php if (count($history) === 0): ?>
    <p>No returned books yet.</p>
<?php else: ?>
    <div class="table-wrap">
    <table>
        <thead><tr><th>Title</th><th>Lent</th><th>Due</th><th>Returned</th><th class="num">Late fine</th></tr></thead>
        <tbody>
        <?php foreach ($history as $loan): ?>
            <?php $fine = fineFor((int) $loan['days_overdue'], $features); ?>
            <tr>
                <td><?= e($loan['title']) ?></td>
                <td><?= e(substr($loan['loaned_at'], 0, 10)) ?></td>
                <td><?= e(substr($loan['due_at'], 0, 10)) ?></td>
                <td><?= e(substr($loan['returned_at'], 0, 10)) ?></td>
                <td class="num"><?= $fine > 0 ? e(money($fine, $features)) : '-' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <?php if ($pastFines > 0): ?>
            <tfoot><tr><th colspan="4">Late-return fines</th><th class="num"><?= e(money($pastFines, $features)) ?></th></tr></tfoot>
        <?php endif; ?>
    </table>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
