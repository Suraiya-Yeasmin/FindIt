-- ============================================================
-- FindIt - Smart Lost & Found Management System
-- Database schema + demonstration data
-- WARNING: THIS IS A FRESH-INSTALL / RESET SCRIPT. It DROPS existing FindIt tables.
-- Back up your database before importing this file if you have existing records.
-- Engine: InnoDB, charset utf8mb4
-- Import with: phpMyAdmin > Import, or  mysql -u root < database.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS findit_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE findit_db;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS auth_login_attempts, admin_logs, contact_messages, matches, notifications, claims, item_images, items, categories, pending_registrations, approved_students, student_biometrics, student_admin_audit, users;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. users ---------------------------------------------------
CREATE TABLE users (
  user_id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name      VARCHAR(100) NOT NULL,
  student_id     VARCHAR(20) NULL,
  email          VARCHAR(150) NOT NULL,
  phone          VARCHAR(30) NULL,
  password_hash  VARCHAR(255) NOT NULL,
  role           ENUM('user','admin') NOT NULL DEFAULT 'user',
  admin_singleton TINYINT GENERATED ALWAYS AS (CASE WHEN role='admin' THEN 1 ELSE NULL END) STORED,
  status         ENUM('active','suspended') NOT NULL DEFAULT 'active',
  approval_status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'approved',
  remember_token VARCHAR(64) NULL,
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_users_email (email),
  UNIQUE KEY uq_users_student_id (student_id),
  UNIQUE KEY uq_only_one_admin (admin_singleton),
  KEY idx_users_role_status (role, status)
) ENGINE=InnoDB;

