-- ============================================================
-- HostelHub.pk - DEMO DATA (optional)
-- Import AFTER hostelhub.sql to fill the site with sample hostels for the presentation.
-- Every demo account uses the password:  Demo@123
--   Owners:   ahmad@demo.pk (Premium plan), bilal@demo.pk (Standard plan), imran@demo.pk (waiting for approval)
--   Students: ali@demo.pk, sana@demo.pk, hamza@demo.pk
--   Admin:    admin@hostelhub.pk / Admin@123 (from hostelhub.sql)
-- Pictures are simple drawings marked "DEMO PHOTO" (in uploads/hostels and uploads/receipts).
-- Dates use CURDATE(), so the demo plans are always active on the day you import.
-- ============================================================
USE hostelhub;

INSERT INTO users (id, name, email, password, role, phone, status, created_at) VALUES
  (101, 'Ahmad Khan', 'ahmad@demo.pk', '$2y$10$ZtvsT/Yg.qbh3vZCcMG0vOgzLEsy.3YBgh0JnBYazJxbaVA0R7ncu', 'owner', '03001110001', 'active', DATE_SUB(NOW(), INTERVAL 40 DAY)),
  (102, 'Bilal Ahmed', 'bilal@demo.pk', '$2y$10$ZtvsT/Yg.qbh3vZCcMG0vOgzLEsy.3YBgh0JnBYazJxbaVA0R7ncu', 'owner', '03001110002', 'active', DATE_SUB(NOW(), INTERVAL 30 DAY)),
  (103, 'Imran Shah', 'imran@demo.pk', '$2y$10$ZtvsT/Yg.qbh3vZCcMG0vOgzLEsy.3YBgh0JnBYazJxbaVA0R7ncu', 'owner', '03001110003', 'pending', DATE_SUB(NOW(), INTERVAL 1 DAY)),
  (111, 'Ali Raza', 'ali@demo.pk', '$2y$10$ZtvsT/Yg.qbh3vZCcMG0vOgzLEsy.3YBgh0JnBYazJxbaVA0R7ncu', 'student', '03111110011', 'active', DATE_SUB(NOW(), INTERVAL 20 DAY)),
  (112, 'Sana Gul', 'sana@demo.pk', '$2y$10$ZtvsT/Yg.qbh3vZCcMG0vOgzLEsy.3YBgh0JnBYazJxbaVA0R7ncu', 'student', '03111110012', 'active', DATE_SUB(NOW(), INTERVAL 12 DAY)),
  (113, 'Hamza Afridi', 'hamza@demo.pk', '$2y$10$ZtvsT/Yg.qbh3vZCcMG0vOgzLEsy.3YBgh0JnBYazJxbaVA0R7ncu', 'student', '03111110013', 'active', DATE_SUB(NOW(), INTERVAL 8 DAY));

-- Payments (registration = verification fee + first month). Imran's is still waiting for the admin.
INSERT INTO payments (id, owner_id, plan_id, purpose, months, amount, method, transaction_id, receipt_file, status, checked_by, created_at, decided_at) VALUES
  (101, 101, (SELECT id FROM plans WHERE name='Premium'),  'registration', 1, 6000, 'jazzcash',  'JC20261201A', 'demo_receipt_JC20261201A.png', 'approved', 1, DATE_SUB(NOW(), INTERVAL 40 DAY), DATE_SUB(NOW(), INTERVAL 39 DAY)),
  (102, 102, (SELECT id FROM plans WHERE name='Standard'), 'registration', 1, 3500, 'easypaisa', 'EP20261203B', 'demo_receipt_EP20261203B.png', 'approved', 1, DATE_SUB(NOW(), INTERVAL 30 DAY), DATE_SUB(NOW(), INTERVAL 29 DAY)),
  (103, 101, (SELECT id FROM plans WHERE name='Premium'),  'renewal',      1, 5000, 'jazzcash',  'JC20261210D', 'demo_receipt_JC20261210D.png', 'approved', 1, DATE_SUB(NOW(), INTERVAL 10 DAY), DATE_SUB(NOW(), INTERVAL 9 DAY)),
  (104, 103, (SELECT id FROM plans WHERE name='Basic'),    'registration', 1, 2000, 'jazzcash',  'JC20261215C', 'demo_receipt_JC20261215C.png', 'pending',  NULL, DATE_SUB(NOW(), INTERVAL 1 DAY), NULL);

-- Active plans: they always run from today, so the demo works whenever it is imported.
INSERT INTO subscriptions (owner_id, plan_id, payment_id, start_date, end_date) VALUES
  (101, (SELECT id FROM plans WHERE name='Premium'),  103, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 24 DAY)),
  (102, (SELECT id FROM plans WHERE name='Standard'), 102, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 11 DAY));

