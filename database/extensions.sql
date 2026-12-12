-- ===================================================================
-- CIT 417 LMS - Extended features
-- Run AFTER schema.sql and seed.sql.
-- To reset everything, run schema.sql, seed.sql and this file again.
-- ===================================================================
USE cit417_library;

-- Member self-registration: registration number + approval status
ALTER TABLE members
    ADD COLUMN registration_number VARCHAR(30) NULL UNIQUE AFTER member_id,
    ADD COLUMN status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'approved' AFTER email,
    ADD COLUMN registered_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER status,
    ADD COLUMN decided_at DATETIME NULL AFTER registered_at;

-- Synthetic registration numbers for the Week 2 seed members
UPDATE members SET registration_number = 'CIT/00001/022' WHERE member_id = 1;
UPDATE members SET registration_number = 'CIT/00002/022' WHERE member_id = 2;
UPDATE members SET registration_number = 'CIT/00003/022' WHERE member_id = 3;

-- More synthetic test members
INSERT INTO members (registration_number, member_name, email, status)
VALUES
    ('CIT/00004/022', 'Faith Njeri', 'faith@example.test', 'approved'),
    ('CIT/00014/023', 'Daniel Mwangi', 'daniel@example.test', 'pending'),
    ('CIT/00015/023', 'Esther Achieng', 'esther@example.test', 'pending');

-- Login accounts.
--   admin     : manages users, system settings and reports
--   librarian : manages books, members, borrowing and returns
--   member    : searches books and views own borrowing records
CREATE TABLE users (
    user_id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'librarian', 'member') NOT NULL,
    full_name VARCHAR(150) NULL,
    member_id INT NULL UNIQUE,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_login_at DATETIME NULL,
    CONSTRAINT fk_user_member
        FOREIGN KEY (member_id)
        REFERENCES members(member_id),
    CONSTRAINT chk_user_role_member
        CHECK (
            (role = 'member' AND member_id IS NOT NULL)
            OR (role IN ('admin', 'librarian') AND member_id IS NULL)
        )
);

-- System settings, editable by the administrator
CREATE TABLE settings (
    setting_key VARCHAR(50) PRIMARY KEY,
    setting_value VARCHAR(255) NOT NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

INSERT INTO settings (setting_key, setting_value)
VALUES
    ('app_name', 'MSU Library Management System'),
    ('loan_days', '14'),
    ('max_active_loans', '3'),
    ('fine_per_day', '10'),
    ('currency', 'KSh'),
    ('page_size', '5');

-- Waiting list for titles whose copies are all on loan
CREATE TABLE reservations (
    reservation_id INT PRIMARY KEY AUTO_INCREMENT,
    member_id INT NOT NULL,
    book_id INT NOT NULL,
    status ENUM('waiting', 'fulfilled', 'cancelled') NOT NULL DEFAULT 'waiting',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL,
    CONSTRAINT fk_reservation_member
        FOREIGN KEY (member_id)
        REFERENCES members(member_id),
    CONSTRAINT fk_reservation_book
        FOREIGN KEY (book_id)
        REFERENCES books(book_id),
    INDEX idx_reservation_queue (book_id, status, created_at)
);

-- Saved version of the Week 3 "Request a Book" form
CREATE TABLE book_requests (
    request_id INT PRIMARY KEY AUTO_INCREMENT,
    member_name VARCHAR(150) NOT NULL,
    email VARCHAR(255) NOT NULL,
    book_id INT NOT NULL,
    status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    decided_at DATETIME NULL,
    CONSTRAINT fk_request_book
        FOREIGN KEY (book_id)
        REFERENCES books(book_id)
);

-- Audit trail of who did what
CREATE TABLE activity_log (
    log_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NULL,
    action VARCHAR(50) NOT NULL,
    details VARCHAR(255) NOT NULL DEFAULT '',
    ip_address VARCHAR(45) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_activity_user
        FOREIGN KEY (user_id)
        REFERENCES users(user_id)
        ON DELETE SET NULL,
    INDEX idx_activity_action (action, created_at)
);

-- Speed up "is this copy on loan?" and overdue lookups
CREATE INDEX idx_loans_copy_active ON loans (copy_id, returned_at);
CREATE INDEX idx_loans_due ON loans (returned_at, due_at);

-- -------------------------------------------------------------------
-- Extra synthetic demo data
-- (login accounts are created by setup.php, because passwords
--  must be hashed with PHP's password_hash())
-- Members log in with their registration number or email.
-- -------------------------------------------------------------------

-- Carol: overdue loan of Computer Networks (BC007)
INSERT INTO loans (member_id, copy_id, loaned_at, due_at, returned_at)
VALUES (3, 7, NOW() - INTERVAL 20 DAY, NOW() - INTERVAL 6 DAY, NULL);

-- Amina: has the only copy of Database Design Principles (BC003)
INSERT INTO loans (member_id, copy_id, loaned_at, due_at, returned_at)
VALUES (1, 3, NOW() - INTERVAL 3 DAY, NOW() + INTERVAL 11 DAY, NULL);

-- Past loans (history and most-borrowed statistics)
INSERT INTO loans (member_id, copy_id, loaned_at, due_at, returned_at)
VALUES
    (3, 6, '2026-08-01 10:00:00', '2026-08-15 17:00:00', '2026-08-20 09:00:00'),
    (2, 1, '2026-10-01 09:30:00', '2026-10-15 17:00:00', '2026-10-14 12:00:00'),
    (1, 5, '2026-11-02 14:00:00', '2026-11-16 17:00:00', '2026-11-15 16:00:00');

-- Brian is waiting for Database Design Principles
INSERT INTO reservations (member_id, book_id, status, created_at)
VALUES (2, 2, 'waiting', NOW() - INTERVAL 1 DAY);

INSERT INTO book_requests (member_name, email, book_id, status, created_at, decided_at)
VALUES
    ('Grace Wambui', 'grace@example.test', 7, 'pending', NOW() - INTERVAL 2 DAY, NULL),
    ('Kevin Ouma', 'kevin@example.test', 3, 'pending', NOW() - INTERVAL 1 DAY, NULL),
    ('Faith Njeri', 'faith@example.test', 5, 'approved', NOW() - INTERVAL 5 DAY, NOW() - INTERVAL 4 DAY);
