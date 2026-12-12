<?php

require_once __DIR__ . '/includes/bootstrap.php';
requireLibrarian();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $requestId = postInt('request_id');
    $decision = postString('decision');

    if (!in_array($decision, ['approved', 'rejected'], true)) {
        flash('error', 'Choose approve or reject.');
    } elseif (decideRequest($pdo, $requestId, $decision)) {
        logActivity($pdo, 'request_' . $decision, 'request_id=' . $requestId);
        flash('success', 'Request ' . $decision . '.');
    } else {
        flash('error', 'That request has already been decided.');
    }

    redirect('requests.php');
}

$status = getString('status');
if (!in_array($status, ['pending', 'approved', 'rejected', 'all'], true)) {
    $status = 'pending';
}
$requests = getRequests($pdo, $status);

require __DIR__ . '/includes/header.php';
?>

<h2>Title Requests</h2>

<p>
    Show:
    <?php foreach (['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All'] as $value => $label): ?>
        <?php if ($value === $status): ?>
            <strong><?= e($label) ?></strong>
        <?php else: ?>
            <a href="requests.php?status=<?= e($value) ?>"><?= e($label) ?></a>
        <?php endif; ?>
    <?php endforeach; ?>
</p>

<?php if (count($requests) === 0): ?>
    <p>No <?= $status === 'all' ? '' : e($status) ?> requests.</p>
<?php else: ?>
    <div class="table-wrap">
    <table>
        <thead>
            <tr><th>Received</th><th>Name</th><th>Email</th><th>Title</th><th>Status</th><th>Action</th></tr>
        </thead>
        <tbody>
        <?php foreach ($requests as $request): ?>
            <tr>
                <td><?= e(substr($request['created_at'], 0, 16)) ?></td>
                <td><?= e($request['member_name']) ?></td>
                <td><?= e($request['email']) ?></td>
                <td><a href="book.php?id=<?= (int) $request['book_id'] ?>"><?= e($request['title']) ?></a></td>
                <td><?= e(ucfirst($request['status'])) ?></td>
                <td>
                    <?php if ($request['status'] === 'pending'): ?>
                        <form method="post" action="requests.php" class="inline">
                            <?= csrfField() ?>
                            <input type="hidden" name="request_id" value="<?= (int) $request['request_id'] ?>">
                            <button type="submit" name="decision" value="approved">Approve</button>
                            <button type="submit" name="decision" value="rejected" class="secondary">Reject</button>
                        </form>
                    <?php else: ?>
                        <?= e(substr((string) $request['decided_at'], 0, 16)) ?>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
