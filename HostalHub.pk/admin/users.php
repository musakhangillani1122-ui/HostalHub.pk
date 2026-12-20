<?php
// admin/users.php - manage students and owners: search, block and unblock.
// A blocked owner's hostels disappear from search at once (visible_hostel_sql checks u.status).
require_once __DIR__ . '/../includes/init.php';

$admin = require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();
    $target = db_one("SELECT id, name, role, status FROM users WHERE id = ? AND role <> 'admin'", [(int)($_POST['user_id'] ?? 0)]);
    $action = $_POST['action'] ?? '';
    if (!$target) {
        flash('warning', 'User not found (admins cannot be blocked here).');
    } elseif ($action === 'block' && $target['status'] !== 'blocked') {
        db_run("UPDATE users SET status = 'blocked' WHERE id = ?", [$target['id']]);
        flash('info', $target['name'] . ' is blocked and logged out on the next click.');
    } elseif ($action === 'unblock' && $target['status'] === 'blocked') {
        db_run("UPDATE users SET status = 'active' WHERE id = ?", [$target['id']]);
        flash('success', $target['name'] . ' can log in again.');
    }
    redirect(safe_back($_POST['back'] ?? '', 'admin/users.php'));
}

$role = $_GET['role'] ?? '';
$q    = trim($_GET['q'] ?? '');
$sql  = "SELECT u.*,
                (SELECT COUNT(*) FROM hostels h WHERE h.owner_id = u.id)    AS hostels,
                (SELECT COUNT(*) FROM bookings b WHERE b.student_id = u.id) AS bookings
           FROM users u WHERE u.role <> 'admin'";
$params = [];
if (in_array($role, ['student', 'owner'], true)) { $sql .= ' AND u.role = ?'; $params[] = $role; }
if ($q !== '') { $sql .= ' AND (u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)'; array_push($params, "%$q%", "%$q%", "%$q%"); }
$sql .= ' ORDER BY u.created_at DESC, u.id DESC LIMIT 200';
$users = db_all($sql, $params);

$page_title = $role === 'owner' ? 'Manage owners' : ($role === 'student' ? 'Manage students' : 'Users');
$navActive  = $role === 'owner' ? 'admin/users.php?role=owner' : 'admin/users.php?role=student';
require __DIR__ . '/../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
  <div>
    <h1 class="h4 mb-1"><?= e($page_title) ?></h1>
    <p class="text-muted mb-0">Students and hostel owners. New owners are approved on the dashboard.</p>
  </div>
</div>

<div class="hh-panel">
  <form method="get" class="row g-2 mb-3">
    <div class="col-md-5"><input type="search" name="q" class="form-control" placeholder="Search name, email or phone" value="<?= e($q) ?>"></div>
    <div class="col-md-3">
      <select name="role" class="form-select">
        <option value="">Students and owners</option>
        <option value="student" <?= $role === 'student' ? 'selected' : '' ?>>Students</option>
        <option value="owner" <?= $role === 'owner' ? 'selected' : '' ?>>Owners</option>
      </select>
    </div>
    <div class="col-md-2"><button class="btn btn-primary w-100">Search</button></div>
  </form>

  <?php if (!$users): ?>
    <p class="text-muted mb-0">No users found.</p>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead><tr><th>Name</th><th>Role</th><th>Phone</th><th>Activity</th><th>Joined</th><th>Status</th><th class="text-end"></th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): ?>
          <tr>
            <td><?= e($u['name']) ?><div class="small text-muted"><?= e($u['email']) ?></div></td>
            <td><?= e(ucfirst($u['role'])) ?></td>
            <td class="small"><?= e($u['phone'] ?: '-') ?></td>
            <td class="small"><?= $u['role'] === 'owner' ? (int)$u['hostels'] . ' hostel(s)' : (int)$u['bookings'] . ' booking(s)' ?></td>
            <td class="small"><?= e(date('d M Y', strtotime($u['created_at']))) ?></td>
            <td><?= status_badge($u['status']) ?></td>
            <td class="text-end">
              <?php if ($u['status'] !== 'pending'): ?>
                <form method="post" class="d-inline" onsubmit="return confirm('<?= $u['status'] === 'blocked' ? 'Unblock' : 'Block' ?> <?= e($u['name']) ?>?');">
                  <?= csrf_field() ?>
                  <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                  <input type="hidden" name="back" value="<?= e(ltrim(substr($_SERVER['REQUEST_URI'], strlen(BASE_URL)), '/')) ?>">
                  <?php if ($u['status'] === 'blocked'): ?>
                    <button name="action" value="unblock" class="btn btn-sm btn-outline-primary">Unblock</button>
                  <?php else: ?>
                    <button name="action" value="block" class="btn btn-sm btn-outline-danger">Block</button>
                  <?php endif; ?>
                </form>
              <?php else: ?>
                <a href="<?= url('admin/dashboard.php') ?>" class="small">Approve on dashboard</a>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
