<?php
// Borrowing, returning and loan lists.

function loanSelectSql(): string
{
    // days_overdue is calculated by the database clock so PHP and MySQL agree.
    return "
        SELECT
            l.loan_id,
            l.member_id,
            l.copy_id,
            l.loaned_at,
            l.due_at,
            l.returned_at,
            m.member_name,
            m.email,
            bc.barcode,
            b.book_id,
            b.title,
            (l.returned_at IS NULL AND l.due_at < NOW()) AS is_overdue,
            GREATEST(
                0,
                CEIL(TIMESTAMPDIFF(MINUTE, l.due_at, COALESCE(l.returned_at, NOW())) / 1440)
            ) AS days_overdue
        FROM loans AS l
        JOIN members AS m
            ON m.member_id = l.member_id
        JOIN book_copies AS bc
            ON bc.copy_id = l.copy_id
        JOIN books AS b
            ON b.book_id = bc.book_id
    ";
}

function getActiveLoans(PDO $pdo, bool $overdueOnly = false): array
{
    $sql = loanSelectSql() . ' WHERE l.returned_at IS NULL';
    if ($overdueOnly) {
        $sql .= ' AND l.due_at < NOW()';
    }
    $sql .= ' ORDER BY l.due_at ASC';

    return $pdo->query($sql)->fetchAll();
}

function getMemberLoans(PDO $pdo, int $memberId): array
{
    $stmt = $pdo->prepare(loanSelectSql() . ' WHERE l.member_id = :member_id ORDER BY l.loaned_at DESC');
    $stmt->execute(['member_id' => $memberId]);

    return $stmt->fetchAll();
}

function getLoan(PDO $pdo, int $loanId): ?array
{
    $stmt = $pdo->prepare(loanSelectSql() . ' WHERE l.loan_id = :loan_id');
    $stmt->execute(['loan_id' => $loanId]);
    $loan = $stmt->fetch();

    return $loan ?: null;
}

function getAvailableCopies(PDO $pdo): array
{
    $sql = '
        SELECT bc.copy_id, bc.barcode, b.title
        FROM book_copies AS bc
        JOIN books AS b
            ON b.book_id = bc.book_id
        LEFT JOIN loans AS l
            ON l.copy_id = bc.copy_id
           AND l.returned_at IS NULL
        WHERE l.loan_id IS NULL
        ORDER BY b.title, bc.barcode
    ';

    return $pdo->query($sql)->fetchAll();
}

/**
 * Lends one copy to one member as a single transaction.
 * Throws RuleViolation with a user-friendly message when a rule fails.
 */
function borrowCopy(PDO $pdo, int $memberId, int $copyId, array $features): array
{
    $pdo->beginTransaction();

    try {
        // 1. Lock the copy so two librarians cannot lend it at the same time.
        $stmt = $pdo->prepare('
            SELECT bc.copy_id, bc.barcode, b.book_id, b.title
            FROM book_copies AS bc
            JOIN books AS b
                ON b.book_id = bc.book_id
            WHERE bc.copy_id = :copy_id
            FOR UPDATE
        ');
        $stmt->execute(['copy_id' => $copyId]);
        $copy = $stmt->fetch();
        if (!$copy) {
            throw new RuleViolation('That copy does not exist.');
        }

        $stmt = $pdo->prepare('SELECT member_id, member_name, status FROM members WHERE member_id = :member_id');
        $stmt->execute(['member_id' => $memberId]);
        $member = $stmt->fetch();
        if (!$member) {
            throw new RuleViolation('That member does not exist.');
        }
        if ($member['status'] !== 'approved') {
            throw new RuleViolation($member['member_name'] . ' has not been approved as a member yet.');
        }

        // 2. Confirm the copy is available.
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM loans WHERE copy_id = :copy_id AND returned_at IS NULL');
        $stmt->execute(['copy_id' => $copyId]);
        if ((int) $stmt->fetchColumn() > 0) {
            throw new RuleViolation('Copy ' . $copy['barcode'] . ' is already on loan.');
        }

        // 3. Member rules: no overdue books and under the loan limit.
        $stmt = $pdo->prepare('
            SELECT
                COUNT(*) AS active_loans,
                COALESCE(SUM(due_at < NOW()), 0) AS overdue_loans
            FROM loans
            WHERE member_id = :member_id
              AND returned_at IS NULL
        ');
        $stmt->execute(['member_id' => $memberId]);
        $counts = $stmt->fetch();

        if ((int) $counts['overdue_loans'] > 0) {
            throw new RuleViolation($member['member_name'] . ' has overdue books. They must be returned before a new loan.');
        }
        if ((int) $counts['active_loans'] >= (int) $features['max_active_loans']) {
            throw new RuleViolation($member['member_name'] . ' already has the maximum of ' . (int) $features['max_active_loans'] . ' books.');
        }

        // 4. Respect the reservation queue for this title.
        $stmt = $pdo->prepare("
            SELECT r.reservation_id, r.member_id, m.member_name
            FROM reservations AS r
            JOIN members AS m
                ON m.member_id = r.member_id
            WHERE r.book_id = :book_id
              AND r.status = 'waiting'
            ORDER BY r.created_at ASC, r.reservation_id ASC
            LIMIT 1
        ");
        $stmt->execute(['book_id' => $copy['book_id']]);
        $firstInQueue = $stmt->fetch();

        if ($firstInQueue && (int) $firstInQueue['member_id'] !== $memberId) {
            throw new RuleViolation('This title is reserved for ' . $firstInQueue['member_name'] . ', who is first in the queue.');
        }

        // 5. Insert the loan.
        $stmt = $pdo->prepare('
            INSERT INTO loans (member_id, copy_id, loaned_at, due_at, returned_at)
            VALUES (:member_id, :copy_id, NOW(), NOW() + INTERVAL :loan_days DAY, NULL)
        ');
        $stmt->execute([
            'member_id' => $memberId,
            'copy_id' => $copyId,
            'loan_days' => (int) $features['loan_days']
        ]);
        $loanId = (int) $pdo->lastInsertId();

        // 6. Close the member's reservation, if they had one.
        if ($firstInQueue) {
            $stmt = $pdo->prepare("
                UPDATE reservations
                SET status = 'fulfilled', updated_at = NOW()
                WHERE reservation_id = :reservation_id
            ");
            $stmt->execute(['reservation_id' => $firstInQueue['reservation_id']]);
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    return getLoan($pdo, $loanId);
}

function returnLoan(PDO $pdo, int $loanId): array
{
    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare('SELECT loan_id, returned_at FROM loans WHERE loan_id = :loan_id FOR UPDATE');
        $stmt->execute(['loan_id' => $loanId]);
        $loan = $stmt->fetch();

        if (!$loan) {
            throw new RuleViolation('That loan does not exist.');
        }
        if ($loan['returned_at'] !== null) {
            throw new RuleViolation('That book has already been returned.');
        }

        $stmt = $pdo->prepare('UPDATE loans SET returned_at = NOW() WHERE loan_id = :loan_id');
        $stmt->execute(['loan_id' => $loanId]);

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    return getLoan($pdo, $loanId);
}
