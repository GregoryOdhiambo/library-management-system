USE cit417_library;

INSERT INTO categories (category_name)
VALUES
    ('Database Systems'),
    ('Web Development'),
    ('Networking');

INSERT INTO books (category_id, title, isbn)
VALUES
    (1, 'Fundamentals of Database Systems', '978000000001'),
    (1, 'Database Design Principles', '978000000002'),
    (2, 'Modern Web Development', '978000000003'),
    (2, 'Server-Side Programming', '978000000004'),
    (3, 'Computer Networks', '978000000005'),
    (3, 'Network Administration', '978000000006'),
    (2, 'Future Web Systems', '978000000007');

INSERT INTO book_copies (book_id, barcode)
VALUES
    (1, 'BC001'),
    (1, 'BC002'),
    (2, 'BC003'),
    (3, 'BC004'),
    (3, 'BC005'),
    (4, 'BC006'),
    (5, 'BC007'),
    (6, 'BC008');

INSERT INTO members (member_name, email)
VALUES
    ('Amina Otieno', 'amina@example.test'),
    ('Brian Kiptoo', 'brian@example.test'),
    ('Carol Wanjiku', 'carol@example.test');

INSERT INTO loans (member_id, copy_id, loaned_at, due_at, returned_at)
VALUES
    (1, 1, '2026-09-01 09:00:00', '2026-09-15 17:00:00', '2026-09-12 10:00:00'),
    (2, 4, '2026-09-10 11:00:00', '2026-09-24 17:00:00', NULL);
