<?php
// contact.php - anyone can send a message to the HostelHub.pk team. The admin reads it under "Reviews & complaints".
require_once __DIR__ . '/includes/init.php';

$errors = [];
$me = current_user();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();
    $name    = trim($_POST['name'] ?? '');
    $email   = strtolower(trim($_POST['email'] ?? ''));
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if ($name === '' || mb_strlen($name) > 100)              $errors[] = 'Please enter your name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))          $errors[] = 'Enter a valid email address, so we can reply.';
    if ($subject === '' || mb_strlen($subject) > 150)        $errors[] = 'Write a short subject.';
    if (mb_strlen($message) < 10 || mb_strlen($message) > 2000) $errors[] = 'Write your message (10 to 2000 characters).';

    if (!$errors) {
        db_run('INSERT INTO contact_messages (name, email, subject, message) VALUES (?, ?, ?, ?)', [$name, $email, $subject, $message]);
        notify_admins('New contact message from ' . $name . ': ' . $subject, 'admin/reports.php?tab=messages');
        flash('success', 'Thank you, ' . $name . '! We received your message and will reply to ' . $email . '.');
        redirect('contact.php');
    }
}

$layout     = 'website';
$page_title = 'Contact us';
require __DIR__ . '/includes/header.php';
?>
<div class="row g-4 justify-content-center">
  <div class="col-lg-4">
    <div class="hh-panel h-100">
      <span class="hh-icon3d mb-3"><i class="bi bi-chat-dots-fill"></i></span>
      <h1 class="h4 fw-bold">Contact us</h1>
      <p class="text-muted">Questions about a hostel, your booking, or listing your hostel? Write to us.</p>
      <div class="hh-list-item"><span class="hh-kpi-icon c-teal"><i class="bi bi-envelope"></i></span><div><div class="small text-muted">Email</div><strong><?= e(setting('contact_email')) ?></strong></div></div>
      <div class="hh-list-item"><span class="hh-kpi-icon c-amber"><i class="bi bi-telephone"></i></span><div><div class="small text-muted">Phone</div><strong><?= e(setting('contact_phone')) ?></strong></div></div>
      <div class="hh-list-item"><span class="hh-kpi-icon c-blue"><i class="bi bi-clock"></i></span><div><div class="small text-muted">Hours</div><strong>Mon - Sat, 9 am - 6 pm</strong></div></div>
      <p class="small text-muted mt-3 mb-0">To report a wrong hostel listing, open the hostel and use <strong>Report wrong information</strong>. It is faster.</p>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="hh-panel">
      <h2 class="h5 fw-bold mb-3">Send a message</h2>
      <?php foreach ($errors as $err): ?><div class="alert alert-danger py-2"><?= e($err) ?></div><?php endforeach; ?>
      <form method="post" class="needs-check" novalidate>
        <?= csrf_field() ?>
        <div class="row">
          <div class="col-md-6 mb-3"><label class="form-label" for="name">Your name</label>
            <input type="text" id="name" name="name" class="form-control" maxlength="100" required value="<?= e($_POST['name'] ?? ($me['name'] ?? '')) ?>"></div>
          <div class="col-md-6 mb-3"><label class="form-label" for="email">Email</label>
            <input type="email" id="email" name="email" class="form-control" required value="<?= old('email') ?>"></div>
        </div>
        <div class="mb-3"><label class="form-label" for="subject">Subject</label>
          <input type="text" id="subject" name="subject" class="form-control" maxlength="150" required value="<?= old('subject') ?>"></div>
        <div class="mb-3"><label class="form-label" for="message">Message</label>
          <textarea id="message" name="message" class="form-control" rows="5" minlength="10" maxlength="2000" required><?= old('message') ?></textarea></div>
        <button class="btn btn-primary btn-lg"><i class="bi bi-send"></i> Send message</button>
      </form>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