-- Hostels (Khyber Residency is waiting for verification, to show the admin checklist)
INSERT INTO hostels (id, owner_id, name, city, area, address, distance_km, type, description, rules, contact_phone, status, verified_at, created_at) VALUES
  (101, 101, 'Green View Boys Hostel', 'Peshawar', 'University Town', 'House 12, Street 4, University Town', 1.2, 'boys', 'A clean, quiet boys hostel a short walk from the University of Peshawar. Rooms are cleaned every day and three meals (breakfast, lunch, dinner) are served in the mess. A backup generator keeps the Wi-Fi and lights on during load-shedding. Each student gets a bed, a cupboard with a lock, a study table and a chair. The study room is open until 2 am during exams.', 'Gate closes at 11:00 pm.\nGuests allowed in the visitors room only.\nMonthly rent is paid by the 5th.', '0300 1110001', 'approved', DATE_SUB(NOW(), INTERVAL 35 DAY), DATE_SUB(NOW(), INTERVAL 37 DAY)),
  (102, 101, 'Al-Noor Girls Hostel', 'Peshawar', 'Hayatabad Phase 3', 'Street 7, Sector F-3, Phase 3, Hayatabad', 4.5, 'girls', 'A safe girls hostel with a female warden living on site and CCTV at every entrance. All rooms are air-conditioned and washrooms are attached. Breakfast and dinner are included; lunch is available in the mess. A van to IMSciences and the University of Peshawar runs every morning at 7:30 and returns at 3:00 pm.', 'Gate closes at 8:00 pm.\nOnly parents may visit, on Sundays.\nNo cooking in rooms.', '0300 1110004', 'approved', DATE_SUB(NOW(), INTERVAL 20 DAY), DATE_SUB(NOW(), INTERVAL 22 DAY)),
  (103, 102, 'Student Inn', 'Peshawar', 'Board Bazar', 'Main Jamrud Road, near Board Bazar', 2.8, 'boys', 'A budget hostel for students who want low rent. Shared four-seat rooms and a dormitory, filtered drinking water, and a mess that serves simple meals twice a day for Rs 4,500 a month (optional). Ten minutes walk to the University of Peshawar gate and close to Board Bazar shops.', 'Gate closes at 10:30 pm.\nKeep the common room clean.', '0300 1110002', 'approved', DATE_SUB(NOW(), INTERVAL 25 DAY), DATE_SUB(NOW(), INTERVAL 27 DAY)),
  (104, 102, 'Khyber Residency', 'Peshawar', 'Gulbahar', 'House 45, Gulbahar No. 2', 6.0, 'boys', 'New hostel with large rooms, parking for bikes and a quiet study hall. Sent for verification.', 'Gate closes at 11:00 pm.', '0300 1110005', 'pending', NULL, DATE_SUB(NOW(), INTERVAL 4 DAY));

INSERT INTO hostel_facilities (hostel_id, facility_id) SELECT 101, id FROM facilities WHERE name IN ('Wi-Fi', 'Meals', 'Generator / UPS', 'Hot water', 'Study room', 'CCTV security');
INSERT INTO hostel_facilities (hostel_id, facility_id) SELECT 102, id FROM facilities WHERE name IN ('Wi-Fi', 'Meals', 'Laundry', 'Air conditioning', 'CCTV security', 'Water filter');
INSERT INTO hostel_facilities (hostel_id, facility_id) SELECT 103, id FROM facilities WHERE name IN ('Wi-Fi', 'Meals', 'Water filter');
INSERT INTO hostel_facilities (hostel_id, facility_id) SELECT 104, id FROM facilities WHERE name IN ('Wi-Fi', 'Parking', 'Study room', 'Hot water');

-- Nearest university of each demo hostel (location search)
UPDATE hostels SET university_id = (SELECT id FROM universities WHERE short_name = 'UOP')        WHERE id IN (101, 103);
UPDATE hostels SET university_id = (SELECT id FROM universities WHERE short_name = 'IMSciences') WHERE id = 102;
UPDATE hostels SET university_id = (SELECT id FROM universities WHERE short_name = 'CUSIT')      WHERE id = 104;

-- Key information for each demo hostel
UPDATE hostels SET security_deposit = 5000,  meals = 'included', bills_included = 1, gate_closing = '23:00:00' WHERE id = 101;
UPDATE hostels SET security_deposit = 10000, meals = 'included', bills_included = 0, gate_closing = '20:00:00' WHERE id = 102;
UPDATE hostels SET security_deposit = 0,     meals = 'paid',     bills_included = 0, gate_closing = '22:30:00' WHERE id = 103;
UPDATE hostels SET security_deposit = 6000,  meals = 'none',     bills_included = 1, gate_closing = NULL      WHERE id = 104;

