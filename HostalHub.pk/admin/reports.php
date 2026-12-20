<?php
// admin/reports.php - Reviews & complaints. Three tabs:
//   Complaints (student reports about hostels), Reviews (delete abusive ones), Contact messages (from the Contact page).
// A hostel with the report limit (3, changeable in Settings) open reports is hidden. Handling the reports makes it visible again,
// unless the admin also suspends it.
require_once __DIR__ . '/../includes/init.php';

$admin = require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();
    $tab = $_POST['tab'] ?? 'complaints';

    // Reviews tab: delete an abusive or fake review
    if ($tab === 'reviews') {
        $rev = db_one('SELECT v.id, h.name FROM reviews v JOIN hostels h ON h.id = v.hostel_id WHERE v.id = ?', [(int)($_POST['review_id'] ?? 0)]);
        if ($rev && ($_POST['action'] ?? '') === 'delete') {
            db_run('DELETE FROM reviews WHERE id = ?', [$rev['id']]);
            flash('info', 'Review of ' . $rev['name'] . ' deleted.');
        }
        redirect('admin/reports.php?tab=reviews');
    }
    // Messages tab: mark a message as read (or all of them)
    if ($tab === 'messages') {
        if (($_POST['action'] ?? '') === 'read_all') db_run('UPDATE contact_messages SET is_read = 1');
        else db_run('UPDATE contact_messages SET is_read = 1 WHERE id = ?', [(int)($_POST['message_id'] ?? 0)]);
        redirect('admin/reports.php?tab=messages');
    }

    $report = db_one("SELECT r.*, h.name AS hostel_name, h.owner_id FROM reports r JOIN hostels h ON h.id = r.hostel_id WHERE r.id = ?", [(int)($_POST['report_id'] ?? 0)]);
    $action = $_POST['action'] ?? '';

    if (!$report || $report['status'] !== 'open') {
        flash('warning', 'This report was not found or has already been handled.');
    } elseif ($action === 'dismiss') {
        // The report was not true: close it.
        db_run("UPDATE reports SET status = 'dismissed', handled_at = NOW() WHERE id = ?", [$report['id']]);
        flash('info', 'Report dismissed.');
    } elseif ($action === 'resolve') {
        // The report was true and the owner fixed it.
        db_run("UPDATE reports SET status = 'resolved', handled_at = NOW() WHERE id = ?", [$report['id']]);
        flash('success', 'Report marked as resolved.');
    } elseif ($action === 'suspend') {
        // The report was true and serious: hide the hostel and close ALL its open reports.
        db_run("UPDATE hostels SET status = 'suspended', admin_note = ? WHERE id = ?",
            ['Suspended after student reports: ' . report_reasons()[$report['reason']], $report['hostel_id']]);
        db_run("UPDATE reports SET status = 'resolved', handled_at = NOW() WHERE hostel_id = ? AND status = 'open'", [$report['hostel_id']]);
        notify((int)$report['owner_id'], $report['hostel_name'] . ' was suspended after student complaints. Contact the admin.', 'owner/hostels.php');
        flash('info', $report['hostel_name'] . ' is suspended. All its open reports are closed.');
    }
    redirect('admin/reports.php');
}

