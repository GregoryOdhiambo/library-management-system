<?php

$config = require __DIR__ . '/config/app.php';
$pdo = require __DIR__ . '/config/database.php';

require __DIR__ . '/includes/functions.php';
require __DIR__ . '/repositories/BookRepository.php';

$categoryId = filter_input(
    INPUT_GET,
    'category',
    FILTER_VALIDATE_INT
);

if ($categoryId !== false && $categoryId !== null && $categoryId > 0) {
    $books = getBooksByCategory($pdo, $categoryId);
} else {
    $categoryId = null;
    $books = getAllBooks($pdo);
}

$categories = getCategories($pdo);

logMessage(
    'Database catalogue viewed; category_id=' .
    ($categoryId ?? 'ALL')
);

require __DIR__ . '/includes/header.php';
?>

<h2>Database-Backed Book Catalogue</h2>

<p>
    Filter:
    <a href="catalogue.php">All Books</a>

    <?php foreach ($categories as $category): ?>
        |
        <a href="catalogue.php?category=<?= (int) $category['category_id'] ?>">
            <?= e($category['category_name']) ?>
        </a>
    <?php endforeach; ?>
</p>

<?php if (count($books) === 0): ?>

    <p>No books were found.</p>

<?php else: ?>

    <table border="1" cellpadding="8">
        <thead>
            <tr>
                <th>Title</th>
                <th>ISBN</th>
                <th>Category</th>
                <th>Copies</th>
            </tr>
        </thead>
        <tbody>

        <?php foreach ($books as $book): ?>
            <tr>
                <td><?= e($book['title']) ?></td>
                <td><?= e($book['isbn']) ?></td>
                <td><?= e($book['category_name']) ?></td>
                <td><?= (int) $book['copy_count'] ?></td>
            </tr>
        <?php endforeach; ?>

        </tbody>
    </table>

<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
