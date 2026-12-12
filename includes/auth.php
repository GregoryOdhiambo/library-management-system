<?php
// Login, roles and access control.
//   admin     : users, system settings, reports
//   librarian : books, members, borrowing, returns
//   member    : search books, own borrowing records

function currentUser(): ?array
{
    return $_SESSION['user'] ?? null;
}

function isLoggedIn(): bool
{
    return currentUser() !== null;
}

function hasRole(array $roles): bool
{
    $user = currentUser();
    return $user !== null && in_array($user['role'], $roles, true);
}

function isAdmin(): bool
{
    return hasRole(['admin']);
}

function isLibrarian(): bool
{
    return hasRole(['librarian']);
}

// Staff can read member records; only librarians change loans.
function isStaff(): bool
{
    return hasRole(['admin', 'librarian']);
}

function currentMemberId(): int
{
    $user = currentUser();
    return $user !== null && $user['member_id'] !== null ? (int) $user['member_id'] : 0;
}

function roleLabel(string $role): string
{
    $labels = ['admin' => 'Administrator', 'librarian' => 'Librarian', 'member' => 'Library Member'];
    return $labels[$role] ?? $role;
}

// Only allow redirects to a page inside this application.
function safeNext(string $next): string
{
    if (preg_match('/^[a-z0-9\-]+\.php(\?[^\r\n]*)?$/i', $next) !== 1) {
        return 'index.php';
    }
    if (preg_match('/^(login|logout|setup|register)\.php/i', $next) === 1) {
        return 'index.php';
    }
    return $next;
}

function requireLogin(): void
{
    if (isLoggedIn()) {
        return;
    }

    $next = basename($_SERVER['SCRIPT_NAME']);
    if (!empty($_SERVER['QUERY_STRING'])) {
        $next .= '?' . $_SERVER['QUERY_STRING'];
    }

    flash('error', 'Log in to open that page.');
    redirect('login.php?next=' . urlencode($next));
}

function requireRole(array $roles): void
{
    requireLogin();

    if (!hasRole($roles)) {
        flash('error', 'Your account does not have access to that page.');
        redirect(roleHome());
    }
}

function requireLibrarian(): void
{
    requireRole(['librarian']);
}

function requireAdmin(): void
{
    requireRole(['admin']);
}

// Where each role lands after logging in.
function roleHome(): string
{
    if (isAdmin()) {
        return 'reports.php';
    }
    if (isLibrarian()) {
        return 'dashboard.php';
    }
    return isLoggedIn() ? 'member.php' : 'login.php';
}

// Five wrong passwords for the same account from the same computer in 10 minutes.
function tooManyFailedLogins(PDO $pdo, string $login): bool
{
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM activity_log
        WHERE action = 'login_failed'
          AND details = :details
          AND ip_address = :ip
          AND created_at > NOW() - INTERVAL 10 MINUTE
    ");
    $stmt->execute([
        'details' => 'login=' . strtolower($login),
        'ip' => $_SERVER['REMOTE_ADDR'] ?? ''
    ]);

    return (int) $stmt->fetchColumn() >= 5;
}

function findLoginAccount(PDO $pdo, string $login): ?array
{
    // Staff use their username; members use registration number or email.
    $stmt = $pdo->prepare("
        SELECT u.user_id, u.username, u.password_hash, u.role, u.full_name, u.member_id,
               u.is_active, m.member_name, m.status AS member_status
        FROM users AS u
        LEFT JOIN members AS m
            ON m.member_id = u.member_id
        WHERE u.username = :login_username
           OR m.email = :login_email
        LIMIT 1
    ");
    $stmt->execute(['login_username' => $login, 'login_email' => $login]);
    $row = $stmt->fetch();

    // The database collation is case-insensitive, so cit/00001/022 also matches.
    return $row ?: null;
}

function startUserSession(PDO $pdo, array $account): array
{
    // New session id after login prevents session fixation.
    session_regenerate_id(true);

    $_SESSION['user'] = [
        'id' => (int) $account['user_id'],
        'username' => $account['username'],
        'name' => $account['full_name'] ?? $account['member_name'] ?? $account['username'],
        'role' => $account['role'],
        'member_id' => $account['member_id'] !== null ? (int) $account['member_id'] : null
    ];

    $stmt = $pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE user_id = :id');
    $stmt->execute(['id' => $account['user_id']]);

    return $_SESSION['user'];
}

/**
 * Re-reads the logged-in account on every request, so a disabled account
 * or a changed role takes effect immediately, not at the next login.
 */
function refreshSessionUser(PDO $pdo): void
{
    $user = currentUser();
    if ($user === null) {
        return;
    }

    $stmt = $pdo->prepare('
        SELECT u.role, u.is_active, m.status AS member_status
        FROM users AS u
        LEFT JOIN members AS m
            ON m.member_id = u.member_id
        WHERE u.user_id = :id
    ');
    $stmt->execute(['id' => $user['id']]);
    $row = $stmt->fetch();

    $valid = $row
        && (int) $row['is_active'] === 1
        && ($row['role'] !== 'member' || $row['member_status'] === 'approved');

    if (!$valid) {
        $_SESSION = [];
        session_regenerate_id(true);
        flash('error', 'Your account is no longer active. Contact the library.');
        redirect('login.php');
    }

    $_SESSION['user']['role'] = $row['role'];
}