$tab = $_GET['tab'] ?? 'complaints';
if (!in_array($tab, ['complaints', 'reviews', 'messages'], true)) $tab = 'complaints';
$openCount   = (int)db_val("SELECT COUNT(*) FROM reports WHERE status = 'open'");
$unreadCount = (int)db_val('SELECT COUNT(*) FROM contact_messages WHERE is_read = 0');
$reviews  = $tab === 'reviews' ? db_all('SELECT v.*, h.name AS hostel_name, s.name AS student_name
                                           FROM reviews v JOIN hostels h ON h.id = v.hostel_id JOIN users s ON s.id = v.student_id
                                          ORDER BY v.created_at DESC LIMIT 200') : [];
$messages = $tab === 'messages' ? db_all('SELECT * FROM contact_messages ORDER BY is_read, created_at DESC LIMIT 200') : [];

$status = ($_GET['status'] ?? 'open') === 'all' ? 'all' : 'open';
$sql = "SELECT r.*, h.name AS hostel_name, h.status AS hostel_status, u.name AS student_name, u.email AS student_email,
               (SELECT COUNT(DISTINCT x.student_id) FROM reports x WHERE x.hostel_id = r.hostel_id AND x.status = 'open') AS open_count
          FROM reports r
          JOIN hostels h ON h.id = r.hostel_id
          JOIN users u   ON u.id = r.student_id";
if ($status === 'open') $sql .= " WHERE r.status = 'open'";
$sql .= ' ORDER BY r.created_at DESC, r.id DESC';
$reports = db_all($sql);
$reasons = report_reasons();

$page_title = 'Reviews & complaints';
require __DIR__ . '/../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
  <div>
    <h1 class="h4 mb-1">Reviews &amp; complaints</h1>
    <p class="text-muted mb-0">Complaints: a hostel with <?= (int)setting('report_hide_limit', '3') ?> or more open reports is hidden from students until you handle them.</p>
  </div>
</div>

<ul class="nav nav-tabs mb-3">
  <li class="nav-item"><a class="nav-link <?= $tab === 'complaints' ? 'active' : '' ?>" href="<?= url('admin/reports.php') ?>"><i class="bi bi-flag"></i> Complaints <?php if ($openCount): ?><span class="badge bg-danger"><?= $openCount ?></span><?php endif; ?></a></li>
  <li class="nav-item"><a class="nav-link <?= $tab === 'reviews' ? 'active' : '' ?>" href="<?= url('admin/reports.php?tab=reviews') ?>"><i class="bi bi-star"></i> Reviews</a></li>
  <li class="nav-item"><a class="nav-link <?= $tab === 'messages' ? 'active' : '' ?>" href="<?= url('admin/reports.php?tab=messages') ?>"><i class="bi bi-envelope"></i> Contact messages <?php if ($unreadCount): ?><span class="badge bg-primary"><?= $unreadCount ?></span><?php endif; ?></a></li>
</ul>

<?php if ($tab === 'reviews'): ?>
<div class="hh-panel">
  <p class="small text-muted">Delete a review only if it is abusive, fake or about something else. Normal bad reviews stay, so students can trust them.</p>
  <?php if (!$reviews): ?><p class="text-muted mb-0">No reviews yet.</p><?php endif; ?>
  <?php foreach ($reviews as $v): ?>
    <div class="hh-list-item align-items-start">
      <span class="hh-avatar"><?= e(mb_strtoupper(mb_substr($v['student_name'], 0, 1))) ?></span>
      <div class="flex-grow-1">
        <div class="fw-semibold"><?= e($v['student_name']) ?> <span class="small text-muted fw-normal">on <a href="<?= url('admin/hostel_review.php?id=' . (int)$v['hostel_id']) ?>"><?= e($v['hostel_name']) ?></a> &middot; <?= e(date('d M Y', strtotime($v['created_at']))) ?></span></div>
        <div><?= stars((float)$v['rating']) ?> <span class="small <?= $v['facilities_matched'] ? 'text-success' : 'text-danger' ?>">&middot; facilities <?= $v['facilities_matched'] ? 'matched' : 'did not match' ?></span></div>
        <?php if ($v['comment']): ?><div class="small text-muted"><?= e($v['comment']) ?></div><?php endif; ?>
      </div>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="tab" value="reviews"><input type="hidden" name="review_id" value="<?= (int)$v['id'] ?>">
        <button name="action" value="delete" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this review for good?');"><i class="bi bi-trash"></i> Delete</button></form>
    </div>
  <?php endforeach; ?>
</div>

<?php elseif ($tab === 'messages'): ?>
<div class="hh-panel">
  <div class="d-flex justify-content-between align-items-center mb-2">
    <p class="small text-muted mb-0">Messages sent from the Contact page. Reply by email.</p>
    <?php if ($unreadCount): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="tab" value="messages">
      <button name="action" value="read_all" class="btn btn-sm btn-outline-primary">Mark all as read</button></form><?php endif; ?>
  </div>
  <?php if (!$messages): ?><p class="text-muted mb-0">No messages yet.</p><?php endif; ?>
  <?php foreach ($messages as $m): ?>
    <div class="hh-list-item align-items-start <?= $m['is_read'] ? '' : 'hh-unread' ?>">
      <span class="hh-kpi-icon <?= $m['is_read'] ? 'c-navy' : 'c-blue' ?>" style="width: 40px; height: 40px; font-size: 1rem"><i class="bi bi-envelope<?= $m['is_read'] ? '-open' : '-fill' ?>"></i></span>
      <div class="flex-grow-1 min-w-0">
        <div class="fw-semibold"><?= e($m['subject']) ?></div>
        <div class="small text-muted"><?= e($m['name']) ?> &middot; <a href="mailto:<?= e($m['email']) ?>?subject=<?= e(rawurlencode('Re: ' . $m['subject'])) ?>"><?= e($m['email']) ?></a> &middot; <?= e(date('d M Y, g:i a', strtotime($m['created_at']))) ?></div>
        <div class="small mt-1" style="white-space: pre-line"><?= e($m['message']) ?></div>
      </div>
      <?php if (!$m['is_read']): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="tab" value="messages"><input type="hidden" name="message_id" value="<?= (int)$m['id'] ?>">
        <button class="btn btn-sm btn-outline-secondary">Mark read</button></form><?php endif; ?>
    </div>
  <?php endforeach; ?>
</div>

<?php else: ?>
<div class="hh-panel">
  <ul class="nav nav-pills mb-3">
    <li class="nav-item"><a class="nav-link <?= $status === 'open' ? 'active' : '' ?>" href="<?= url('admin/reports.php') ?>">Open</a></li>
    <li class="nav-item"><a class="nav-link <?= $status === 'all' ? 'active' : '' ?>" href="<?= url('admin/reports.php?status=all') ?>">All</a></li>
  </ul>

  <?php if (!$reports): ?>
    <p class="text-muted mb-0">No reports here.</p>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead><tr><th>Hostel</th><th>Problem</th><th>From</th><th>Status</th><th class="text-end">Action</th></tr></thead>
        <tbody>
        <?php foreach ($reports as $r): ?>
          <tr>
            <td><a href="<?= url('admin/hostel_review.php?id=' . (int)$r['hostel_id']) ?>"><?= e($r['hostel_name']) ?></a>
              <div class="small"><?= status_badge($r['hostel_status']) ?>
                <?php if ($r['open_count'] >= (int)setting('report_hide_limit', '3')): ?><span class="badge bg-dark">Hidden: <?= (int)$r['open_count'] ?> reports</span><?php endif; ?></div></td>
            <td><strong class="small"><?= e($reasons[$r['reason']]) ?></strong><div class="small"><?= e($r['details']) ?></div></td>
            <td class="small"><?= e($r['student_name']) ?><div class="text-muted"><?= e(date('d M Y', strtotime($r['created_at']))) ?></div></td>
            <td><?= status_badge($r['status']) ?></td>
            <td class="text-end text-nowrap">
              <?php if ($r['status'] === 'open'): ?>
                <form method="post" class="d-inline">
                  <?= csrf_field() ?><input type="hidden" name="report_id" value="<?= (int)$r['id'] ?>">
                  <button name="action" value="resolve" class="btn btn-sm btn-outline-primary" title="True, and the owner fixed it">Resolved</button>
                  <button name="action" value="dismiss" class="btn btn-sm btn-outline-secondary" title="Not true">Dismiss</button>
                  <button name="action" value="suspend" class="btn btn-sm btn-outline-danger" title="True and serious: hide the hostel" onclick="return confirm('Suspend this hostel?');">Suspend hostel</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
