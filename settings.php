<?php

require_once __DIR__ . '/includes/bootstrap.php';
requireAdmin();

$errors = [];
$values = [
    'app_name' => $config['app_name'],
    'loan_days' => (int) $features['loan_days'],
    'max_active_loans' => (int) $features['max_active_loans'],
    'fine_per_day' => (int) $features['fine_per_day'],
    'currency' => $features['currency'],
    'page_size' => (int) $features['page_size']
];

// field => [label, min, max]
$numberRules = [
    'loan_days' => ['Loan period (days)', 1, 90],
    'max_active_loans' => ['Books a member may hold at once', 1, 20],
    'fine_per_day' => ['Fine per day late', 0, 10000],
    'page_size' => ['Rows per page on Search & Browse', 5, 50]
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $values['app_name'] = postString('app_name');
    $values['currency'] = postString('currency');

    if ($values['app_name'] === '' || strlen($values['app_name']) > 100) {
        $errors[] = 'Enter a system name of up to 100 characters.';
    }
    if ($values['currency'] === '' || strlen($values['currency']) > 10) {
        $errors[] = 'Enter a currency label of up to 10 characters, e.g. KSh.';
    }

    foreach ($numberRules as $key => [$label, $min, $max]) {
        $raw = filter_input(INPUT_POST, $key, FILTER_VALIDATE_INT);
        if (!is_int($raw) || $raw < $min || $raw > $max) {
            $errors[] = $label . ' must be a whole number from ' . $min . ' to ' . $max . '.';
        } else {
            $values[$key] = $raw;
        }
    }

    if (count($errors) === 0) {
        try {
            saveSettings($pdo, $values);
            logActivity($pdo, 'settings_changed', 'loan_days=' . $values['loan_days'] . '; fine=' . $values['fine_per_day']);
            flash('success', 'Settings saved.');
            redirect('settings.php');
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $errors[] = 'Settings could not be saved. Try again.';
        }
    }
}

require __DIR__ . '/includes/header.php';
?>

<h2>System Settings</h2>

<?php if (count($errors) > 0): ?>
    <ul class="errors">
        <?php foreach ($errors as $error): ?>
            <li><?= e($error) ?></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<form method="post" action="settings.php">
    <?= csrfField() ?>

    <label>
        System name<br>
        <input type="text" name="app_name" value="<?= e($values['app_name']) ?>" maxlength="100" size="40" required>
    </label>

    <?php foreach ($numberRules as $key => [$label, $min, $max]): ?>
        <label>
            <?= e($label) ?><br>
            <input type="number" name="<?= e($key) ?>" value="<?= (int) $values[$key] ?>" min="<?= $min ?>" max="<?= $max ?>" required>
        </label>
    <?php endforeach; ?>

    <label>
        Currency label<br>
        <input type="text" name="currency" value="<?= e($values['currency']) ?>" maxlength="10" required>
    </label>

    <button type="submit">Save settings</button>
</form>

<p class="muted">New loan rules apply to new loans. Fines on current loans are recalculated with the new daily rate.</p>

<?php require __DIR__ . '/includes/footer.php'; ?>
