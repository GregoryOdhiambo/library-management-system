-- Week 2 Step D: verification queries
USE cit417_library;

-- 7.1 Books and categories
SELECT
    b.book_id,
    b.title,
    c.category_name
FROM books AS b
JOIN categories AS c
    ON b.category_id = c.category_id
ORDER BY b.title;

-- 7.2 Count copies, including zero-copy books
SELECT
    b.book_id,
    b.title,
    COUNT(bc.copy_id) AS copy_count
FROM books AS b
LEFT JOIN book_copies AS bc
    ON b.book_id = bc.book_id
GROUP BY b.book_id, b.title
ORDER BY b.title;

-- 7.3 Trace a loan across four tables
SELECT
    m.member_name,
    b.title,
    bc.barcode,
    l.loaned_at,
    l.due_at,
    l.returned_at
FROM loans AS l
JOIN members AS m
    ON l.member_id = m.member_id
JOIN book_copies AS bc
    ON l.copy_id = bc.copy_id
JOIN books AS b
    ON bc.book_id = b.book_id
ORDER BY l.loaned_at;

-- Week 4 Step A: confirm the database
SELECT COUNT(*) AS books FROM books;
SELECT COUNT(*) AS copies FROM book_copies;
SELECT COUNT(*) AS members FROM members;
