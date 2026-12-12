<?php
// One-time setup: creates the test accounts with password_hash().
// DELETE THIS FILE after running it once.

require_once __DIR__ . '/includes/bootstrap.php';

$staffAccounts = [
    ['username' => 'admin', 'password' => 'Admin@123', 'role' => 'admin', 'full_name' => 'System Administrator'],
    ['username' => 'librarian', 'password' => 'Librarian@123', 'role' => 'librarian', 'full_name' => 'Joyce Akinyi'],
    ['username' => 'librarian2', 'password' => 'Librarian@123', 'role' => 'librarian', 'full_name' => 'Peter Otieno']
];
$memberPassword = 'Member@123';

try {
    $existing = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    $members = $pdo->query('
        SELECT member_id, registration_number, member_name, email, status
        FROM members
        WHERE registration_number IS NOT NULL
        ORDER BY member_id
    ')->fetchAll();
} catch (PDOException $e) {
    error_log($e->getMessage());
    exit('The new tables are missing. Import schema.sql, seed.sql and extensions.sql, then reload this page.');
}

$created = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $existing === 0) {
    verifyCsrf();

    $stmt = $pdo->prepare('
        INSERT INTO users (username, password_hash, role, full_name, member_id)
        VALUES (:username, :password_hash, :role, :full_name, :member_id)
    ');

    $pdo->beginTransaction();
    try {
        foreach ($staffAccounts as $account) {
            $stmt->execute([
                'username' => $account['username'],
                'password_hash' => password_hash($account['password'], PASSWORD_DEFAULT),
                'role' => $account['role'],
                'full_name' => $account['full_name'],
                'member_id' => null
            ]);
        }
        foreach ($members as $member) {
            $stmt->execute([
                'username' => $member['registration_number'],
                'password_hash' => password_hash($memberPassword, PASSWORD_DEFAULT),
                'role' => 'member',
                'full_name' => null,
                'member_id' => $member['member_id']
            ]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        error_log($e->getMessage());
        exit('Setup failed. Import schema.sql, seed.sql and extensions.sql again, then reload this page.');
    }

    logActivity($pdo, 'setup', 'Test accounts created');
    $created = true;
}

$minimalLayout = true;
require __DIR__ . '/includes/header.php';
?>

<h2>Create test accounts</h2>

<?php if ($created): ?>
    <p class="flash">Accounts created. Write these down, <strong>delete setup.php</strong>, then <a href="login.php">log in</a>.</p>
<?php elseif ($existing > 0): ?>
    <p>Accounts already exist. Delete setup.php from the project.</p>
<?php else: ?>
    <form method="post">
        <?= csrfField() ?>
        <button type="submit">Create test accounts</button>
    </form>
<?php endif; ?>

<?php if ($existing === 0 || $created): ?>
    <div class="table-wrap">
    <table>
        <thead><tr><th>Log in with</th><th>Password</th><th>Who</th></tr></thead>
        <tbody>
            <?php foreach ($staffAccounts as $account): ?>
                <tr>
                    <td><?= e($account['username']) ?></td>
                    <td><?= e($account['password']) ?></td>
                    <td><?= e($account['full_name']) ?>, <?= e(roleLabel($account['role'])) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php foreach ($members as $member): ?>
                <tr>
                    <td><?= e($member['registration_number']) ?></td>
                    <td><?= e($memberPassword) ?></td>
                    <td><?= e($member['member_name']) ?>, member<?= $member['status'] === 'pending' ? ' (awaiting approval)' : '' ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
