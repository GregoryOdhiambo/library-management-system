MSU Library Management System (CIT 417 project)
Student: [Your Name]
Registration No.: [Your Registration Number]

Week 1: Development environment, architecture and first dynamic page.
This project will be extended every week.

======================================================================
SETUP (XAMPP example)
======================================================================
1. Copy the cit417_lms folder into htdocs (or www / /var/www/html).
2. Start Apache and MySQL/MariaDB.
3. In phpMyAdmin -> Import, run these IN ORDER:
     database/schema.sql      (Week 2 tables)
     database/seed.sql        (Week 2 data)
     database/extensions.sql  (extended features: tables + extra demo data)
4. If your MySQL user/password is not root/(blank), edit config/database.php.
5. Open http://localhost/cit417_lms/setup.php and click "Create demo accounts".
   Then DELETE setup.php.
   (Upgrading from the previous version? Re-import all three SQL files first,
   because extensions.sql now adds registration numbers to members.)
6. Make sure logs/app.log is writable by the web server.
7. Open http://localhost/cit417_lms/

To reset everything: import schema.sql, seed.sql and extensions.sql again,
then run setup.php again (restore it from the zip first).

Test accounts (all synthetic) - created by setup.php:
  Log in with      Password        Who
  admin            Admin@123       System Administrator  (Administrator)
  librarian        Librarian@123   Joyce Akinyi          (Librarian)
  librarian2       Librarian@123   Peter Otieno          (Librarian)
  CIT/00001/022    Member@123      Amina Otieno   - has the only copy of Database Design Principles
  CIT/00002/022    Member@123      Brian Kiptoo   - overdue book; waiting for Database Design Principles
  CIT/00003/022    Member@123      Carol Wanjiku  - overdue book
  CIT/00004/022    Member@123      Faith Njeri    - no loans
  CIT/00014/023    Member@123      Daniel Mwangi  - registered, AWAITING approval
  CIT/00015/023    Member@123      Esther Achieng - registered, AWAITING approval
Members can also log in with their email, e.g. amina@example.test.

Roles:
  Administrator   Manages users, system settings and reports.
                  Pages: reports.php, users.php, settings.php, activity.php,
                  registrations.php, CSV exports.
  Librarian       Manages books, members, borrowing and returns.
                  Pages: dashboard.php, add-book.php, borrow.php, loans.php,
                  overdue.php, members.php, registrations.php, requests.php.
  Library Member  Searches books and views personal borrowing records.
                  Pages: browse.php, book.php, request-book.php, member.php.

Extra SQL helpers:
  database/verification_queries.sql  - Week 2 Step D queries + Week 4 Step A counts
  database/integrity_tests.sql       - Week 2 Step E tests (run one at a time; all should FAIL)

======================================================================
WEEK 1 EVIDENCE
======================================================================
HTTP method observed:  [fill in from DevTools -> Network]
Status code observed:  [fill in from DevTools -> Network]

Architecture trace:

Browser
   |
   | HTTP Request
   v
Apache Web Server
   |
   | invokes
   v
PHP Application
   |
   | future database request (Week 4)
   v
MySQL/MariaDB
   |
   | future result rows
   v
PHP Application
   |
   | HTML Response
   v
Browser

Explanation of each arrow:
- HTTP Request: the browser sends a request (e.g. GET /cit417_lms/index.php) to the web server.
- invokes: Apache recognises the .php file and hands it to the PHP interpreter to execute.
- database request: the PHP application sends SQL to MySQL/MariaDB to read or write data (placeholder in Week 1, real from Week 4).
- result rows: the database returns the rows that match the query to the PHP application.
- HTML Response: PHP builds the final HTML from the data and returns it through Apache.
- Browser: the browser renders the HTML; it never receives the PHP source code.

======================================================================
WEEK 2 DESIGN RATIONALE
======================================================================
- Book vs BookCopy: a book is a title (one row per title); a copy is a physical
  item with its own barcode. One title can have many copies, and loans
  happen on physical copies, not on titles.
- barcode UNIQUE: each physical item must be identifiable by exactly one
  barcode, otherwise a scan could match two copies.
