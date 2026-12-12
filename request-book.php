<?php
// Week 3 request form, now saved to the book_requests table.
// (In Week 3 it only validated the form; the database step was added later.)

require_once __DIR__ . '/includes/bootstrap.php';

$errors = [];
$memberName = '';
$email = '';
$bookId = getInt('book_id');

// Logged-in members do not need to retype their details.
$memberId = currentMemberId();
if ($memberId > 0) {
    $me = getMember($pdo, $memberId);
    if ($me !== null) {
        $memberName = $me['member_name'];
        $email = $me['email'];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $memberName = postString('member_name');
    $email = postString('email');
    $bookId = postInt('book_id');

    if ($memberName === '') {
        $errors[] = 'Member name is required.';
    } elseif (strlen($memberName) > 150) {
        $errors[] = 'Member name must be 150 characters or fewer.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
        $errors[] = 'A valid email address is required.';
    }

    $title = $bookId > 0 ? getBookTitle($pdo, $bookId) : null;
    if ($title === null) {
        $errors[] = 'Select a valid book.';
    }

    if (count($errors) === 0 && hasPendingRequest($pdo, $email, $bookId)) {
        $errors[] = 'You already have a pending request for this book.';
    }

    if (count($errors) === 0) {
        try {
            $requestId = saveBookRequest($pdo, $memberName, $email, $bookId);

            logMessage('Book request saved; request_id=' . $requestId . '; book_id=' . $bookId);
            logActivity($pdo, 'request_saved', 'request_id=' . $requestId . '; book_id=' . $bookId);

            // Post/Redirect/Get: refreshing will not submit the request twice.
            flash('success', 'Request saved for ' . $title . '. A librarian will review it.');
            redirect('request-book.php');
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $errors[] = 'Your request could not be saved. Try again.';
        }
    }
}

$books = getBookOptions($pdo);

require __DIR__ . '/includes/header.php';
?>

<h2>Request a Book</h2>

<?php if (count($errors) > 0): ?>
    <ul class="errors">
        <?php foreach ($errors as $error): ?>
            <li><?= e($error) ?></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<form method="post" action="request-book.php">
    <?= csrfField() ?>

    <p>
        <label>
            Member Name:
            <input type="text" name="member_name" value="<?= e($memberName) ?>" maxlength="150" required>
        </label>
    </p>

    <p>
        <label>
            Email:
            <input type="email" name="email" value="<?= e($email) ?>" maxlength="255" required>
        </label>
    </p>

    <p>
        <label>
            Book:
            <select name="book_id" required>
                <option value="">-- Select --</option>
                <?php foreach ($books as $book): ?>
                    <option value="<?= (int) $book['book_id'] ?>" <?= $bookId === (int) $book['book_id'] ? 'selected' : '' ?>>
                        <?= e($book['title']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
    </p>

    <button type="submit">Submit Request</button>
</form>

<?php require __DIR__ . '/includes/footer.php'; ?>
