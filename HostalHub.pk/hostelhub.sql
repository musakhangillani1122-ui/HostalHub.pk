-- ============================================================
-- HostelHub.pk - complete database (MySQL / MariaDB, XAMPP)
-- Import in phpMyAdmin: Import tab -> choose this file -> Go
-- WARNING: importing it again deletes all data and starts fresh.
-- Optional: then import demo_data.sql to fill the site with sample hostels.
-- ============================================================

CREATE DATABASE IF NOT EXISTS hostelhub
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE hostelhub;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS contact_messages;
DROP TABLE IF EXISTS settings;
DROP TABLE IF EXISTS subscriptions;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS plans;
DROP TABLE IF EXISTS reports;
DROP TABLE IF EXISTS shortlist;
DROP TABLE IF EXISTS reviews;
DROP TABLE IF EXISTS bookings;
DROP TABLE IF EXISTS hostel_checks;
DROP TABLE IF EXISTS hostel_photos;
DROP TABLE IF EXISTS hostel_facilities;
DROP TABLE IF EXISTS facilities;
DROP TABLE IF EXISTS rooms;
DROP TABLE IF EXISTS hostels;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS universities;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. Users: students, hostel owners and admins share one table.
--    "role" decides which pages a person can open.
--    Owners start as 'pending' until an admin approves them.
CREATE TABLE users (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(100) NOT NULL,
  email       VARCHAR(150) NOT NULL UNIQUE,
  password    VARCHAR(255) NOT NULL,            -- password hash, never plain text
  role        ENUM('student','owner','admin') NOT NULL DEFAULT 'student',
  phone       VARCHAR(20),
  status      ENUM('pending','active','blocked') NOT NULL DEFAULT 'active',
  university_id INT NULL,                       -- students: where they study (for recommended hostels)
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 1b. Universities: students search "hostels near my university". Each hostel names its nearest one.
CREATE TABLE universities (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(150) NOT NULL UNIQUE,
  short_name  VARCHAR(20)  NOT NULL,
  city        VARCHAR(80)  NOT NULL
) ENGINE=InnoDB;
ALTER TABLE users ADD FOREIGN KEY (university_id) REFERENCES universities(id) ON DELETE SET NULL;

-- 2. Hostels: owned by one owner. Shown to students only when 'approved', the owner's plan is active
--    and fewer than 3 students have open reports about it.
CREATE TABLE hostels (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  owner_id       INT NOT NULL,
  name           VARCHAR(150) NOT NULL,
  city           VARCHAR(80)  NOT NULL,
  area           VARCHAR(100) NOT NULL,
  address        VARCHAR(255),
  university_id  INT NULL,                       -- nearest university (location search)
  distance_km    DECIMAL(4,1),                  -- distance from that university in km
  latitude       DECIMAL(9,6) NULL,             -- map pin set by the owner (OpenStreetMap)
  longitude      DECIMAL(9,6) NULL,
  type           ENUM('boys','girls') NOT NULL,
  description    TEXT,
  rules          TEXT,
  contact_phone  VARCHAR(20),
  -- Key information students ask about before booking
  security_deposit INT NOT NULL DEFAULT 0,       -- one-time refundable deposit (Rs), 0 = none
  meals          ENUM('included','paid','none') NOT NULL DEFAULT 'none',   -- mess food in the rent, extra, or no mess
  bills_included TINYINT NOT NULL DEFAULT 0,     -- 1 = electricity/gas bills are inside the rent
  gate_closing   TIME NULL,                      -- gate closing time (NULL = open 24 hours)
  status         ENUM('draft','pending','approved','rejected','suspended') NOT NULL DEFAULT 'draft',
                 -- draft = owner still adding rooms/photos, pending = waiting for the admin check
  admin_note     VARCHAR(255),                  -- reason shown to the owner after a rejection
  verified_at    TIMESTAMP NULL DEFAULT NULL,
  created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (university_id) REFERENCES universities(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 3. Rooms: one row per room type of a hostel (e.g. "Double sharing").
-- One row = one KIND of room, e.g. "6 rooms of 2 seats each, Rs 12,000 per seat, AC + attached washroom".
CREATE TABLE rooms (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  hostel_id        INT NOT NULL,
  room_type        VARCHAR(40) NOT NULL,          -- label made by the system, e.g. "2-seater room"
  seats_per_room   TINYINT NOT NULL DEFAULT 1,    -- 1 = single, 2 = 2-seater, 3 = 3-seater ...
  room_count       INT NOT NULL DEFAULT 1,        -- how many rooms of this kind
  rent             INT NOT NULL,                  -- monthly rent per seat
  total_seats      INT NOT NULL,                  -- = room_count x seats_per_room
  available_seats  INT NOT NULL,                  -- free seats right now (goes down when a booking is approved)
  features         SET('attached_bath','ac','fan','heater','cupboard','study_table','balcony','mattress') NOT NULL DEFAULT '',
  FOREIGN KEY (hostel_id) REFERENCES hostels(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4. Facilities and the link table hostel <-> facility.
CREATE TABLE facilities (
  id    INT AUTO_INCREMENT PRIMARY KEY,
  name  VARCHAR(60) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE hostel_facilities (
  hostel_id    INT NOT NULL,
  facility_id  INT NOT NULL,
  PRIMARY KEY (hostel_id, facility_id),
  FOREIGN KEY (hostel_id)   REFERENCES hostels(id)    ON DELETE CASCADE,
  FOREIGN KEY (facility_id) REFERENCES facilities(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 5. Photos: each photo has a label (gate, room, ...) and two fingerprints.
--    file_hash  = exact copy detector (SHA-256 of the file)
--    phash      = look-alike detector (64-bit average hash of the picture)
--    flagged    = 1 when the photo looks like one used in another hostel
CREATE TABLE hostel_photos (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  hostel_id     INT NOT NULL,
  filename      VARCHAR(255) NOT NULL,          -- path under /uploads/
  label         ENUM('front_gate','room','washroom','kitchen','facility','other') NOT NULL DEFAULT 'other',
  caption       VARCHAR(120),
  file_hash     CHAR(64),
  phash         CHAR(16),
  flagged       TINYINT NOT NULL DEFAULT 0,
  duplicate_of  INT NULL,                       -- hostel id that already used a similar photo
  uploaded_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (hostel_id) REFERENCES hostels(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 6. Admin verification checklist (one row per hostel).
CREATE TABLE hostel_checks (
  hostel_id   INT PRIMARY KEY,
  photos_ok   TINYINT NOT NULL DEFAULT 0,
  address_ok  TINYINT NOT NULL DEFAULT 0,
  phone_ok    TINYINT NOT NULL DEFAULT 0,
  owner_ok    TINYINT NOT NULL DEFAULT 0,
  notes       VARCHAR(255),
  admin_id    INT NULL,
  checked_at  TIMESTAMP NULL DEFAULT NULL,
  FOREIGN KEY (hostel_id) REFERENCES hostels(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 7. Bookings: a student's request for a room, answered by the owner.
CREATE TABLE bookings (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  student_id    INT NOT NULL,
  room_id       INT NOT NULL,
  move_in_date  DATE NULL,
  message       VARCHAR(255),
  status        ENUM('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
  request_date  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  decided_at    TIMESTAMP NULL DEFAULT NULL,
  FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (room_id)    REFERENCES rooms(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 8. Reviews: only students with an approved booking can write one.
--    facilities_matched = "did the facilities match the listing?" (1 = yes)
CREATE TABLE reviews (
  id                  INT AUTO_INCREMENT PRIMARY KEY,
  hostel_id           INT NOT NULL,
  student_id          INT NOT NULL,
  rating              TINYINT NOT NULL,
  comment             TEXT,
  facilities_matched  TINYINT NOT NULL DEFAULT 1,
  created_at          TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY one_review_each (hostel_id, student_id),
  FOREIGN KEY (hostel_id)  REFERENCES hostels(id) ON DELETE CASCADE,
  FOREIGN KEY (student_id) REFERENCES users(id)   ON DELETE CASCADE
) ENGINE=InnoDB;

-- 9. Shortlist: hostels a student saved to look at later.
CREATE TABLE shortlist (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  student_id  INT NOT NULL,
  hostel_id   INT NOT NULL,
  UNIQUE KEY one_save_each (student_id, hostel_id),
  FOREIGN KEY (student_id) REFERENCES users(id)   ON DELETE CASCADE,
  FOREIGN KEY (hostel_id)  REFERENCES hostels(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 10. Reports / complaints about a hostel (wrong info, fake photos ...).
--     When several students report the same hostel it is hidden until an admin reviews it.
CREATE TABLE reports (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  hostel_id   INT NOT NULL,
  student_id  INT NOT NULL,
  reason      ENUM('fake_photos','wrong_info','wrong_facilities','other') NOT NULL,
  details     VARCHAR(500),
  status      ENUM('open','resolved','dismissed') NOT NULL DEFAULT 'open',
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  handled_at  TIMESTAMP NULL DEFAULT NULL,
  FOREIGN KEY (hostel_id)  REFERENCES hostels(id) ON DELETE CASCADE,
  FOREIGN KEY (student_id) REFERENCES users(id)   ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Owner plans and payments (added in Step 6)
-- ------------------------------------------------------------

-- 1. Plans that hostel owners can buy (price is per month).
CREATE TABLE plans (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  name           VARCHAR(40)  NOT NULL UNIQUE,
  price          INT          NOT NULL,          -- rupees per month
  max_hostels    INT          NOT NULL,          -- how many hostels the owner may list
  max_photos     INT          NOT NULL,          -- photos per hostel
  top_placement  TINYINT      NOT NULL DEFAULT 0,-- 1 = shown above other hostels in search
  description    VARCHAR(255),
  is_active      TINYINT      NOT NULL DEFAULT 1
) ENGINE=InnoDB;

-- 2. Every payment an owner sends. The admin checks it before it counts.
--    registration = verification fee + first month (paid while registering)
--    renewal      = more months, or a change to another plan
CREATE TABLE payments (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  owner_id        INT NOT NULL,
  plan_id         INT NOT NULL,
  purpose         ENUM('registration','renewal') NOT NULL,
  months          TINYINT NOT NULL DEFAULT 1,
  amount          INT NOT NULL,                  -- rupees, calculated by the server (never by the browser)
  method          ENUM('jazzcash','easypaisa','bank') NOT NULL,
  transaction_id  VARCHAR(40) NOT NULL UNIQUE,   -- UNIQUE: the same receipt can never be used twice
  receipt_file    VARCHAR(255) NOT NULL,         -- picture saved in uploads/receipts/
  status          ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  admin_note      VARCHAR(255),                  -- reason shown to the owner after a rejection
  checked_by      INT NULL,                      -- which admin checked it
  created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  decided_at      TIMESTAMP NULL DEFAULT NULL,
  FOREIGN KEY (owner_id)   REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (plan_id)    REFERENCES plans(id),
  FOREIGN KEY (checked_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 3. Paid periods. One row per approved payment: "this owner has this plan from .. to ..".
CREATE TABLE subscriptions (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  owner_id    INT  NOT NULL,
  plan_id     INT  NOT NULL,
  payment_id  INT  NOT NULL,
  start_date  DATE NOT NULL,
  end_date    DATE NOT NULL,
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (owner_id)   REFERENCES users(id)    ON DELETE CASCADE,
  FOREIGN KEY (plan_id)    REFERENCES plans(id),
  FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Starting data
-- ------------------------------------------------------------

-- Facilities that owners can tick.
-- Universities in Peshawar (the admin can add more in phpMyAdmin)
INSERT INTO universities (name, short_name, city) VALUES
  ('University of Peshawar', 'UOP', 'Peshawar'),
  ('City University of Science and IT', 'CUSIT', 'Peshawar'),
  ('Institute of Management Sciences', 'IMSciences', 'Peshawar'),
  ('Islamia College University', 'ICP', 'Peshawar'),
  ('University of Engineering and Technology', 'UET', 'Peshawar'),
  ('Khyber Medical University', 'KMU', 'Peshawar'),
  ('The University of Agriculture', 'AUP', 'Peshawar'),
  ('Sarhad University of Science and IT', 'SUIT', 'Peshawar'),
  ('Iqra National University', 'INU', 'Peshawar'),
  ('Qurtuba University', 'QU', 'Peshawar'),
  ('National University of Sciences and Technology', 'NUST', 'Islamabad'),
  ('COMSATS University Islamabad', 'COMSATS', 'Islamabad'),
  ('Quaid-i-Azam University', 'QAU', 'Islamabad'),
  ('University of the Punjab', 'PU', 'Lahore'),
  ('University of Engineering and Technology Lahore', 'UET Lahore', 'Lahore'),
  ('Lahore University of Management Sciences', 'LUMS', 'Lahore');

INSERT INTO facilities (name) VALUES
  ('Wi-Fi'), ('Meals'), ('Laundry'), ('Generator / UPS'),
  ('Hot water'), ('Study room'), ('Air conditioning'), ('Parking'),
  ('CCTV security'), ('Water filter');

-- First admin account.
--   Email:    admin@hostelhub.pk
--   Password: Admin@123   (change it after the first login: Profile page)
INSERT INTO users (name, email, password, role, phone, status) VALUES
  ('Site Admin', 'admin@hostelhub.pk',
   '$2y$10$BaMvEsxu8Eb9Y5rr9X/vWOJpjTQ4Jbr1xfbQetpanc.gWP1gOFC4e',
   'admin', '', 'active');

-- The three plans owners can buy.
INSERT INTO plans (name, price, max_hostels, max_photos, top_placement, description) VALUES
  ('Basic',    1000,   1, 10, 0, '1 hostel, 10 photos, booking requests'),
  ('Standard', 2500,   3, 20, 0, 'Up to 3 hostels, 20 photos each, booking stats'),
  ('Premium',  5000, 999, 50, 1, 'Unlimited hostels, 50 photos each, top placement in search');

-- ------------------------------------------------------------
-- Settings, notifications and contact messages
-- ------------------------------------------------------------

-- Settings the admin can change on the Settings page (fees, payment accounts, rules)
CREATE TABLE settings (
  name   VARCHAR(50) PRIMARY KEY,
  value  VARCHAR(255) NOT NULL
) ENGINE=InnoDB;
INSERT INTO settings (name, value) VALUES
  ('verification_fee',  '1000'),
  ('report_hide_limit', '3'),
  ('pay_jazzcash',  '0300-0000000  (Account title: HostelHub.pk)'),
  ('pay_easypaisa', '0345-0000000  (Account title: HostelHub.pk)'),
  ('pay_bank',      'Meezan Bank, IBAN PK00 MEZN 0000 0000 0000 0000  (HostelHub.pk)'),
  ('contact_email', 'support@hostelhub.pk'),
  ('contact_phone', '0300-0000000');

-- The bell: short messages for one user, e.g. "Your booking was approved"
CREATE TABLE notifications (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  user_id     INT NOT NULL,
  message     VARCHAR(255) NOT NULL,
  link        VARCHAR(255),                 -- page to open when the user clicks it
  is_read     TINYINT NOT NULL DEFAULT 0,
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX (user_id, is_read)
) ENGINE=InnoDB;

-- Messages sent from the Contact page
CREATE TABLE contact_messages (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(100) NOT NULL,
  email       VARCHAR(150) NOT NULL,
  subject     VARCHAR(150) NOT NULL,
  message     TEXT NOT NULL,
  is_read     TINYINT NOT NULL DEFAULT 0,
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
