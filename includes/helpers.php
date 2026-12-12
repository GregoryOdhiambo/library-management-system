<?php
// Helpers for the extended features. Week 3 functions.php is unchanged.

// A library rule was broken (e.g. copy already on loan). The message is safe to show users.
// Database errors (PDOException) are kept separate so their details are never shown.
class RuleViolation extends RuntimeException
{
}

function redirect(string $location): void
{
    header('Location: ' . $location);
    exit;
}

/* ---------- Reading request data safely ---------- */

function getString(string $key): string
{
    $value = $_GET[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function postString(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function getInt(string $key): int
{
    $value = filter_input(INPUT_GET, $key, FILTER_VALIDATE_INT);
    return is_int($value) ? $value : 0;
}

function postInt(string $key): int
{
    $value = filter_input(INPUT_POST, $key, FILTER_VALIDATE_INT);
    return is_int($value) ? $value : 0;
}

/* ---------- Flash messages (Post/Redirect/Get) ---------- */

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function getFlashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

/* ---------- CSRF protection ---------- */

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

function verifyCsrf(): void
{
    $sent = $_POST['csrf_token'] ?? '';
    if (!is_string($sent) || !hash_equals(csrfToken(), $sent)) {
        http_response_code(400);
        exit('This form has expired. Go back, refresh the page and try again.');
    }
}

/* ---------- Money and fines ---------- */

function money(float $amount, array $features): string
{
    return $features['currency'] . ' ' . number_format($amount, 2);
}

function fineFor(int $daysOverdue, array $features): float
{
    return max(0, $daysOverdue) * (float) $features['fine_per_day'];
}

/* ---------- URLs, sorting and pagination ---------- */

function queryUrl(string $base, array $params): string
{
    $params = array_filter($params, function ($value) {
        return $value !== null && $value !== '';
    });

    return $base . (count($params) > 0 ? '?' . http_build_query($params) : '');
}

function sortLink(string $label, string $column, string $sort, string $dir, array $params): string
{
    $newDir = ($sort === $column && $dir === 'asc') ? 'desc' : 'asc';
    $arrow = '';
    if ($sort === $column) {
        $arrow = $dir === 'asc' ? ' ▲' : ' ▼';
    }
    $url = queryUrl('browse.php', array_merge($params, ['sort' => $column, 'dir' => $newDir, 'page' => null]));

    return '<a href="' . e($url) . '">' . e($label) . $arrow . '</a>';
}

function paginationLinks(int $page, int $totalPages, string $base, array $params): string
{
    if ($totalPages <= 1) {
        return '';
    }

    $html = '<nav class="pagination" aria-label="Pages">';
    for ($i = 1; $i <= $totalPages; $i++) {
        if ($i === $page) {
            $html .= '<span class="current" aria-current="page">' . $i . '</span>';
        } else {
            $url = queryUrl($base, array_merge($params, ['page' => $i]));
            $html .= '<a href="' . e($url) . '">' . $i . '</a>';
        }
    }

    return $html . '</nav>';
}

/* ---------- CSV export ---------- */

// Stops spreadsheet formula injection (cells starting with = + - @).
function csvSafe($value): string
{
    $value = (string) $value;
    if ($value !== '' && strpos("=+-@\t\r", $value[0]) !== false) {
        return "'" . $value;
    }
    return $value;
}

/* ---------- Activity log ---------- */

function logActivity(PDO $pdo, string $action, string $details = ''): void
{
    try {
        $stmt = $pdo->prepare('
            INSERT INTO activity_log (user_id, action, details, ip_address)
            VALUES (:user_id, :action, :details, :ip)
        ');
        $stmt->execute([
            'user_id' => $_SESSION['user']['id'] ?? null,
            'action' => $action,
            'details' => substr($details, 0, 255),
            'ip' => $_SERVER['REMOTE_ADDR'] ?? null
        ]);
    } catch (PDOException $e) {
        error_log('Activity log failed: ' . $e->getMessage());
    }
}