-- Rooms: each row = one room size (seats per room x number of rooms), rent per seat per month.
INSERT INTO rooms (id, hostel_id, room_type, seats_per_room, room_count, rent, total_seats, available_seats, features) VALUES
  -- Green View: 6 two-seater rooms, 7 three-seater rooms, 4 single rooms (the singles are Full on purpose)
  (101, 101, '2-seater room',       2, 6, 12000, 12, 3, 'fan,cupboard,study_table,mattress'),
  (102, 101, '3-seater room',       3, 7,  9500, 21, 5, 'fan,cupboard,mattress'),
  (103, 101, 'Single room',         1, 4, 18000,  4, 0, 'attached_bath,ac,cupboard,study_table,mattress'),
  -- Al-Noor: AC rooms with attached washrooms
  (104, 102, 'Single room',         1, 6, 20000,  6, 2, 'attached_bath,ac,cupboard,study_table,mattress'),
  (105, 102, '2-seater room',       2, 5, 14000, 10, 4, 'attached_bath,ac,cupboard,mattress'),
  -- Student Inn: budget rooms
  (106, 103, '4-seater room',       4, 4,  7500, 16, 6, 'fan,cupboard'),
  (107, 103, 'Dormitory (8 seats)', 8, 2,  6000, 16, 8, 'fan'),
  -- Khyber Residency (waiting for verification)
  (108, 104, '2-seater room',       2, 4, 11000,  8, 8, 'fan,heater,cupboard,study_table,balcony,mattress');

-- Labeled photos (demo drawings; phash left empty so they never trigger the duplicate check)
INSERT INTO hostel_photos (hostel_id, filename, label, caption, flagged) VALUES
  (101, 'demo_h101_1.jpg', 'front_gate', NULL, 0),
  (101, 'demo_h101_2.jpg', 'room', 'Double sharing room', 0),
  (101, 'demo_h101_3.jpg', 'room', 'Triple sharing room', 0),
  (101, 'demo_h101_4.jpg', 'washroom', NULL, 0),
  (101, 'demo_h101_5.jpg', 'kitchen', NULL, 0),
  (101, 'demo_h101_6.jpg', 'facility', 'Study room with Wi-Fi', 0),
  (102, 'demo_h102_1.jpg', 'front_gate', NULL, 0),
  (102, 'demo_h102_2.jpg', 'room', 'Double sharing room', 0),
  (102, 'demo_h102_3.jpg', 'washroom', NULL, 0),
  (102, 'demo_h102_4.jpg', 'kitchen', NULL, 0),
  (102, 'demo_h102_5.jpg', 'facility', 'Study room with Wi-Fi', 0),
  (103, 'demo_h103_1.jpg', 'front_gate', NULL, 0),
  (103, 'demo_h103_2.jpg', 'room', 'Double sharing room', 0),
  (103, 'demo_h103_3.jpg', 'room', 'Four sharing room', 0),
  (103, 'demo_h103_4.jpg', 'washroom', NULL, 0),
  (103, 'demo_h103_5.jpg', 'kitchen', NULL, 0),
  (103, 'demo_h103_6.jpg', 'facility', 'Study room with Wi-Fi', 0),
  (104, 'demo_h104_1.jpg', 'front_gate', NULL, 0),
  (104, 'demo_h104_2.jpg', 'room', 'Double sharing room', 0),
  (104, 'demo_h104_3.jpg', 'washroom', NULL, 0),
  (104, 'demo_h104_4.jpg', 'kitchen', NULL, 0),
  (104, 'demo_h104_5.jpg', 'facility', 'Study room with Wi-Fi', 0);

-- Admin checklist: the three verified hostels passed all 4 checks
INSERT INTO hostel_checks (hostel_id, photos_ok, address_ok, phone_ok, owner_ok, notes, admin_id, checked_at) VALUES
  (101, 1, 1, 1, 1, 'Visited, owner showed property papers', 1, DATE_SUB(NOW(), INTERVAL 35 DAY)),
  (102, 1, 1, 1, 1, 'Female warden met on visit', 1, DATE_SUB(NOW(), INTERVAL 20 DAY)),
  (103, 1, 1, 1, 1, 'Phone verified, CNIC checked', 1, DATE_SUB(NOW(), INTERVAL 25 DAY)),
  (104, 0, 0, 0, 0, NULL, NULL, NULL);

