<?php
// Account management for the administrator.

function getAllUsers(PDO $pdo, string $role): array
{
    $sql = "
        SELECT u.user_id, u.username, u.role, u.full_name, u.is_active, u.created_at, u.last_login_at,
               m.member_id, m.member_name, m.registration_number, m.email, m.status AS member_status
        FROM users AS u
        LEFT JOIN members AS m
            ON m.member_id = u.member_id
    ";
    $params = [];

    if ($role !== 'all') {
        $sql .= ' WHERE u.role = :role';
        $params['role'] = $role;
    }
    $sql .= " ORDER BY FIELD(u.role, 'admin', 'librarian', 'member'), u.username";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}

function getUserById(PDO $pdo, int $userId): ?array
{
    $stmt = $pdo->prepare('SELECT user_id, username, role, full_name, is_active FROM users WHERE user_id = :id');
    $stmt->execute(['id' => $userId]);
    $user = $stmt->fetch();

    return $user ?: null;
}

function countActiveAdmins(PDO $pdo): int
{
    return (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND is_active = 1")->fetchColumn();
}

function createStaffUser(PDO $pdo, string $fullName, string $username, string $role, string $password): int
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = :username');
    $stmt->execute(['username' => $username]);
    if ((int) $stmt->fetchColumn() > 0) {
        throw new RuleViolation('That username is already taken.');
    }

    $stmt = $pdo->prepare('
        INSERT INTO users (username, password_hash, role, full_name, member_id)
        VALUES (:username, :password_hash, :role, :full_name, NULL)
    ');
    $stmt->execute([
        'username' => $username,
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        'role' => $role,
        'full_name' => $fullName
    ]);

    return (int) $pdo->lastInsertId();
}

function setUserActive(PDO $pdo, int $userId, bool $active): void
{
    $user = getUserById($pdo, $userId);
    if ($user === null) {
        throw new RuleViolation('That account does not exist.');
    }
    if ($userId === (int) currentUser()['id']) {
        throw new RuleViolation('You cannot disable your own account.');
    }
    if (!$active && $user['role'] === 'admin' && (int) $user['is_active'] === 1 && countActiveAdmins($pdo) <= 1) {
        throw new RuleViolation('There must always be at least one active administrator.');
    }

    $stmt = $pdo->prepare('UPDATE users SET is_active = :active WHERE user_id = :id');
    $stmt->execute(['active' => $active ? 1 : 0, 'id' => $userId]);
}

function changeStaffRole(PDO $pdo, int $userId, string $role): void
{
    $user = getUserById($pdo, $userId);
    if ($user === null || $user['role'] === 'member') {
        throw new RuleViolation('Only staff accounts can change role.');
    }
    if ($userId === (int) currentUser()['id']) {
        throw new RuleViolation('You cannot change your own role.');
    }
    if ($user['role'] === 'admin' && $role !== 'admin' && (int) $user['is_active'] === 1 && countActiveAdmins($pdo) <= 1) {
        throw new RuleViolation('There must always be at least one active administrator.');
    }

    $stmt = $pdo->prepare('UPDATE users SET role = :role WHERE user_id = :id');
    $stmt->execute(['role' => $role, 'id' => $userId]);
}

/** Sets a new random temporary password and returns it (shown to the admin once). */
function resetUserPassword(PDO $pdo, int $userId): string
{
    if (getUserById($pdo, $userId) === null) {
        throw new RuleViolation('That account does not exist.');
    }

    // Easy-to-read characters only (no 0/O or 1/l).
    $alphabet = 'ABCDEFGHJKMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789';
    $password = '';
    for ($i = 0; $i < 10; $i++) {
        $password .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    }

    $stmt = $pdo->prepare('UPDATE users SET password_hash = :hash WHERE user_id = :id');
    $stmt->execute(['hash' => password_hash($password, PASSWORD_DEFAULT), 'id' => $userId]);

    return $password;
}

function clearFailedLogins(PDO $pdo): int
{
    return $pdo->exec("DELETE FROM activity_log WHERE action = 'login_failed'");
}
