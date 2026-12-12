<?php

function getAllBooks(PDO $pdo): array
{
    $sql = "
        SELECT
            b.book_id,
            b.title,
            b.isbn,
            c.category_name,
            COUNT(bc.copy_id) AS copy_count
        FROM books AS b
        JOIN categories AS c
            ON b.category_id = c.category_id
        LEFT JOIN book_copies AS bc
            ON b.book_id = bc.book_id
        GROUP BY
            b.book_id,
            b.title,
            b.isbn,
            c.category_name
        ORDER BY b.title
    ";

    $stmt = $pdo->query($sql);

    return $stmt->fetchAll();
}

function getBooksByCategory(PDO $pdo, int $categoryId): array
{
    $sql = "
        SELECT
            b.book_id,
            b.title,
            b.isbn,
            c.category_name,
            COUNT(bc.copy_id) AS copy_count
        FROM books AS b
        JOIN categories AS c
            ON b.category_id = c.category_id
        LEFT JOIN book_copies AS bc
            ON b.book_id = bc.book_id
        WHERE b.category_id = :category_id
        GROUP BY
            b.book_id,
            b.title,
            b.isbn,
            c.category_name
        ORDER BY b.title
    ";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        'category_id' => $categoryId
    ]);

    return $stmt->fetchAll();
}

function getCategories(PDO $pdo): array
{
    $sql = "
        SELECT category_id, category_name
        FROM categories
        ORDER BY category_name
    ";

    return $pdo->query($sql)->fetchAll();
}