- loans stores copy_id: the library lends a specific physical copy. Storing
  a title would not show which copy is out, and titles are not unique keys.
- returned_at nullable: an active loan has not been returned yet, so there
  is no return date; NULL means "still on loan".
- LEFT JOIN for copy counts: an INNER JOIN drops books with no copies.
  LEFT JOIN keeps every book and COUNT(bc.copy_id) gives 0 for them
  (e.g. Future Web Systems).
- Synthetic data: lab data must not contain real people's personal
  information; synthetic names and .test emails avoid privacy risk.

Integrity test results (record the actual error messages you got):
- 8.1 Duplicate barcode:   [error]
- 8.2 Orphan book copy:    [error]
- 8.3 Missing title:       [error]
- Invalid rows persisted?  [confirm none]

======================================================================
WEEK 3 REQUEST LIFECYCLE
======================================================================
Browser form
   |
   | POST request
   v
request-book.php
   |
   | read + validate request data
   v
PHP application logic
   |
   | success/errors
   v
header/template + page content
   |
   | HTML response
   v
Browser

NOTE: No database persistence in Week 3. request-book.php still validates
against the in-memory demo array; persistence comes with CRUD in Week 5.

======================================================================
WEEK 4 REQUEST/DATA FLOW
======================================================================
Browser
   |
   | GET catalogue.php?category=2
   v
catalogue.php
   |
   | validates category
   v
BookRepository
   |
   | prepared SQL + parameter
   v
PDO
   |
   v
MySQL/MariaDB
   |
   | result rows
   v
PDO / Repository
   |
   v
catalogue.php
   |
   | e() / HTML generation
   v
Browser

Week 4 test results (fill in):
- catalogue.php (all):          [result]
- ?category=1 / ?category=2:    [result]
- ?category=999:                [expect "No books were found."]
- ?category=abc:                [expect all books, no SQL error]
- Zero-copy book shows 0:       [result]
- MySQL stopped:                [expect generic connection message]

Note: test-db.php (Week 4 Step C.1) is not included because the manual
says to delete it after the connection test. Create it temporarily if
you need to demonstrate the test.

======================================================================
EXTENDED FEATURES (beyond the weekly manuals)
======================================================================
All Week 1-4 deliverables are kept. Manual files are unchanged except:
  - includes/header.php : extra menu links, login status, flash messages
  - index.php           : now the login page
  - includes/footer.php : course/week line removed
  - request-book.php    : now SAVES requests to the database (book_requests).
                          In Week 3 it deliberately said "not yet saved";
                          that was the manual's design, not a bug.
  - assets/css/style.css: extra styles (Week 1 rules kept at the top)
  - config/app.php      : week = 4
catalogue.php, functions.php, BookRepository.php,
schema.sql and seed.sql are exactly as the manuals specify.

New tables (database/extensions.sql):
  users, reservations, book_requests, activity_log
New columns on members: registration_number (UNIQUE), status
  (pending/approved/rejected), registered_at, decided_at

Feature                     Page(s)                     Who
--------------------------  --------------------------  ----------
Search, sort, pagination,   browse.php                  everyone
  "x of y available"
Book details + copy status  book.php                    everyone
Saved book requests         request-book.php            everyone
Login (home page) / logout  index.php, login.php        everyone
Member registration         register.php                everyone
Approve/reject members      registrations.php,          librarian
  (Reg. No. column)           dashboard.php, members.php
Add a book (+ new category, add-book.php                librarian
  auto barcodes)
Add copies to a book        book.php, add-copies.php    librarian
My account (loans, fines,   member.php                  member
  history, waiting lists)
Waiting list (reservations) book.php, reservation.php   member
Dashboard + statistics      dashboard.php               librarian
Lend a book (transaction)   borrow.php                  librarian
Return a book + fine        loans.php, return.php       librarian
Overdue list + fines        overdue.php                 librarian
Members + profiles          members.php, member.php     librarian
Approve/reject requests     requests.php                librarian
Activity (audit) log        activity.php                librarian
CSV export                  export.php                  catalogue: everyone
                                                        loans/overdue: librarian

