# FindIt – Smart Lost & Found Management System
**Project Documentation – Web Engineering Course**

---

## 1. Project Introduction
FindIt is a centralized web platform for university campuses and communities. Users report lost belongings, report found items, search the shared database, submit ownership claims and receive notifications. A smart matching engine suggests likely lost/found pairs, and administrators moderate content and review claims.

## 2. Problem Statement
On campuses, lost items are usually reported through notice boards, group chats or office registers. These channels are scattered, unsearchable and give no record of what happened. Finders do not know whom to contact; owners do not know where to look; handing property to the wrong person is a real risk.

## 3. Project Objectives
1. Provide one searchable place for lost and found reports.
2. Reduce search effort with automatic, explainable match suggestions.
3. Make returns safe through an evidence-based claim and review process.
4. Protect users' privacy (no public emails or phone numbers).
5. Give administrators moderation tools and an audit trail.
6. Demonstrate secure, maintainable PHP/MySQL web engineering.

## 4. Proposed Solution
A PHP 8 + MySQL application with role-based access (user, administrator). Reports carry images, text locations, optional GPS coordinates and dates; claims move through a defined workflow; matching is computed in PHP with weighted criteria; in-app notifications keep everyone informed. The map module uses Google Maps JavaScript API when a restricted key is configured, with a Leaflet/OpenStreetMap fallback; browser geolocation is requested only after user action. No external AI APIs are used.

## 5. Functional Requirements
| ID | Requirement |
|----|-------------|
| FR1 | Register, log in, log out; remember-me option |
| FR2 | Create, edit, delete, close/reopen lost and found reports with up to 4 images |
| FR3 | Browse with keyword search; filter by category, location, type, date, status; sort; paginate |
| FR4 | Item detail page with public-safe reporter info |
| FR5 | Submit a claim with identifying details and evidence; track status; withdraw |
| FR6 | Owner or administrator reviews claims (pending → under review → approved/rejected) |
| FR7 | Approved claim marks the item Returned with a return date and updates statistics |
| FR8 | Only one approved claim per item; competing open claims are auto-rejected |
| FR9 | Smart match suggestions with percentage and reasons |
| FR10 | In-app notifications (dropdown, unread count, mark read / all read) |
| FR11 | Contact a reporter and report suspicious listings without exposing private data |
| FR12 | User dashboard, profile editing, password change |
| FR13 | Admin dashboard: users, lost/found items, claims, categories, moderation, statistics |
| FR14 | Audit log of important admin actions |
| FR15 | Contact form, About, FAQ, Privacy, Terms, custom 403/404/500 pages |
| FR16 | Select report coordinates on a map or use one-time browser geolocation |
| FR17 | Explore geotagged Lost/Found reports on a map and filter nearby by radius |

## 6. Non-Functional Requirements
- **Security:** see §13.
- **Usability:** consistent design system, validation feedback, toasts, confirmation modals, empty and loading states.
- **Responsiveness:** desktop, tablet and phone layouts with a collapsing navigation.
- **Maintainability:** plain PHP with small include files and one shared helper file; no frameworks.
- **Performance:** indexed columns for filters; paginated queries (9 per page).
- **Portability:** runs on a default XAMPP installation.

## 7. Technology Stack
HTML5, CSS3, JavaScript (vanilla), Bootstrap 5.3, Font Awesome 6, Inter font · PHP 8+ with PDO · MySQL/MariaDB (InnoDB, utf8mb4) · Apache (XAMPP) · VS Code.

## 8. System Architecture
Classic server-rendered three-tier architecture.

```mermaid
flowchart LR
  B[Browser<br/>HTML, CSS, JS, Bootstrap] -->|HTTP| P[Apache + PHP pages<br/>index, browse, user/, admin/]
  B -->|POST / AJAX| A[actions/*.php<br/>CSRF + auth checks]
  P --> I[includes/<br/>config, functions, header, footer]
  A --> I
  I -->|PDO prepared statements| D[(MySQL findit_db)]
  A --> U[assets/uploads<br/>validated images]
```

