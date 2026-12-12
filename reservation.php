<?php
// Handles "join queue" and "cancel reservation" form posts.

require_once __DIR__ . '/includes/bootstrap.php';
requireRole(['librarian', 'member']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('browse.php');
}
verifyCsrf();

$action = postString('action');
$back = safeNext(postString('back'));

try {
    if ($action === 'reserve') {
        $memberId = currentMemberId();
        if ($memberId === 0) {
            throw new RuleViolation('Only member accounts can join a waiting list.');
        }

        $bookId = postInt('book_id');
        reserveBook($pdo, $memberId, $bookId);
        logActivity($pdo, 'reserve', 'book_id=' . $bookId);
        flash('success', 'You have joined the queue.');
        redirect('book.php?id=' . $bookId);
    }

    if ($action === 'cancel') {
        $reservationId = postInt('reservation_id');
        // Members may only cancel their own reservation.
        $owner = isLibrarian() ? null : currentMemberId();

        if (cancelReservation($pdo, $reservationId, $owner)) {
            logActivity($pdo, 'reservation_cancelled', 'reservation_id=' . $reservationId);
            flash('success', 'The reservation has been cancelled.');
        } else {
            flash('error', 'That reservation could not be cancelled. It may already be closed.');
        }
        redirect($back);
    }

    flash('error', 'Unknown action.');
} catch (RuleViolation $e) {
    flash('error', $e->getMessage());
} catch (PDOException $e) {
    error_log($e->getMessage());
    flash('error', 'The reservation could not be saved. Try again.');
}

redirect($back);
