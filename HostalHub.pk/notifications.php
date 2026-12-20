<?php
// notifications.php - all notifications of the logged-in person (the bell).
// notifications.php?open=5 marks one as read and opens its page.
require_once __DIR__ . '/includes/init.php';

$user = require_login();

// Clicked one in the bell: mark it read and go to its page
if (isset($_GET['open'])) {
    $n = db_one('SELECT * FROM notifications WHERE id = ? AND user_id = ?', [(int)$_GET['open'], $user['id']]);
    if ($n) {
        db_run('UPDATE notifications SET is_read = 1 WHERE id = ?', [$n['id']]);
        redirect(safe_back($n['link'], dashboard_path($user['role'])));
    }
    redirect('notifications.php');
}

$items = db_all('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 100', [$user['id']]);
// Opening this page counts as reading them all
db_run('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0', [$user['id']]);

$page_title = 'Notifications';
require __DIR__ . '/includes/header.php';
?>
<h1 class="h4 mb-3">Notifications</h1>
<div class="hh-panel">
  <?php if (!$items): ?>
    <p class="text-muted mb-0">No notifications yet. You will see booking answers, payments and verification news here.</p>
  <?php endif; ?>
  <?php foreach ($items as $n): ?>
    <div class="hh-list-item">
      <span class="hh-kpi-icon <?= $n['is_read'] ? 'c-navy' : 'c-teal' ?>" style="width: 40px; height: 40px; font-size: 1.05rem"><i class="bi bi-bell"></i></span>
      <div class="flex-grow-1">
        <div class="<?= $n['is_read'] ? '' : 'fw-semibold' ?>"><?= e($n['message']) ?></div>
        <div class="small text-muted"><?= e(date('d M Y, g:i a', strtotime($n['created_at']))) ?></div>
      </div>
      <?php if ($n['link']): ?><a href="<?= url(safe_back($n['link'], dashboard_path($user['role']))) ?>" class="btn btn-sm btn-outline-primary">Open</a><?php endif; ?>
    </div>
  <?php endforeach; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
