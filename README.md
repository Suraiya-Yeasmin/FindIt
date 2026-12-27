FindIt – Smart Lost & Found Management System
Lost Something? Find It. Return Something? Make Someone's Day.

FindIt is a dynamic web-based Lost & Found Management System developed for a university Web Engineering project. It helps users report lost and found belongings, browse and search listings, view item locations, submit ownership claims, and receive in-app notifications. Administrators can manage users, reports, claims, categories, and platform activity.

Features
Student registration and secure login
Lost-item and found-item reporting
Browse, search, and filter reported items
Item details and possible-match suggestions
Ownership claim submission and claim management
User dashboard, profile, and report management
Admin dashboard for users, reports, claims, and categories
In-app notifications and activity records
Map view with item locations using Leaflet and OpenStreetMap
Responsive interface with appearance/theme settings
Technology Stack
Layer	Technologies
Frontend	HTML5, CSS3, JavaScript, Bootstrap 5
Backend	PHP 8+
Database	MySQL / MariaDB
Local Server	Apache (XAMPP)
Map	Leaflet, OpenStreetMap
Project Structure
FindIt/
├── index.php                 # Home page
├── browse.php                # Browse/search items
├── item-details.php          # Item details
├── map.php                   # Explore map
├── about.php, contact.php, faq.php
├── auth/                     # Registration, login, logout
├── user/                     # User dashboard, reports, claims, profile
├── admin/                    # Admin dashboard and management pages
├── actions/                  # Form and AJAX action handlers
├── includes/                 # Configuration, database, shared functions/layout
├── assets/                   # CSS, JavaScript, images, uploads
├── database/                 # Database schema and migrations
├── docs/                     # Project documentation and ER diagram
├── scripts/                  # CLI administrator setup script
├── tests/                    # End-to-end test script
└── README.md
Installation and Run (XAMPP – Windows)
Install XAMPP with PHP 8+ and MySQL/MariaDB.

Copy/extract the FindIt folder into C:\xampp\htdocs\.

Open XAMPP Control Panel and start Apache and MySQL.

Open http://localhost/phpmyadmin/.

Create/import the database by importing FindIt/database/database.sql. The SQL script creates the findit_db database.

Check database settings in includes/config.php. The default XAMPP settings are host localhost, database findit_db, username root, and an empty password. Update these if your local MySQL credentials are different.

Open the application in your browser:

http://localhost/FindIt/

Important: database/database.sql is intended for a fresh installation and may drop existing FindIt tables before recreating them. Back up your database before importing it. Do not re-import it if you need to keep existing records.

Administrator Setup
There is no public administrator registration. Create the administrator from the project folder using the command line. First, set a strong password of at least 16 characters in the terminal, then run the installer:

$env:FINDIT_ADMIN_PASSWORD = "Your-Unique-Strong-Password"
php scripts/install-admin.php --create-admin
The script prompts for the administrator's name and email. It refuses to create another administrator if one already exists. Do not publish the administrator password or store it in the repository.

Student Registration and Approval
Registration checks the submitted student name and University ID against the approved-student list stored in the database.
Gmail is collected as a contact address; the current registration flow does not send an email OTP.
Applicants complete the enrollment verification step using the camera image option or choose manual verification if camera access is unavailable.
Enrollment requests require administrator review. Pending accounts cannot use the normal login flow until approved.
Face images, when submitted, are encrypted and stored outside the public htdocs directory for manual review. They are not used for automated face recognition.
For local biometric storage, the project uses a private directory outside the web root. Initialize the encryption key once from the project root:

php scripts/install-admin.php --init-key
Keep the generated private key secure and never commit it to GitHub. Do not collect real biometric data without an appropriate consent and retention policy.

Database Design and ER Diagram
The database schema is available at database/database.sql. The Entity Relationship Diagram is available in both formats:

docs/ER-Diagram.png
docs/ER-Diagram.mmd
The database supports user accounts, lost/found item reports, categories, claims, notifications, administrative records, and related application data.

Main Demonstration Workflow
Register a student account using an approved student record.
Complete the enrollment verification step.
Log in as an administrator and review the pending enrollment.
Approve the student account.
Log in as the approved student and submit a Lost item report.
Use another account to submit a matching Found item report.
Browse/search items and view the possible-match suggestion.
Submit an ownership claim and review it from the admin panel.
Demonstrate notifications, report management, and the map page.
Use sample/demo records for presentation. Do not publish real student IDs, private contact information, passwords, or biometric images.

Testing
An HTTP-level test script is included at tests/e2e_test.py. It requires the application to be running locally and Python dependencies:

pip install requests pillow
python tests/e2e_test.py http://localhost/FindIt
Run the tests in your own XAMPP environment and report the actual results. Do not describe the test suite as passed unless you have run it successfully.

Security Notes
The codebase includes password hashing, PDO prepared statements, CSRF checks, output escaping, session protections, role/ownership checks, and upload validation. These controls do not replace a full security review. Keep private configuration, encryption keys, real student records, and uploaded personal data out of the public repository.

Current Limitations
Possible-match suggestions are rule/keyword-based and are not proof of ownership.
Notifications are in-app; email/SMS push notifications are not part of the current registration flow.
Face enrollment images are for manual administrator review; automated face recognition is not implemented.
Map and external styling resources require an internet connection.
The local URL http://localhost/FindIt/ is available only on the computer running XAMPP; it is not a public hosting link.
Course Requirements Coverage
Requirement	FindIt implementation
Dynamic website	PHP backend with HTML, CSS, and JavaScript frontend
Database	MySQL/MariaDB schema in database/database.sql
Login and Registration	Student registration and login modules
CRUD operations	Create, view, update, and delete workflows for application records
Database design / ER diagram	docs/ER-Diagram.png and docs/ER-Diagram.mmd
Project: FindIt – Smart Lost & Found Management System
Purpose: Web Engineering Course Project
