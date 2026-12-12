<?php

function getMembersWithStats(PDO $pdo): array
{
    $sql = "
        SELECT
            m.member_id,
            m.registration_number,
            m.member_name,
            m.email,
            COALESCE(SUM(l.loan_id IS NOT NULL AND l.returned_at IS NULL), 0) AS active_loans,
            COALESCE(SUM(l.loan_id IS NOT NULL AND l.returned_at IS NULL AND l.due_at < NOW()), 0) AS overdue_loans,
            COUNT(l.loan_id) AS total_loans
        FROM members AS m
        LEFT JOIN loans AS l
            ON l.member_id = m.member_id
        WHERE m.status = 'approved'
        GROUP BY m.member_id, m.registration_number, m.member_name, m.email
        ORDER BY m.member_name
    ";

    return $pdo->query($sql)->fetchAll();
}

function getMember(PDO $pdo, int $memberId): ?array
{
    $stmt = $pdo->prepare('SELECT member_id, registration_number, member_name, email, status FROM members WHERE member_id = :member_id');
    $stmt->execute(['member_id' => $memberId]);
    $member = $stmt->fetch();

    return $member ?: null;
}