Library rules (change them in config/features.php):
  - Loan period 14 days; max 3 books per member.
  - A member with an overdue book cannot borrow.
  - Fine: KSh 10 per day or part day late.
  - Reservations allowed only when every copy is on loan; only the
    first person in the queue can borrow the next returned copy.

Borrowing transaction (repositories/LoanRepository.php, borrowCopy):
  BEGIN
    lock the copy row (SELECT ... FOR UPDATE)
    check copy is not on loan
    check member has no overdue books and is under the limit
    check the reservation queue
    INSERT loan
    mark the member's reservation fulfilled
  COMMIT   (any failure -> ROLLBACK, nothing is saved)

Security measures:
  - Passwords stored with password_hash(), checked with password_verify().
  - session_regenerate_id() after login (prevents session fixation).
  - HttpOnly + SameSite session cookies.
  - CSRF token on every POST form.
  - Login throttling: 5 failed attempts per IP in 10 minutes.
  - Role checks on every librarian page (requireLibrarian()).
  - Members can only see their own account (member.php ignores ?id= for members).
  - Prepared statements everywhere; ORDER BY columns from an allow-list.
  - LIKE wildcards escaped in search.
  - All output encoded with e().
  - Redirect targets restricted to pages in the app (no open redirects).
  - Database errors logged, never shown; rule errors shown as plain messages.
  - CSV cells starting with = + - @ are neutralised (formula injection).
  - logs/ and database/ blocked from the browser by .htaccess.
  - Post/Redirect/Get so refreshing does not resubmit forms.

Extended feature tests (fill in your results):
  [ ] localhost/cit417_lms/ opens the login page with the MSU logo.
  [ ] admin lands on Reports; librarian on Dashboard; member on My Borrowing.
  [ ] Librarian opens users.php or settings.php -> "no access".
  [ ] Admin opens borrow.php -> "no access" (lending is the librarian's job).
  [ ] Admin creates a new librarian, logs out, logs in as them.
  [ ] Admin disables that librarian while they are logged in elsewhere ->
      their next page load logs them out.
  [ ] Admin cannot disable or demote the last active administrator.
  [ ] Admin resets a password -> temporary password shown once.
  [ ] Admin changes fine per day in Settings -> overdue fines update.
  [ ] Admin changes the system name -> header changes.
  [ ] 5 wrong passwords lock only that account; other accounts still work.
      Admin can clear lockouts on the Users page.
  [ ] Register with reg no + email -> told to wait for approval;
      logging in says "waiting for librarian approval".
  [ ] Register again with the same reg no or email -> refused.
  [ ] As admin: dashboard shows the registration with its Reg. No.;
      approve it -> the member can now log in. Reject one -> cannot log in.
  [ ] Daniel (pending) does not appear in the Lend a Book member list.
  [ ] As admin: Add a Book with 2 copies -> barcodes BC009, BC010 created.
  [ ] Add a book with a new category -> category appears in filters.
  [ ] Add a book with an existing ISBN -> refused.
  [ ] Add copies from a book page.
  [ ] Submit Request a Book -> "Request saved"; row appears in requests.php.
  [ ] Search "data" -> database titles only.
  [ ] Sort by each column, both directions; pagination works.
  [ ] browse.php?sort=book_id;DROP -> falls back to title sort.
  [ ] Database Design Principles shows "All on loan".
  [ ] Log in as CIT/001/2023 (Amina); join the queue for Computer Networks (all on loan).
  [ ] As admin: lend a copy to Brian -> refused (overdue books).
  [ ] As admin: return Brian's overdue loan -> fine shown.
  [ ] Return Amina's copy of Database Design Principles -> message says
      hold it for Brian (first in queue).
  [ ] Try to lend that copy to Amina -> refused (reserved for Brian).
  [ ] As a member, open dashboard.php -> redirected (librarians only).
  [ ] As amina, open member.php?id=2 -> still shows Amina's own account.
  [ ] Five wrong passwords -> login locked for 10 minutes.
  [ ] Submit request-book.php, then refresh -> no duplicate request.
  [ ] Approve and reject requests; check activity.php records them.
  [ ] Download each CSV export.
