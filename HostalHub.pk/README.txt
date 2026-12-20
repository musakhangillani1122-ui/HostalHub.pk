HostelHub.pk - A verified hostel search and booking platform for students
Web Engineering Major Assignment - Musawer Khan - ID 16380 - Instructor: Kazim Ullah

TECHNOLOGIES
  HTML + CSS (Bootstrap 5)  responsive pages for mobile and desktop, 3D-style design (depth shadows,
                            3D buttons, isometric SVG building)
  JavaScript                live filters, form checks, photo preview, plan total, show/hide password,
                            3D tilt cards, moving 3D scene, fade-up animations
  PHP                       sessions, roles, booking logic, file uploads, payments
  MySQL (MariaDB in XAMPP)  15 tables (users, universities, hostels, rooms, facilities, photos, bookings, reviews ...)

HOW TO RUN (XAMPP)
  1. Put this folder in  C:\xampp\htdocs\HostalHub.pk  (or D:\Xamp\htdocs\HostalHub.pk)
  2. Start Apache and MySQL in the XAMPP Control Panel.
  3. Open http://localhost/phpmyadmin -> Import -> choose hostelhub.sql -> Go
  4. (Optional, for a demo) Import -> choose demo_data.sql -> Go
     After every update, import BOTH files again (the tables change).
  5. Open http://localhost/HostalHub.pk
  If the folder name is different, change BASE_URL in includes/config.php.

ACCOUNTS  (demo pictures are 3D drawings marked "DEMO PICTURE"; owners upload real photos)
  Admin:     admin@hostelhub.pk   /  Admin@123
  Demo data (password Demo@123 for all):
    Owners:   ahmad@demo.pk (Premium), bilal@demo.pk (Standard), imran@demo.pk (waiting for approval)
    Students: ali@demo.pk, sana@demo.pk, hamza@demo.pk

LAYOUTS
  1. Public website (everyone): Home, Explore hostels, About, Contact, Privacy policy, one Login,
     and Create account with a separate form for Students (free) and Hostel owners (plan + payment).
     Home: search by City + University + Budget, popular locations, featured hostels, why HostelHub.pk,
     how we verify, pricing, questions and answers.
  2. Three dashboards with their own side menu, bell (notifications) and profile menu:
     Student:  Overview, Find hostels, Compare hostels, My bookings, Favorites, Reviews, Profile, Logout
     Owner:    Overview, My hostels, Add new hostel, Manage rooms, Booking requests, Reviews, Earnings,
               My plan, Profile, Logout
     Admin:    Overview, Manage students, Manage owners, Manage hostels, Hostel verification,
               Booking management, Reviews & complaints, Payments, Reports, Settings, Profile, Logout

FEATURES
  Student (free): Overview with 4 numbers (total, pending, approved, saved) and hostels recommended
    near his university; location search "near my university" (Peshawar, Islamabad, Lahore),
    live filters (city, area, rent, room size, boys/girls, facilities), sort, "Show on map" for the results,
    hostel page with labeled photos, a map with Directions (Google Maps), all facilities as Available / Not available,
    booking request with a status tracker (Pending / Approved / Rejected / Cancelled), cancel,
    favorites, compare up to 3 hostels side by side, reviews (only after an approved booking),
    report wrong information, notifications, profile (name, phone, university, password).
  Hostel owner (paid plan): registers a hostel in 6 steps with ticks (1 Details, 2 Location: pin on the map,
    3 Facilities, 4 Rooms, 5 Photos, 6 Send for verification); Overview (total hostels, available seats, occupied seats, pending requests,
    recent requests with approve/reject, listings, room availability bars); register with plan + payment
    proof; add hostels; rooms by size (e.g. 6 rooms x 2 seats) with rent, free seats and room facilities;
    "Student moved in / Student left" for walk-in students; labeled photos; send for verification;
    reviews of his hostels; Earnings (expected rent = occupied seats x rent, because students pay him
    directly); renew or change plan.
  Admin: sees the map pin and the facilities when verifying a hostel; Overview (students, owners, hostels, pending approvals, new users, hostel approval requests,
    recent complaints, platform activity); approve owners after checking payment; 4-point hostel checklist;
    duplicate-photo warnings; block/unblock users; all bookings with filters; complaints, reviews and
    contact messages; Reports with monthly charts; Settings (fees, payment accounts, contact details,
    plan prices and limits, add universities) without changing code.
  Everyone gets notifications (the bell): booking approved/rejected, new request, hostel verified, payments.

TRUST FEATURES
  1. Admin checklist: photos, address, phone and owner identity before the Verified badge.
  2. Required labeled photos: front gate, room, washroom and kitchen.
  3. Duplicate check: every photo gets a SHA-256 fingerprint (exact copy) and an average hash
     (look-alike, even resized). A photo already used by another hostel is flagged for the admin.
  4. Student reports: 3 open reports hide a hostel until the admin reviews them.
     Reviews ask whether the facilities matched the listing.
  Editing a verified hostel's details or adding photos sends it back for verification.

BUSINESS MODEL
  Students use the site free. Owners pay a one-time verification fee (Rs 1,000) and a monthly plan:
  Basic Rs 1,000 (1 hostel), Standard Rs 2,500 (3 hostels), Premium Rs 5,000 (unlimited + top of search).
  12 months = price of 10. When a plan ends, the owner's hostels are hidden until he renews.
  Payments are made by JazzCash / Easypaisa / bank and checked by the admin (transaction ID + receipt).

SECURITY
  Passwords stored as hashes (password_hash), prepared statements everywhere (no SQL injection),
  htmlspecialchars on all output (no XSS), CSRF token on every form, each role opens only its own
  pages, uploaded files checked by content, receipts folder locked, no scripts run from uploads,
  seat approval uses a conditional UPDATE so two students can never take the last seat.

FOLDERS
  index.php, hostels.php, hostel.php, compare.php   public pages
  login.php, register.php, logout.php               accounts
  student/  owner/  admin/                          pages of each role
  includes/                                         settings, database, shared functions and layout
  assets/css, assets/js                             styles and JavaScript
  uploads/hostels, uploads/receipts                 uploaded photos and payment receipts
  hostelhub.sql, demo_data.sql                      database and optional demo data

MAPS
  Maps use OpenStreetMap through the free Leaflet library (no API key). The computer needs internet to show
  the map pictures. The demo hostels are pinned at approximate places in their areas.
