<?php
// CSV downloads. catalogue: everyone; loans/overdue: librarian or admin; members: admin.

require_once __DIR__ . '/includes/bootstrap.php';

$type = getString('type');
$header = [];
$rows = [];

if ($type === 'catalogue') {
    $search = substr(getString('q'), 0, 100);
    $categoryId = getInt('category');
    $categoryId = $categoryId > 0 ? $categoryId : null;

    $books = searchCatalogue($pdo, $search, $categoryId, 'title', 'asc', 10000, 0);
    $header = ['Title', 'ISBN', 'Category', 'Copies', 'Available'];
    foreach ($books as $book) {
        $rows[] = [$book['title'], $book['isbn'], $book['category_name'], $book['copy_count'], $book['available_count']];
    }
} elseif ($type === 'members') {
    requireAdmin();

    $header = ['Reg. No.', 'Name', 'Email', 'Books on loan', 'Overdue', 'Loans ever'];
    foreach (getMembersWithStats($pdo) as $member) {
        $rows[] = [
            $member['registration_number'],
            $member['member_name'],
            $member['email'],
            (int) $member['active_loans'],
            (int) $member['overdue_loans'],
            (int) $member['total_loans']
        ];
    }
} elseif ($type === 'loans' || $type === 'overdue') {
    requireRole(['librarian', 'admin']);

    $loans = getActiveLoans($pdo, $type === 'overdue');
    $header = ['Member', 'Email', 'Title', 'Barcode', 'Lent', 'Due', 'Days late', 'Fine (' . $features['currency'] . ')'];
    foreach ($loans as $loan) {
        $rows[] = [
            $loan['member_name'],
            $loan['email'],
            $loan['title'],
            $loan['barcode'],
            $loan['loaned_at'],
            $loan['due_at'],
            (int) $loan['days_overdue'],
            number_format(fineFor((int) $loan['days_overdue'], $features), 2, '.', '')
        ];
    }
} else {
    http_response_code(400);
    exit('Unknown export type.');
}

logActivity($pdo, 'export', 'type=' . $type . '; rows=' . count($rows));

$filename = 'lms-' . $type . '-' . date('Y-m-d') . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // lets Excel read UTF-8 correctly
fputcsv($out, $header);
foreach ($rows as $row) {
    fputcsv($out, array_map('csvSafe', $row));
}
fclose($out);
