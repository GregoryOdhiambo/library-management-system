<?php
// Librarian functions for adding titles and physical copies.

function nextBarcodes(PDO $pdo, int $count): array
{
    // Continue the BC001, BC002 ... sequence, skipping any barcode already used.
    $max = (int) $pdo->query("
        SELECT COALESCE(MAX(CAST(SUBSTRING(barcode, 3) AS UNSIGNED)), 0)
        FROM book_copies
        WHERE barcode REGEXP '^BC[0-9]+$'
    ")->fetchColumn();

    $check = $pdo->prepare('SELECT COUNT(*) FROM book_copies WHERE barcode = :barcode');
    $barcodes = [];
    $number = $max;

    while (count($barcodes) < $count) {
        $number++;
        $barcode = 'BC' . str_pad((string) $number, 3, '0', STR_PAD_LEFT);
        $check->execute(['barcode' => $barcode]);
        if ((int) $check->fetchColumn() === 0) {
            $barcodes[] = $barcode;
        }
    }

    return $barcodes;
}

function insertCopies(PDO $pdo, int $bookId, int $count): array
{
    $barcodes = nextBarcodes($pdo, $count);
    $stmt = $pdo->prepare('INSERT INTO book_copies (book_id, barcode) VALUES (:book_id, :barcode)');

    foreach ($barcodes as $barcode) {
        $stmt->execute(['book_id' => $bookId, 'barcode' => $barcode]);
    }

    return $barcodes;
}

function isbnExists(PDO $pdo, string $isbn): bool
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM books WHERE isbn = :isbn');
    $stmt->execute(['isbn' => $isbn]);

    return (int) $stmt->fetchColumn() > 0;
}

function findOrCreateCategory(PDO $pdo, string $name): int
{
    $stmt = $pdo->prepare('SELECT category_id FROM categories WHERE category_name = :name');
    $stmt->execute(['name' => $name]);
    $id = $stmt->fetchColumn();

    if ($id !== false) {
        return (int) $id;
    }

    $stmt = $pdo->prepare('INSERT INTO categories (category_name) VALUES (:name)');
    $stmt->execute(['name' => $name]);

    return (int) $pdo->lastInsertId();
}

/** Adds a title, its category (if new) and its copies in one transaction. */
function addBook(PDO $pdo, string $title, string $isbn, int $categoryId, string $newCategory, int $copies): array
{
    $pdo->beginTransaction();

    try {
        if ($newCategory !== '') {
            $categoryId = findOrCreateCategory($pdo, $newCategory);
        } else {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM categories WHERE category_id = :id');
            $stmt->execute(['id' => $categoryId]);
            if ((int) $stmt->fetchColumn() === 0) {
                throw new RuleViolation('Choose a category from the list or type a new one.');
            }
        }

        $stmt = $pdo->prepare('
            INSERT INTO books (category_id, title, isbn)
            VALUES (:category_id, :title, :isbn)
        ');
        $stmt->execute([
            'category_id' => $categoryId,
            'title' => $title,
            'isbn' => $isbn !== '' ? $isbn : null
        ]);
        $bookId = (int) $pdo->lastInsertId();

        $barcodes = $copies > 0 ? insertCopies($pdo, $bookId, $copies) : [];

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    return ['book_id' => $bookId, 'barcodes' => $barcodes];
}

function addCopiesToBook(PDO $pdo, int $bookId, int $copies): array
{
    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare('SELECT book_id FROM books WHERE book_id = :book_id FOR UPDATE');
        $stmt->execute(['book_id' => $bookId]);
        if ($stmt->fetch() === false) {
            throw new RuleViolation('That book does not exist.');
        }

        $barcodes = insertCopies($pdo, $bookId, $copies);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    return $barcodes;
}
