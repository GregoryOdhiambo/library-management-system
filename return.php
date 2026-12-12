<?php
// Handles the "Mark returned" button.

require_once __DIR__ . '/includes/bootstrap.php';
requireLibrarian();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('loans.php');
}
verifyCsrf();

$loanId = postInt('loan_id');
$back = safeNext(postString('back') !== '' ? postString('back') : 'loans.php');

try {
    $loan = returnLoan($pdo, $loanId);
    $fine = fineFor((int) $loan['days_overdue'], $features);

    $message = $loan['title'] . ' (' . $loan['barcode'] . ') returned by ' . $loan['member_name'] . '.';
    if ($fine > 0) {
        $message .= ' It was ' . (int) $loan['days_overdue'] . ' day(s) late: fine ' . money($fine, $features) . '.';
    }

    $queue = getBookQueue($pdo, (int) $loan['book_id']);
    if (count($queue) > 0) {
        $message .= ' Hold this copy for ' . $queue[0]['member_name'] . ', who is first in the queue.';
    }

    logActivity($pdo, 'loan_returned', 'loan_id=' . $loanId . '; fine=' . $fine);
    flash('success', $message);
} catch (RuleViolation $e) {
    flash('error', $e->getMessage());
} catch (PDOException $e) {
    error_log($e->getMessage());
    flash('error', 'The return could not be saved. Nothing was changed. Try again.');
}

redirect($back);
