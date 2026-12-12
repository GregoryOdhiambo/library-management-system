<?php

require_once __DIR__ . '/includes/bootstrap.php';
requireLibrarian();

$loans = getActiveLoans($pdo);

require __DIR__ . '/includes/header.php';
?>

<h2>Books on Loan</h2>

<p>
    <a class="button" href="borrow.php">Lend a book</a>
    <a href="export.php?type=loans">Download as CSV</a>
</p>

<?php if (count($loans) === 0): ?>
    <p>No books are on loan.</p>
<?php else: ?>
    <div class="table-wrap">
    <table>
        <thead>
            <tr><th>Member</th><th>Title</th><th>Barcode</th><th>Lent</th><th>Due</th><th>Status</th><th>Action</th></tr>
        </thead>
        <tbody>
        <?php foreach ($loans as $loan): ?>
            <tr>
                <td><a href="member.php?id=<?= (int) $loan['member_id'] ?>"><?= e($loan['member_name']) ?></a></td>
                <td><a href="book.php?id=<?= (int) $loan['book_id'] ?>"><?= e($loan['title']) ?></a></td>
                <td><?= e($loan['barcode']) ?></td>
                <td><?= e(substr($loan['loaned_at'], 0, 10)) ?></td>
                <td><?= e(substr($loan['due_at'], 0, 10)) ?></td>
                <td>
                    <?php if ((int) $loan['is_overdue'] === 1): ?>
                        <span class="badge badge-late"><?= (int) $loan['days_overdue'] ?> days late</span>
                    <?php else: ?>
                        <span class="badge badge-ok">On time</span>
                    <?php endif; ?>
                </td>
                <td>
                    <form method="post" action="return.php" class="inline">
                        <?= csrfField() ?>
                        <input type="hidden" name="loan_id" value="<?= (int) $loan['loan_id'] ?>">
                        <input type="hidden" name="back" value="loans.php">
                        <button type="submit" class="secondary">Mark returned</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
