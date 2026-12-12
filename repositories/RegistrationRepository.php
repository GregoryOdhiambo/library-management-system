<?php
// Member self-registration and librarian approval.

function normaliseRegistrationNumber(string $value): string
{
    return strtoupper(preg_replace('/\s+/', '', $value));
}

function isValidRegistrationNumber(string $value): bool
{
    // Letters, digits, / and - only, e.g. CIT/014/2024
    return preg_match('/^[A-Z0-9\/\-]{3,30}$/', $value) === 1;
}

function registerMember(PDO $pdo, string $name, string $regNo, string $email, string $password): int
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM members WHERE registration_number = :reg_no');
    $stmt->execute(['reg_no' => $regNo]);
    if ((int) $stmt->fetchColumn() > 0) {
        throw new RuleViolation('That registration number is already registered.');
    }

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM members WHERE email = :email');
    $stmt->execute(['email' => $email]);
    if ((int) $stmt->fetchColumn() > 0) {
        throw new RuleViolation('That email address is already registered.');
    }

    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare("
            INSERT INTO members (registration_number, member_name, email, status)
            VALUES (:reg_no, :name, :email, 'pending')
        ");
        $stmt->execute(['reg_no' => $regNo, 'name' => $name, 'email' => $email]);
        $memberId = (int) $pdo->lastInsertId();

        $stmt = $pdo->prepare("
            INSERT INTO users (username, password_hash, role, member_id)
            VALUES (:username, :password_hash, 'member', :member_id)
        ");
        $stmt->execute([
            'username' => $regNo,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'member_id' => $memberId
        ]);

        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        if ($e->getCode() === '23000') {
            // Unique key hit by a simultaneous registration.
            throw new RuleViolation('That registration number or email is already registered.');
        }
        throw $e;
    }

    return $memberId;
}

function getRegistrations(PDO $pdo, string $status): array
{
    $sql = '
        SELECT member_id, registration_number, member_name, email, status, registered_at, decided_at
        FROM members
    ';
    $params = [];

    if ($status !== 'all') {
        $sql .= ' WHERE status = :status';
        $params['status'] = $status;
    }
    $sql .= ' ORDER BY registered_at DESC, member_id DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}

function decideRegistration(PDO $pdo, int $memberId, string $decision): bool
{
    $stmt = $pdo->prepare("
        UPDATE members
        SET status = :decision, decided_at = NOW()
        WHERE member_id = :member_id
          AND status = 'pending'
    ");
    $stmt->execute(['decision' => $decision, 'member_id' => $memberId]);

    return $stmt->rowCount() === 1;
}
