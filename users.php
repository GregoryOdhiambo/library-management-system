<?php

require_once __DIR__ . '/includes/bootstrap.php';
requireAdmin();

$errors = [];
$form = ['full_name' => '', 'username' => '', 'role' => 'librarian'];
$tempPassword = null;
$tempPasswordFor = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = postString('action');
    $userId = postInt('user_id');

    try {
        if ($action === 'create') {
            $form['full_name'] = postString('full_name');
            $form['username'] = strtolower(postString('username'));
            $form['role'] = postString('role');
            $password = $_POST['password'] ?? '';
            $password = is_string($password) ? $password : '';

            if ($form['full_name'] === '' || strlen($form['full_name']) > 150) {
                $errors[] = 'Enter the full name (up to 150 characters).';
            }
            if (preg_match('/^[a-z][a-z0-9._]{2,29}$/', $form['username']) !== 1) {
                $errors[] = 'Usernames are 3 to 30 characters: letters, digits, dot or underscore, starting with a letter.';
            }
            if (!in_array($form['role'], ['admin', 'librarian'], true)) {
                $errors[] = 'Choose Administrator or Librarian.';
            }
            if (strlen($password) < 8) {
                $errors[] = 'The starting password must be at least 8 characters.';
            }

            if (count($errors) === 0) {
                $newId = createStaffUser($pdo, $form['full_name'], $form['username'], $form['role'], $password);
                logActivity($pdo, 'user_created', 'user_id=' . $newId . '; role=' . $form['role']);
                flash('success', roleLabel($form['role']) . ' account "' . $form['username'] . '" created.');
                redirect('users.php');
            }
        } elseif ($action === 'disable' || $action === 'enable') {
            setUserActive($pdo, $userId, $action === 'enable');
            logActivity($pdo, 'user_' . $action . 'd', 'user_id=' . $userId);
            flash('success', 'Account ' . $action . 'd.');
            redirect('users.php');
        } elseif ($action === 'role') {
            $role = postString('role');
            if (!in_array($role, ['admin', 'librarian'], true)) {
                throw new RuleViolation('Choose Administrator or Librarian.');
            }
            changeStaffRole($pdo, $userId, $role);
            logActivity($pdo, 'user_role_changed', 'user_id=' . $userId . '; role=' . $role);
            flash('success', 'Role changed to ' . roleLabel($role) . '.');
            redirect('users.php');
        } elseif ($action === 'reset') {
            $user = getUserById($pdo, $userId);
            $tempPassword = resetUserPassword($pdo, $userId);
            $tempPasswordFor = $user['username'];
            logActivity($pdo, 'password_reset', 'user_id=' . $userId);
            // Shown once on this page (not stored in a flash message or log).
        } elseif ($action === 'clear_lockouts') {
            $cleared = clearFailedLogins($pdo);
            logActivity($pdo, 'lockouts_cleared', 'rows=' . $cleared);
            flash('success', 'Failed-login lockouts cleared.');
            redirect('users.php');
        }
    } catch (RuleViolation $e) {
        $errors[] = $e->getMessage();
    } catch (PDOException $e) {
        error_log($e->getMessage());
        $errors[] = 'The change could not be saved. Try again.';
    }
}

$filter = getString('role');
if (!in_array($filter, ['admin', 'librarian', 'member', 'all'], true)) {
    $filter = 'all';
}
$users = getAllUsers($pdo, $filter);
$myId = (int) currentUser()['id'];

require __DIR__ . '/includes/header.php';
?>

<h2>Users</h2>

<?php if (count($errors) > 0): ?>
    <ul class="errors">
        <?php foreach ($errors as $error): ?>
            <li><?= e($error) ?></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<?php if ($tempPassword !== null): ?>
    <p class="flash">
        New temporary password for <strong><?= e($tempPasswordFor) ?></strong>:
        <code><?= e($tempPassword) ?></code>. Give it to the user now; it will not be shown again.
    </p>
<?php endif; ?>

<p>
    Show:
    <?php foreach (['all' => 'All', 'admin' => 'Administrators', 'librarian' => 'Librarians', 'member' => 'Members'] as $value => $label): ?>
        <?php if ($value === $filter): ?>
            <strong><?= e($label) ?></strong>
        <?php else: ?>
            <a href="users.php?role=<?= e($value) ?>"><?= e($label) ?></a>
        <?php endif; ?>
    <?php endforeach; ?>
    &middot; <a href="export.php?type=members">Download members CSV</a>