- **Pages** render HTML and read data through PDO.
- **Actions** accept POST requests only, verify login, CSRF token and ownership/role, then redirect (post-redirect-get) with flash messages.
- **Includes** hold configuration, the PDO singleton, and shared helpers (escaping, CSRF, auth, uploads, matching, notifications, statistics).

## 9. Location Intelligence
Users may optionally attach map coordinates to a Lost/Found report. The Explore Map page displays red Lost markers and green Found markers, with filters for report type and distance from a location the user explicitly shares for that session. Public map markers are rounded to three decimal places to avoid exposing exact pin coordinates. Older reports without coordinates remain searchable but are not plotted. Personal current location is not continuously tracked.

## 10. Use Case Diagram
```mermaid
flowchart LR
  V((Visitor)) --- U1[Browse and search items]
  V --- U2[View item details]
  V --- U3[Register / Login]
  V --- U4[Send contact message]
  R((Registered user)) --- U1
  R --- U5[Report lost / found item]
  R --- U6[Edit or delete own report]
  R --- U7[Submit and track claims]
  R --- U8[Review claims on own items]
  R --- U9[Contact reporter / report suspicious listing]
  R --- U10[Manage profile, view notifications]
  A((Administrator)) --- U11[Manage users: suspend / reactivate]
  A --- U12[Verify, flag or remove listings]
  A --- U13[Review and decide any claim]
  A --- U14[Manage categories]
  A --- U15[Moderate suspicious reports]
  A --- U16[View statistics and audit log]
```
The administrator also has every registered-user capability.

## 10. ER Diagram
See `docs/ER-Diagram.png` (source: `docs/ER-Diagram.mmd`).

![ER diagram](ER-Diagram.png)

## 11. Database Description
| Table | Purpose | Key points |
|-------|---------|-----------|
| `users` | Accounts | Unique email, bcrypt `password_hash`, `role` (user/admin), `status` (active/suspended), hashed `remember_token` |
| `categories` | Item categories | Unique name, icon, `is_active`; cannot be deleted while used |
| `items` | Lost and found reports | FK to user and category; `report_type`, `status` (active/claimed/returned/closed), `is_verified`, `is_flagged`, `returned_at`; FULLTEXT index on name + description; indexes on type/status, category, date, user |
| `item_images` | Images per item | FK to item (ON DELETE CASCADE), random file name, `is_primary` |
| `claims` | Ownership claims | FK to item, claimant and reviewing admin; status enum; admin note |
| `matches` | Suggested lost↔found pairs | FK to both items, `score` 0–100, `reasons`; unique pair |
| `notifications` | In-app notices | FK to user, type enum, `is_read`, link |
| `contact_messages` | Contact, reporter-contact and suspicious-listing messages | `kind` enum, optional user and item FK, `is_resolved` |
| `admin_logs` | Audit trail | Admin, action, target type/id, details, IP address |

All tables are InnoDB with foreign keys, timestamps and meaningful names. Item/user ownership data is stored once and joined when needed.

## 12. Main Features
**Smart matching.** For each new or updated active report, FindIt compares it with open reports of the opposite type from other users. Weighted score: name similarity 35, same category 20, description/identifying-feature similarity 15, location 20 (exact or word overlap), date proximity 10 (within 1, 3 or 7 days). Pairs scoring 45 or more are stored with human-readable reasons and both owners are notified. Matches are always labelled as suggestions, never verified ownership. Items that already have a claim in progress remain matchable until returned.

**Claim workflow.** A user cannot claim their own item or claim twice. The item becomes *Claimed* while a claim is open. The owner or an administrator can mark it under review, reject it, or approve it. Approval sets the item to *Returned*, records the return date, auto-rejects other open claims, notifies the people involved and updates the public statistics.

**Privacy.** Public pages show only the reporter's first name and last initial. Emails and phone numbers are never displayed; contact happens through an internal message.

**Admin tools.** Statistics tiles, item verification/flagging/removal, claim decisions, user suspension (administrators cannot suspend themselves), category CRUD with validation, moderation queue and an audit log with pagination.

