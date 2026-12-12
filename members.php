<?php

require_once __DIR__ . '/includes/bootstrap.php';
requireLibrarian();

$members = getMembersWithStats($pdo);

require __DIR__ . '/includes/header.php';
?>

<h2>Members</h2>
<p><a href="registrations.php">Registrations waiting for approval</a></p>

<div class="table-wrap">
<table>
    <thead>
        <tr><th>Reg. No.</th><th>Name</th><th>Email</th><th class="num">On loan</th><th class="num">Overdue</th><th class="num">Loans ever</th><th>Action</th></tr>
    </thead>
    <tbody>
    <?php foreach ($members as $member): ?>
        <tr>
            <td><?= e($member['registration_number']) ?></td>
            <td><a href="member.php?id=<?= (int) $member['member_id'] ?>"><?= e($member['member_name']) ?></a></td>
            <td><?= e($member['email']) ?></td>
            <td class="num"><?= (int) $member['active_loans'] ?></td>
            <td class="num">
                <?php if ((int) $member['overdue_loans'] > 0): ?>
                    <span class="badge badge-late"><?= (int) $member['overdue_loans'] ?></span>
                <?php else: ?>
                    0
                <?php endif; ?>
            </td>
            <td class="num"><?= (int) $member['total_loans'] ?></td>
            <td><a href="borrow.php?member_id=<?= (int) $member['member_id'] ?>">Lend a book</a></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