</p>

<div class="table-wrap">
<table>
    <thead>
        <tr><th>Username</th><th>Name</th><th>Role</th><th>Reg. No.</th><th>Status</th><th>Last login</th><th>Actions</th></tr>
    </thead>
    <tbody>
    <?php foreach ($users as $user): ?>
        <?php $isSelf = (int) $user['user_id'] === $myId; ?>
        <tr>
            <td><?= e($user['username']) ?><?= $isSelf ? ' (you)' : '' ?></td>
            <td><?= e($user['full_name'] ?? $user['member_name']) ?></td>
            <td><?= e(roleLabel($user['role'])) ?></td>
            <td><?= e($user['registration_number'] ?? '') ?></td>
            <td>
                <?php if ((int) $user['is_active'] !== 1): ?>
                    <span class="badge badge-late">Disabled</span>
                <?php elseif ($user['role'] === 'member' && $user['member_status'] !== 'approved'): ?>
                    <span class="badge badge-muted"><?= $user['member_status'] === 'pending' ? 'Awaiting approval' : 'Rejected' ?></span>
                <?php else: ?>
                    <span class="badge badge-ok">Active</span>
                <?php endif; ?>
            </td>
            <td><?= e($user['last_login_at'] !== null ? substr($user['last_login_at'], 0, 16) : 'Never') ?></td>
            <td>
                <?php if (!$isSelf): ?>
                    <form method="post" action="users.php" class="inline">
                        <?= csrfField() ?>
                        <input type="hidden" name="user_id" value="<?= (int) $user['user_id'] ?>">
                        <?php if ((int) $user['is_active'] === 1): ?>
                            <button type="submit" name="action" value="disable" class="secondary">Disable</button>
                        <?php else: ?>
                            <button type="submit" name="action" value="enable" class="secondary">Enable</button>
                        <?php endif; ?>
                        <button type="submit" name="action" value="reset" class="secondary">Reset password</button>
                    </form>
                    <?php if ($user['role'] !== 'member'): ?>
                        <form method="post" action="users.php" class="inline">
                            <?= csrfField() ?>
                            <input type="hidden" name="user_id" value="<?= (int) $user['user_id'] ?>">
                            <input type="hidden" name="action" value="role">
                            <?php $otherRole = $user['role'] === 'admin' ? 'librarian' : 'admin'; ?>
                            <button type="submit" name="role" value="<?= $otherRole ?>" class="secondary">Make <?= e(roleLabel($otherRole)) ?></button>
                        </form>
                    <?php else: ?>
                        <a href="member.php?id=<?= (int) $user['member_id'] ?>">Borrowing record</a>
                    <?php endif; ?>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>

<h3>Add a staff account</h3>
<p class="muted">Members create their own accounts on the registration page.</p>

<form method="post" action="users.php">
    <?= csrfField() ?>
    <input type="hidden" name="action" value="create">

    <label>
        Full name<br>
        <input type="text" name="full_name" value="<?= e($form['full_name']) ?>" maxlength="150" required>
    </label>

    <label>
        Username<br>
        <input type="text" name="username" value="<?= e($form['username']) ?>" maxlength="30" required>
    </label>

    <label>
        Role<br>
        <select name="role">
            <option value="librarian" <?= $form['role'] === 'librarian' ? 'selected' : '' ?>>Librarian</option>
            <option value="admin" <?= $form['role'] === 'admin' ? 'selected' : '' ?>>Administrator</option>
        </select>
    </label>

    <label>
        Starting password (at least 8 characters)<br>
        <input type="password" name="password" minlength="8" autocomplete="new-password" required>
    </label>

    <button type="submit">Create account</button>
</form>

<h3>Locked-out accounts</h3>
<p class="muted">After 5 wrong passwords an account is locked for 10 minutes. You can lift every lockout now.</p>
<form method="post" action="users.php">
    <?= csrfField() ?>
    <input type="hidden" name="action" value="clear_lockouts">
    <button type="submit" class="secondary">Clear failed-login lockouts</button>
</form>

<?php require __DIR__ . '/includes/footer.php'; ?>
