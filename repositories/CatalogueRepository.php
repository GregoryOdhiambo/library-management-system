<?php
// Search, sorting, availability and book details.

function catalogueSortColumns(): array
{
    // Column names cannot be bound as parameters, so only these are allowed.
    return [
        'title' => 'b.title',
        'category' => 'c.category_name',
        'copies' => 'copy_count',
        'available' => 'available_count'
    ];
}

function catalogueWhere(string $search, ?int $categoryId, array &$params): string
{
    $conditions = [];

    if ($search !== '') {
        $like = '%' . addcslashes($search, '%_\\') . '%';
        $conditions[] = '(b.title LIKE :search_title OR b.isbn LIKE :search_isbn)';
        $params['search_title'] = $like;
        $params['search_isbn'] = $like;
    }

    if ($categoryId !== null) {
        $conditions[] = 'b.category_id = :category_id';
        $params['category_id'] = $categoryId;
    }

    return count($conditions) > 0 ? 'WHERE ' . implode(' AND ', $conditions) : '';
}

function countCatalogue(PDO $pdo, string $search, ?int $categoryId): int
{
    $params = [];
    $where = catalogueWhere($search, $categoryId, $params);

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM books AS b $where");
    $stmt->execute($params);

    return (int) $stmt->fetchColumn();
}

function searchCatalogue(
    PDO $pdo,
    string $search,
    ?int $categoryId,
    string $sort,
    string $dir,
    int $limit,
    int $offset
): array {
    $columns = catalogueSortColumns();
    $orderColumn = $columns[$sort] ?? 'b.title';
    $orderDir = $dir === 'desc' ? 'DESC' : 'ASC';

    $params = [];
    $where = catalogueWhere($search, $categoryId, $params);

    $sql = "
        SELECT
            b.book_id,
            b.title,
            b.isbn,
            c.category_name,
            COUNT(bc.copy_id) AS copy_count,
            COUNT(bc.copy_id) - COUNT(l.loan_id) AS available_count
        FROM books AS b
        JOIN categories AS c
            ON b.category_id = c.category_id
        LEFT JOIN book_copies AS bc
            ON b.book_id = bc.book_id
        LEFT JOIN loans AS l
            ON l.copy_id = bc.copy_id
           AND l.returned_at IS NULL
        $where
        GROUP BY
            b.book_id,
            b.title,
            b.isbn,
            c.category_name
        ORDER BY $orderColumn $orderDir, b.title ASC
        LIMIT :limit OFFSET :offset
    ";

    $stmt = $pdo->prepare($sql);
    foreach ($params as $name => $value) {
        $stmt->bindValue(":" . $name, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll();
}

function getBookDetails(PDO $pdo, int $bookId): ?array
{
    $stmt = $pdo->prepare('
        SELECT b.book_id, b.title, b.isbn, c.category_id, c.category_name
        FROM books AS b
        JOIN categories AS c
            ON b.category_id = c.category_id
        WHERE b.book_id = :book_id
    ');
    $stmt->execute(['book_id' => $bookId]);
    $book = $stmt->fetch();

    return $book ?: null;
}

function getCopiesWithStatus(PDO $pdo, int $bookId): array
{
    $stmt = $pdo->prepare('
        SELECT
            bc.copy_id,
            bc.barcode,
            l.loan_id,
            l.due_at,
            (l.loan_id IS NOT NULL AND l.due_at < NOW()) AS is_overdue,
            m.member_id,
            m.member_name
        FROM book_copies AS bc
        LEFT JOIN loans AS l
            ON l.copy_id = bc.copy_id
           AND l.returned_at IS NULL
        LEFT JOIN members AS m
            ON m.member_id = l.member_id
        WHERE bc.book_id = :book_id
        ORDER BY bc.barcode
    ');
    $stmt->execute(['book_id' => $bookId]);

    return $stmt->fetchAll();
}
