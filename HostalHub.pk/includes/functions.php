<?php
// includes/functions.php - small helper functions used by many pages.

/* ---------- Printing and links ---------- */

// Make text safe before printing it in HTML (stops people injecting scripts).
function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Build a link inside our website.  url('login.php')  ->  /HostalHub.pk/login.php
function url(string $path = ''): string {
    return BASE_URL . '/' . ltrim($path, '/');
}

// Go to another page and stop running this one.
function redirect(string $path): void {
    header('Location: ' . url($path));
    exit;
}

// Flash messages: a short message shown once on the next page.
// type is a Bootstrap colour: success, danger, warning, info
function flash(string $type, string $message): void {
    $_SESSION['flashes'][] = ['type' => $type, 'msg' => $message];
}

// Read the waiting messages and clear them so they show only once.
function take_flashes(): array {
    $list = $_SESSION['flashes'] ?? [];
    unset($_SESSION['flashes']);
    return $list;
}

// After a form with an error, show again what the person typed.
function old(string $key, $default = ''): string {
    return e($_POST[$key] ?? $default);
}

/* ---------- Database helpers (always use ? placeholders, never put user text inside the SQL) ---------- */

// Many rows:  $rows = db_all('SELECT * FROM hostels WHERE city = ?', ['Peshawar']);
function db_all(string $sql, array $params = []): array {
    global $pdo;
    $st = $pdo->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
}

// One row (or null if nothing found)
function db_one(string $sql, array $params = []): ?array {
    global $pdo;
    $st = $pdo->prepare($sql);
    $st->execute($params);
    $row = $st->fetch();
    return $row === false ? null : $row;
}

// One single value, for example a COUNT(*)
function db_val(string $sql, array $params = []) {
    global $pdo;
    $st = $pdo->prepare($sql);
    $st->execute($params);
    $v = $st->fetchColumn();
    return $v === false ? null : $v;
}

// INSERT / UPDATE / DELETE. Returns how many rows changed.
function db_run(string $sql, array $params = []): int {
    global $pdo;
    $st = $pdo->prepare($sql);
    $st->execute($params);
    return $st->rowCount();
}

/* ---------- Form safety (CSRF) ----------
   CSRF = another website tricks a logged-in user into sending a form to us.
   Defence: every form carries a secret token that only our own pages know. */

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

// Put csrf_field() inside every form that uses method="post".
function csrf_field(): string {
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

// Call this at the top of a page that handles a submitted form: it stops fake forms.
function require_post(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit('Method not allowed.');
    }
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(400);
        exit('Invalid or expired form. Go back, refresh the page and try again.');
    }
}

/* ---------- Login ---------- */

function is_logged_in(): bool {
    return isset($_SESSION['user']);
}

// The logged-in person: ['id' => 1, 'name' => 'Ali', 'role' => 'student'], or null if nobody is logged in.
function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}

// Remember this person in the session. $row is their row from the users table.
function login_user(array $row): void {
    session_regenerate_id(true);   // new session id after login (stops session stealing)
    $_SESSION['user'] = ['id' => (int)$row['id'], 'name' => $row['name'], 'role' => $row['role']];
}

/* ---------- Who can open which page (Step 5) ---------- */

// The dashboard page of each role: admin/dashboard.php, owner/dashboard.php, student/dashboard.php
function dashboard_path(string $role): string {
    return $role . '/dashboard.php';
}

// Put this at the top of a page that needs a logged-in person. It returns that person.
function require_login(): array {
    if (!is_logged_in()) {
        flash('warning', 'Please log in first.');
        redirect('login.php');
    }
    $user = current_user();

    // Ask the database again on every page: if the admin blocked this person
    // after they logged in, they are logged out at once.
    $status = db_val('SELECT status FROM users WHERE id = ?', [$user['id']]);
    if ($status !== 'active') {
        unset($_SESSION['user']);
        flash('danger', 'Your account is not active any more. Contact the admin.');
        redirect('login.php');
    }
    return $user;
}

// Put this at the top of a page that only one role may open, for example require_role('admin').
// A student who types the admin page address is sent back to their own dashboard.
function require_role(string $role): array {
    $user = require_login();
    if ($user['role'] !== $role) {
        flash('danger', 'You are not allowed to open that page.');
        redirect(dashboard_path($user['role']));
    }
    return $user;
}

// A coloured label for a status word, for example status_badge('pending') -> yellow "Pending".
function status_badge(string $status): string {
    $colours = [
        'pending'  => 'warning text-dark',
        'active'   => 'success', 'approved' => 'success', 'resolved' => 'success',
        'rejected' => 'danger',  'blocked'  => 'danger',  'suspended' => 'danger', 'open' => 'danger',
        'cancelled'=> 'secondary', 'dismissed' => 'secondary', 'draft' => 'secondary',
    ];
    $colour = $colours[$status] ?? 'secondary';
    return '<span class="badge bg-' . $colour . '">' . e(ucfirst($status)) . '</span>';
}

// A "come back to this page" address sent by a form. Only addresses inside our site are allowed;
// anything else goes to $default. (Stops a form from sending people to another website.)
function safe_back(?string $back, string $default): string {
    $back = (string)$back;
    if ($back === '' || preg_match('#^(/|[a-z]+:)#i', $back) || strpos($back, '..') !== false
        || !preg_match('#^[A-Za-z0-9_./?=&%\-\[\]+]+$#', $back)) {
        return $default;
    }
    return $back;
}

// Pages of the hostel WEBSITE (home, search, compare) are for visitors and students.
// Owners and the admin work in their own panel, so they are sent there.
function website_only(): void {
    $u = current_user();
    if ($u && in_array($u['role'], ['owner', 'admin'], true)) {
        redirect(dashboard_path($u['role']));
    }
}

/* ---------- Settings (changed by the admin on admin/settings.php) ---------- */

// setting('verification_fee') -> '1000'. All settings are read once per page and kept in memory.
function setting(string $name, string $default = ''): string {
    static $all = null;
    if ($all === null) {
        $all = array_column(db_all('SELECT name, value FROM settings'), 'value', 'name');
    }
    return $all[$name] ?? $default;
}

/* ---------- Notifications (the bell) ---------- */

// Send a short message to one user. $link = the page to open when it is clicked.
function notify(int $userId, string $message, string $link = ''): void {
    db_run('INSERT INTO notifications (user_id, message, link) VALUES (?, ?, ?)', [$userId, mb_substr($message, 0, 255), $link]);
}

// Send the same message to every admin.
function notify_admins(string $message, string $link = ''): void {
    foreach (db_all("SELECT id FROM users WHERE role = 'admin' AND status = 'active'") as $a) {
        notify((int)$a['id'], $message, $link);
    }
}

// "1 hostel", "3 hostels": a number with the word in singular or plural.
function plural($n, string $word): string {
    return (int)$n . ' ' . $word . ((int)$n === 1 ? '' : 's');
}
