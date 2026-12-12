<?php

function getBookOptions(PDO $pdo): array
{
    return $pdo->query('SELECT book_id, title FROM books ORDER BY title')->fetchAll();
}

function getBookTitle(PDO $pdo, int $bookId): ?string
{
    $stmt = $pdo->prepare('SELECT title FROM books WHERE book_id = :book_id');
    $stmt->execute(['book_id' => $bookId]);
    $title = $stmt->fetchColumn();

    return $title === false ? null : (string) $title;
}

function hasPendingRequest(PDO $pdo, string $email, int $bookId): bool
{
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM book_requests
        WHERE email = :email AND book_id = :book_id AND status = 'pending'
    ");
    $stmt->execute(['email' => $email, 'book_id' => $bookId]);

    return (int) $stmt->fetchColumn() > 0;
}

function saveBookRequest(PDO $pdo, string $memberName, string $email, int $bookId): int
{
    $stmt = $pdo->prepare('
        INSERT INTO book_requests (member_name, email, book_id)
        VALUES (:member_name, :email, :book_id)
    ');
    $stmt->execute([
        'member_name' => $memberName,
        'email' => $email,
        'book_id' => $bookId
    ]);

    return (int) $pdo->lastInsertId();
}

function getRequests(PDO $pdo, string $status): array
{
    $sql = '
        SELECT r.request_id, r.member_name, r.email, r.status, r.created_at, r.decided_at,
               b.book_id, b.title
        FROM book_requests AS r
        JOIN books AS b
            ON b.book_id = r.book_id
    ';
    $params = [];

    if ($status !== 'all') {
        $sql .= ' WHERE r.status = :status';
        $params['status'] = $status;
    }
    $sql .= ' ORDER BY r.created_at DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}

function decideRequest(PDO $pdo, int $requestId, string $decision): bool
{
    $stmt = $pdo->prepare("
        UPDATE book_requests
        SET status = :decision, decided_at = NOW()
        WHERE request_id = :request_id
          AND status = 'pending'
    ");
    $stmt->execute(['decision' => $decision, 'request_id' => $requestId]);

    return $stmt->rowCount() === 1;
}
