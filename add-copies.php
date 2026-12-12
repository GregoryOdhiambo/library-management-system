<?php
// Handles the "Add copies" form on book.php.

require_once __DIR__ . '/includes/bootstrap.php';
requireLibrarian();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('browse.php');
}
verifyCsrf();

$bookId = postInt('book_id');
$copies = postInt('copies');

if ($copies < 1 || $copies > 20) {
    flash('error', 'Enter between 1 and 20 copies.');
    redirect('book.php?id=' . $bookId);
}

try {
    $barcodes = addCopiesToBook($pdo, $bookId, $copies);
    logActivity($pdo, 'copies_added', 'book_id=' . $bookId . '; ' . implode(',', $barcodes));
    flash('success', 'Added ' . count($barcodes) . ' ' . (count($barcodes) === 1 ? 'copy' : 'copies') . ': ' . implode(', ', $barcodes) . '.');
} catch (RuleViolation $e) {
    flash('error', $e->getMessage());
} catch (PDOException $e) {
    error_log($e->getMessage());
    flash('error', 'The copies could not be saved. Try again.');
}

redirect('book.php?id=' . $bookId);
