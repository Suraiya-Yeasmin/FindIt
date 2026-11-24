# FindIt – Demo & Course Submission Checklist

Use this checklist before the Web Engineering project demonstration. Replace generic institution references with the actual institution name only after confirming the correct wording.

## A. Local setup

- [ ] Apache and MySQL start successfully in XAMPP.
- [ ] `findit_db` imports without SQL errors.
- [ ] `http://localhost/FindIt/` opens.
- [ ] CSS, JavaScript, Bootstrap, and icons load.
- [ ] Uploaded images can be saved and displayed.
- [ ] No PHP warnings/notices appear in the browser.

## B. Functional test checklist

- [ ] Register a new user with a unique email.
- [ ] Verify duplicate email registration is rejected.
- [ ] Log in and log out.
- [ ] Submit a Lost item with an image.
- [ ] Submit a Found item from a different account.
- [ ] Search by keyword and apply category/location/type filters.
- [ ] Open an item details page.
- [ ] Confirm the system suggests a possible match when suitable reports exist.
- [ ] Submit a claim with identifying details.
- [ ] Review the claim as administrator.
- [ ] Confirm the claim decision changes the item status and creates notifications.
- [ ] Confirm a normal user cannot access admin pages.
- [ ] Edit and delete only the current user's own report.
- [ ] Test mobile navigation and key pages at a narrow screen width.

## C. Suggested live demonstration (5–7 minutes)

1. **Problem (30 seconds):** Lost belongings are difficult to report and reconnect with their owners when information is scattered.
2. **Public site (45 seconds):** Show the home page, browse page, categories, search, and filters.
3. **Lost report (45 seconds):** Sign in as User A and report a black wallet as lost.
4. **Found report (45 seconds):** Sign in as User B and report a similar wallet as found.
5. **Matching (60 seconds):** Show the suggested match score and matching reasons. Explain that it is a suggestion and must not replace ownership verification.
6. **Claim workflow (60 seconds):** Submit a claim with identifying details, then review it as the admin.
7. **Admin and database (60 seconds):** Show the admin dashboard, claim status, notifications, and selected MySQL tables/relationships.
8. **Engineering explanation (60 seconds):** Briefly explain PHP, PDO prepared statements, MySQL relationships, sessions, CSRF protection, CRUD, and the matching rule.

## D. Screenshots to capture for the report

- [ ] Home page (desktop)
- [ ] Browse page with filters
- [ ] Registration/login page
- [ ] Lost item report form
- [ ] Found item report form
- [ ] Item details and possible match
- [ ] Claim submission and claim status
- [ ] User dashboard
- [ ] Admin dashboard
- [ ] Admin claim review
- [ ] phpMyAdmin table list and ER diagram
- [ ] Mobile responsive view

Use screenshots from the actual running project, not mockups. Hide personal or sensitive information.

## E. Viva preparation

Be ready to explain:

1. What problem does FindIt solve?
2. What are the functional and non-functional requirements?
3. Why did you choose PHP and MySQL?
4. What is CRUD, and where is it used?
5. Explain the relationships among users, items, claims, and notifications.
6. What is a primary key and a foreign key?
7. How does login/session authentication work?
8. Why are passwords hashed?
9. What is SQL injection, and how do prepared statements help?
10. What is CSRF, and how does the application validate tokens?
11. How does the matching score work? What are its limitations?
12. How does the application prevent a user from editing another user's report?
13. What happens when a claim is approved?
14. Which tests did you personally run, and what were their results?

## F. Final submission details to fill in

- Project title: FindIt – Smart Lost & Found Management System
- Course: Web Engineering
- Course code: [Add course code]
- Instructor: [Add instructor name]
- Team/member names and IDs: [Add verified details]
- Institution: [Add institution name]
- Submission date: [Add date]
- Actual test environment: [PHP/MySQL/XAMPP versions]
- Actual test result: [Record after running tests]

Do not submit placeholders. Fill every bracketed field with verified information.
