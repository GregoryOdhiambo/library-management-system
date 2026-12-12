<?php

require_once __DIR__ . '/includes/bootstrap.php';

$search = getString('q');
if (strlen($search) > 100) {
    $search = substr($search, 0, 100);
}

$categoryId = getInt('category');
$categoryId = $categoryId > 0 ? $categoryId : null;

$sort = getString('sort');
if (!array_key_exists($sort, catalogueSortColumns())) {
    $sort = 'title';
}
$dir = getString('dir') === 'desc' ? 'desc' : 'asc';

$pageSize = (int) $features['page_size'];
$total = countCatalogue($pdo, $search, $categoryId);
$totalPages = max(1, (int) ceil($total / $pageSize));
$page = min(max(1, getInt('page')), $totalPages);

$books = searchCatalogue($pdo, $search, $categoryId, $sort, $dir, $pageSize, ($page - 1) * $pageSize);
$categories = getCategories($pdo);

$params = ['q' => $search, 'category' => $categoryId, 'sort' => $sort, 'dir' => $dir];

logMessage('Browse viewed; q=' . $search . '; category_id=' . ($categoryId ?? 'ALL') . '; page=' . $page);

require __DIR__ . '/includes/header.php';
?>

<h2>Search &amp; Browse</h2>

<form method="get" action="browse.php" class="filters" role="search">
    <label>
        Title or ISBN<br>
        <input type="search" name="q" value="<?= e($search) ?>" maxlength="100">
    </label>

    <label>
        Category<br>
        <select name="category">
            <option value="">All categories</option>
            <?php foreach ($categories as $category): ?>
                <option value="<?= (int) $category['category_id'] ?>"
                    <?= $categoryId === (int) $category['category_id'] ? 'selected' : '' ?>>
                    <?= e($category['category_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>

    <input type="hidden" name="sort" value="<?= e($sort) ?>">
    <input type="hidden" name="dir" value="<?= e($dir) ?>">
    <button type="submit">Search</button>
    <a href="browse.php">Clear</a>
</form>

<p>
    <?= $total ?> <?= $total === 1 ? 'title' : 'titles' ?> found.
    <a href="<?= e(queryUrl('export.php', ['type' => 'catalogue', 'q' => $search, 'category' => $categoryId])) ?>">Download as CSV</a>
</p>

<?php if (count($books) === 0): ?>

    <p>No titles match your search. Try fewer words, or <a href="request-book.php">request it</a>.</p>

<?php else: ?>

    <div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th><?= sortLink('Title', 'title', $sort, $dir, $params) ?></th>
                <th>ISBN</th>
                <th><?= sortLink('Category', 'category', $sort, $dir, $params) ?></th>
                <th class="num"><?= sortLink('Copies', 'copies', $sort, $dir, $params) ?></th>
                <th><?= sortLink('On the shelf', 'available', $sort, $dir, $params) ?></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($books as $book): ?>
            <?php
            $copies = (int) $book['copy_count'];
            $available = (int) $book['available_count'];
            ?>
            <tr>
                <td><a href="book.php?id=<?= (int) $book['book_id'] ?>"><?= e($book['title']) ?></a></td>
                <td><?= e($book['isbn']) ?></td>
                <td><?= e($book['category_name']) ?></td>
                <td class="num"><?= $copies ?></td>
                <td>
                    <?php if ($copies === 0): ?>
                        <span class="badge badge-muted">No copies yet</span>
                    <?php elseif ($available === 0): ?>
                        <span class="badge badge-late">All on loan</span>
                    <?php else: ?>
                        <span class="badge badge-ok"><?= $available ?> of <?= $copies ?> available</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>

    <?= paginationLinks($page, $totalPages, 'browse.php', $params) ?>

<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
