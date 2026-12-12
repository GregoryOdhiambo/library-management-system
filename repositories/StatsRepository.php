<?php

function getDashboardStats(PDO $pdo): array
{
    $sql = "
        SELECT
            (SELECT COUNT(*) FROM books) AS titles,
            (SELECT COUNT(*) FROM book_copies) AS copies,
            (SELECT COUNT(*) FROM members WHERE status = 'approved') AS members,
            (SELECT COUNT(*) FROM members WHERE status = 'pending') AS pending_registrations,
            (SELECT COUNT(*) FROM loans WHERE returned_at IS NULL) AS active_loans,
            (SELECT COUNT(*) FROM loans WHERE returned_at IS NULL AND due_at < NOW()) AS overdue_loans,
            (SELECT COUNT(*) FROM reservations WHERE status = 'waiting') AS waiting_reservations,
            (SELECT COUNT(*) FROM book_requests WHERE status = 'pending') AS pending_requests
    ";

    return array_map('intval', $pdo->query($sql)->fetch());
}

function getMostBorrowed(PDO $pdo, int $limit): array
{
    $stmt = $pdo->prepare('
        SELECT b.book_id, b.title, COUNT(l.loan_id) AS times_borrowed
        FROM books AS b
        JOIN book_copies AS bc
            ON bc.book_id = b.book_id
        JOIN loans AS l
            ON l.copy_id = bc.copy_id
        GROUP BY b.book_id, b.title
        ORDER BY times_borrowed DESC, b.title ASC
        LIMIT :limit
    ');
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll();
}

function getLoansByCategory(PDO $pdo): array
{
    $sql = '
        SELECT c.category_name, COUNT(l.loan_id) AS loans
        FROM categories AS c
        LEFT JOIN books AS b
            ON b.category_id = c.category_id
        LEFT JOIN book_copies AS bc
            ON bc.book_id = b.book_id
        LEFT JOIN loans AS l
            ON l.copy_id = bc.copy_id
        GROUP BY c.category_id, c.category_name
        ORDER BY loans DESC, c.category_name
    ';

    return $pdo->query($sql)->fetchAll();
}

function getAccountCounts(PDO $pdo): array
{
    $sql = "
        SELECT
            (SELECT COUNT(*) FROM users WHERE role = 'admin') AS admins,
            (SELECT COUNT(*) FROM users WHERE role = 'librarian') AS librarians,
            (SELECT COUNT(*) FROM users WHERE role = 'member') AS member_accounts,
            (SELECT COUNT(*) FROM users WHERE is_active = 0) AS disabled_accounts,
            (SELECT COUNT(*) FROM members WHERE status = 'rejected') AS rejected_registrations
    ";

    return array_map('intval', $pdo->query($sql)->fetch());
}

function getRecentActivity(PDO $pdo, int $limit): array
{
    $stmt = $pdo->prepare('
        SELECT a.log_id, a.action, a.details, a.ip_address, a.created_at, u.username
        FROM activity_log AS a
        LEFT JOIN users AS u
            ON u.user_id = a.user_id
        ORDER BY a.created_at DESC, a.log_id DESC
        LIMIT :limit
    ');
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll();
}
