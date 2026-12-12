<?php

require_once __DIR__ . '/includes/bootstrap.php';
requireLibrarian();

$errors = [];
$title = '';
$isbn = '';
$categoryId = 0;
$newCategory = '';
$copies = 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $title = postString('title');
    $isbn = strtoupper(preg_replace('/[\s\-]/', '', postString('isbn')));
    $categoryId = postInt('category_id');
    $newCategory = postString('new_category');
    $copies = postInt('copies');

    if ($title === '' || strlen($title) > 255) {
        $errors[] = 'Enter the title (up to 255 characters).';
    }
    if ($isbn !== '' && preg_match('/^[0-9]{9}[0-9X]$|^[0-9]{12,13}$/', $isbn) !== 1) {
        $errors[] = 'Enter an ISBN of 10 to 13 digits, or leave it blank.';
    } elseif ($isbn !== '' && isbnExists($pdo, $isbn)) {
        $errors[] = 'A book with this ISBN is already in the catalogue. Add copies to it instead.';
    }
    if ($newCategory === '' && $categoryId <= 0) {
        $errors[] = 'Choose a category or type a new one.';
    }
    if (strlen($newCategory) > 100) {
        $errors[] = 'Category names can be up to 100 characters.';
    }
    if ($copies < 0 || $copies > 20) {
        $errors[] = 'Enter between 0 and 20 copies.';
    }

    if (count($errors) === 0) {
        try {
            $result = addBook($pdo, $title, $isbn, $categoryId, $newCategory, $copies);
            logActivity($pdo, 'book_added', 'book_id=' . $result['book_id'] . '; copies=' . count($result['barcodes']));

            $message = $title . ' added';
            $message .= count($result['barcodes']) > 0
                ? ' with barcodes ' . implode(', ', $result['barcodes']) . '.'
                : ' with no copies yet.';
            flash('success', $message);
            redirect('book.php?id=' . $result['book_id']);
        } catch (RuleViolation $e) {
            $errors[] = $e->getMessage();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $errors[] = 'The book could not be saved. Nothing was changed. Try again.';
        }
    }
}

$categories = getCategories($pdo);

require __DIR__ . '/includes/header.php';
?>

<h2>Add a Book</h2>
<p>Barcodes are created automatically for each copy (BC009, BC010 and so on).</p>

<?php if (count($errors) > 0): ?>
    <ul class="errors">
        <?php foreach ($errors as $error): ?>
            <li><?= e($error) ?></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<form method="post" action="add-book.php">
    <?= csrfField() ?>

    <label>
        Title<br>
        <input type="text" name="title" value="<?= e($title) ?>" maxlength="255" size="50" required>
    </label>

    <label>
        ISBN (optional)<br>
        <input type="text" name="isbn" value="<?= e($isbn) ?>" maxlength="20">
    </label>

    <label>
        Category<br>
        <select name="category_id">
            <option value="">-- Select --</option>
            <?php foreach ($categories as $category): ?>
                <option value="<?= (int) $category['category_id'] ?>" <?= $categoryId === (int) $category['category_id'] ? 'selected' : '' ?>>
                    <?= e($category['category_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>

    <label>
        Or a new category<br>
        <input type="text" name="new_category" value="<?= e($newCategory) ?>" maxlength="100">
    </label>

    <label>
        Number of copies<br>
        <input type="number" name="copies" value="<?= (int) $copies ?>" min="0" max="20">
    </label>

    <button type="submit">Add book</button>
</form>

<?php require __DIR__ . '/includes/footer.php'; ?>
