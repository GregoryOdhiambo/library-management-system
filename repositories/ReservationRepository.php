<?php

function queuePositionSql(): string
{
    return "
        (SELECT COUNT(*)
         FROM reservations AS r2
         WHERE r2.book_id = r.book_id
           AND r2.status = 'waiting'
           AND (r2.created_at < r.created_at
                OR (r2.created_at = r.created_at AND r2.reservation_id <= r.reservation_id))
        )
    ";
}

function getBookQueue(PDO $pdo, int $bookId): array
{
    $stmt = $pdo->prepare("
        SELECT r.reservation_id, r.member_id, r.created_at, m.member_name
        FROM reservations AS r
        JOIN members AS m
            ON m.member_id = r.member_id
        WHERE r.book_id = :book_id
          AND r.status = 'waiting'
        ORDER BY r.created_at ASC, r.reservation_id ASC
    ");
    $stmt->execute(['book_id' => $bookId]);

    return $stmt->fetchAll();
}

function getMemberReservations(PDO $pdo, int $memberId): array
{
    $stmt = $pdo->prepare('
        SELECT
            r.reservation_id,
            r.book_id,
            r.status,
            r.created_at,
            b.title,
            ' . queuePositionSql() . ' AS queue_position
        FROM reservations AS r
        JOIN books AS b
            ON b.book_id = r.book_id
        WHERE r.member_id = :member_id
        ORDER BY r.created_at DESC
    ');
    $stmt->execute(['member_id' => $memberId]);

    return $stmt->fetchAll();
}

function reserveBook(PDO $pdo, int $memberId, int $bookId): int
{
    $stmt = $pdo->prepare('
        SELECT
            b.book_id,
            b.title,
            COUNT(bc.copy_id) AS copy_count,
            COUNT(bc.copy_id) - COUNT(l.loan_id) AS available_count
        FROM books AS b
        LEFT JOIN book_copies AS bc
            ON bc.book_id = b.book_id
        LEFT JOIN loans AS l
            ON l.copy_id = bc.copy_id
           AND l.returned_at IS NULL
        WHERE b.book_id = :book_id
        GROUP BY b.book_id, b.title
    ');
    $stmt->execute(['book_id' => $bookId]);
    $book = $stmt->fetch();

    if (!$book) {
        throw new RuleViolation('That book does not exist.');
    }
    if ((int) $book['copy_count'] === 0) {
        throw new RuleViolation('The library has no copies of this title yet, so it cannot be reserved.');
    }
    if ((int) $book['available_count'] > 0) {
        throw new RuleViolation('A copy is on the shelf now. Ask a librarian to lend it to you.');
    }

    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM reservations
        WHERE member_id = :member_id AND book_id = :book_id AND status = 'waiting'
    ");
    $stmt->execute(['member_id' => $memberId, 'book_id' => $bookId]);
    if ((int) $stmt->fetchColumn() > 0) {
        throw new RuleViolation('You are already in the queue for this title.');
    }

    $stmt = $pdo->prepare('
        SELECT COUNT(*)
        FROM loans AS l
        JOIN book_copies AS bc
            ON bc.copy_id = l.copy_id
        WHERE l.member_id = :member_id
          AND bc.book_id = :book_id
          AND l.returned_at IS NULL
    ');
    $stmt->execute(['member_id' => $memberId, 'book_id' => $bookId]);
    if ((int) $stmt->fetchColumn() > 0) {
        throw new RuleViolation('You already have this title on loan.');
    }

    $stmt = $pdo->prepare('INSERT INTO reservations (member_id, book_id) VALUES (:member_id, :book_id)');
    $stmt->execute(['member_id' => $memberId, 'book_id' => $bookId]);

    return (int) $pdo->lastInsertId();
}

/** $memberId = null lets a librarian cancel any reservation. */
function cancelReservation(PDO $pdo, int $reservationId, ?int $memberId): bool
{
    $sql = "
        UPDATE reservations
        SET status = 'cancelled', updated_at = NOW()
        WHERE reservation_id = :reservation_id
          AND status = 'waiting'
    ";
    $params = ['reservation_id' => $reservationId];

    if ($memberId !== null) {
        $sql .= ' AND member_id = :member_id';
        $params['member_id'] = $memberId;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->rowCount() === 1;
}