-- Approved student roster: only these student IDs can self-register.
CREATE TABLE approved_students (
  student_id VARCHAR(20) NOT NULL PRIMARY KEY,
  full_name VARCHAR(100) NOT NULL,
  registered_user_id INT UNSIGNED NULL UNIQUE,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_approved_student_user FOREIGN KEY (registered_user_id) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;


INSERT INTO approved_students (full_name, student_id) VALUES
('Md. Tanvir Hamid','0322310105101008'),
(3,'Mohibbullah','0322410105101002'),
(4,'Sahara Mahajabin','03224205101005'),
('Ratna Rani','03224205101009'),
('Md. Hanjala Sumon','03224205101015'),
('Mst. Surya Tajin','03224205101016'),
('Mst. Ferdusi Jannat','03224205101017'),
('Mst. Israth Jahan Mysha','03224205101024'),
('Md. Jakirul Islam','03224205101026'),
('Anamika Binte Anowar','03224205101029'),
('Mst. Mushrat Jahan','03224205101031'),
('Md. Shabab Alam Deep','03224205101033'),
('Md. Siam Sarkar','03224205101034'),
('Mst. Mohua Aktar','03224205101035'),
('Mantasha Mamun Mahi','03224205101036'),
('Nur-E-Jannat','03224205101039'),
('Sabbir Hasan','03224205101041'),
('Md. Farhan Al Shahriar Siam','03224205101043'),
('Md. Khalid Almas Soumik','03224205101045'),
('Mst. Tahasina Arzuman Toru','03224205101046'),
('Luhana Rashid Himi','03224205101047'),
('Md. Mehedi Hasan Sagor','03224205101048'),
('Md. Nasib Ali','03224205101051'),
('Shirajum Monira Maysha','03224205101053'),
('Chandon Kumar Sarkar','03224205101054'),
('Md. Shahabus Sadik Sadi','03224205101055'),
('Md. Reshad Shahriar','03224205101056'),
('Mst. Mahim Ebade','03224205101057'),
('Md. Shariful Islam','03224205101058'),
('Md. Feroz Ahmed','03224205101059'),
('Shahinur Ahammed','03224205101060'),
('Mst. Suraiya Yeasmin','03224205101063'),
('Shamiul Islam Shanto','03224205101064'),
('Md. Sohanur Islam Shafollo','03224205101066'),
('Md. Abdul Alim','03224205101067'),
('Md. Naim Babu','03224205101068'),
('Md. Nazmul Hossain','03224205101070'),
('Kazi Humaira','03224205101071');

-- 2. categories ----------------------------------------------
CREATE TABLE categories (
  category_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(80) NOT NULL,
  icon        VARCHAR(50) NOT NULL DEFAULT 'fa-box',
  is_active   TINYINT(1) NOT NULL DEFAULT 1,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_categories_name (name)
) ENGINE=InnoDB;

-- 3. items ---------------------------------------------------
CREATE TABLE items (
  item_id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id        INT UNSIGNED NOT NULL,
  category_id    INT UNSIGNED NOT NULL,
  report_type    ENUM('lost','found') NOT NULL,
  item_name      VARCHAR(150) NOT NULL,
  description    TEXT NOT NULL,
  location       VARCHAR(200) NOT NULL,
  latitude       DECIMAL(10,7) NULL,
  longitude      DECIMAL(10,7) NULL,
  location_accuracy FLOAT NULL,
  event_date     DATE NOT NULL,
  identifying_features TEXT NULL,
  additional_info TEXT NULL,
  status         ENUM('active','claimed','returned','closed') NOT NULL DEFAULT 'active',
  is_verified    TINYINT(1) NOT NULL DEFAULT 0,
  is_flagged     TINYINT(1) NOT NULL DEFAULT 0,
  returned_at    DATETIME NULL,
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_items_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
  CONSTRAINT fk_items_category FOREIGN KEY (category_id) REFERENCES categories(category_id),
  KEY idx_items_type_status (report_type, status),
  KEY idx_items_category (category_id),
  KEY idx_items_event_date (event_date),
  KEY idx_items_coordinates (latitude, longitude),
  KEY idx_items_user (user_id),
  FULLTEXT KEY ft_items_text (item_name, description)
) ENGINE=InnoDB;

-- 4. claims --------------------------------------------------
CREATE TABLE claims (
  claim_id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  item_id          INT UNSIGNED NOT NULL,
  claimant_id      INT UNSIGNED NOT NULL,
  identifying_details TEXT NOT NULL,
  ownership_evidence  TEXT NOT NULL,
  status           ENUM('pending','under_review','approved','rejected') NOT NULL DEFAULT 'pending',
  admin_note       VARCHAR(500) NULL,
  reviewed_by      INT UNSIGNED NULL,
  reviewed_at      DATETIME NULL,
  created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_claims_item FOREIGN KEY (item_id) REFERENCES items(item_id) ON DELETE CASCADE,
  CONSTRAINT fk_claims_claimant FOREIGN KEY (claimant_id) REFERENCES users(user_id) ON DELETE CASCADE,
  CONSTRAINT fk_claims_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(user_id) ON DELETE SET NULL,
  UNIQUE KEY uq_claim_once (item_id, claimant_id),
  KEY idx_claims_status (status)
) ENGINE=InnoDB;

-- 5. notifications -------------------------------------------
CREATE TABLE notifications (
  notification_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NOT NULL,
  type       ENUM('claim_submitted','claim_approved','claim_rejected','match_found','item_returned','report_updated','system') NOT NULL DEFAULT 'system',
  message    VARCHAR(300) NOT NULL,
  link       VARCHAR(255) NULL,
  is_read    TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
  KEY idx_notif_user_read (user_id, is_read, created_at)
) ENGINE=InnoDB;

-- 6. item_images ---------------------------------------------
CREATE TABLE item_images (
  image_id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  item_id    INT UNSIGNED NOT NULL,
  file_name  VARCHAR(120) NOT NULL,
  is_primary TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_images_item FOREIGN KEY (item_id) REFERENCES items(item_id) ON DELETE CASCADE,
  KEY idx_images_item (item_id)
) ENGINE=InnoDB;

-- 7. matches -------------------------------------------------
CREATE TABLE matches (
  match_id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  lost_item_id  INT UNSIGNED NOT NULL,
  found_item_id INT UNSIGNED NOT NULL,
  score         TINYINT UNSIGNED NOT NULL,
  reasons       VARCHAR(500) NOT NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_match_lost FOREIGN KEY (lost_item_id) REFERENCES items(item_id) ON DELETE CASCADE,
  CONSTRAINT fk_match_found FOREIGN KEY (found_item_id) REFERENCES items(item_id) ON DELETE CASCADE,
  UNIQUE KEY uq_match_pair (lost_item_id, found_item_id),
  KEY idx_match_score (score)
) ENGINE=InnoDB;

-- 8. contact_messages ----------------------------------------
CREATE TABLE contact_messages (
  message_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NULL,
  item_id    INT UNSIGNED NULL,
  kind       ENUM('general','reporter','suspicious') NOT NULL DEFAULT 'general',
  name       VARCHAR(100) NOT NULL,
  email      VARCHAR(150) NOT NULL,
  subject    VARCHAR(150) NOT NULL,
  message    TEXT NOT NULL,
  is_resolved TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_contact_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL,
  CONSTRAINT fk_contact_item FOREIGN KEY (item_id) REFERENCES items(item_id) ON DELETE SET NULL,
  KEY idx_contact_kind (kind, is_resolved)
) ENGINE=InnoDB;

-- 9. admin_logs ----------------------------------------------
CREATE TABLE admin_logs (
  log_id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  admin_id   INT UNSIGNED NULL,
  action     VARCHAR(80) NOT NULL,
  target_type VARCHAR(40) NOT NULL,
  target_id  INT UNSIGNED NULL,
  details    VARCHAR(300) NULL,
  ip_address VARCHAR(45) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_logs_admin FOREIGN KEY (admin_id) REFERENCES users(user_id) ON DELETE SET NULL,
  KEY idx_logs_created (created_at)
) ENGINE=InnoDB;

-- ============================================================
-- DEMONSTRATION DATA
-- Create the single administrator using scripts/install-admin.php --create-admin after import.
-- Users:  rahim@findit.test, nusrat@findit.test, karim@findit.test / User@12345
-- ============================================================
INSERT INTO users (user_id, full_name, student_id, email, phone, password_hash, role) VALUES
(2,'Md. Tanvir Hamid','0322310105101008','tanvir@findit.test','01711111111','$2y$10$Z2aEQo1qK/gzLdcf2jGFueij8F2vspew.gUQDM/6oqC5YCRgud2qG','user'),
(3,'Mohibbullah','0322410105101002','mohibbullah@findit.test','01722222222','$2y$10$Z2aEQo1qK/gzLdcf2jGFueij8F2vspew.gUQDM/6oqC5YCRgud2qG','user'),
(4,'Sahara Mahajabin','03224205101005','sahara@findit.test',NULL,'$2y$10$Z2aEQo1qK/gzLdcf2jGFueij8F2vspew.gUQDM/6oqC5YCRgud2qG','user');

UPDATE approved_students a JOIN users u ON u.student_id = a.student_id
SET a.registered_user_id = u.user_id WHERE u.role = 'user';

INSERT INTO categories (name, icon) VALUES
('Electronics','fa-laptop'),
('Documents & ID Cards','fa-id-card'),
('Bags & Wallets','fa-bag-shopping'),
('Books & Stationery','fa-book'),
('Accessories','fa-glasses'),
('Clothing','fa-shirt'),
('Keys','fa-key'),
('Others','fa-box-open');

INSERT INTO items (user_id, category_id, report_type, item_name, description, location, event_date, identifying_features, additional_info, status, is_verified, returned_at, created_at) VALUES
(2,3,'lost','Black Leather Wallet','Black leather wallet with a student ID card and some cash inside.','University Library','2026-11-15','Small scratch near the zipper, initials R.U. inside','Lost while studying on the second floor','active',0,NULL,'2026-11-15 14:00:00'),
(3,3,'found','Black Wallet','Black wallet found on a reading table, contains cards.','University Library','2026-11-15','Leather, slightly worn edges','Handed over to the library desk copy not available','active',1,NULL,'2026-11-15 17:30:00'),
(2,1,'lost','Samsung Galaxy Earbuds','White Samsung earbuds in a charging case with a blue sticker.','Engineering Building Room 204','2026-11-12','Blue star sticker on case','','active',0,NULL,'2026-11-12 11:00:00'),
(4,1,'found','White Wireless Earbuds Case','White earbud case with a blue sticker, found under a desk.','Engineering Building','2026-11-13','Blue sticker on lid','','active',1,NULL,'2026-11-13 09:20:00'),
(3,7,'lost','Hostel Room Keys','Keychain with three keys and a red tag.','Central Cafeteria','2026-11-10','Red tag labelled B-12','','returned',1,'2026-11-14 12:00:00','2026-11-10 13:00:00'),
(4,7,'found','Keychain with Red Tag','Three keys on a ring with a red tag.','Central Cafeteria','2026-11-11','Red tag','','returned',1,'2026-11-14 12:00:00','2026-11-11 10:00:00'),
(2,2,'found','Student ID Card','Student ID card found near the main gate.','Main Gate','2026-11-16','Name partially faded','Owner can claim with details','active',0,NULL,'2026-11-16 08:45:00'),
(4,4,'lost','Physics Textbook','Fundamentals of Physics, 10th edition, with notes inside.','Science Building Corridor','2026-11-14','Name written on the first page','','active',0,NULL,'2026-11-14 15:10:00'),
(3,6,'found','Grey Hoodie','Grey zip-up hoodie, size M.','Sports Ground','2026-11-16','Small tear on left sleeve','','active',0,NULL,'2026-11-16 18:00:00'),
(2,5,'lost','Prescription Glasses','Black frame prescription glasses in a brown case.','Auditorium','2026-11-09','Brown hard case','','active',0,NULL,'2026-11-09 10:30:00');

INSERT INTO claims (item_id, claimant_id, identifying_details, ownership_evidence, status, admin_note, reviewed_by, reviewed_at, created_at) VALUES
(6,3,'Red tag labelled B-12, three keys including a small brass one.','I can describe the hostel room number and the key shapes.','approved','Verified by description.',1,'2026-11-14 12:00:00','2026-11-12 09:00:00'),
(4,2,'Blue star sticker on the case, scratch on the left side.','I can show the matching earbuds that are still with me.','pending',NULL,NULL,NULL,'2026-11-16 10:00:00'),
(2,2,'Initials R.U. stitched inside and a student ID card of mine.','Student ID in my name should be inside.','under_review','Please bring ID to the admin office.',1,'2026-11-16 12:00:00','2026-11-16 09:00:00');

UPDATE items SET status='claimed' WHERE item_id=2;

INSERT INTO matches (lost_item_id, found_item_id, score, reasons) VALUES
(1,2,88,'Similar item name; Same category; Same location; Reported within 1 day'),
(3,4,82,'Similar item name; Same category; Nearby location; Reported within 2 days'),
(5,6,90,'Similar item name; Same category; Same location; Reported within 1 day');

INSERT INTO notifications (user_id, type, message, link) VALUES
(2,'match_found','Possible match found for your lost item "Black Leather Wallet" (88%).','/item-details.php?id=1'),
(2,'match_found','Possible match found for "Samsung Galaxy Earbuds" (82%).','/item-details.php?id=3'),
(3,'claim_approved','Your claim for "Keychain with Red Tag" was approved.','/user/my-claims.php'),
(4,'claim_submitted','Someone submitted a claim for "White Wireless Earbuds Case".','/user/my-reports.php');

INSERT INTO contact_messages (kind, name, email, subject, message) VALUES
('general','Demo Visitor','visitor@example.com','Demonstration message','This is demonstration content to show the contact inbox.');

INSERT INTO admin_logs (admin_id, action, target_type, target_id, details, ip_address) VALUES
(1,'approve_claim','claim',1,'Approved claim #1 for item #6','127.0.0.1');

CREATE TABLE student_biometrics (
 user_id INT UNSIGNED NOT NULL PRIMARY KEY, encrypted_file VARCHAR(80) NULL,
 consent_at DATETIME NOT NULL, consent_version VARCHAR(20) NOT NULL,
 verification_status ENUM('pending','manual_review','verified','rejected','deleted') NOT NULL DEFAULT 'pending',
 reviewed_by INT UNSIGNED NULL, reviewed_at DATETIME NULL, deletion_requested_at DATETIME NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_biometric_user FOREIGN KEY(user_id) REFERENCES users(user_id) ON DELETE CASCADE,
 CONSTRAINT fk_biometric_reviewer FOREIGN KEY(reviewed_by) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;
CREATE TABLE student_admin_audit (
 audit_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, admin_id INT UNSIGNED NOT NULL,
 student_user_id INT UNSIGNED NULL, action VARCHAR(60) NOT NULL, details VARCHAR(300) NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_student_audit_admin FOREIGN KEY(admin_id) REFERENCES users(user_id),
 CONSTRAINT fk_student_audit_student FOREIGN KEY(student_user_id) REFERENCES users(user_id) ON DELETE SET NULL,
 KEY idx_student_audit_created(created_at)
) ENGINE=InnoDB;

CREATE TABLE auth_login_attempts (
 ip_hash CHAR(64) NOT NULL, identity_hash CHAR(64) NOT NULL,
 attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0, window_started DATETIME NOT NULL,
 PRIMARY KEY(ip_hash,identity_hash), KEY idx_auth_attempt_window(window_started)
) ENGINE=InnoDB;
