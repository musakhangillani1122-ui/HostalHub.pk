<?php
// privacy.php - what data HostelHub.pk keeps and why.
require_once __DIR__ . '/includes/init.php';
$layout     = 'website';
$page_title = 'Privacy policy';
require __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center">
  <div class="col-lg-9">
    <div class="hh-panel hh-legal">
      <h1 class="h3 fw-bold mb-1">Privacy policy</h1>
      <p class="text-muted">This policy explains what information <?= e(APP_NAME) ?> keeps, why, and who can see it.</p>

      <h2>1. What we collect</h2>
      <ul>
        <li><strong>Account details:</strong> name, email, phone number and, for students, your university.</li>
        <li><strong>Booking requests:</strong> the room, move-in date and the message you send to an owner.</li>
        <li><strong>Hostel listings:</strong> details, rooms and photos uploaded by owners.</li>
        <li><strong>Payments:</strong> for owners, the plan, amount, transaction ID and receipt picture.</li>
        <li><strong>Reviews and reports</strong> you write about hostels.</li>
      </ul>

      <h2>2. How we use it</h2>
      <ul>
        <li>To show hostels, send booking requests and tell you the owner's answer.</li>
        <li>To verify hostels and owners, and to check payments.</li>
        <li>To keep the platform safe: fake listings, copied photos and abuse are checked and removed.</li>
      </ul>

      <h2>3. Who can see your information</h2>
      <ul>
        <li>When you send a booking request, the <strong>hostel owner</strong> sees your name, email, phone and message.</li>
        <li>Reviews show your <strong>name</strong> to everyone. Reports are seen only by the admin.</li>
        <li>Payment receipts are private: only the admin can open them.</li>
        <li>We never sell your information.</li>
      </ul>

      <h2>4. How we protect it</h2>
      <ul>
        <li>Passwords are stored as secure hashes, never as plain text.</li>
        <li>Every form is protected against fake requests from other websites.</li>
        <li>Uploaded files are checked, and receipts are kept in a locked folder.</li>
      </ul>

      <h2>5. Your choices</h2>
      <ul class="mb-4">
        <li>You can change your name, phone and password on your <strong>Profile</strong> page.</li>
        <li>To delete your account, send a request from the <a href="<?= url('contact.php') ?>">Contact</a> page.</li>
      </ul>
      <p class="small text-muted mb-0">Last updated: <?= date('d F Y') ?>. This is a university project; the policy describes how the website is built to work.</p>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
