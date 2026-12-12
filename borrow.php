<?php

require_once __DIR__ . '/includes/bootstrap.php';
requireLibrarian();

$errors = [];
$memberId = getInt('member_id');
$copyId = getInt('copy_id');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $memberId = postInt('member_id');
    $copyId = postInt('copy_id');

    if ($memberId <= 0) {
        $errors[] = 'Choose a member.';
    }
    if ($copyId <= 0) {
        $errors[] = 'Choose a copy.';
    }

    if (count($errors) === 0) {
        try {
            $loan = borrowCopy($pdo, $memberId, $copyId, $features);

            logActivity(
                $pdo,
                'loan_created',
                'loan_id=' . $loan['loan_id'] . '; ' . $loan['barcode'] . ' to member_id=' . $memberId
            );
            flash(
                'success',
                $loan['title'] . ' (' . $loan['barcode'] . ') lent to ' . $loan['member_name'] .
                '. Due back ' . substr($loan['due_at'], 0, 10) . '.'
            );
            redirect('loans.php');
        } catch (RuleViolation $e) {
            $errors[] = $e->getMessage();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $errors[] = 'The loan could not be saved. Nothing was changed. Try again.';
        }
    }
}

$members = getMembersWithStats($pdo);
$copies = getAvailableCopies($pdo);

require __DIR__ . '/includes/header.php';
?>

<h2>Lend a Book</h2>

<p>
    Loans last <?= (int) $features['loan_days'] ?> days. A member can hold up to
    <?= (int) $features['max_active_loans'] ?> books and cannot borrow while any book is overdue.
    If a title has a waiting list, only the first person in the queue can borrow it.
</p>

<?php if (count($errors) > 0): ?>
    <ul class="errors">
        <?php foreach ($errors as $error): ?>
            <li><?= e($error) ?></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<?php if (count($copies) === 0): ?>
    <p>Every copy is on loan right now.</p>
<?php else: ?>
    <form method="post" action="borrow.php">
        <?= csrfField() ?>

        <label>
            Member<br>
            <select name="member_id" required>
                <option value="">-- Select --</option>
                <?php foreach ($members as $member): ?>
                    <option value="<?= (int) $member['member_id'] ?>" <?= $memberId === (int) $member['member_id'] ? 'selected' : '' ?>>
                        <?= e($member['member_name']) ?>
                        (<?= (int) $member['active_loans'] ?> on loan<?= (int) $member['overdue_loans'] > 0 ? ', ' . (int) $member['overdue_loans'] . ' overdue' : '' ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>
            Copy on the shelf<br>
            <select name="copy_id" required>
                <option value="">-- Select --</option>
                <?php foreach ($copies as $copy): ?>
                    <option value="<?= (int) $copy['copy_id'] ?>" <?= $copyId === (int) $copy['copy_id'] ? 'selected' : '' ?>>
                        <?= e($copy['barcode']) ?>: <?= e($copy['title']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <button type="submit">Lend book</button>
    </form>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