## 13. Security Implementation
| Threat | Control |
|--------|---------|
| SQL injection | PDO prepared statements, native prepares (`ATTR_EMULATE_PREPARES=false`) |
| Password theft | `password_hash` (bcrypt); strength rules; no plaintext anywhere |
| XSS | All output through `htmlspecialchars` helper `e()` |
| CSRF | Per-session token required on every POST/AJAX action |
| Broken access control | `require_login()` / `require_admin()` on pages and actions; ownership checks on every edit/delete/claim decision; role re-read from the database each request |
| Session attacks | HttpOnly, SameSite=Lax cookies, strict mode, ID regeneration at login; suspended users are logged out |
| Brute force / abuse | Login throttling (8 attempts / 10 min), throttled contact messages |
| Malicious uploads | Size limit 2 MB, MIME sniffing with `finfo`, `getimagesize`, random file names, script execution disabled in the uploads folder |
| Open redirects | Redirect targets validated |
| Information leakage | `display_errors` off, errors logged, generic 403/404/500 pages, `.htaccess` blocks includes/database/docs and `.sql/.md/.log` files; security headers set |
| Remember-me | Random token, only its hash stored, HttpOnly cookie |

All validation is repeated on the server; client-side checks are only for convenience.

## 14. Testing Results
Automated end-to-end suite `tests/e2e_test.py` is included for HTTP-level testing against a real database. Run it in the target XAMPP environment and record the actual pass/fail count before submission. Do not treat the presence of the test script as proof that the suite has passed on your machine.
It covers: public pages and database-driven statistics; registration (weak password, mismatch, duplicate email); login, invalid login, logout, remember-me, login throttling; role protection of user and admin areas; lost/found submission, validation, CSRF rejection; image upload (valid, disguised PHP file, oversized); smart matching score, reasons and notifications; edit/delete by owner and rejection for other users; XSS escaping; search, filters, pagination; claim submission, duplicate prevention, review, rejection, approval, auto-rejection, withdrawal; notifications API (list, read, mark all, CSRF, auth); profile and password change; every admin module, category validation, user suspension/reactivation, audit log.

Additional checks:
- All PHP files pass `php -l`.
- A link crawl as visitor, user and admin found no broken internal links.
- Pages were rendered in a headless browser at 1440 px and 390 px: no horizontal overflow and no JavaScript errors.

Defects found and fixed during final testing:
1. Matching ignored items with a claim in progress (status *claimed*); now included.
2. Uploads above PHP's `upload_max_filesize` showed a generic error; now report the 2 MB limit.
3. The found-owner match notification did not name the lost item; now it does.
(Two further failures were mistakes in the test script itself and were corrected there.)

**Test environment note:** The project should be verified on the exact PHP/MySQL/XAMPP versions used for the course demonstration. Apache-specific `.htaccess` rules (error pages, security headers, uploads hardening) require a separate check under Apache.

## 15. Limitations
- Matching is keyword- and rule-based; it does not understand synonyms or compare images.
- Notifications are in-app only (no email/SMS) and are fetched on page load/open, not pushed in real time.
- Bootstrap, Font Awesome and fonts load from CDNs and need internet access.
- Testimonials are labelled demonstration content.
- Contact between users is a one-way message to the reporter, not a full chat.
- No automated unit tests of individual PHP functions; testing is end-to-end.
- Seed data contains no photos; item cards show category icons until images are uploaded. Add appropriate non-sensitive demonstration images through the application before the final presentation.

## 16. Future Improvements
Email notifications, real-time updates, image similarity, map-based location picking, two-factor login, multi-language support, mobile app, QR-tagged belongings, and a two-way messaging inbox.

## 17. Conclusion
FindIt delivers a complete, secure and responsive lost-and-found platform: authentication with role-based access, full CRUD with image handling, advanced search, explainable matching, a controlled claim and return workflow, notifications, and an administrator console with an audit trail. The design is intentionally framework-free so the whole code base can be understood and maintained by a student team.


## Student-ID Registration Access Control

FindIt uses an administrator-provided approved student roster. Only a student ID present in `approved_students` can create a self-service account. Registration also checks that the submitted official name matches the roster and that the ID has not already been linked to another account. The `users.student_id` field is unique, and the roster's `registered_user_id` field prevents duplicate registration. Email is used as the account's login/contact address; email alone cannot authorize registration. Student IDs are stored as strings so leading zeroes are preserved.