-- Bookings: approved ones can be reviewed; Sana's is waiting for the owner
INSERT INTO bookings (id, student_id, room_id, move_in_date, message, status, request_date, decided_at) VALUES
  (101, 111, 101, DATE_SUB(CURDATE(), INTERVAL 10 DAY), 'I am a 3rd semester BSSE student.', 'approved', DATE_SUB(NOW(), INTERVAL 18 DAY), DATE_SUB(NOW(), INTERVAL 17 DAY)),
  (102, 113, 106, DATE_SUB(CURDATE(), INTERVAL 5 DAY),  NULL, 'approved', DATE_SUB(NOW(), INTERVAL 7 DAY), DATE_SUB(NOW(), INTERVAL 6 DAY)),
  (103, 112, 105, DATE_ADD(CURDATE(), INTERVAL 7 DAY),  'Can I move in on the weekend?', 'pending', DATE_SUB(NOW(), INTERVAL 1 DAY), NULL),
  (104, 113, 101, DATE_ADD(CURDATE(), INTERVAL 3 DAY),  NULL, 'rejected', DATE_SUB(NOW(), INTERVAL 8 DAY), DATE_SUB(NOW(), INTERVAL 8 DAY));

-- Reviews (only from approved bookings)
INSERT INTO reviews (hostel_id, student_id, rating, comment, facilities_matched, created_at) VALUES
  (101, 111, 5, 'Very clean and the generator really works during load-shedding. Food is good.', 1, DATE_SUB(NOW(), INTERVAL 3 DAY)),
  (103, 113, 3, 'Cheap and close, but the Wi-Fi is slow at night.', 0, DATE_SUB(NOW(), INTERVAL 2 DAY));

-- Shortlist and one open complaint
INSERT INTO shortlist (student_id, hostel_id) VALUES (112, 102), (111, 103);
INSERT INTO reports (hostel_id, student_id, reason, details, created_at) VALUES
  (103, 112, 'wrong_facilities', 'The listing says Wi-Fi in all rooms, but it only works in the common room.', DATE_SUB(NOW(), INTERVAL 1 DAY));

-- ------------------------------------------------------------
-- Two more cities: Islamabad and Lahore (for "Popular locations")
-- ------------------------------------------------------------
INSERT INTO hostels (id, owner_id, name, city, area, address, university_id, distance_km, type, description, rules, contact_phone,
                     security_deposit, meals, bills_included, gate_closing, status, verified_at, created_at) VALUES
  (105, 102, 'Margalla Residency', 'Islamabad', 'G-9 Markaz', 'Street 12, G-9/4, Islamabad',
   (SELECT id FROM universities WHERE short_name = 'NUST'), 2.5, 'boys',
   'A modern boys hostel in G-9, a short ride from NUST and close to G-9 Markaz shops. Rooms have attached washrooms, the mess serves three meals, and there is a quiet study hall with fast Wi-Fi.',
   'Gate closes at 11:30 pm.\nNo smoking inside the building.', '0300 1110006', 8000, 'included', 0, '23:30:00', 'approved',
   DATE_SUB(NOW(), INTERVAL 6 DAY), DATE_SUB(NOW(), INTERVAL 9 DAY)),
  (106, 101, 'Ravi View Hostel', 'Lahore', 'New Campus Road', 'Plot 8, Canal Bank Road, near Punjab University New Campus',
   (SELECT id FROM universities WHERE short_name = 'PU'), 1.0, 'girls',
   'A girls hostel one kilometre from Punjab University New Campus with a female warden, CCTV and a pick and drop van. Breakfast and dinner are included in the rent.',
   'Gate closes at 8:30 pm.\nParents must sign the guest register.', '0300 1110007', 7000, 'included', 1, '20:30:00', 'approved',
   DATE_SUB(NOW(), INTERVAL 3 DAY), DATE_SUB(NOW(), INTERVAL 5 DAY));

-- Map pins of the demo hostels (approximate locations in each area, for the demo only)
UPDATE hostels SET latitude = 34.002500, longitude = 71.496000 WHERE id = 101;   -- University Town, Peshawar
UPDATE hostels SET latitude = 33.995000, longitude = 71.452000 WHERE id = 102;   -- Hayatabad Phase 3
UPDATE hostels SET latitude = 34.003500, longitude = 71.465500 WHERE id = 103;   -- Board Bazar, Jamrud Road
UPDATE hostels SET latitude = 34.017500, longitude = 71.586000 WHERE id = 104;   -- Gulbahar
UPDATE hostels SET latitude = 33.692500, longitude = 73.026500 WHERE id = 105;   -- G-9, Islamabad
UPDATE hostels SET latitude = 31.487000, longitude = 74.305000 WHERE id = 106;   -- Canal Bank Road, Lahore

