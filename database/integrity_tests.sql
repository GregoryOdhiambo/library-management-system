-- Week 2 Step E: integrity tests.
-- Run ONE AT A TIME. Each is EXPECTED TO FAIL. Record the error in README.txt.
USE cit417_library;

-- 8.1 Duplicate barcode (UNIQUE violation)
INSERT INTO book_copies (book_id, barcode) VALUES (2, 'BC001');

-- 8.2 Orphan book copy (FOREIGN KEY violation)
INSERT INTO book_copies (book_id, barcode) VALUES (9999, 'BC999');

-- 8.3 Missing required title (NOT NULL violation)
INSERT INTO books (category_id, title, isbn) VALUES (1, NULL, '978000009999');

-- Afterwards, confirm nothing invalid was saved:
SELECT * FROM book_copies WHERE barcode = 'BC999' OR (book_id = 2 AND barcode = 'BC001');
SELECT * FROM books WHERE isbn = '978000009999';
