<?php

require_once __DIR__ . '/includes/bootstrap.php';

$bookId = getInt('id');
$book = $bookId > 0 ? getBookDetails($pdo, $bookId) : null;

if ($book === null) {
    http_response_code(404);
    require __DIR__ . '/includes/header.php';
    echo '<h2>Book not found</h2><p><a href="browse.php">Back to Search &amp; Browse</a></p>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$copies = getCopiesWithStatus($pdo, $bookId);
$queue = getBookQueue($pdo, $bookId);

$available = 0;
foreach ($copies as $copy) {
    if ($copy['loan_id'] === null) {
        $available++;
    }
}

$memberId = currentMemberId();
$myReservation = null;
$myPosition = 0;
foreach ($queue as $index => $entry) {
    if ($memberId > 0 && (int) $entry['member_id'] === $memberId) {
        $myReservation = $entry;
        $myPosition = $index + 1;
    }
}

require __DIR__ . '/includes/header.php';
?>

<p><a href="browse.php">&larr; Search &amp; Browse</a></p>

<h2><?= e($book['title']) ?></h2>
<p>
    <strong>ISBN:</strong> <?= e($book['isbn']) ?><br>
    <strong>Category:</strong> <?= e($book['category_name']) ?><br>
    <strong>On the shelf:</strong> <?= $available ?> of <?= count($copies) ?>
    <?php if (count($queue) > 0): ?>
        &middot; <?= count($queue) ?> waiting
    <?php endif; ?>
</p>

<h3>Copies</h3>

<?php if (isLibrarian()): ?>
    <form method="post" action="add-copies.php" class="filters">
        <?= csrfField() ?>
        <input type="hidden" name="book_id" value="<?= $bookId ?>">
        <label>
            Add copies<br>
            <input type="number" name="copies" value="1" min="1" max="20">
        </label>
        <button type="submit">Add copies</button>
    </form>
<?php endif; ?>

<?php if (count($copies) === 0): ?>
    <p>The library has no physical copies of this title yet.</p>
<?php else: ?>
    <div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Barcode</th>
                <th>Status</th>
                <?php if (isLibrarian()): ?><th>Borrower</th><th>Action</th><?php endif; ?>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($copies as $copy): ?>
            <tr>
                <td><?= e($copy['barcode']) ?></td>
                <td>
                    <?php if ($copy['loan_id'] === null): ?>
                        <span class="badge badge-ok">On the shelf</span>
                    <?php elseif ((int) $copy['is_overdue'] === 1): ?>
                        <span class="badge badge-late">Overdue since <?= e(substr($copy['due_at'], 0, 10)) ?></span>
                    <?php else: ?>
                        <span class="badge badge-muted">Due back <?= e(substr($copy['due_at'], 0, 10)) ?></span>
                    <?php endif; ?>
                </td>
                <?php if (isLibrarian()): ?>
                    <td>
                        <?php if ($copy['member_id'] !== null): ?>
                            <a href="member.php?id=<?= (int) $copy['member_id'] ?>"><?= e($copy['member_name']) ?></a>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($copy['loan_id'] === null): ?>
                            <a href="borrow.php?copy_id=<?= (int) $copy['copy_id'] ?>">Lend this copy</a>
                        <?php else: ?>
                            <form method="post" action="return.php" class="inline">
                                <?= csrfField() ?>
                                <input type="hidden" name="loan_id" value="<?= (int) $copy['loan_id'] ?>">
                                <input type="hidden" name="back" value="book.php?id=<?= $bookId ?>">
                                <button type="submit" class="secondary">Mark returned</button>
                            </form>
                        <?php endif; ?>
                    </td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
<?php endif; ?>

<h3>Waiting list</h3>

<?php if (isLibrarian()): ?>
    <?php if (count($queue) === 0): ?>
        <p>Nobody is waiting for this title.</p>
    <?php else: ?>
        <ol>
            <?php foreach ($queue as $entry): ?>
                <li>
                    <a href="member.php?id=<?= (int) $entry['member_id'] ?>"><?= e($entry['member_name']) ?></a>,
                    since <?= e(substr($entry['created_at'], 0, 16)) ?>
                    <form method="post" action="reservation.php" class="inline">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="cancel">
                        <input type="hidden" name="reservation_id" value="<?= (int) $entry['reservation_id'] ?>">
                        <input type="hidden" name="back" value="book.php?id=<?= $bookId ?>">
                        <button type="submit" class="secondary">Remove</button>
                    </form>
                </li>
            <?php endforeach; ?>
        </ol>
    <?php endif; ?>

<?php elseif ($memberId > 0): ?>
    <?php if ($myReservation !== null): ?>
        <p>You are number <?= $myPosition ?> in the queue.</p>
        <form method="post" action="reservation.php">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="cancel">
            <input type="hidden" name="reservation_id" value="<?= (int) $myReservation['reservation_id'] ?>">
            <input type="hidden" name="back" value="book.php?id=<?= $bookId ?>">
            <button type="submit" class="secondary">Leave the queue</button>
        </form>
    <?php elseif (count($copies) > 0 && $available === 0): ?>
        <p>Every copy is out. Join the queue and a librarian will hold the next returned copy for you.</p>
        <form method="post" action="reservation.php">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="reserve">
            <input type="hidden" name="book_id" value="<?= $bookId ?>">
            <button type="submit">Join the queue</button>
        </form>
    <?php elseif ($available > 0): ?>
        <p>A copy is on the shelf. Ask at the desk to borrow it.</p>
    <?php else: ?>
        <p>No copies yet. <a href="request-book.php?book_id=<?= $bookId ?>">Request this title</a>.</p>
    <?php endif; ?>

<?php elseif (isLoggedIn()): ?>
    <p><?= count($queue) ?> waiting.</p>
<?php else: ?>
    <p><?= count($queue) ?> waiting. <a href="login.php?next=<?= e(urlencode('book.php?id=' . $bookId)) ?>">Log in</a> to join the queue when every copy is out.</p>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
