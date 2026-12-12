<?php

require_once __DIR__ . '/includes/bootstrap.php';
requireAdmin();

$entries = getRecentActivity($pdo, 100);

require __DIR__ . '/includes/header.php';
?>

<h2>Activity Log</h2>
<p>The latest 100 actions: logins, failed logins, loans, returns, reservations, requests and exports.</p>

<?php if (count($entries) === 0): ?>
    <p>Nothing logged yet.</p>
<?php else: ?>
    <div class="table-wrap">
    <table>
        <thead><tr><th>When</th><th>User</th><th>Action</th><th>Details</th><th>IP address</th></tr></thead>
        <tbody>
        <?php foreach ($entries as $entry): ?>
            <tr>
                <td><?= e($entry['created_at']) ?></td>
                <td><?= e($entry['username'] ?? 'visitor') ?></td>
                <td>
                    <?php if ($entry['action'] === 'login_failed'): ?>
                        <span class="badge badge-late">login_failed</span>
                    <?php else: ?>
                        <?= e($entry['action']) ?>
                    <?php endif; ?>
                </td>
                <td><?= e($entry['details']) ?></td>
                <td><?= e($entry['ip_address']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