INSERT INTO hostel_facilities (hostel_id, facility_id) SELECT 105, id FROM facilities WHERE name IN ('Wi-Fi','Meals','Hot water','Study room','Generator / UPS','CCTV security');
INSERT INTO hostel_facilities (hostel_id, facility_id) SELECT 106, id FROM facilities WHERE name IN ('Wi-Fi','Meals','Laundry','CCTV security','Water filter','Air conditioning');

INSERT INTO rooms (id, hostel_id, room_type, seats_per_room, room_count, rent, total_seats, available_seats, features) VALUES
  (109, 105, '2-seater room', 2, 10, 16000, 20, 6, 'attached_bath,fan,heater,cupboard,study_table,mattress'),
  (110, 106, '2-seater room', 2,  8, 13000, 16, 5, 'attached_bath,ac,cupboard,mattress'),
  (111, 106, '3-seater room', 3,  6, 10500, 18, 7, 'fan,cupboard,study_table,mattress');

INSERT INTO hostel_photos (hostel_id, filename, label, caption, flagged) VALUES
  (105, 'demo_h105_1.jpg', 'front_gate', NULL, 0), (105, 'demo_h105_2.jpg', 'room', '2-seater room', 0),
  (105, 'demo_h105_3.jpg', 'washroom', NULL, 0),   (105, 'demo_h105_4.jpg', 'kitchen', NULL, 0),
  (105, 'demo_h105_5.jpg', 'facility', 'Study hall with Wi-Fi', 0),
  (106, 'demo_h106_1.jpg', 'front_gate', NULL, 0), (106, 'demo_h106_2.jpg', 'room', '2-seater room', 0),
  (106, 'demo_h106_3.jpg', 'room', '3-seater room', 0), (106, 'demo_h106_4.jpg', 'washroom', NULL, 0),
  (106, 'demo_h106_5.jpg', 'kitchen', NULL, 0),    (106, 'demo_h106_6.jpg', 'facility', 'Study room', 0);

INSERT INTO hostel_checks (hostel_id, photos_ok, address_ok, phone_ok, owner_ok, notes, admin_id, checked_at) VALUES
  (105, 1, 1, 1, 1, 'Video call tour + property papers', 1, DATE_SUB(NOW(), INTERVAL 6 DAY)),
  (106, 1, 1, 1, 1, 'Female warden verified by phone', 1, DATE_SUB(NOW(), INTERVAL 3 DAY));

-- Where each demo student studies (used for "Recommended for you")
UPDATE users SET university_id = (SELECT id FROM universities WHERE short_name = 'UOP')        WHERE id IN (111, 113);
UPDATE users SET university_id = (SELECT id FROM universities WHERE short_name = 'IMSciences') WHERE id = 112;

-- A few notifications so the bell has something to show
INSERT INTO notifications (user_id, message, link, is_read, created_at) VALUES
  (111, 'Good news! Your request for a 2-seater room at Green View Boys Hostel was approved. Call the owner: 0300 1110001.', 'student/bookings.php?status=approved', 0, DATE_SUB(NOW(), INTERVAL 17 DAY)),
  (113, 'Good news! Your request for a 4-seater room at Student Inn was approved. Call the owner: 0300 1110002.', 'student/bookings.php?status=approved', 0, DATE_SUB(NOW(), INTERVAL 6 DAY)),
  (101, 'New booking request from Sana Gul for a 2-seater room at Al-Noor Girls Hostel.', 'owner/bookings.php', 0, DATE_SUB(NOW(), INTERVAL 1 DAY)),
  (101, 'Ali Raza gave Green View Boys Hostel 5 stars.', 'owner/reviews.php', 1, DATE_SUB(NOW(), INTERVAL 3 DAY)),
  (1,   'New hostel owner Imran Shah registered and paid Rs 2,000. Check and approve.', 'admin/dashboard.php', 0, DATE_SUB(NOW(), INTERVAL 1 DAY)),
  (1,   'Khyber Residency was sent for verification by Bilal Ahmed.', 'admin/hostel_review.php?id=104', 0, DATE_SUB(NOW(), INTERVAL 2 DAY));

-- One message from the Contact page
INSERT INTO contact_messages (name, email, subject, message, created_at) VALUES
  ('Usman Tariq', 'usman@example.com', 'Hostel near UET Peshawar', 'Do you have verified hostels near UET Peshawar? I am starting my first semester in February.', DATE_SUB(NOW(), INTERVAL 2 DAY));
