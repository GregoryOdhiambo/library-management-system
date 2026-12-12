<?php
// Shared table for dashboard.php and registrations.php.
// Expects $registrationRows and $registrationBack.
?>
<?php if (count($registrationRows) === 0): ?>
    <p>No registrations to show.</p>
<?php else: ?>
    <div class="table-wrap">
    <table>
        <thead>
            <tr><th>Reg. No.</th><th>Name</th><th>Email</th><th>Registered</th><th>Status</th><th>Action</th></tr>
        </thead>
        <tbody>
        <?php foreach ($registrationRows as $row): ?>
            <tr>
                <td><?= e($row['registration_number']) ?></td>
                <td><?= e($row['member_name']) ?></td>
                <td><?= e($row['email']) ?></td>
                <td><?= e(substr($row['registered_at'], 0, 16)) ?></td>
                <td><?= $row['status'] === 'pending' ? 'Waiting' : e(ucfirst($row['status'])) ?></td>
                <td>
                    <?php if ($row['status'] === 'pending'): ?>
                        <form method="post" action="registrations.php" class="inline">
                            <?= csrfField() ?>
                            <input type="hidden" name="member_id" value="<?= (int) $row['member_id'] ?>">
                            <input type="hidden" name="back" value="<?= e($registrationBack) ?>">
                            <button type="submit" name="decision" value="approved">Approve</button>
                            <button type="submit" name="decision" value="rejected" class="secondary">Reject</button>
                        </form>
                    <?php elseif ($row['status'] === 'approved'): ?>
                        <a href="member.php?id=<?= (int) $row['member_id'] ?>">View member</a>
                    <?php else: ?>
                        <?= e(substr((string) $row['decided_at'], 0, 16)) ?>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
<?php endif; ?>
